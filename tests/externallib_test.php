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
use core_external\external_api;
use dml_missing_record_exception;
use invalid_parameter_exception;
use block_quickcards\external\create_card;
use block_quickcards\external\create_deck;
use block_quickcards\external\delete_card;
use block_quickcards\external\delete_deck;
use block_quickcards\external\move_card;
use block_quickcards\external\reset_deck;
use block_quickcards\external\submit_review;
use block_quickcards\external\update_card;
use block_quickcards\external\update_deck;
use moodle_exception;

/**
 * External web services unit tests for QuickCards.
 *
 * @package     block_quickcards
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_quickcards\external\create_deck
 * @covers      \block_quickcards\external\update_deck
 * @covers      \block_quickcards\external\delete_deck
 * @covers      \block_quickcards\external\create_card
 * @covers      \block_quickcards\external\update_card
 * @covers      \block_quickcards\external\delete_card
 * @covers      \block_quickcards\external\move_card
 * @covers      \block_quickcards\external\submit_review
 * @covers      \block_quickcards\external\reset_deck
 */
final class externallib_test extends advanced_testcase {
    /**
     * Test creating and updating a flashcard deck.
     */
    public function test_create_and_update_deck(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        // Create a new deck.
        $result = create_deck::execute('Biology', 'Cellular biology flashcards', 0);
        $result = external_api::clean_returnvalue(create_deck::execute_returns(), $result);

        $this->assertTrue($result['success']);
        $this->assertGreaterThan(0, $result['id']);

        $deckid = $result['id'];
        $deck = $DB->get_record('block_quickcards_decks', ['id' => $deckid], '*', MUST_EXIST);
        $this->assertEquals('Biology', $deck->name);
        $this->assertEquals('Cellular biology flashcards', $deck->description);
        $this->assertEquals((int) $user->id, (int) $deck->userid);

        // Update deck.
        $updateresult = update_deck::execute($deckid, 'Advanced Biology', 'Updated description', 0);
        $updateresult = external_api::clean_returnvalue(update_deck::execute_returns(), $updateresult);

        $this->assertTrue($updateresult['success']);
        $this->assertEquals($deckid, $updateresult['id']);

        $updateddeck = $DB->get_record('block_quickcards_decks', ['id' => $deckid], '*', MUST_EXIST);
        $this->assertEquals('Advanced Biology', $updateddeck->name);
        $this->assertEquals('Updated description', $updateddeck->description);
    }

    /**
     * Test creating a deck with empty name throws exception.
     */
    public function test_create_deck_empty_name(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $this->expectException(invalid_parameter_exception::class);
        create_deck::execute('   ', 'Empty deck', 0);
    }

    /**
     * Test deleting a deck cascades to its cards and reviews.
     */
    public function test_delete_deck_cascading(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deckres = create_deck::execute('History', 'World history', 0);
        $deckid = $deckres['id'];

        $card1res = create_card::execute($deckid, 'Question 1', 'Answer 1');
        $card2res = create_card::execute($deckid, 'Question 2', 'Answer 2');

        $this->assertEquals(2, $DB->count_records('block_quickcards_cards', ['deckid' => $deckid]));
        $this->assertEquals(2, $DB->count_records('block_quickcards_reviews', ['userid' => $user->id]));

        // Delete deck.
        $delres = delete_deck::execute($deckid);
        $delres = external_api::clean_returnvalue(delete_deck::execute_returns(), $delres);

        $this->assertTrue($delres['success']);
        $this->assertEquals($deckid, $delres['id']);

        // Verify records deleted.
        $this->assertFalse($DB->record_exists('block_quickcards_decks', ['id' => $deckid]));
        $this->assertFalse($DB->record_exists('block_quickcards_cards', ['deckid' => $deckid]));
        $this->assertFalse($DB->record_exists('block_quickcards_reviews', ['cardid' => $card1res['id']]));
        $this->assertFalse($DB->record_exists('block_quickcards_reviews', ['cardid' => $card2res['id']]));
    }

    /**
     * Test user isolation on deck operations.
     */
    public function test_deck_user_isolation(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $usera = $generator->create_user();
        $userb = $generator->create_user();

        $this->setUser($usera);
        $deckres = create_deck::execute('User A Deck', '', 0);
        $deckid = $deckres['id'];

        // Switch to User B.
        $this->setUser($userb);

        // User B cannot update User A's deck.
        $this->expectException(dml_missing_record_exception::class);
        update_deck::execute($deckid, 'Hijacked', '', 0);
    }

    /**
     * Test user B cannot delete user A's deck.
     */
    public function test_delete_deck_user_isolation(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $usera = $generator->create_user();
        $userb = $generator->create_user();

        $this->setUser($usera);
        $deckres = create_deck::execute('User A Deck', '', 0);
        $deckid = $deckres['id'];

        // Switch to User B.
        $this->setUser($userb);

        $this->expectException(dml_missing_record_exception::class);
        delete_deck::execute($deckid);
    }

    /**
     * Test creating, updating and deleting a flashcard.
     */
    public function test_card_crud_operations(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deckres = create_deck::execute('Chemistry', '', 0);
        $deckid = $deckres['id'];

        // Create card.
        $cardres = create_card::execute($deckid, 'What is H2O?', 'Water');
        $cardres = external_api::clean_returnvalue(create_card::execute_returns(), $cardres);

        $this->assertTrue($cardres['success']);
        $this->assertGreaterThan(0, $cardres['id']);
        $this->assertEquals($deckid, $cardres['deckid']);

        $cardid = $cardres['id'];

        // Verify default SM-2 review schedule was created.
        $review = $DB->get_record('block_quickcards_reviews', ['cardid' => $cardid, 'userid' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(sm2::DEFAULT_EASE_FACTOR, (float) $review->easefactor);
        $this->assertEquals(0, (int) $review->repetitions);
        $this->assertEquals(0, (int) $review->intervaldays);
        $this->assertNull($review->lastreview);

        // Update card.
        $updres = update_card::execute($cardid, 'What is NaCl?', 'Table salt');
        $updres = external_api::clean_returnvalue(update_card::execute_returns(), $updres);

        $this->assertTrue($updres['success']);

        $card = $DB->get_record('block_quickcards_cards', ['id' => $cardid], '*', MUST_EXIST);
        $this->assertEquals('What is NaCl?', $card->question);
        $this->assertEquals('Table salt', $card->answer);

        // Delete card.
        $delres = delete_card::execute($cardid);
        $delres = external_api::clean_returnvalue(delete_card::execute_returns(), $delres);

        $this->assertTrue($delres['success']);
        $this->assertFalse($DB->record_exists('block_quickcards_cards', ['id' => $cardid]));
        $this->assertFalse($DB->record_exists('block_quickcards_reviews', ['cardid' => $cardid]));
    }

    /**
     * Test creating card with empty question throws exception.
     */
    public function test_create_card_empty_question(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deckres = create_deck::execute('Test Deck', '', 0);
        $deckid = $deckres['id'];

        $this->expectException(invalid_parameter_exception::class);
        create_card::execute($deckid, '   ', 'Valid Answer');
    }

    /**
     * Test user isolation on card operations.
     */
    public function test_card_user_isolation(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $usera = $generator->create_user();
        $userb = $generator->create_user();

        $this->setUser($usera);
        $deckres = create_deck::execute('User A Deck', '', 0);

        $this->setUser($userb);

        // User B cannot add card to User A's deck.
        $this->expectException(dml_missing_record_exception::class);
        create_card::execute($deckres['id'], 'Hacked Question', 'Hacked Answer');
    }

    /**
     * Test user B cannot update user A's card.
     */
    public function test_update_card_user_isolation(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $usera = $generator->create_user();
        $userb = $generator->create_user();

        $this->setUser($usera);
        $deckres = create_deck::execute('User A Deck', '', 0);
        $cardres = create_card::execute($deckres['id'], 'Q1', 'A1');

        $this->setUser($userb);

        $this->expectException(dml_missing_record_exception::class);
        update_card::execute($cardres['id'], 'Modified Q', 'Modified A');
    }

    /**
     * Test moving a card between decks.
     */
    public function test_move_card(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deck1 = create_deck::execute('Deck 1', '', 0);
        $deck2 = create_deck::execute('Deck 2', '', 0);

        $card = create_card::execute($deck1['id'], 'Move me', 'Please');
        $cardid = $card['id'];

        // Move to Deck 2.
        $moveres = move_card::execute($cardid, $deck2['id']);
        $moveres = external_api::clean_returnvalue(move_card::execute_returns(), $moveres);

        $this->assertTrue($moveres['success']);
        $this->assertEquals($deck2['id'], $moveres['targetdeckid']);

        $cardrec = $DB->get_record('block_quickcards_cards', ['id' => $cardid], '*', MUST_EXIST);
        $this->assertEquals($deck2['id'], (int) $cardrec->deckid);

        // Moving to same deck throws exception.
        $this->expectException(invalid_parameter_exception::class);
        move_card::execute($cardid, $deck2['id']);
    }

    /**
     * Test moving card user isolation.
     */
    public function test_move_card_user_isolation(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $usera = $generator->create_user();
        $userb = $generator->create_user();

        $this->setUser($usera);
        $decka = create_deck::execute('User A Deck', '', 0);
        $carda = create_card::execute($decka['id'], 'Card A', 'Answer A');

        $this->setUser($userb);
        $deckb = create_deck::execute('User B Deck', '', 0);

        // User B cannot move User A's card.
        $this->expectException(dml_missing_record_exception::class);
        move_card::execute($carda['id'], $deckb['id']);
    }

    /**
     * Test submit review updates SM-2 schedule.
     */
    public function test_submit_review(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deck = create_deck::execute('Study Deck', '', 0);
        $card = create_card::execute($deck['id'], 'Prompt', 'Response');
        $cardid = $card['id'];

        // First review: Good (rating 3).
        $revres = submit_review::execute($cardid, sm2::RATING_GOOD);
        $revres = external_api::clean_returnvalue(submit_review::execute_returns(), $revres);

        $this->assertTrue($revres['success']);
        $this->assertEquals(1, $revres['repetitions']);
        $this->assertEquals(1, $revres['intervaldays']);
        $this->assertEquals(sm2::DEFAULT_EASE_FACTOR, (float) $revres['easefactor']);

        $revrec = $DB->get_record('block_quickcards_reviews', ['cardid' => $cardid], '*', MUST_EXIST);
        $this->assertEquals(1, (int) $revrec->repetitions);
        $this->assertNotNull($revrec->lastreview);
    }

    /**
     * Test submit review with invalid rating throws exception.
     */
    public function test_submit_review_invalid_rating(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deck = create_deck::execute('Study Deck', '', 0);
        $card = create_card::execute($deck['id'], 'Prompt', 'Response');

        $this->expectException(invalid_parameter_exception::class);
        submit_review::execute($card['id'], 99);
    }

    /**
     * Test resetting a deck resets all cards to 0 repetitions and default ease factor.
     */
    public function test_reset_deck(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $this->setUser($user);

        $deck = create_deck::execute('Reset Test Deck', '', 0);
        $deckid = $deck['id'];

        $card1 = create_card::execute($deckid, 'Q1', 'A1');
        $card2 = create_card::execute($deckid, 'Q2', 'A2');

        // Review both cards with rating Good.
        submit_review::execute($card1['id'], sm2::RATING_GOOD);
        submit_review::execute($card2['id'], sm2::RATING_GOOD);

        // Verify repetitions incremented.
        $rev1 = $DB->get_record('block_quickcards_reviews', ['cardid' => $card1['id']], '*', MUST_EXIST);
        $this->assertEquals(1, (int) $rev1->repetitions);

        // Reset deck.
        $resetres = reset_deck::execute($deckid);
        $resetres = external_api::clean_returnvalue(reset_deck::execute_returns(), $resetres);

        $this->assertTrue($resetres['success']);
        $this->assertEquals(2, $resetres['cardsreset']);

        // Check cards reset.
        $resrev1 = $DB->get_record('block_quickcards_reviews', ['cardid' => $card1['id']], '*', MUST_EXIST);
        $this->assertEquals(0, (int) $resrev1->repetitions);
        $this->assertEquals(0, (int) $resrev1->intervaldays);
        $this->assertEquals(sm2::DEFAULT_EASE_FACTOR, (float) $resrev1->easefactor);
        $this->assertNull($resrev1->lastreview);

        $resrev2 = $DB->get_record('block_quickcards_reviews', ['cardid' => $card2['id']], '*', MUST_EXIST);
        $this->assertEquals(0, (int) $resrev2->repetitions);
        $this->assertEquals(0, (int) $resrev2->intervaldays);
        $this->assertEquals(sm2::DEFAULT_EASE_FACTOR, (float) $resrev2->easefactor);
        $this->assertNull($resrev2->lastreview);
    }

    /**
     * Test guest user access is forbidden for web services.
     */
    public function test_guest_user_forbidden(): void {
        $this->resetAfterTest();
        $this->setGuestUser();

        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('noguest', 'error'));
        create_deck::execute('Guest Deck', '', 0);
    }

    /**
     * Test execution is forbidden when the plugin is disabled.
     */
    public function test_disabled_plugin_access(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // When enabled (default), creation succeeds.
        $deck = create_deck::execute('Active Deck', '', 0);
        $this->assertNotEmpty($deck['id']);

        // Disable plugin.
        set_config('enabled', 0, 'block_quickcards');

        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('plugindisabled', 'block_quickcards'));
        create_deck::execute('Disabled Deck', '', 0);
    }

    /**
     * Test execution is forbidden for users outside configured allowed cohorts.
     */
    public function test_cohort_restricted_access(): void {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');

        $this->resetAfterTest();

        $alloweduser = $this->getDataGenerator()->create_user();
        $blockeduser = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort(['name' => 'Allowed Cohort']);
        cohort_add_member($cohort->id, $alloweduser->id);

        set_config('allowedcohorts', (string) $cohort->id, 'block_quickcards');

        // Allowed user can create a deck.
        $this->setUser($alloweduser);
        $deck = create_deck::execute('Cohort Deck', '', 0);
        $this->assertNotEmpty($deck['id']);

        // User outside the allowed cohort is blocked.
        $this->setUser($blockeduser);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('accessrestricted', 'block_quickcards'));
        create_deck::execute('Blocked Deck', '', 0);
    }

    /**
     * Test that courseid association is restricted to accessible enrolled courses (prevents course enumeration).
     */
    public function test_courseid_validation_prevents_unenrolled_and_hidden_course_disclosure(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $enrolledcourse = $this->getDataGenerator()->create_course(['fullname' => 'My Enrolled Course', 'visible' => 1]);
        $privatecourse = $this->getDataGenerator()->create_course(['fullname' => 'Secret Unenrolled Course', 'visible' => 1]);
        $hiddencourse = $this->getDataGenerator()->create_course(['fullname' => 'Hidden Course', 'visible' => 0]);

        $this->getDataGenerator()->enrol_user($user->id, $enrolledcourse->id, 'student');
        $this->getDataGenerator()->enrol_user($user->id, $hiddencourse->id, 'student');

        $this->setUser($user);

        // Enrolled visible course is accepted and pinned.
        $res1 = create_deck::execute('Valid Course Deck', '', (int) $enrolledcourse->id);
        $this->assertEquals((int) $enrolledcourse->id, (int) $res1['courseid']);
        $this->assertTrue($DB->record_exists('block_quickcards_deck_courses', [
            'deckid' => $res1['id'],
            'courseid' => (int) $enrolledcourse->id,
        ]));

        // Unenrolled course is neutralized to 0 (not pinned).
        $res2 = create_deck::execute('Probing Unenrolled', '', (int) $privatecourse->id);
        $this->assertEquals(0, (int) $res2['courseid']);
        $this->assertFalse($DB->record_exists('block_quickcards_deck_courses', ['deckid' => $res2['id']]));

        // Hidden course (student cannot view hidden courses) is neutralized to 0.
        $res3 = create_deck::execute('Probing Hidden', '', (int) $hiddencourse->id);
        $this->assertEquals(0, (int) $res3['courseid']);

        // SITEID and non-existent course IDs are neutralized to 0.
        $res4 = create_deck::execute('Probing Site', '', (int) SITEID);
        $this->assertEquals(0, (int) $res4['courseid']);

        $res5 = create_deck::execute('Probing Missing', '', 999999);
        $this->assertEquals(0, (int) $res5['courseid']);

        // Updating deck keeps existing course pins untouched.
        $updated = update_deck::execute($res1['id'], 'Updated Deck', '', (int) $privatecourse->id);
        $this->assertTrue($updated['success']);
        $this->assertTrue($DB->record_exists('block_quickcards_deck_courses', [
            'deckid' => $res1['id'],
            'courseid' => (int) $enrolledcourse->id,
        ]));
    }

    /**
     * Test pinning and unpinning decks across multiple courses with set_course_decks.
     */
    public function test_set_course_decks_allows_multi_course_pinning(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        $course1 = $this->getDataGenerator()->create_course(['visible' => 1]);
        $course2 = $this->getDataGenerator()->create_course(['visible' => 1]);
        $unenrolledcourse = $this->getDataGenerator()->create_course(['visible' => 1]);

        $this->getDataGenerator()->enrol_user($user->id, $course1->id, 'student');
        $this->getDataGenerator()->enrol_user($user->id, $course2->id, 'student');

        $this->setUser($otheruser);
        $otherdeck = create_deck::execute('Other User Deck', '', 0);

        $this->setUser($user);
        $deck1 = create_deck::execute('Shared Deck', '', 0);
        $deck2 = create_deck::execute('Second Deck', '', 0);

        // Pin deck1 and deck2 to course1 (other user's deck must be ignored).
        $res1 = \block_quickcards\external\set_course_decks::execute(
            (int) $course1->id,
            [$deck1['id'], $deck2['id'], $otherdeck['id']]
        );
        $this->assertTrue($res1['success']);
        $this->assertEqualsCanonicalizing([$deck1['id'], $deck2['id']], $res1['deckids']);

        // Pin the SAME deck1 to course2 as well (many-to-many).
        $res2 = \block_quickcards\external\set_course_decks::execute((int) $course2->id, [$deck1['id']]);
        $this->assertTrue($res2['success']);
        $this->assertEquals([$deck1['id']], $res2['deckids']);

        $this->assertEqualsCanonicalizing(
            [$deck1['id'], $deck2['id']],
            \block_quickcards\manager::get_course_deck_ids((int) $user->id, (int) $course1->id)
        );
        $this->assertEquals(
            [$deck1['id']],
            \block_quickcards\manager::get_course_deck_ids((int) $user->id, (int) $course2->id)
        );

        // Unpin deck1 from course1: course2 pin must remain intact and deck1 must still exist.
        $res3 = \block_quickcards\external\set_course_decks::execute((int) $course1->id, [$deck2['id']]);
        $this->assertEquals([$deck2['id']], $res3['deckids']);
        $this->assertEquals(
            [$deck1['id']],
            \block_quickcards\manager::get_course_deck_ids((int) $user->id, (int) $course2->id)
        );
        $this->assertTrue($DB->record_exists('block_quickcards_decks', ['id' => $deck1['id']]));

        // Attempting to pin decks to an unenrolled course throws invalid_parameter_exception.
        $this->expectException(\invalid_parameter_exception::class);
        \block_quickcards\external\set_course_decks::execute((int) $unenrolledcourse->id, [$deck1['id']]);
    }

    /**
     * Test that rating a card as Again keeps it immediately due if the user exits and returns.
     */
    public function test_submit_review_again_keeps_card_due(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $deck = create_deck::execute('Retry Deck', '', 0);
        $card1 = create_card::execute($deck['id'], 'Hard Question', 'Hard Answer');
        $card2 = create_card::execute($deck['id'], 'Easy Question', 'Easy Answer');

        // User fails card1 (Again) and passes card2 (Good).
        $res1 = submit_review::execute($card1['id'], sm2::RATING_AGAIN);
        $this->assertEquals(0, $res1['repetitions']);
        $this->assertEquals(0, $res1['intervaldays']);

        $res2 = submit_review::execute($card2['id'], sm2::RATING_GOOD);
        $this->assertEquals(1, $res2['repetitions']);
        $this->assertEquals(1, $res2['intervaldays']);

        // User exits session and comes back: card1 MUST still be due, card2 must NOT be due.
        $due = \block_quickcards\manager::get_due_cards_for_study((int) $user->id, (int) $deck['id']);
        $this->assertCount(1, $due);
        $this->assertEquals($card1['id'], $due[0]['id']);

        // Once the user finally passes card1 (Good), no cards remain due today.
        submit_review::execute($card1['id'], sm2::RATING_GOOD);
        $dueafter = \block_quickcards\manager::get_due_cards_for_study((int) $user->id, (int) $deck['id']);
        $this->assertCount(0, $dueafter);
    }
}
