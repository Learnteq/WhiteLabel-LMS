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
 * Callbacks of local_ltqfeedback for the core.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add "My feedback" to the own profile, in the section of the reports. The core has no hook for the profile tree in
 * Moodle 5.1 to 5.3, so the callback of lib.php is used. The link is missing on profiles of other persons, for guests,
 * without the capability and with the feature switched off.
 *
 * @param \core_user\output\myprofile\tree $tree Tree of the profile.
 * @param stdClass $user Person of the profile.
 * @param bool $iscurrentuser Whether the profile belongs to the current person.
 * @param stdClass|null $course Course of the profile, null outside of a course.
 * @return void
 */
function local_ltqfeedback_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if (!$iscurrentuser || !\local_ltqfeedback\local\access::can_view()) {
        return;
    }
    $node = new \core_user\output\myprofile\node(
        'reports',
        'local_ltqfeedback',
        get_string('myfeedback', 'local_ltqfeedback'),
        null,
        new moodle_url('/local/ltqfeedback/index.php')
    );
    $tree->add_node($node);
}
