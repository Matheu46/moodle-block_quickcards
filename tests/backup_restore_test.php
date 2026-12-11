<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_quickcards;

use advanced_testcase;
use backup;
use backup_controller;
use context_course;
use restore_controller;
use restore_dbops;
use block_quickcards\external\create_card;
use block_quickcards\external\create_deck;
use block_quickcards\external\delete_deck;
use block_quickcards\external\submit_review;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Unit tests for block_quickcards Moodle backup and restore.
 *
 * @package     block_quickcards
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \backup_quickcards_block_task
 * @covers      \backup_quickcards_block_structure_step
 * @covers      \restore_quickcards_block_task
 * @covers      \restore_quickcards_block_structure_step
 */
final class backup_restore_test extends advanced_testcase {
    /**
     * Helper to back up a course and restore it into a brand-new course.
     *
     * @param int $sourcecourseid Source course ID.
     * @param bool $includeuserinfo Whether to include user data in backup/restore.
     * @param callable|null $afterbackup Optional callback executed after backup and before restore.
     * @return int Restored course ID.
     */
    private function backup_and_restore_course(
        int $sourcecourseid,
        bool $includeuserinfo,
        ?callable $afterbackup = null
    ): int {
        global $CFG, $USER;

        $this->setAdminUser();
        $adminid = (int) $USER->id;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $sourcecourseid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $adminid
        );
        $bc->get_plan()->get_setting('users')->set_value($includeuserinfo ? 1 : 0);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $results = $bc->get_results();
        $file = $results['backup_destination'];
        $bc->destroy();

        $fp = get_file_packer('application/vnd.moodle.backup');
        $filepath = $CFG->tempdir . '/backup/' . $backupid;
        $file->extract_to_pathname($fp, $filepath);

        if ($afterbackup !== null) {
            $afterbackup();
            $this->setAdminUser();
        }

        $categoryid = $this->getDataGenerator()->create_category()->id;
        $newcourseid = restore_dbops::create_new_course('Restored Course', 'RESTORED_' . uniqid(), $categoryid);

        $rc = new restore_controller(
            $backupid,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $adminid,
            backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value($includeuserinfo ? 1 : 0);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        return (int) $newcourseid;
    }

    /**
     * Helper to add a quickcards block instance to a course.
     *
     * @param \stdClass $course Course record.
     */
    private function add_quickcards_block_to_course(\stdClass $course): void {
        $coursecontext = context_course::instance($course->id);
        $this->getDataGenerator()->create_block('quickcards', [
            'parentcontextid' => $coursecontext->id,
            'pagetypepattern' => 'course-view-*',
        ]);
    }

    /**
     * Test that same-site restore reuses the user's existing deck and pins it to the new course without duplicating it.
     */
    public function test_backup_and_restore_same_site_reuses_existing_deck(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->add_quickcards_block_to_course($course);

        $this->setUser($student);
        $coursedeck = create_deck::execute('Biology Course Deck', 'Course-scoped notes', (int) $course->id);
        $card1 = create_card::execute($coursedeck['id'], 'What is ATP?', 'Energy currency');
        create_card::execute($coursedeck['id'], 'What is DNA?', 'Genetic material');
        submit_review::execute($card1['id'], sm2::RATING_EASY);

        // Also create an unpinned personal deck which must NOT be pinned to the restored course.
        create_deck::execute('Personal General Deck', '', 0);

        $newcourseid = $this->backup_and_restore_course((int) $course->id, true);

        // Verify the restored course pins the EXISTING deck (no duplicate deck/cards/reviews created).
        $restoredpins = array_values($DB->get_records('block_quickcards_deck_courses', ['courseid' => $newcourseid]));
        $this->assertCount(1, $restoredpins);
        $this->assertEquals((int) $coursedeck['id'], (int) $restoredpins[0]->deckid);

        // Original course pin is still intact.
        $this->assertTrue($DB->record_exists('block_quickcards_deck_courses', [
            'deckid' => $coursedeck['id'],
            'courseid' => (int) $course->id,
        ]));

        // Total decks and cards for the student were NOT duplicated.
        $this->assertEquals(2, $DB->count_records('block_quickcards_decks', ['userid' => $student->id]));
        $this->assertEquals(2, $DB->count_records('block_quickcards_cards', ['deckid' => $coursedeck['id']]));
    }

    /**
     * Test that when the original deck no longer exists, restore recreates the deck, cards, and SM-2 progress.
     */
    public function test_backup_and_restore_recreates_missing_deck_with_userinfo(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->add_quickcards_block_to_course($course);

        $this->setUser($student);
        $coursedeck = create_deck::execute('Biology Course Deck', 'Course-scoped notes', (int) $course->id);
        $card1 = create_card::execute($coursedeck['id'], 'What is ATP?', 'Energy currency');
        create_card::execute($coursedeck['id'], 'What is DNA?', 'Genetic material');
        $rev1 = submit_review::execute($card1['id'], sm2::RATING_EASY);

        // Delete the original deck after backup (simulates restoring a deleted deck or restoring on another site).
        $newcourseid = $this->backup_and_restore_course((int) $course->id, true, function () use ($student, $coursedeck): void {
            $this->setUser($student);
            delete_deck::execute((int) $coursedeck['id']);
        });

        // Verify restored course recreated the deck and pinned it to the new course ID.
        $restoredpins = array_values($DB->get_records('block_quickcards_deck_courses', ['courseid' => $newcourseid]));
        $this->assertCount(1, $restoredpins);
        $restoreddeck = $DB->get_record('block_quickcards_decks', ['id' => $restoredpins[0]->deckid], '*', MUST_EXIST);
        $this->assertNotEquals((int) $coursedeck['id'], (int) $restoreddeck->id);
        $this->assertEquals((int) $student->id, (int) $restoreddeck->userid);
        $this->assertEquals('Biology Course Deck', $restoreddeck->name);
        $this->assertEquals('Course-scoped notes', $restoreddeck->description);

        // Verify both cards were restored under the recreated deck.
        $restoredcards = array_values($DB->get_records('block_quickcards_cards', ['deckid' => $restoreddeck->id], 'id ASC'));
        $this->assertCount(2, $restoredcards);
        $this->assertEquals('What is ATP?', $restoredcards[0]->question);
        $this->assertEquals('Energy currency', $restoredcards[0]->answer);
        $this->assertEquals('What is DNA?', $restoredcards[1]->question);
        $this->assertEquals('Genetic material', $restoredcards[1]->answer);

        // Verify SM-2 review progress was preserved on card 1.
        $restoredreview = $DB->get_record(
            'block_quickcards_reviews',
            ['cardid' => $restoredcards[0]->id, 'userid' => $student->id],
            '*',
            MUST_EXIST
        );
        $this->assertEquals($rev1['repetitions'], (int) $restoredreview->repetitions);
        $this->assertEquals($rev1['intervaldays'], (int) $restoredreview->intervaldays);
        $this->assertEqualsWithDelta($rev1['easefactor'], (float) $restoredreview->easefactor, 0.01);
    }

    /**
     * Test that course-scoped user decks are NOT restored when backing up without user info.
     */
    public function test_backup_and_restore_without_userinfo(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->add_quickcards_block_to_course($course);

        $this->setUser($student);
        $coursedeck = create_deck::execute('Private Student Deck', '', (int) $course->id);
        create_card::execute($coursedeck['id'], 'Q1', 'A1');

        $newcourseid = $this->backup_and_restore_course((int) $course->id, false);

        // No user decks should be restored into the new course when userinfo is disabled.
        $this->assertEquals(0, $DB->count_records('block_quickcards_deck_courses', ['courseid' => $newcourseid]));
    }
}
