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
 * Language strings of block_ltqnext (English).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alldone'] = 'All done';
$string['alldone_desc'] = 'Nothing is open in your courses right now. New activities appear here as soon as your teachers release them.';
$string['apply'] = 'Apply';
$string['cachedef_courses'] = 'Stamps of the courses after changes of rights or groups';
$string['cachedef_items'] = 'Next activities per person (dashboard and course pages)';
$string['continuelearning'] = 'Continue learning';
$string['countlabel'] = 'Further activities shown';
$string['coursealldone_desc'] = 'You have completed all activities of this course.';
$string['coursetitle'] = 'Continue learning';
$string['details'] = '{$a->name}, course {$a->course}';
$string['detailsdue'] = '{$a->name}, course {$a->course}, {$a->due}';
$string['dueon'] = 'Due {$a}';
$string['feature_next'] = 'Next up and continue learning';
$string['feature_next_desc'] = 'Block with the next open activities on the dashboard and the progress with "Continue learning" on the course page.';
$string['furtheractivities'] = 'Further activities';
$string['incourse'] = 'Course {$a}';
$string['ltqnext:addinstance'] = 'Add a new Next up block';
$string['ltqnext:myaddinstance'] = 'Add a new Next up block to the Dashboard';
$string['milestone'] = 'Milestone reached: you have completed {$a} % of this course.';
$string['nextdeadline'] = 'Next deadline:';
$string['nocourses'] = 'No courses yet';
$string['nocourses_desc'] = 'You are not enrolled in a course yet. You can enrol yourself in open courses in the course catalogue.';
$string['opencatalogue'] = 'Open course catalogue';
$string['overduesince'] = 'Overdue since {$a}';
$string['percent'] = '{$a} %';
$string['planbehind'] = '{$a} activities behind your plan';
$string['planbehindone'] = '1 activity behind your plan';
$string['planontrack'] = 'On plan';
$string['pluginname'] = 'Next up';
$string['privacy:metadata:core_cache'] = 'The computed list of next activities of a person is kept in the cache of the application for at most ten minutes and is removed when the completion, enrolment or visits of the person change.';
$string['privacy:metadata:core_calendar'] = 'The block reads the action events of the calendar to find deadlines; it stores nothing in the calendar.';
$string['privacy:metadata:core_completion'] = 'The block reads the completion of activities and the last visited activity from the logs; it stores no copy.';
$string['privacy:metadata:preference:collapsed'] = 'Whether the list of further activities is collapsed.';
$string['privacy:metadata:preference:count'] = 'Number of further activities shown in the block.';
$string['privacy:metadata:preference:milestone'] = 'Per course: the highest progress milestone already reported to you.';
$string['privacy:metadata:preference:target'] = 'Per course: your own target date, the time you set it and the number of activities open then.';
$string['privacy:preference:collapsed'] = 'List of further activities collapsed in the block Next up';
$string['privacy:preference:count'] = 'Number of further activities in the block Next up';
$string['privacy:preference:milestone'] = 'Highest milestone reported in the course with id {$a}';
$string['privacy:preference:target'] = 'Own target date for the course with id {$a}';
$string['progresscount'] = '{$a->completed} of {$a->total} activities completed';
$string['progresslabel'] = 'Course {$a->course}: {$a->percent} % complete, {$a->completed} of {$a->total} activities';
$string['source_continue'] = 'Continue where you left off';
$string['source_deadline'] = 'Deadline';
$string['source_next'] = 'Next open activity';
$string['source_start'] = 'Start of the course';
$string['startcourse'] = 'Start course';
$string['targetdate'] = 'Your target date: {$a}';
$string['targetedit'] = 'Change target date';
$string['targetinvalid'] = 'The target date was not saved. Choose today or a later date.';
$string['targetlabel'] = 'Target date';
$string['targetownonly'] = 'Only the person concerned can set a target date.';
$string['targetprivate'] = 'Only you can see your target date here. Teachers and reports do not show it.';
$string['targetremove'] = 'Remove target date';
$string['targetsave'] = 'Save target date';
$string['targetset'] = 'Set your own target date';
