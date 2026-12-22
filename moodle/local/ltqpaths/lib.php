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
 * Callbacks of local_ltqpaths.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add the learning path assistant to the administration of a course.
 *
 * @param navigation_node $navigation Node of the course administration.
 * @param stdClass $course Course.
 * @param context $context Context of the course.
 * @return void
 */
function local_ltqpaths_extend_navigation_course($navigation, $course, $context) {
    if (!\local_ltqpaths\local\access::can_manage($context)) {
        return;
    }
    $navigation->add(
        get_string('pluginname', 'local_ltqpaths'),
        new moodle_url('/local/ltqpaths/index.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'ltqpaths',
        new pix_icon('i/navigationitem', '')
    );
}
