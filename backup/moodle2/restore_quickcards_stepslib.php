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

/**
 * Defines the restore structure and element processors for QuickCards.
 *
 * @package     block_quickcards
 * @category    backup
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quickcards_block_structure_step extends restore_structure_step {
    /**
     * Define the XML paths to restore.
     *
     * @return array
     */
    protected function define_structure(): array {
        $paths = [];
        $userinfo = $this->get_setting_value('users');

        if ($userinfo) {
            $paths[] = new restore_path_element('quickcards_deck', '/block/quickcards/decks/deck');
            $paths[] = new restore_path_element('quickcards_card', '/block/quickcards/decks/deck/cards/card');
            $paths[] = new restore_path_element('quickcards_review', '/block/quickcards/decks/deck/cards/card/reviews/review');
        }

        return $paths;
    }

    /**
     * Restore a course-scoped flashcard deck.
     *
     * @param array|object $data Decoded XML element data.
     */
    public function process_quickcards_deck($data): void {
        global $DB;

        if (!$this->task->get_blockid()) {
            return;
        }

        $data = (object) $data;
        $oldid = (int) $data->id;

        $newuserid = $this->get_mappingid('user', $data->userid);
        if (!$newuserid) {
            return;
        }

        $courseid = (int) $this->task->get_courseid();
        $timecreated = $this->apply_date_offset($data->timecreated);

        // On same-site restores (e.g. course duplication), reuse the user's existing deck
        // instead of creating a duplicate deck/cards/reviews, and simply pin it to the restored course.
        if (
            $this->task->is_samesite() &&
            $DB->record_exists('block_quickcards_decks', ['id' => $oldid, 'userid' => $newuserid])
        ) {
            if (!$DB->record_exists('block_quickcards_deck_courses', ['deckid' => $oldid, 'courseid' => $courseid])) {
                $DB->insert_record('block_quickcards_deck_courses', (object) [
                    'deckid' => $oldid,
                    'courseid' => $courseid,
                    'timecreated' => $timecreated,
                ]);
            }
            // Deliberately omit set_mapping('quickcards_deck', ...) so child cards and reviews are not duplicated.
            return;
        }

        $data->userid = $newuserid;
        $data->timecreated = $timecreated;
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newitemid = (int) $DB->insert_record('block_quickcards_decks', $data);
        $this->set_mapping('quickcards_deck', $oldid, $newitemid);

        if (!$DB->record_exists('block_quickcards_deck_courses', ['deckid' => $newitemid, 'courseid' => $courseid])) {
            $DB->insert_record('block_quickcards_deck_courses', (object) [
                'deckid' => $newitemid,
                'courseid' => $courseid,
                'timecreated' => $data->timecreated,
            ]);
        }
    }

    /**
     * Restore a flashcard within a restored deck.
     *
     * @param array|object $data Decoded XML element data.
     */
    public function process_quickcards_card($data): void {
        global $DB;

        $data = (object) $data;
        $oldid = (int) $data->id;

        $newdeckid = $this->get_new_parentid('quickcards_deck');
        $newuserid = $this->get_mappingid('user', $data->userid);
        if (!$newdeckid || !$newuserid) {
            return;
        }

        $data->deckid = $newdeckid;
        $data->userid = $newuserid;
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newitemid = $DB->insert_record('block_quickcards_cards', $data);
        $this->set_mapping('quickcards_card', $oldid, $newitemid);
    }

    /**
     * Restore a review progress record for a restored flashcard.
     *
     * @param array|object $data Decoded XML element data.
     */
    public function process_quickcards_review($data): void {
        global $DB;

        $data = (object) $data;

        $newcardid = $this->get_new_parentid('quickcards_card');
        $newuserid = $this->get_mappingid('user', $data->userid);
        if (!$newcardid || !$newuserid) {
            return;
        }

        $data->cardid = $newcardid;
        $data->userid = $newuserid;
        $data->nextreview = !empty($data->nextreview) ? $this->apply_date_offset($data->nextreview) : 0;
        $data->lastreview = !empty($data->lastreview) ? $this->apply_date_offset($data->lastreview) : null;

        $DB->insert_record('block_quickcards_reviews', $data);
    }
}
