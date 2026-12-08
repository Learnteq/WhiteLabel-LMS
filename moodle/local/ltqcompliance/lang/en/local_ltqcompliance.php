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
 * Language strings of local_ltqcompliance (English).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addrule'] = 'Add rule';
$string['allowunlockedfields'] = 'Allow fields that persons can change';
$string['allowunlockedfields_desc'] = 'Off by default. Rules may then only use fields that persons cannot change themselves: fields of the account that every authentication method locks (Manage authentication, setting "Lock value" of the field) and custom profile fields with "Is this field locked?". Otherwise a person could leave the target group of a mandatory training or move the deadline by changing the own profile. Switch this on only when all such fields come from a synchronisation that overwrites them.';
$string['asof'] = 'Key date';
$string['assignments'] = 'Assignments of mandatory trainings';
$string['assignmentscaption'] = 'Assignments ({$a} in total)';
$string['belowmin'] = '< {$a}';
$string['cachedef_navigation'] = 'Entries of the primary navigation per person';
$string['condition:add'] = 'Add a condition';
$string['condition:cohort'] = 'Condition {no}: cohort';
$string['condition:field'] = 'Condition {no}: field';
$string['condition:group'] = 'Condition {no}: group';
$string['condition:none'] = 'Not used';
$string['condition:operator'] = 'Condition {no}: comparison';
$string['condition:role'] = 'Condition {no}: role in the system';
$string['condition:source'] = 'Condition {no}: source';
$string['condition:value'] = 'Condition {no}: value';
$string['courselocked'] = 'The rule has assignments, so the course cannot be changed. To use another course, disable this rule and add a new one.';
$string['createdat'] = 'Created at';
$string['createdby'] = 'Created by';
$string['currentdeadline'] = 'Current deadline: {$a}';
$string['cycle'] = 'Cycle and recertification';
$string['cyclecolumn'] = 'Cycle';
$string['deadline'] = 'Deadline';
$string['deadlinechanged'] = 'The deadline was changed and the change was recorded.';
$string['deleterule'] = 'Delete {$a}';
$string['deleteruleconfirm'] = 'Delete the rule "{$a}"? The rule has no assignments.';
$string['disabled'] = 'Disabled';
$string['due'] = 'Due';
$string['duedate'] = 'Fixed deadline';
$string['duedateshort'] = 'due {$a}';
$string['duemode'] = 'Deadline counts from';
$string['duemode:afterassign'] = 'Days after the assignment';
$string['duemode:afterhire'] = 'Days after the hire date';
$string['duemode:fixed'] = 'Fixed date';
$string['dueoffsetdays'] = 'Days until the deadline';
$string['editrule'] = 'Edit {$a}';
$string['editrulepage'] = 'Edit rule';
$string['effectivesource'] = 'Effective source of line managers';
$string['effectivesource:none'] = 'None: nobody has a team, and escalations of level 1 go to the substitute role.';
$string['effectivesource:profile'] = 'The custom profile field of this section.';
$string['effectivesource:role'] = 'The role in the user context of this section.';
$string['effectivesource:teamview'] = 'The role of line managers of the team view (local_ltqteamview with the key relations). The settings of this section are not used. The approvals of the team compliance and of the escalation must cover this source.';
$string['enabled'] = 'Enabled';
$string['error:cohort'] = 'Choose a cohort.';
$string['error:condition'] = 'Condition {$a}:';
$string['error:condvalue'] = 'Enter a value.';
$string['error:course'] = 'Choose a course.';
$string['error:courseinuse'] = 'The rule has assignments, which keep their course. Disable the rule and add a new rule for the other course.';
$string['error:days'] = 'Enter a number of days from 0 to {$a}.';
$string['error:field'] = 'Choose a field.';
$string['error:idnumberused'] = 'This ID number is used by another rule.';
$string['error:months'] = 'Enter a number of months from 0 to 120.';
$string['error:noconditions'] = 'Add at least one condition.';
$string['error:notinteam'] = 'This person does not belong to your team. No data were shown and no reminder was sent.';
$string['error:notopen'] = 'The assignment is not open.';
$string['error:operator'] = 'Cohorts and roles can only be compared with "is" or "is not".';
$string['error:pastdeadline'] = 'Choose today or a later day.';
$string['error:reminderdays'] = 'Enter whole numbers of days separated by commas, for example 14,7,1.';
$string['error:role'] = 'Choose a role.';
$string['error:ruleinuse'] = 'The rule has assignments, which are evidence. Disable the rule instead of deleting it.';
$string['error:scopenostate'] = 'The approval of the team view does not include the state of the trainings (completionstate). Reminders are not possible.';
$string['error:unlockedfield'] = 'Persons can change this field themselves. Lock the field (authentication methods or custom profile field) or allow such fields in the settings of the plugin.';
$string['error:value'] = 'Choose a valid value.';
$string['escalation1days'] = 'Escalation level 1: days after the deadline to the line manager (0 for none)';
$string['escalation2days'] = 'Escalation level 2: days after the deadline to the configured role (0 for none)';
$string['escalationfallbackroleid'] = 'Substitute role for escalations';
$string['escalationfallbackroleid_desc'] = 'Persons with this role in the system context receive escalations of level 1 when no line manager is known. These cases appear in the overview with the filter "Escalation without recipient".';
$string['escalationnote'] = 'Escalations are sent only when the feature "Escalation to line managers" is switched on with a documented approval in the control console.';
$string['escalationroleid'] = 'Role for escalation level 2';
$string['escalationroleid_desc'] = 'Persons with this role in the system context, for example the education management, receive escalations of level 2.';
$string['event:assignment_completed'] = 'Mandatory training completed';
$string['event:assignment_created'] = 'Mandatory training assigned';
$string['event:assignment_expired'] = 'Validity of a mandatory training ended';
$string['event:assignment_overdue'] = 'Mandatory training overdue';
$string['event:assignment_withdrawn'] = 'Assignment of a mandatory training withdrawn';
$string['event:escalation_sent'] = 'Overdue mandatory training escalated';
$string['event:reminder_sent'] = 'Reminder about a mandatory training sent';
$string['event:rule_created'] = 'Rule of a mandatory training created';
$string['event:rule_deleted'] = 'Rule of a mandatory training deleted';
$string['event:rule_updated'] = 'Rule of a mandatory training changed';
$string['event:team_access_denied'] = 'Access to team data denied';
$string['event:team_reminder_sent'] = 'Reminder sent from the team view';
$string['evidence'] = 'Earlier evidence';
$string['evidenceline'] = 'Cycle {$a->cycle}: completed on {$a->completed}, valid until {$a->validuntil}';
$string['evidencelinenoexpiry'] = 'Cycle {$a->cycle}: completed on {$a->completed}';
$string['exportcsv'] = 'Export as CSV';
$string['extend'] = 'Change deadline of {$a}';
$string['extendtitle'] = 'Change deadline: {$a->name}, {$a->training}';
$string['feature_compliance'] = 'Mandatory trainings';
$string['feature_compliance_desc'] = 'Rule-based assignment of mandatory trainings with deadlines, cycles, reminders, own view and compliance matrix.';
$string['feature_escalation'] = 'Escalation to line managers';
$string['feature_escalation_desc'] = 'Notifies line managers and the education management about overdue mandatory trainings of named persons. Needs a documented approval, for example by the works council.';
$string['feature_team'] = 'Team compliance status';
$string['feature_team_desc'] = 'Shows line managers the state of the mandatory trainings of their team and lets them send reminders. Needs a documented approval, for example by the works council.';
$string['featuredisabled'] = 'Mandatory trainings are switched off on this site.';
$string['featureoffnotice'] = 'Mandatory trainings are switched off in the control console.';
$string['filterrule'] = 'Rule';
$string['filterstatus'] = 'State';
$string['hirefield'] = 'Profile field with the hire date';
$string['lockedfieldsnote'] = 'Only fields that persons cannot change themselves can be used. Lock the fields in the authentication methods or in the custom profile fields.';
$string['ltqcompliance:manageassignments'] = 'Manage assignments of mandatory trainings';
$string['ltqcompliance:managerules'] = 'Manage rules of mandatory trainings';
$string['ltqcompliance:viewall'] = 'View assignments and compliance matrix of all persons';
$string['ltqcompliance:viewown'] = 'View own mandatory trainings';
$string['ltqcompliance:viewteam'] = 'View the team compliance status';
$string['managerfield'] = 'Profile field with the line manager';
$string['managerfield_desc'] = 'Custom profile field of the employee that holds the line manager. Only locked profile fields ("Is this field locked?") are offered, because employees could otherwise name somebody else as their line manager and route escalations past them. When the field is not locked, nobody has a team.';
$string['managerheading'] = 'Line managers and escalation';
$string['managerheading_desc'] = 'Escalation and team view are switched on separately in the control console and need a documented approval.';
$string['managermatch'] = 'The profile field contains';
$string['managermatch_desc'] = 'Field of the account of the line manager that the profile field refers to. The user name is used only without self registration (registerauth empty). The ID number is used only when every authentication method locks it, the e-mail address only when accounts must not share an e-mail address (allowaccountssameemail off); otherwise a person could take over the team of a line manager by changing the own account, and nobody has a team. A value must belong to exactly one active account.';
$string['managerroleid'] = 'Role of the line manager in the user context';
$string['managerroleid_desc'] = 'Role that line managers have in the user context of their employees.';
$string['managersource'] = 'Source of the line manager';
$string['managersource:none'] = 'None';
$string['managersource:profile'] = 'Profile field of the employee';
$string['managersource:role'] = 'Role in the user context';
$string['managersource_desc'] = 'Where the plugin finds the line manager of a person. The assignment stays in the core and is not copied. When local_ltqteamview is installed, its key "Line managers from profile field and import" (local_ltqteamview:relations) is on and its source is safe, the plugin uses the role assignments of local_ltqteamview instead and ignores these settings.';
$string['matchmode'] = 'Condition groups';
$string['matchmode:all'] = 'All groups must apply';
$string['matchmode:any'] = 'One group is enough';
$string['matchmode_help'] = 'Conditions with the same group number must all apply. Choose whether all groups or at least one group must apply.';
$string['matrix'] = 'Compliance matrix';
$string['matrixcaption'] = 'Valid evidence and overdue persons on {$a}';
$string['matrixhint'] = 'Groups with fewer than {$a} persons are not shown, so that no conclusions about single persons are possible.';
$string['message:escalation:body'] = "Escalation level {\$a->level}: {\$a->count} mandatory training(s) are overdue.

For data protection reasons this message names no persons. Log in to see the details: {\$a->url}";
$string['message:escalation:subject'] = 'Overdue mandatory trainings ({$a->count})';
$string['message:reminder:body'] = "Please complete the mandatory training \"{\$a->course}\" by {\$a->due}.

Course: {\$a->url}
Your mandatory trainings: {\$a->myurl}";
$string['message:reminder:subject'] = 'Reminder: mandatory training "{$a->course}" due on {$a->due}';
$string['message:team:body'] = "Your line manager reminds you of the mandatory training \"{\$a->course}\", due on {\$a->due}.

Course: {\$a->url}
Your mandatory trainings: {\$a->myurl}";
$string['message:team:subject'] = 'Reminder from your line manager: "{$a->course}"';
$string['messageprovider:escalation'] = 'Overdue mandatory trainings in the team (escalation)';
$string['messageprovider:reminder'] = 'Reminders about mandatory trainings';
$string['mingroupsize'] = 'Minimum group size';
$string['mingroupsize_desc'] = 'Aggregated values of groups with fewer persons are suppressed (compliance matrix, quota of the team).';
$string['mytrainings'] = 'My mandatory trainings';
$string['newdeadline'] = 'New deadline';
$string['noassignments'] = 'There are no assignments for this filter.';
$string['nomatrix'] = 'There are no assignments on this key date.';
$string['nomytrainings'] = 'You have no mandatory trainings.';
$string['norecipient'] = 'Only escalations without recipient';
$string['norules'] = 'There are no rules yet.';
$string['notassigned'] = 'Not assigned';
$string['noteam'] = 'You have no team assigned to you. The team view shows no personal data.';
$string['noteamtrainings'] = 'Your team has no mandatory trainings.';
$string['notifications'] = 'Reminders and escalation';
$string['nounit'] = '(no entry)';
$string['operator:contains'] = 'contains';
$string['operator:eq'] = 'is';
$string['operator:in'] = 'is one of (comma separated)';
$string['operator:neq'] = 'is not';
$string['orgunit'] = 'Organisational unit';
$string['orgunitfield'] = 'Field of the organisational unit';
$string['orgunitfield_desc'] = 'Field that groups persons in the compliance matrix, for example the department.';
$string['overduecolumn'] = 'overdue';
$string['overduecount'] = '{$a} overdue';
$string['percentvalid'] = '{$a} % valid';
$string['percentvalidcolumn'] = '% valid';
$string['person'] = 'Person';
$string['pluginname'] = 'Mandatory trainings';
$string['preview'] = 'Preview';
$string['previewcount'] = 'Preview: the rule currently applies to {$a} person(s).';
$string['previewinvalid'] = 'Preview not possible: complete the conditions first.';
$string['priority'] = 'Order';
$string['privacy:metadata:asg'] = 'Assignments of mandatory trainings as evidence.';
$string['privacy:metadata:asg:completionsource'] = 'Source of the completion.';
$string['privacy:metadata:asg:courseid'] = 'Course of the mandatory training.';
$string['privacy:metadata:asg:cycle'] = 'Number of the cycle.';
$string['privacy:metadata:asg:evidencecomponent'] = 'Component of the evidence, for example a certificate.';
$string['privacy:metadata:asg:evidenceitemid'] = 'Identifier of the evidence.';
$string['privacy:metadata:asg:status'] = 'State of the assignment.';
$string['privacy:metadata:asg:timeassigned'] = 'Time of the assignment.';
$string['privacy:metadata:asg:timecompleted'] = 'Time of the completion.';
$string['privacy:metadata:asg:timedue'] = 'Deadline.';
$string['privacy:metadata:asg:timeexpires'] = 'End of the validity.';
$string['privacy:metadata:asg:timewithdrawn'] = 'Time when the assignment was withdrawn.';
$string['privacy:metadata:asg:userid'] = 'Person with the mandatory training.';
$string['privacy:metadata:core_enrol'] = 'Persons with an open mandatory training are enrolled in the course with the manual enrolment of the core.';
$string['privacy:metadata:core_message'] = 'Reminders and escalations are sent with the Messaging API.';
$string['privacy:metadata:hist'] = 'History of the states of an assignment for evaluations on a key date.';
$string['privacy:metadata:hist:cause'] = 'Cause of the change.';
$string['privacy:metadata:hist:note'] = 'Reason of a manual change.';
$string['privacy:metadata:hist:status'] = 'State.';
$string['privacy:metadata:hist:timedue'] = 'Deadline at that time.';
$string['privacy:metadata:hist:timeexpires'] = 'End of the validity at that time.';
$string['privacy:metadata:hist:userid'] = 'Person of the assignment.';
$string['privacy:metadata:hist:usermodified'] = 'Person who made a manual change.';
$string['privacy:metadata:hist:validfrom'] = 'Start of the state.';
$string['privacy:metadata:hist:validto'] = 'End of the state.';
$string['privacy:metadata:notice'] = 'Sent reminders and escalations.';
$string['privacy:metadata:notice:kind'] = 'Kind of notification.';
$string['privacy:metadata:notice:offsetdays'] = 'Configured point in time in days.';
$string['privacy:metadata:notice:recipientid'] = 'Recipient of the notification.';
$string['privacy:metadata:notice:timesent'] = 'Time of sending.';
$string['privacy:metadata:rule'] = 'Rules of mandatory trainings.';
$string['privacy:metadata:rule:timemodified'] = 'Time of the last change.';
$string['privacy:metadata:rule:usermodified'] = 'Person who changed the rule last.';
$string['privacy:recipient:escalationrole'] = 'Role for escalation level 2';
$string['privacy:recipient:fallbackrole'] = 'Substitute role for escalations';
$string['privacy:recipient:manager'] = 'Line manager';
$string['privacy:recipient:none'] = 'No recipient';
$string['reason'] = 'Reason';
$string['recurbase'] = 'Validity counts from';
$string['recurbase:completion'] = 'Completion';
$string['recurbase:duedate'] = 'Deadline';
$string['recurmonths'] = 'Validity in months (0 for no cycle)';
$string['recurmonths_help'] = 'After the validity ends, the training is due again and a new deadline is computed. Earlier completions and certificates stay as evidence.';
$string['recurwindowdays'] = 'Renewal possible days before the expiry';
$string['recurwindowdays_help'] = 'The next cycle starts this many days before the end of the validity. A renewal completed before the end extends the validity from the regular end, not from the completion.';
$string['remindall'] = 'Remind overdue and soon due persons';
$string['reminderdays'] = 'Reminders days before the deadline';
$string['reminderdays_help'] = 'Comma separated days, for example 14,7,1. Learners receive a notification at each point in time; completed trainings send no reminder.';
$string['remindersent'] = '{$a} reminder(s) sent.';
$string['remindperson'] = 'Remind {$a}';
$string['resetonrecert'] = 'Reset the course progress for a renewal';
$string['resetonrecert_desc'] = 'When a new cycle starts, the completion of the person in the course is reset, so that the course can be completed again. Certificates and the history of the earlier cycle stay.';
$string['retention'] = 'Retention of ended evidence';
$string['retention_desc'] = 'Expired and withdrawn assignments are deleted with history and notifications after this period from their end. Completions without validity end when the rule no longer applies to the person (for example after leaving the target group or the suspension of the account).';
$string['ruledeleted'] = 'The rule was deleted.';
$string['ruleenabled'] = 'Assign automatically';
$string['ruleenabled_help'] = 'Enabled rules assign the training to all matching persons at the next recalculation and withdraw it from persons who no longer match. Check the preview before enabling.';
$string['rulegeneral'] = 'Training';
$string['ruleidnumber'] = 'ID number';
$string['ruleidnumber_help'] = 'Identifier of the rule for presets and exports. Generated when empty.';
$string['rulename'] = 'Name of the training';
$string['rules'] = 'Rules of mandatory trainings';
$string['rulesaved'] = 'The rule "{$a}" was saved.';
$string['scopewarning'] = 'The active approval of the team compliance has no field completionstate in its scope. Line managers see only the names of their team and cannot send reminders. Record the approval again with the fields completionstate and duedate.';
$string['settings'] = 'Settings';
$string['show'] = 'Show';
$string['source:cohort'] = 'Cohort';
$string['source:profile'] = 'Profile field';
$string['source:role'] = 'Role in the system';
$string['state'] = 'State';
$string['status'] = 'State';
$string['status:assigned'] = 'Open';
$string['status:completed'] = 'Completed';
$string['status:dueagain'] = 'Due again';
$string['status:expired'] = 'Expired';
$string['status:inprogress'] = 'In progress';
$string['status:overdue'] = 'Overdue';
$string['status:withdrawn'] = 'No longer required';
$string['synctimelimit'] = 'Time limit of the recalculation';
$string['synctimelimit_desc'] = 'After this time the scheduled recalculation starts no further rule; the next run continues.';
$string['targetgroup'] = 'Target group';
$string['task:deadlines'] = 'Process deadlines, cycles, reminders and escalations of mandatory trainings';
$string['task:deadlines:result'] = 'Overdue: {$a->overdue}, completed: {$a->completed}, renewals: {$a->renewed}, expired: {$a->expired}, reminders: {$a->reminders}, escalations: {$a->escalations}';
$string['task:purge'] = 'Delete ended evidence of mandatory trainings after the retention period';
$string['task:purge:result'] = 'Deleted assignments: {$a}';
$string['task:sync'] = 'Recalculate the assignments of mandatory trainings';
$string['task:sync:result'] = 'Rules: {$a->rules}, assigned: {$a->created}, assigned again: {$a->reactivated}, withdrawn: {$a->withdrawn}, enrolled: {$a->enrolled}, skipped because of a parallel run: {$a->skipped}';
$string['teamcaption'] = 'Mandatory trainings of your team ({$a} persons)';
$string['teamdisabled'] = 'The team compliance status is not switched on.';
$string['teamintro'] = 'The view shows only state and deadline of the mandatory trainings, no grades, attempts or access times.';
$string['teamintronodue'] = 'The view shows only the state of the mandatory trainings, no deadlines, grades, attempts or access times.';
$string['teamintronostate'] = 'The view shows only the names of the members of your team, no state, deadlines, grades, attempts or access times.';
$string['teammembers'] = 'Members of your team ({$a} persons)';
$string['teamnostate'] = 'The approval of the team view does not include the state of the trainings. The page lists the members of your team only.';
$string['teamquota'] = 'Quota of the team: {$a} % completed';
$string['teamquotasuppressed'] = 'The quota of the team is shown from {$a} persons on.';
$string['teamreminddays'] = 'Soon due within days';
$string['teamreminddays_desc'] = 'The reminder of the team view reaches overdue persons and persons whose deadline ends within this number of days.';
$string['teamview'] = 'Team compliance';
$string['teamviewplugin'] = 'Open the team view';
$string['training'] = 'Training';
$string['validuntil'] = 'Valid until';
$string['withdrawnprofile'] = 'After a change of the profile';
