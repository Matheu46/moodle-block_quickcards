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


defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/blocks/quickcards/backup/moodle2/restore_quickcards_stepslib.php');

/**
 * Restore task class for block_quickcards.
 *
 * @package     block_quickcards
 * @category    backup
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quickcards_block_task extends restore_block_task {
    /**
     * Define particular settings for this block restore.
     */
    protected function define_my_settings(): void {
        // No block-specific settings; relies on course-level userinfo setting.
    }

    /**
     * Define the restore steps for this block.
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_quickcards_block_structure_step('quickcards_structure', 'quickcards.xml'));
    }

    /**
     * Return file areas associated with this block.
     *
     * @return array
     */
    public function get_fileareas(): array {
        return [];
    }

    /**
     * Return configdata attributes that need link decoding.
     *
     * @return array
     */
    public function get_configdata_encoded_attributes(): array {
        return [];
    }

    /**
     * Define contents in the block that must be processed by the link decoder.
     *
     * @return array
     */
    public static function define_decode_contents(): array {
        return [];
    }

    /**
     * Define decoding rules for links belonging to the block.
     *
     * @return array
     */
    public static function define_decode_rules(): array {
        return [];
    }
}
