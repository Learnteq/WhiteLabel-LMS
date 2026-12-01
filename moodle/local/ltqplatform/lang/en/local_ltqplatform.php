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
 * Language strings of local_ltqplatform (English).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['banner_dismiss'] = 'Hide';
$string['banner_dismiss_detail'] = 'notice about {$a->limit} at {$a->level} %';
$string['banner_dismissed'] = 'The notice is hidden until a higher warning level is reached.';
$string['banner_full'] = '{$a->value} of {$a->max} used ({$a->percent} %). Existing accounts can still log in and learn. Upgrade the package or tidy up before you add more.';
$string['banner_full_title'] = 'Package limit reached: {$a->limit}';
$string['banner_label'] = 'Notices of the platform';
$string['banner_limits_link'] = 'Show usage';
$string['banner_notices'] = 'Unread notices of the platform: {$a}.';
$string['banner_notices_link'] = 'Read the notices';
$string['banner_notices_title'] = 'News from the platform';
$string['banner_portal_link'] = 'Manage the package in the customer portal';
$string['banner_warning'] = '{$a->value} of {$a->max} used ({$a->percent} %). Upgrade the package or tidy up in time.';
$string['banner_warning_title'] = 'Package limit almost reached: {$a->limit}';
$string['cli_help'] = 'Calculate the usage of the package limits now and record reached warning levels.

Options:
  --json      Write one JSON object after ltq-cli-result 1.0.0.
  -h, --help  Print this help.

Exit codes: 0 success, 1 problem in the setting limits, 4 invalid call.

Example:
  php local/ltqplatform/cli/refresh.php --json';
$string['error_cancel_failed'] = 'The capacity planner did not confirm the cancellation of the reservation.';
$string['error_exam_duration'] = 'Enter a duration from 1 to {$a->max} minutes.';
$string['error_exam_participants_max'] = 'Enter at most {$a->max} participants.';
$string['error_exam_participants_threshold'] = 'A registration is only needed from {$a->threshold} participants. Enter at least {$a->threshold} or switch the registration off; the platform scales smaller exams on its own.';
$string['error_exam_start_past'] = 'The start of the exam must be in the future.';
$string['error_limit_count'] = 'Limit {$a}: the counting is unknown. Allowed are accounts_not_suspended, accounts and active_month.';
$string['error_limit_invalid'] = 'Limit {$a}: the key or the entry is invalid.';
$string['error_limit_max'] = 'Limit {$a}: max must be a number greater than 0.';
$string['error_limit_used'] = 'Limit {$a}: used must be a number not below 0.';
$string['error_limit_warnat'] = 'Limit {$a}: warnAt must be a list of whole numbers from 1 to 1000.';
$string['error_limits_json'] = 'The setting limits is not a JSON object with the field limits.';
$string['error_limits_schema'] = 'The schema version "{$a}" of the setting limits is not supported; expected is 1.x.y.';
$string['error_limits_toomany'] = 'The setting limits has more than {$a} limits; the others are ignored.';
$string['error_notconfigured'] = 'The connection to the capacity planner is not configured.';
$string['error_notice_id'] = 'A notice has an invalid or repeated id "{$a}".';
$string['error_notice_invalid'] = 'The notice "{$a}" has an invalid title, text, date, address or audience.';
$string['error_notices_json'] = 'The setting notices is not a JSON object with a list notices.';
$string['error_notices_schema'] = 'The schema version "{$a}" of the setting notices is not supported; expected is 1.x.y.';
$string['error_notices_toomany'] = 'The setting notices has more than {$a} notices; the others are ignored.';
$string['error_postonly'] = 'This action needs a form submission.';
$string['event_exam_capacity_answered'] = 'Exam capacity answered';
$string['event_exam_capacity_requested'] = 'Exam capacity requested';
$string['event_limit_reached'] = 'Package limit warning level reached';
$string['exam_cancelled'] = 'The registration of the exam date was withdrawn.';
$string['exam_duration'] = 'Duration in minutes';
$string['exam_header'] = 'Exam capacity';
$string['exam_intro'] = 'For an online exam with {$a->threshold} or more participants, register the date at least {$a->hours} hours before the start. The platform then reserves capacity from 30 minutes before the start until 30 minutes after the end. Only the date and the number are sent, no names.';
$string['exam_locked'] = 'The exam runs or starts within 30 minutes. Until 30 minutes after the end the registration cannot be changed or withdrawn, so that the reserved capacity stays available. The quiz itself can be saved.';
$string['exam_notice_rejected'] = 'The quiz was saved, but no capacity was reserved. {$a}';
$string['exam_notice_unconfirmed'] = 'The quiz was saved. {$a}';
$string['exam_over'] = 'The registered exam date is over. To register a new date, switch the registration on again.';
$string['exam_participants'] = 'Expected participants';
$string['exam_participants_help'] = 'The number of persons expected to take the exam at the same time. Only this number is sent to the platform.';
$string['exam_registered'] = 'Registered: {$a->start}, {$a->duration} minutes, {$a->participants} participants.';
$string['exam_reserve_label'] = 'Register this exam with the capacity planner';
$string['exam_start'] = 'Start of the exam';
$string['exam_status'] = 'State of the registration';
$string['feature_examreservation'] = 'Exam registration';
$string['feature_examreservation_desc'] = 'Teachers register online exams with many participants in the quiz settings, so that the platform reserves capacity.';
$string['feature_limits'] = 'Package limit warnings';
$string['feature_limits_desc'] = 'Warns the administration in the instance and by e-mail when the usage reaches a warning level of a package limit.';
$string['feature_notices'] = 'Notices of the platform';
$string['feature_notices_desc'] = 'Shows notices that the platform delivers, for example about changes after an update.';
$string['feature_off'] = 'This function is switched off in the control console.';
$string['limit_courses'] = 'Courses';
$string['limit_storagegb'] = 'Storage in GB';
$string['limit_users'] = 'Accounts';
$string['limits_calculated'] = 'Last calculated: {$a}.';
$string['limits_caption'] = 'Usage of the package limits';
$string['limits_level'] = 'Warning level';
$string['limits_level_none'] = 'None';
$string['limits_level_reached'] = '{$a} % reached';
$string['limits_limit'] = 'Limit';
$string['limits_max'] = 'Package limit';
$string['limits_none'] = 'The platform has delivered no package limits. Without them no limits apply.';
$string['limits_pending'] = 'A new calculation is queued and follows within a few minutes.';
$string['limits_percent'] = 'Usage in %';
$string['limits_portal'] = 'Manage the package in the customer portal';
$string['limits_refresh'] = 'Calculate now';
$string['limits_refreshed'] = 'The usage was calculated again.';
$string['limits_value'] = 'Used';
$string['limitspage'] = 'Package usage';
$string['ltqplatform:reserveexam'] = 'Register exam dates with the capacity planner';
$string['ltqplatform:viewlimits'] = 'See the warning levels of the package limits';
$string['ltqplatform:viewnotices'] = 'Read the notices of the platform';
$string['message_examlink'] = 'Open the quiz settings';
$string['message_examrejected'] = 'The capacity planner refused the exam "{$a->name}" on {$a->start} with {$a->participants} participants. {$a->status}';
$string['message_examrejected_subject'] = 'Exam capacity refused: {$a->name}';
$string['message_examunconfirmed'] = 'The registration of the exam "{$a->name}" on {$a->start} with {$a->participants} participants is not confirmed. {$a->status}';
$string['message_examunconfirmed_subject'] = 'Exam capacity not confirmed: {$a->name}';
$string['message_limitfull'] = 'The package limit {$a->limit} of {$a->site} is reached: {$a->value} of {$a->max}. Existing accounts can still log in and learn. Upgrade the package or tidy up.';
$string['message_limitfull_subject'] = 'Package limit reached: {$a->limit}';
$string['message_limitwarning'] = 'The usage of the package limit {$a->limit} of {$a->site} reached {$a->level} %: {$a->value} of {$a->max}. Upgrade the package or tidy up in time.';
$string['message_limitwarning_subject'] = 'Package limit at {$a->level} %: {$a->limit}';
$string['messageprovider:examcapacity'] = 'Problems with the registration of exam dates';
$string['messageprovider:limitwarning'] = 'Warning levels of the package limits';
$string['notices_markallread'] = 'Mark all notices as read';
$string['notices_marked'] = 'The notices were marked as read.';
$string['notices_markread'] = 'Mark as read';
$string['notices_more'] = 'More information';
$string['notices_none'] = 'There are no notices of the platform.';
$string['notices_read'] = 'Read';
$string['notices_unread'] = 'Unread';
$string['noticespage'] = 'Notices of the platform';
$string['pluginname'] = 'Platform connection';
$string['privacy:metadata:capacityplanner'] = 'To reserve capacity for an exam, the instance sends a random reference, the start, the duration and the number of participants to the capacity planner of the platform. No course, quiz or person is sent.';
$string['privacy:metadata:capacityplanner:duration'] = 'Duration of the exam in minutes.';
$string['privacy:metadata:capacityplanner:participants'] = 'Expected number of participants.';
$string['privacy:metadata:capacityplanner:reference'] = 'Random reference of the registration.';
$string['privacy:metadata:capacityplanner:start'] = 'Start of the exam.';
$string['privacy:metadata:examres'] = 'Exam dates registered with the capacity planner.';
$string['privacy:metadata:examres:cmid'] = 'The quiz of the exam.';
$string['privacy:metadata:examres:duration'] = 'Duration of the exam in minutes.';
$string['privacy:metadata:examres:participants'] = 'Expected number of participants.';
$string['privacy:metadata:examres:status'] = 'State of the registration.';
$string['privacy:metadata:examres:timecreated'] = 'Time of the first registration.';
$string['privacy:metadata:examres:timemodified'] = 'Time of the last change.';
$string['privacy:metadata:examres:timestart'] = 'Start of the exam.';
$string['privacy:metadata:examres:userid'] = 'The person who registered the exam date.';
$string['privacy:metadata:preference:dismissed'] = 'Warning levels of package limits whose banner the person has hidden.';
$string['privacy:metadata:preference:noticesread'] = 'Notices of the platform that the person has marked as read.';
$string['privacy:path:examres'] = 'Exam registration';
$string['settings_capacityapiurl'] = 'Address of the capacity planner';
$string['settings_capacityapiurl_desc'] = 'Base address of the capacity API ltq-capacity v1, HTTPS only. Without it no exam dates can be registered.';
$string['settings_connection'] = 'Connection to the platform';
$string['settings_connection_desc'] = 'The platform sets these values as forced settings in config.php. Values stored in the database are ignored, so they cannot be changed here. Without them the plugin has no effect.';
$string['settings_default'] = 'Not set by the platform. The default {$a} applies.';
$string['settings_empty'] = 'Set by the platform, empty.';
$string['settings_examleadhours'] = 'Lead time in hours';
$string['settings_examleadhours_desc'] = 'Lead time shown to teachers. The capacity planner checks it.';
$string['settings_examthreshold'] = 'Threshold of participants';
$string['settings_examthreshold_desc'] = 'A registration is needed and possible from this number of expected participants.';
$string['settings_instanceid'] = 'Instance id';
$string['settings_instanceid_desc'] = 'UUID of the instance in the control plane, set by the platform.';
$string['settings_invalid'] = 'Set by the platform, but not valid. The value has no effect.';
$string['settings_json_set'] = 'Set by the platform.';
$string['settings_limits'] = 'Package limits';
$string['settings_limits_desc'] = 'Package limits after the schema ltq-limits 1.0. Empty means no limits. The page Package usage shows them.';
$string['settings_notforced'] = 'Not set by the platform. The function stays without effect.';
$string['settings_notices'] = 'Notices';
$string['settings_notices_desc'] = 'Notices of the platform for the administration. Empty means no notices.';
$string['settings_page'] = 'Settings';
$string['settings_portalurl'] = 'Address of the customer portal';
$string['settings_portalurl_desc'] = 'HTTPS address where the administration manages the package. The banner and the usage page link to it.';
$string['settings_token_ok'] = 'The token file is set and a token can be read.';
$string['settings_token_unreadable'] = 'The token file is set but cannot be read or holds no token.';
$string['settings_token_unset'] = 'No token file is set. The platform sets the path in config.php.';
$string['settings_tokenfile'] = 'Instance token';
$string['status_cancelled'] = 'The registration was withdrawn.';
$string['status_confirmed'] = 'Capacity is reserved for this exam.';
$string['status_earliest'] = 'The earliest reservable start is {$a}.';
$string['status_maxallowed'] = 'At most {$a} participants can be reserved.';
$string['status_quizsaved'] = 'The quiz itself is saved. Change the date or the number and save again.';
$string['status_rejected_capacity'] = 'The platform has no free capacity in this window.';
$string['status_rejected_leadtime'] = 'The registration is too late before the start.';
$string['status_rejected_quota'] = 'The quota of the package is exhausted in this window.';
$string['status_requested'] = 'The registration was sent; the answer of the capacity planner is pending.';
$string['status_unconfirmed_deferred'] = 'Saved, not yet sent: the registration was changed shortly after the last request. It is sent to the capacity planner within a few minutes.';
$string['status_unconfirmed_invalid'] = 'Not confirmed: the capacity planner gave an unexpected answer. The registration is sent again automatically; the administration was notified.';
$string['status_unconfirmed_token'] = 'Not confirmed: the instance could not authenticate with the capacity planner. The registration is sent again automatically; the administration was notified.';
$string['status_unconfirmed_unreachable'] = 'Not confirmed: the capacity planner could not be reached. The registration is sent again automatically; the administration was notified.';
$string['statusname_cancelled'] = 'Withdrawn';
$string['statusname_confirmed'] = 'Reserved';
$string['statusname_rejected'] = 'Not reservable';
$string['statusname_requested'] = 'Requested';
$string['statusname_unconfirmed'] = 'Not confirmed';
$string['task_cleanup'] = 'Delete expired exam registrations and warning levels';
$string['task_refresh_limits'] = 'Calculate the usage of the package limits';
$string['task_sync_reservations'] = 'Send unconfirmed exam registrations again';
