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
 * Language strings of local_ltqteamview (English).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cachedef_hasteam'] = 'Whether a person has team members (primary navigation)';
$string['compliancelink'] = 'Remind the team of mandatory trainings (team compliance)';
$string['datatype:completionstate'] = 'Completion state per duty training (open, in progress, completed, overdue)';
$string['datatype:compliancemembership'] = 'Your name in the list of the team, without state or deadline of your mandatory trainings';
$string['datatype:compliancestate'] = 'State and deadline of your mandatory trainings';
$string['datatype:compliancestateonly'] = 'State of your mandatory trainings, without deadline';
$string['datatype:duedate'] = 'Deadline per duty training';
$string['datatype:escalation'] = 'Number of your overdue mandatory trainings, without course names';
$string['datatype:membership'] = 'Your name in the list of the team';
$string['deadline'] = 'Deadline';
$string['dutyenrolmethods'] = 'Enrolment methods of duty trainings';
$string['dutyenrolmethods_desc'] = 'Courses with completion tracking in which a person is enrolled through one of these methods count as duty trainings assigned by the education management. Self enrolment, guest access and enrolment on payment never count. Mandatory trainings of local_ltqcompliance always count.';
$string['error:ambiguousmanager'] = 'The ID number or the matching value of the line manager belongs to more than one account';
$string['error:ambiguousperson'] = 'The ID number of the person belongs to more than one account';
$string['error:columncount'] = 'The row has more columns than the header row';
$string['error:duplicaterow'] = 'The person appears in an earlier row';
$string['error:emptyperson'] = 'The ID number of the person is empty';
$string['error:fieldunlocked'] = 'The profile field of the line manager is not locked. Persons could change it themselves; no line manager is derived.';
$string['error:file'] = 'The file could not be read: {$a}';
$string['error:idnumberunlocked'] = 'The ID number is not locked in every authentication method. Persons could change it themselves; the import is not possible.';
$string['error:managernovalue'] = 'The account of the line manager has no value in the column used to find line managers (setting "Value in the profile field")';
$string['error:managersuspended'] = 'The account of the line manager is suspended';
$string['error:matchunsafe'] = 'Persons can change the column used to find the line manager (user name with self registration switched on, ID number not locked or the same e-mail address allowed for several accounts); no line manager is derived.';
$string['error:missingcolumns'] = 'The file needs the columns personalnummer and personalnummer_fuehrungskraft (or idnumber and manageridnumber).';
$string['error:nofield'] = 'No profile field of the line manager is selected in the settings.';
$string['error:norole'] = 'No role of line managers is selected in the settings.';
$string['error:selfassignment'] = 'Person and line manager are the same account';
$string['error:toolarge'] = 'The file is larger than 5 MB.';
$string['error:unknownmanager'] = 'No account with the ID number of the line manager';
$string['error:unknownperson'] = 'No account with the ID number of the person';
$string['event:member_access_denied'] = 'Access to a person outside the team denied';
$string['event:relations_imported'] = 'Line managers imported';
$string['event:team_status_viewed'] = 'Team status viewed';
$string['feature_relations'] = 'Line managers from profile field and import';
$string['feature_relations_desc'] = 'Derives the role of the line manager in the user context of each employee from the locked profile field (single sign-on, directory or administration) and from the CSV import, hourly and after every change. Shows nobody any data; the team view and the escalation have their own keys. The removal at suspension always runs. Switching the key off removes all derived assignments; manual assignments stay.';
$string['feature_teamview'] = 'Team view for line managers';
$string['feature_teamview_desc'] = 'Line managers see completion state and deadline of the duty trainings of their direct employees, only the fields of the approval. Personal evaluation for third parties: needs a documented approval (works agreement, section 87 (1) no. 6 BetrVG).';
$string['feature_transparency'] = 'Who sees my learning data';
$string['feature_transparency_desc'] = 'Page in the user menu and the profile that tells each person which line managers and roles see which of their learning data, and a notice when this changes.';
$string['featuredisabled'] = 'This function is switched off.';
$string['filter:all'] = 'All states';
$string['filter:apply'] = 'Show';
$string['filter:status'] = 'Show state';
$string['import'] = 'Import line managers';
$string['import:actions'] = 'Check or import';
$string['import:apply'] = 'Import';
$string['import:delimiter'] = 'Delimiter';
$string['import:encoding'] = 'Encoding';
$string['import:file'] = 'CSV file';
$string['import:file_help'] = 'A CSV file with a header row and the columns personalnummer (ID number of the person) and personalnummer_fuehrungskraft (ID number of the line manager); idnumber and manageridnumber are accepted as well. An empty second column removes the line manager. At most 5 MB.';
$string['import:preview'] = 'Check without import';
$string['importintro'] = 'The import writes the line manager into the locked profile field of each person and derives the role assignment at once. Check the file first: the check writes nothing.';
$string['ltqteamview:managerelations'] = 'Import and check line managers';
$string['ltqteamview:view'] = 'Use the team view';
$string['ltqteamview:viewmember'] = 'See the duty trainings of a team member';
$string['ltqteamview:viewvisibility'] = 'See who sees the own learning data';
$string['managerfield'] = 'Profile field of the line manager';
$string['managerfield_desc'] = 'Locked custom profile field that holds the user name, the ID number or the e-mail address of the line manager. Only locked fields are offered; single sign-on, directory or administration fill it.';
$string['managermatch'] = 'Value in the profile field';
$string['managermatch_desc'] = 'Column of the account of the line manager that the profile field holds. The ID number is used only if every authentication method locks it, the e-mail address only if several accounts may not share one.';
$string['managerroleid'] = 'Role of line managers';
$string['managerroleid_desc'] = 'Role in the user context of the employee that makes a person the line manager. The installation creates the role with the short name ltqlinemanager, named in the language of the installation ("Line manager" or "Führungskraft"); it can be renamed under Define roles. Set local_ltqcompliance to the source "role" with the same role, so that both use one source.';
$string['message:visibilitychanged:body'] = 'What your line manager sees of your learning data has changed. You find the current state on the page "Who sees my learning data": {$a}';
$string['message:visibilitychanged:subject'] = 'Change: who sees your learning data';
$string['messageprovider:visibilitychanged'] = 'Change of what line managers see of my learning data';
$string['myteam'] = 'My team';
$string['nocourses'] = 'No duty trainings';
$string['nodue'] = 'No deadline';
$string['nofields'] = 'The approval makes no learning data visible. The team view lists only the persons of your team.';
$string['nomanager'] = 'No line manager sees your learning data';
$string['nomatch'] = 'No training has this state.';
$string['noteam'] = 'You have no team. The team view shows only persons whose line manager you are.';
$string['notinteam'] = 'This person is not a member of your team. No data are shown.';
$string['origin'] = 'Assigned by';
$string['origin:compliance'] = 'Mandatory training';
$string['origin:enrolment'] = 'Education management';
$string['person'] = 'Person';
$string['pluginname'] = 'Team view';
$string['privacy:metadata:core_message'] = 'Notices about changes of what line managers see are sent through the messaging system.';
$string['privacy:metadata:core_role'] = 'The line manager is a role assignment of the core in the user context of the employee (component local_ltqteamview for derived assignments).';
$string['privacy:metadata:core_user'] = 'The profile field names the user name, the ID number or the e-mail address of the account of the line manager.';
$string['privacy:metadata:profilefield'] = 'The line manager is read from and written to a custom profile field; its values are exported and deleted by the profile field plugins.';
$string['relationsdisabled'] = 'The derivation and the import of line managers are switched off (feature key local_ltqteamview:relations).';
$string['relationsheading'] = 'Line managers';
$string['relationsheading_desc'] = 'Who is whose line manager is a role assignment in the user context of the employee. The plugin derives it from the locked profile field; manual assignments by administrators stay valid next to it.';
$string['report:applied'] = 'Result of the import';
$string['report:caption'] = 'Faulty rows: {$a}';
$string['report:changed'] = 'Line manager changed: {$a}';
$string['report:created'] = 'Line manager added: {$a}';
$string['report:download'] = 'Download faulty rows as CSV';
$string['report:errors'] = 'Faulty rows: {$a}';
$string['report:line'] = 'Row';
$string['report:manager'] = 'ID number of the line manager';
$string['report:person'] = 'ID number of the person';
$string['report:preview'] = 'Result of the check (nothing written)';
$string['report:reason'] = 'Reason';
$string['report:removed'] = 'Line manager removed: {$a}';
$string['report:rows'] = 'Rows: {$a}';
$string['report:unchanged'] = 'Unchanged: {$a}';
$string['report:valid'] = 'Valid rows: {$a}';
$string['revokemanual'] = 'Remove manual assignments at suspension';
$string['revokemanual_desc'] = 'When the account of a line manager is suspended, its derived assignments are always removed. With this setting its manual assignments of the role in user contexts are removed as well. After a reactivation derived assignments come back with the next run, manual ones do not.';
$string['role:description'] = 'Line manager of the person in whose user context the role is assigned. Opens only the team view (local/ltqteamview:viewmember).';
$string['role:name'] = 'Line manager';
$string['showwholeteam'] = 'Show the whole team';
$string['state'] = 'State';
$string['status:assigned'] = 'Open';
$string['status:completed'] = 'Completed';
$string['status:inprogress'] = 'In progress';
$string['status:overdue'] = 'Overdue';
$string['statuscaption'] = 'Checks of the assignment of line managers';
$string['statuscheck'] = 'Check';
$string['statuscompliance'] = 'local_ltqcompliance uses the same role';
$string['statuscompliancewarning'] = 'No: set the source of line managers of local_ltqcompliance to "role" with the role of this plugin, otherwise two sources apply.';
$string['statusderived'] = 'Derived assignments';
$string['statusintro'] = 'State of the one source of line managers. Changes take effect after every login and change of an account and at the latest with the hourly synchronisation.';
$string['statusmanual'] = 'Manual assignments';
$string['statuspage'] = 'Line managers: status';
$string['statusrelations'] = 'Derivation switched on';
$string['statusretired'] = 'Values of deleted line managers, not bound to new accounts until an import names the line manager';
$string['statussource'] = 'Profile field usable';
$string['statusunresolved'] = 'Persons with a value that names no single active account';
$string['statusvalue'] = 'Result';
$string['summary'] = 'Team at a glance';
$string['summarysuppressed'] = 'The counts per state are shown from {$a} persons on.';
$string['task:derive'] = 'Derive the line manager of a person';
$string['task:notify'] = 'Notify persons about changes of the team view';
$string['task:sync'] = 'Synchronise line managers';
$string['teamcaption'] = 'Duty trainings of your team ({$a} persons)';
$string['teamdisabled'] = 'The team view is not switched on. It needs a documented approval in the control console.';
$string['teamheading'] = 'Team view';
$string['teamheading_desc'] = 'The team view shows only completion state and deadline of duty trainings, no grades, attempts or access times. Which of the two fields appear is set by the approval in the control console.';
$string['teamintro'] = 'Duty trainings of the persons whose line manager you are: mandatory trainings and courses assigned by the education management. Courses chosen by the persons themselves are not shown, nor are grades, attempts or access times.';
$string['training'] = 'Training';
$string['transparencydisabled'] = 'This page is switched off.';
$string['view:complianceteam'] = 'Team compliance (mandatory trainings)';
$string['view:escalation'] = 'Escalation of overdue mandatory trainings';
$string['view:teamview'] = 'Team view';
$string['visibility:admins'] = 'Administration';
$string['visibility:adminsintro'] = 'Site administrators can open all data of the platform, including yours. Number of persons: {$a}';
$string['visibility:approval'] = 'Legal basis of the team view: {$a->legalbasis}, approved on {$a->date}.';
$string['visibility:data'] = 'What they see';
$string['visibility:managers'] = 'Your line managers';
$string['visibility:notseen'] = 'Line managers do not see grades, single attempts, access times or courses you chose yourself.';
$string['visibility:role'] = '{$a->name}: {$a->count} persons';
$string['visibility:roles'] = 'Education management';
$string['visibility:rolesintro'] = 'Persons with these roles see the state of all mandatory trainings, including yours:';
$string['visibility:uncertain'] = 'Whether a line manager sees your mandatory trainings cannot be determined here. Please ask the education management.';
$string['visibilityintro'] = 'This page shows who sees which of your learning data. It is always up to date.';
$string['whoseesmydata'] = 'Who sees my learning data';
