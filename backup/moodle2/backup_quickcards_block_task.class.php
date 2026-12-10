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

require_once($CFG->dirroot . '/blocks/quickcards/backup/moodle2/backup_quickcards_stepslib.php');

/**
 * Backup task class for block_quickcards.
 *
 * @package     block_quickcards
 * @category    backup
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quickcards_block_task extends backup_block_task {
    /**
     * Define particular settings for this block backup.
     */
    protected function define_my_settings(): void {
        // No block-specific settings; relies on course-level userinfo setting.
    }

    /**
     * Define the backup steps for this block.
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_quickcards_block_structure_step('quickcards_structure', 'quickcards.xml'));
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
     * Return configdata attributes that need link encoding.
     *
     * @return array
     */
    public function get_configdata_encoded_attributes(): array {
        return [];
    }

    /**
     * Encode content links in block data.
     *
     * @param string $content Content to encode.
     * @return string
     */
    public static function encode_content_links($content) {
        return $content;
    }
}
