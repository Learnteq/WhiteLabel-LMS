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
 * Callbacks of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add the report to the reports of a course (US-E10-002 AK4: course page, "Reports", report).
 *
 * @param navigation_node $navigation Node of the reports of the course.
 * @param stdClass $course Course.
 * @param context $context Context of the course.
 * @return void
 */
function report_ltqprogress_extend_navigation_course($navigation, $course, $context) {
    if (!\report_ltqprogress\local\access::can_view($context)) {
        return;
    }
    $navigation->add(
        get_string('pluginname', 'report_ltqprogress'),
        new moodle_url('/report/ltqprogress/index.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'ltqprogress',
        new pix_icon('i/report', '')
    );
}
