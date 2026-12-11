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
 * Defines the complete QuickCards structure for course backups.
 *
 * @package     block_quickcards
 * @category    backup
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quickcards_block_structure_step extends backup_block_structure_step {
    /**
     * Define the backup XML structure for course-scoped QuickCards data.
     *
     * @return backup_nested_element
     */
    protected function define_structure(): backup_nested_element {
        $userinfo = $this->get_setting_value('users');

        // Define each element.
        $quickcards = new backup_nested_element('quickcards', ['id'], null);

        $decks = new backup_nested_element('decks');
        $deck = new backup_nested_element('deck', ['id'], [
            'userid',
            'name',
            'description',
            'timecreated',
            'timemodified',
        ]);

        $cards = new backup_nested_element('cards');
        $card = new backup_nested_element('card', ['id'], [
            'userid',
            'question',
            'questionformat',
            'answer',
            'answerformat',
            'timecreated',
            'timemodified',
        ]);

        $reviews = new backup_nested_element('reviews');
        $review = new backup_nested_element('review', ['id'], [
            'userid',
            'easefactor',
            'intervaldays',
            'repetitions',
            'nextreview',
            'lastreview',
        ]);

        // Build the tree.
        $quickcards->add_child($decks);
        $decks->add_child($deck);
        $deck->add_child($cards);
        $cards->add_child($card);
        $card->add_child($reviews);
        $reviews->add_child($review);

        // Define sources.
        $quickcards->set_source_array([(object) ['id' => $this->task->get_blockid()]]);

        if ($userinfo) {
            $deck->set_source_sql(
                'SELECT d.*
                   FROM {block_quickcards_decks} d
                   JOIN {block_quickcards_deck_courses} dc ON dc.deckid = d.id
                  WHERE dc.courseid = ?',
                [backup::VAR_COURSEID]
            );
            $card->set_source_table('block_quickcards_cards', ['deckid' => backup::VAR_PARENTID]);
            $review->set_source_table('block_quickcards_reviews', ['cardid' => backup::VAR_PARENTID]);
        }

        // Define ID annotations.
        $deck->annotate_ids('user', 'userid');
        $card->annotate_ids('user', 'userid');
        $review->annotate_ids('user', 'userid');

        return $this->prepare_block_structure($quickcards);
    }
}
