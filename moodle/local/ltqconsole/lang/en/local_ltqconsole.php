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
 * Language strings for local_ltqconsole (en).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['approvalmissing'] = 'A documented approval is required before this feature can be switched on.';
$string['approvalnew'] = 'New approval';
$string['approvalnotrequired'] = 'The feature {$a} does not require an approval.';
$string['approvalrecord'] = 'Record approval';
$string['approvalrecordedmsg'] = 'The approval was recorded.';
$string['approvalrequired'] = 'The feature {$a} evaluates personal data and can only be switched on after a documented approval.';
$string['approvalrevoke'] = 'Revoke approval for {$a}';
$string['approvalrevoked'] = 'The approval has already been revoked.';
$string['approvalrevokedat'] = 'Revoked on {$a}';
$string['approvalrevokedmsg'] = 'The approval was revoked. The feature is off until a new approval is recorded.';
$string['approvals'] = 'Approvals';
$string['approvalsintro'] = 'Features that show personal learning data to managers or third parties stay off until a documented approval with legal basis, date and responsible body exists. Revoked approvals are kept as evidence.';
$string['approvalvalid'] = 'Valid';
$string['approvedat'] = 'Date of approval';
$string['area_accounts'] = 'Login and accounts';
$string['area_brand'] = 'Brand and appearance';
$string['area_communication'] = 'Communication';
$string['area_courses'] = 'Courses and learning';
$string['area_language'] = 'Language and region';
$string['area_privacy'] = 'Privacy and security';
$string['areadesc_accounts'] = 'How people log in, how strong passwords must be and how long a session lasts.';
$string['areadesc_brand'] = 'Logo, colours and the page people see first.';
$string['areadesc_communication'] = 'Which messages the site sends and who is named as sender and contact.';
$string['areadesc_courses'] = 'What a new course looks like and how much it may hold.';
$string['areadesc_language'] = 'In which language and for which region the site speaks.';
$string['areadesc_privacy'] = 'Who is the contact for privacy, how long logs are kept and what is visible without login.';
$string['areagroup_access'] = 'Access without login';
$string['areagroup_accountcreation'] = 'Creating accounts';
$string['areagroup_colourmodes'] = 'Colour modes';
$string['areagroup_dataprivacy'] = 'Privacy';
$string['areagroup_languages'] = 'Languages';
$string['areagroup_logos'] = 'Logo and colours';
$string['areagroup_mfa'] = 'Multi-factor authentication';
$string['areagroup_newcourses'] = 'New courses';
$string['areagroup_notifications'] = 'Notifications and contact';
$string['areagroup_passwordrules'] = 'Password rules';
$string['areagroup_region'] = 'Region';
$string['areagroup_sessions'] = 'Sessions';
$string['areagroup_startpage'] = 'Start page';
$string['areas'] = 'Settings by task';
$string['areaschanged'] = 'Changed';
$string['areaschangedcount'] = '{$a} changed';
$string['areasclassic'] = 'Classic administration';
$string['areasdefault'] = 'Default: {$a}';
$string['areasedit'] = 'Change: {$a}';
$string['areasempty'] = 'empty';
$string['areasetting_mfaenabled'] = 'Switches multi-factor authentication on for the whole site. Which factors count is set on the same page.';
$string['areashiddenchanged'] = '{$a} changed settings are hidden at this level of detail.';
$string['areashiddenchangedone'] = '1 changed setting is hidden at this level of detail.';
$string['areasintro'] = 'The settings most sites need, ordered by task. The first level shows the essential; rare options appear at the levels Advanced and Expert. A setting is changed on its page of the classic administration, which you reach with one click.';
$string['areasnav'] = 'Task areas';
$string['areasnodefault'] = 'none';
$string['areasnone'] = 'This area has no settings you may change.';
$string['areasnothing'] = 'nothing selected';
$string['backtoinstance'] = 'Back to instance level';
$string['cachedef_flags'] = 'Feature flag exceptions and approvals per key';
$string['cachedef_resolved'] = 'Resolved feature states of the current request';
$string['cachedef_settingsindex'] = 'Index of the settings search per person';
$string['columncontext'] = 'Context';
$string['columndependencies'] = 'Requires';
$string['columneffective'] = 'Effective state';
$string['columnfeature'] = 'Feature';
$string['columnlevel'] = 'Setting on this level';
$string['columnstate'] = 'State';
$string['confirmoff'] = 'Turn off {$a}? No data is deleted. The feature is only hidden and can be turned on again at any time.';
$string['confirmoffcount'] = 'Turn off {$a->title}? {$a->count} stored records stay unchanged. No data is deleted. The feature is only hidden and can be turned on again at any time.';
$string['confirmofftitle'] = 'Turn off {$a}';
$string['console'] = 'Control console';
$string['contextdeleted'] = 'Deleted context';
$string['dependencymissing'] = 'Not effective because a required feature is off: {$a}';
$string['deviations'] = 'Deviations from the instance level';
$string['documentref'] = 'Document reference';
$string['effectiveoff'] = 'Inactive';
$string['effectiveon'] = 'Active';
$string['eventapprovalrecorded'] = 'Approval recorded';
$string['eventapprovalrevoked'] = 'Approval revoked';
$string['eventfeaturestateupdated'] = 'Feature state updated';
$string['featuredisabled'] = 'This feature is switched off.';
$string['featureflags'] = 'Feature flags';
$string['featureflagslevel'] = 'Feature flags: {$a}';
$string['featuretablecaption'] = 'Features and their state on level {$a}';
$string['legalbasis'] = 'Legal basis';
$string['legalbasis_help'] = 'For example a works agreement, a consent or a statutory provision. Enter the type of the legal basis, not personal data.';
$string['levelcategory'] = 'Category';
$string['levelcourse'] = 'Course';
$string['levelinfo'] = 'Level: {$a->level}, {$a->name}.';
$string['levelnotallowed'] = 'The feature {$a} cannot be switched on this level.';
$string['levelnotswitchable'] = 'Not switchable on this level.';
$string['levelother'] = 'Other';
$string['levelsystem'] = 'Instance';
$string['ltqconsole:approve'] = 'Record and revoke approvals for personal evaluations';
$string['ltqconsole:manageflags'] = 'Switch feature flags';
$string['ltqconsole:view'] = 'View the control console';
$string['noapprovalfeatures'] = 'No installed feature requires an approval.';
$string['noapprovals'] = 'No approvals have been recorded.';
$string['nodependencies'] = 'None';
$string['nodeviations'] = 'No category or course deviates from the instance level.';
$string['nofeatures'] = 'No features are declared.';
$string['notinpackage'] = 'Not included in the package.';
$string['packagerestricted'] = 'The feature {$a} is not included in the booked package.';
$string['pluginname'] = 'Control console';
$string['privacy:metadata:approval'] = 'Documented approvals for features with personal evaluations. They are evidence and stay after the uninstallation of the plugin that declared the feature; three years after the revocation the reference to the person is removed.';
$string['privacy:metadata:approval:approvedat'] = 'Date of the approval.';
$string['privacy:metadata:approval:contextid'] = 'Context the approval applies to.';
$string['privacy:metadata:approval:documentref'] = 'Reference to the approval document.';
$string['privacy:metadata:approval:feature'] = 'Feature key the approval applies to.';
$string['privacy:metadata:approval:legalbasis'] = 'Legal basis of the approval.';
$string['privacy:metadata:approval:responsible'] = 'Function of the responsible body. It is kept as evidence.';
$string['privacy:metadata:approval:revokedat'] = 'Date of the revocation or of the uninstallation of the plugin.';
$string['privacy:metadata:approval:scope'] = 'Fields the approval makes visible.';
$string['privacy:metadata:approval:timemodified'] = 'Time of the last change.';
$string['privacy:metadata:approval:usermodified'] = 'User who recorded or revoked the approval, or who uninstalled the plugin of the feature.';
$string['privacy:metadata:flag'] = 'Feature states that differ from the inherited value.';
$string['privacy:metadata:flag:contextid'] = 'Context of the state.';
$string['privacy:metadata:flag:feature'] = 'Feature key.';
$string['privacy:metadata:flag:reason'] = 'Optional reason for the change.';
$string['privacy:metadata:flag:state'] = 'Stored state.';
$string['privacy:metadata:flag:timemodified'] = 'Time of the last change.';
$string['privacy:metadata:flag:usermodified'] = 'User who switched the feature.';
$string['privacy:metadata:preference:settingstier'] = 'Level of detail chosen for the settings by task.';
$string['privacy:path'] = 'Control console';
$string['privacy:preference:settingstier'] = 'Level of detail of the settings by task: {$a}';
$string['resetstate'] = 'Use inherited value';
$string['responsible'] = 'Responsible body';
$string['responsible_help'] = 'Function of the responsible body, for example data protection officer or works council. Do not enter the name of a person.';
$string['scope'] = 'Visible fields';
$string['scope_help'] = 'Comma separated identifiers of the fields the approved function may show, for example completionstate, duedate. All other fields stay hidden.';
$string['scopeinvalid'] = 'Use only letters, digits, hyphens and underscores in the field identifiers and separate them with commas.';
$string['search'] = 'Search settings';
$string['searchhint'] = 'Type at least two characters, for example "password rules" or "time zone".';
$string['searchhits'] = 'Hits: {$a}';
$string['searchintro'] = 'Finds settings and pages of the site administration and feature flags, also by everyday terms. You only see what you are allowed to open.';
$string['searchlabel'] = 'What do you want to set?';
$string['searchmoduleoff'] = 'Module off';
$string['searchnohits'] = 'No hits for "{$a}". Try another word, or the name of the area the setting belongs to.';
$string['searchresults'] = 'Hits of the settings search';
$string['searchsubmit'] = 'Search';
$string['searchtoflag'] = 'To the feature flag';
$string['searchtypefeature'] = 'Feature flag';
$string['searchtypepage'] = 'Page';
$string['searchtypesetting'] = 'Setting';
$string['setup'] = 'Setup wizard';
$string['setupauthsettings'] = 'Set up further login methods';
$string['setupbrandcolour'] = 'Brand colour (hex value)';
$string['setupbuilderoff'] = 'The starter site needs the builder. Switch it on in the step Modules.';
$string['setupdefaultcolour'] = 'Colour of the design system';
$string['setupdone'] = 'The setup is complete.';
$string['setupfinish'] = 'Finish setup';
$string['setuplangpacks'] = 'Install language packs';
$string['setuplanguage'] = 'Language of the site';
$string['setuplater'] = 'Continue later';
$string['setuplogo'] = 'Set the logo and further design options';
$string['setupnext'] = 'Save and continue';
$string['setupnobuilder'] = 'Starter sites are not available because the builder is not installed.';
$string['setupnomodules'] = 'There are no modules that can be switched.';
$string['setupnostarter'] = 'Do not install a starter site';
$string['setupnotsaved'] = 'Not saved: {$a}';
$string['setuporg:compliance'] = 'Compliance academy';
$string['setuporg:corporate'] = 'Corporate academy';
$string['setuporg:provider'] = 'Course provider';
$string['setuporg:school'] = 'School';
$string['setuporg:university'] = 'University';
$string['setuporgtype'] = 'Type of organisation';
$string['setupprogress'] = 'Step {$a->step} of {$a->total}: {$a->name}';
$string['setupselfregistration'] = 'Allow self registration by email';
$string['setupselfregistration_desc'] = 'Without self registration the administration creates the accounts.';
$string['setupstarter'] = 'Starter site';
$string['setupstarterinstalled'] = 'A starter site is installed already.';
$string['setupstep:branding'] = 'Branding';
$string['setupstep:language'] = 'Language';
$string['setupstep:login'] = 'Login';
$string['setupstep:modules'] = 'Modules';
$string['setupstep:organisation'] = 'Organisation type';
$string['setupstep:starter'] = 'Starter site';
$string['setupstep:summary'] = 'Summary';
$string['setupsteps'] = 'Steps of the setup';
$string['setupusetheme'] = 'Use the Learnteq design';
$string['sourcedefault'] = 'Default value';
$string['sourceinherited'] = 'Inherited';
$string['sourceown'] = 'Set on this level';
$string['stateoff'] = 'Off';
$string['stateon'] = 'On';
$string['statesaved'] = 'The feature state was saved.';
$string['task:pseudonymiseapprovals'] = 'Pseudonymise approvals three years after their revocation';
$string['task:pseudonymiseapprovals:result'] = 'Pseudonymised approvals: {$a}';
$string['tier_advanced'] = 'Advanced';
$string['tier_basic'] = 'Basic';
$string['tier_expert'] = 'Expert';
$string['tierlabel'] = 'Level of detail';
$string['turnoff'] = 'Turn off';
$string['unknownfeature'] = 'Unknown feature: {$a}';
