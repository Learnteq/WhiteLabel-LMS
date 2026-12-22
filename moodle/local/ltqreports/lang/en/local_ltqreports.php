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
 * English strings of local_ltqreports.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Action';
$string['create'] = 'Create report';
$string['created'] = 'Report created from the template. You can change columns, conditions and filters; the template stays as it is.';
$string['createfrom'] = 'Create report from the template {$a}';
$string['description'] = 'Description';
$string['disabled'] = 'Report templates are switched off. Reports that were created from templates keep working under Custom reports.';
$string['error_sourceunavailable'] = 'The report source of this template is not available on this site.';
$string['error_templatebroken'] = 'The template {$a} does not fit the report sources of this site. No report was created.';
$string['error_unknowntemplate'] = 'There is no such report template.';
$string['feature_templates'] = 'Report templates';
$string['feature_templates_desc'] = 'Ready-made templates for custom reports on course completion, activity and enrolments. A report from a template is an ordinary custom report.';
$string['heading_completed'] = 'Completed';
$string['heading_enrolments'] = 'Enrolments';
$string['heading_share'] = 'Share completed (of those with a completion record)';
$string['intro'] = 'A template creates a custom report with columns, conditions and filters already set. You can edit the report afterwards like any other custom report.';
$string['limitreached'] = 'The site has reached its limit of custom reports. A new report can only be created after another one was deleted.';
$string['pluginname'] = 'Report templates';
$string['privacy:metadata'] = 'The plugin stores which template a report was created from, without a reference to a person. The reports themselves belong to the report builder.';
$string['reportsfrom'] = 'Reports from this template';
$string['template'] = 'Template';
$string['template_completionbycategory'] = 'Completion by category';
$string['template_completionbycategory_desc'] = 'Number of active enrolments and of completions for every course category. The share only counts participants for whom the site keeps a completion record: someone without a record is neither completed nor open in the share.';
$string['template_completionbycourse'] = 'Completion rate by course';
$string['template_completionbycourse_desc'] = 'Number of active enrolments and of completions for every course. The share only counts participants for whom the site keeps a completion record: someone without a record is neither completed nor open in the share.';
$string['template_courseaccess'] = 'Last course access';
$string['template_courseaccess_desc'] = 'When every active participant last opened each of their courses.';
$string['template_coursecompletion'] = 'Course completion by course';
$string['template_coursecompletion_desc'] = 'Every active participant of every course with the completion state and the date of completion. The state stays empty for a participant without a completion record.';
$string['template_enrolmentsbycourse'] = 'Enrolments by course, last 30 days';
$string['template_enrolmentsbycourse_desc'] = 'Number of new enrolments of the last 30 days for every course. The period is a condition you can change.';
$string['template_enrolmentsperiod'] = 'Enrolments in a period';
$string['template_enrolmentsperiod_desc'] = 'Every enrolment of the last 30 days with course, person and enrolment method. The period is a condition you can change.';
$string['template_inactive30'] = 'Inactive participants, 30 days';
$string['template_inactive30_desc'] = 'Accounts that have not been on the site for 30 days or have never logged in, without suspended accounts.';
$string['template_neveraccessed'] = 'Enrolled, never in the course';
$string['template_neveraccessed_desc'] = 'Active participants who have never opened a course they are enrolled in.';
$string['templates'] = 'Report templates';
$string['toreports'] = 'Go to the custom reports';
$string['unavailable'] = 'Not available on this site';
