<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.


namespace local_ltqconsole\local;

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks of the control console.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * On a settings page opened from a hit of the settings search, mark the setting and put the focus on its
     * field (US-E14-002 AK2). Other pages and other visits are left alone.
     *
     * @param before_footer_html_generation $hook Hook of the core.
     * @return void
     */
    public static function focus_found_setting(before_footer_html_generation $hook): void {
        global $PAGE;
        if (during_initial_install() || !str_starts_with((string) $PAGE->pagetype, 'admin-setting-')) {
            return;
        }
        if (!optional_param('ltqfocus', 0, PARAM_BOOL)) {
            return;
        }
        $PAGE->requires->js_call_amd('local_ltqconsole/focussetting', 'init');
    }
}
