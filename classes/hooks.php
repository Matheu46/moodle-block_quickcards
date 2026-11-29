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

use core\output\pix_icon;
use core\url;
use core_user\hook\extend_user_menu;
use core_user\output\user_action_menu\link;

/**
 * Hook callbacks handler for block_quickcards.
 *
 * @package     block_quickcards
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hooks {
    /**
     * Extends the user action menu dropdown.
     *
     * @param extend_user_menu $hook The hook instance.
     */
    public static function extend_user_menu(extend_user_menu $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }

        $showinusermenu = get_config('block_quickcards', 'showinusermenu');
        if ($showinusermenu !== false && empty($showinusermenu)) {
            return;
        }

        if (!\block_quickcards\manager::can_access()) {
            return;
        }

        $url = new url('/blocks/quickcards/view.php');
        $title = get_string('mycards', 'block_quickcards');

        if (class_exists(link::class)) {
            $item = new link($url, $title, null);
            $hook->add_menu_item($item);
        } else if (method_exists($hook, 'add_navitem')) {
            $navitem = new \stdClass();
            $navitem->itemtype = 'link';
            $navitem->url = $url;
            $navitem->title = $title;
            $navitem->titleidentifier = 'mycards,block_quickcards';
            $navitem->pix = 'i/grades';
            $hook->add_navitem($navitem);
        }
    }
}
