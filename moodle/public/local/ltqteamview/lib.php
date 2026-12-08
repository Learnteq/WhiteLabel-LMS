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

/**
 * Callbacks of local_ltqteamview for the core.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add "Who sees my learning data" to the own profile (US-E19-015 AK3). The core has no hook for the profile tree in
 * Moodle 5.1 to 5.3 (public/user/classes/output/myprofile/manager.php calls get_plugins_with_function()), so the
 * callback of lib.php is used. The node is missing on profiles of other persons, for guests, without the capability
 * and with the key transparency off.
 *
 * @param \core_user\output\myprofile\tree $tree Tree of the profile.
 * @param stdClass $user Person of the profile.
 * @param bool $iscurrentuser Whether the profile belongs to the current person.
 * @param stdClass|null $course Course of the profile, null outside of a course.
 * @return void
 */
function local_ltqteamview_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if (!$iscurrentuser || !\local_ltqteamview\local\access::can_view_visibility()) {
        return;
    }
    $tree->add_node(new \core_user\output\myprofile\node(
        'miscellaneous',
        'local_ltqteamview',
        get_string('whoseesmydata', 'local_ltqteamview'),
        null,
        new moodle_url('/local/ltqteamview/visibility.php')
    ));
}
