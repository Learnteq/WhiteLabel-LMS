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
 * Language strings of local_ltqcontent, language en.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['datasource_metadata'] = 'Content metadata';
$string['displayheading_course'] = 'About this course';
$string['displayheading_module'] = 'About this activity';
$string['duration'] = 'Learning time in minutes';
$string['duration_help'] = 'Typical time a learner needs, in whole minutes.';
$string['durationvalue'] = '{$a} minutes';
$string['durationvalue_one'] = '{$a} minute';
$string['entity_metadata'] = 'Content metadata';
$string['error_component'] = '"{$a}" is not a valid component name, for example local_example.';
$string['error_deletedefault'] = 'The default profile cannot be deleted. Mark another profile as default first.';
$string['error_duration'] = 'Enter a whole number of minutes from 1 to {$a}.';
$string['error_fields'] = 'Unknown fields: {$a}';
$string['error_keepdefault'] = 'The default profile keeps its mark. To change the default, mark another profile as the default profile.';
$string['error_lang'] = 'Choose a language from the list.';
$string['error_level'] = 'Choose a level from the list.';
$string['error_license'] = 'Choose a licence from the list.';
$string['error_method'] = 'The method may have at most {$a} characters.';
$string['error_name'] = 'Enter a name with at most 255 characters.';
$string['error_objective'] = 'The learning objectives may have at most {$a} characters.';
$string['error_profilenotfound'] = 'The field profile does not exist.';
$string['error_provenance'] = 'Choose an origin from the list.';
$string['error_reviewerrole'] = 'Choose a role from the list.';
$string['error_reviewerrole_required'] = 'This origin needs the role that reviewed the content.';
$string['error_shortname'] = 'Use 2 to 100 lower case letters, digits and underscores, starting with a letter.';
$string['error_shortname_taken'] = 'Another profile already uses this short name.';
$string['error_timereviewed_future'] = 'The review date cannot be in the future.';
$string['error_timereviewed_required'] = 'This origin needs the date of the review.';
$string['eventcontentretrieved'] = 'Content retrieved through the content interface';
$string['eventfieldprofiledeleted'] = 'Field profile deleted';
$string['eventfieldprofileupdated'] = 'Field profile saved';
$string['eventmetadataupdated'] = 'Content metadata changed';
$string['example_activity'] = 'Hand hygiene in daily work';
$string['example_course'] = 'Hygiene basics';
$string['example_method'] = 'Text generation, checked by the course team';
$string['example_objective'] = 'Name the five moments of hand hygiene';
$string['example_section'] = 'Getting started';
$string['example_sectionsummary'] = 'Overview of the course';
$string['example_summary'] = 'Basics of hygiene for new staff';
$string['example_text'] = 'Clean your hands before and after every contact.';
$string['feature_contentapi'] = 'Content interface';
$string['feature_contentapi_desc'] = 'Web services and PHP interface that read course structure, content text and metadata with field profiles.';
$string['feature_metadata'] = 'Content metadata';
$string['feature_metadata_desc'] = 'Learning objectives, level, learning time, language, licence and origin of courses and activities, with display on their pages.';
$string['field_competencies'] = 'Competency identifiers';
$string['field_duration'] = 'Learning time';
$string['field_lang'] = 'Language';
$string['field_level'] = 'Level';
$string['field_license'] = 'Licence';
$string['field_objective'] = 'Learning objectives';
$string['field_provenance'] = 'Origin of the content';
$string['field_provenancemethod'] = 'Method of creation';
$string['field_reviewerrole'] = 'Reviewing role';
$string['field_summary'] = 'Summary';
$string['field_text'] = 'Content text';
$string['field_timemodified'] = 'Last change of the metadata';
$string['field_timereviewed'] = 'Review date';
$string['field_title'] = 'Title';
$string['field_type'] = 'Activity type';
$string['field_url'] = 'Address';
$string['field_visible'] = 'Visibility';
$string['formheader'] = 'Content metadata';
$string['formintro'] = 'Structured information that makes the content easier to find, reuse and read by machines. All fields are optional.';
$string['itemtype_course'] = 'Course';
$string['itemtype_module'] = 'Activity';
$string['lang'] = 'Language of the content';
$string['level'] = 'Level';
$string['level_advanced'] = 'Advanced';
$string['level_intermediate'] = 'Intermediate';
$string['level_introductory'] = 'Introductory';
$string['license'] = 'Licence';
$string['ltqcontent:editmetadata'] = 'Edit the metadata and origin of courses and activities';
$string['ltqcontent:managefieldprofiles'] = 'Manage the field profiles of the content interface';
$string['ltqcontent:read'] = 'Read course structure, content text and metadata through the content interface';
$string['notset'] = 'Not set';
$string['objective'] = 'Learning objectives';
$string['objective_help'] = 'What learners can do afterwards. Write one objective per line.';
$string['pluginname'] = 'Content and metadata';
$string['preview_desc'] = 'Example response of the course structure with exactly the fields of this profile. Identifiers of the structure are always included.';
$string['preview_heading'] = 'Preview of a response';
$string['preview_label'] = 'Example response as JSON';
$string['privacy:metadata:meta'] = 'Metadata and origin of courses and activities. They belong to the content; only the last change records a person.';
$string['privacy:metadata:meta:contextid'] = 'Course or activity of the metadata';
$string['privacy:metadata:meta:provenance'] = 'Origin of the content';
$string['privacy:metadata:meta:timemodified'] = 'Time of the last change';
$string['privacy:metadata:meta:usermodified'] = 'Person who changed the metadata last';
$string['privacy:metadata:profile'] = 'Field profiles of the content interface';
$string['privacy:metadata:profile:shortname'] = 'Short name of the profile';
$string['privacy:metadata:profile:timemodified'] = 'Time of the last change';
$string['privacy:metadata:profile:usermodified'] = 'Person who changed the profile last';
$string['privacy:metadata:profmap'] = 'Assignment of field profiles to service users';
$string['privacy:metadata:profmap:profileid'] = 'Assigned profile';
$string['privacy:metadata:profmap:subjectid'] = 'Service user with the profile';
$string['privacy:metadata:profmap:timecreated'] = 'Time of the assignment';
$string['privacy:path:fieldprofiles'] = 'Field profiles';
$string['privacy:path:metadata'] = 'Content metadata';
$string['profile_add'] = 'Add field profile';
$string['profile_assignmentcount'] = '{$a->services} services, {$a->users} service users, {$a->components} components';
$string['profile_assignments'] = 'Assignments';
$string['profile_assignments_desc'] = 'A call uses the profile of its service user, else of its service, else of the calling component, else the default profile. Every service user, service and component has at most one profile.';
$string['profile_components'] = 'Calling components';
$string['profile_components_help'] = 'Component names of plugins that call the PHP interface, separated by commas, for example local_example.';
$string['profile_contentonly'] = 'Content only';
$string['profile_defaultbadge'] = '(default)';
$string['profile_delete'] = 'Delete field profile';
$string['profile_deleteconfirm'] = 'Delete the field profile "{$a}"? Its assignments are removed; the callers then receive the default profile.';
$string['profile_deleted'] = 'Field profile "{$a}" deleted.';
$string['profile_edit'] = 'Edit field profile {$a}';
$string['profile_fields'] = 'Allowed fields';
$string['profile_fields_desc'] = 'Only the selected fields are part of a response. Names, e-mail addresses, user ids and grades of persons are never part of a response.';
$string['profile_hiddenlabel'] = 'field profile {$a}';
$string['profile_isdefault'] = 'Default profile';
$string['profile_isdefault_help'] = 'Applies to calls in a session of this site without an assigned profile. Web service calls and calling components without an assigned profile receive only the identifiers of the structure. Exactly one profile is the default; to change it, mark another profile as the default profile.';
$string['profile_name'] = 'Name';
$string['profile_nofields'] = 'Identifiers only';
$string['profile_saved'] = 'Field profile "{$a}" saved. The preview shows an example response.';
$string['profile_services'] = 'External services';
$string['profile_services_help'] = 'Select several entries with the Ctrl or Shift key. Without a selection the profile applies to no service.';
$string['profile_shortname'] = 'Short name';
$string['profile_shortname_help'] = 'Stable identifier of the profile, for example contentonly.';
$string['profile_structureonly'] = 'Structure only';
$string['profile_users'] = 'Service users';
$string['profile_users_help'] = 'Persons with a token of a service with functions of the content interface or with a list of allowed users, and persons assigned already. Users of the mobile app are not listed. Select several entries with the Ctrl or Shift key.';
$string['profilespage'] = 'Field profiles';
$string['profilespage_desc'] = 'Field profiles decide which fields the content interface returns to a service, a service user or a calling component.';
$string['provenance'] = 'Origin of the content';
$string['provenance_help'] = 'How the content came about. For machine-created content state the method, the reviewing role and the review date. Learners see the origin only for imported and machine-created content.';
$string['provenance_imported'] = 'Imported';
$string['provenance_machine'] = 'Machine-created';
$string['provenance_machine_edited'] = 'Machine-created and edited by people';
$string['provenance_manual'] = 'Created by people';
$string['provenance_srlabel'] = 'Origin of the content:';
$string['provenance_template'] = 'From a template';
$string['provenance_unknown'] = 'Other origin ({$a})';
$string['provenance_withmethod'] = '{$a->title} ({$a->method})';
$string['provenance_withreview'] = '{$a->text}, reviewed by {$a->role} on {$a->date}';
$string['provenancemethod'] = 'Method of creation';
$string['provenancemethod_help'] = 'Free text without personal data, for example the name of the method used.';
$string['rb_itemname'] = 'Activity name';
$string['rb_itemtype'] = 'Kind of item';
$string['rb_modulename'] = 'Activity type';
$string['rb_timemodified'] = 'Last change of the metadata';
$string['reviewerrole'] = 'Reviewed by (role)';
$string['reviewerrole_help'] = 'The role that reviewed the content. A role is stored, never a person.';
$string['settings_display'] = 'Show metadata on pages';
$string['settings_display_desc'] = 'Show stored metadata and the origin at the end of course and activity pages.';
$string['settings_maxtextlength'] = 'Highest length of a content text';
$string['settings_maxtextlength_desc'] = 'Characters per text in responses of the content interface, from 1000 to 100000; longer texts are shortened and marked. One response contains at most 2000000 characters of text; further texts are left out and marked.';
$string['settings_page'] = 'Settings';
$string['timereviewed'] = 'Review date';
