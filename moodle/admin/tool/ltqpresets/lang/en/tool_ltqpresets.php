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
 * Language strings of tool_ltqpresets (English).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_apply'] = 'Apply';
$string['action_delete'] = 'Delete';
$string['action_details'] = 'Details';
$string['action_download'] = 'Download';
$string['action_preview'] = 'Preview';
$string['action_undo'] = 'Undo';
$string['actions_label'] = 'Preset actions';
$string['apply'] = 'Apply preset';
$string['apply_changed'] = 'The preset was changed after the preview. Check the preview again before you apply it.';
$string['apply_confirm'] = 'Apply the preset "{$a->name}" now? {$a->changes} values will change, {$a->skipped} entries are skipped. The run is logged and can be undone.';
$string['apply_confirm_warnings'] = 'Apply the preset "{$a->name}" now? {$a->changes} values will change, {$a->skipped} entries are skipped. The run is logged, but undo cannot revert everything: {$a->warnings}';
$string['apply_title'] = 'Apply preset: {$a}';
$string['backtolog'] = 'Back to the log';
$string['backtopresets'] = 'Back to the presets';
$string['backtopreview'] = 'Back to the preview';
$string['changeresult_applied'] = 'Applied';
$string['changeresult_reverted'] = 'Restored';
$string['changeresult_skipped'] = 'Skipped';
$string['changes_caption'] = 'Changes of this run';
$string['cli_cannotwrite'] = 'The file {$a} cannot be written.';
$string['cli_compared'] = '{$a} entries differ.';
$string['cli_confirm_apply'] = 'Apply the preset "{$a->name}" with {$a->changes} changes?';
$string['cli_confirm_undo'] = 'Restore these values?';
$string['cli_heading'] = 'Roll out on the command line';
$string['cli_help_apply'] = 'Apply a preset.

Options:
--preset=ID        Shipped or imported preset
--file=PATH        Preset file
--signature=PATH   Signature of the file (default: PATH.sig next to the file)
--dry-run          Show the planned changes, write nothing
--yes              Apply without asking
--json             Write one JSON object (ltq-cli-result 1.0.0)
-h, --help         Show this help

Exit codes: 0 success, 1 invalid preset or signature, 2 conflict or another run in progress, 3 failure with rollback, 4 invalid call.

Example:
$ php admin/tool/ltqpresets/cli/apply.php --preset=sovereign --dry-run --json';
$string['cli_help_diff'] = 'Compare a preset with the site (dry run) or with a second preset.

Options:
--preset=ID           Shipped or imported preset
--file=PATH           Preset file
--signature=PATH      Signature of the file (default: PATH.sig next to the file)
--against=ID          Compare with this preset instead of the site
--against-file=PATH   Compare with this preset file instead of the site
--json                Write one JSON object (ltq-cli-result 1.0.0)
-h, --help            Show this help

Values of protected settings are never shown.

Exit codes: 0 success, 1 invalid preset or signature, 2 conflict, 4 invalid call.';
$string['cli_help_export'] = 'Export the current configuration as preset (allowlist only, never secrets).

Options:
--output=PATH        Write the preset to this file instead of the standard output
--id=ID              Identifier of the preset (default export-YYYYMMDD)
--name=NAME          Name of the preset
--version=X.Y.Z      Version of the preset (default 1.0.0)
--description=TEXT   Description
--json               Write one JSON object (ltq-cli-result 1.0.0) with the preset
-h, --help           Show this help

Exit codes: 0 success, 4 invalid call.';
$string['cli_help_list'] = 'List the shipped and imported presets.

Options:
--json       Write one JSON object (ltq-cli-result 1.0.0)
-h, --help   Show this help';
$string['cli_help_show'] = 'Show metadata and entries of a preset. Values of protected settings are never shown.

Options:
--preset=ID        Shipped or imported preset
--file=PATH        Preset file
--signature=PATH   Signature of the file (default: PATH.sig next to the file)
--json             Write one JSON object (ltq-cli-result 1.0.0)
-h, --help         Show this help

Exit codes: 0 valid preset, 1 invalid preset or signature, 4 invalid call.';
$string['cli_help_undo'] = 'Undo the most recent preset run.

Options:
--dry-run    Show the values that would be restored, write nothing
--yes        Undo without asking
--json       Write one JSON object (ltq-cli-result 1.0.0)
-h, --help   Show this help

If there is nothing to undo, the command reports 0 changes with exit code 0.

Exit codes: 0 success, 2 values changed since the run or another run in progress, 3 failure with rollback, 4 invalid call.';
$string['cli_help_validate'] = 'Validate a preset against the schema, the allowlist and the block list of secrets.

Options:
--preset=ID        Shipped or imported preset
--file=PATH        Preset file
--signature=PATH   Signature of the file (default: PATH.sig next to the file)
--json             Write one JSON object (ltq-cli-result 1.0.0)
-h, --help         Show this help

Exit codes: 0 valid, 1 invalid preset or signature, 4 invalid call.';
$string['cli_invalidid'] = 'The identifier must consist of lower case letters, digits and hyphens.';
$string['cli_invalidversion'] = 'The version must have the form 1.2.3.';
$string['cli_notconfirmed'] = 'Not confirmed, nothing was changed. Use --yes to run without asking.';
$string['cli_presetorfile'] = 'Give either --preset or --file.';
$string['cli_text'] = 'For operations: dry run without writing, result as JSON, rollback to the previous state on errors. A second run reports 0 changes.';
$string['cli_unknownoption'] = 'Unknown option: {$a}';
$string['cli_written'] = 'Preset written to {$a}.';
$string['col_action'] = 'Action';
$string['col_actions'] = 'Actions';
$string['col_area'] = 'Area';
$string['col_changes'] = 'Changes';
$string['col_current'] = 'Current value';
$string['col_description'] = 'Description';
$string['col_details'] = 'Details';
$string['col_entry'] = 'Entry';
$string['col_error'] = 'Error';
$string['col_id'] = 'Identifier';
$string['col_name'] = 'Name';
$string['col_new'] = 'New value';
$string['col_note'] = 'Reason in the preset';
$string['col_old'] = 'Previous value';
$string['col_origin'] = 'Origin';
$string['col_preset'] = 'Preset';
$string['col_result'] = 'Result';
$string['col_sha256'] = 'SHA-256 checksum';
$string['col_skipped'] = 'Skipped';
$string['col_startedby'] = 'Started by';
$string['col_status'] = 'Status';
$string['col_time'] = 'Time';
$string['col_uuid'] = 'Run identifier';
$string['col_valuein'] = 'Value in {$a}';
$string['col_version'] = 'Version';
$string['compare'] = 'Compare presets';
$string['compare_a'] = 'First preset';
$string['compare_b'] = 'Second preset';
$string['compare_caption'] = 'Comparison of {$a->a} and {$a->b}';
$string['compare_counts'] = '{$a->different} different, {$a->onlya} only in the first preset, {$a->onlyb} only in the second preset, {$a->same} equal.';
$string['compare_intro'] = 'Choose two presets to see which entries differ. To compare a preset with this site, open its preview.';
$string['compare_result'] = 'Result of the comparison';
$string['compare_submit'] = 'Compare';
$string['comparestatus_different'] = 'Different';
$string['comparestatus_onlya'] = 'Only in the first preset';
$string['comparestatus_onlyb'] = 'Only in the second preset';
$string['comparestatus_same'] = 'Equal';
$string['conflict_dependency'] = 'The required plugin {$a} is missing or too old.';
$string['conflict_undo'] = '{$a->target}: {$a->reason}';
$string['consolemissing_notice'] = 'The control console (local_ltqconsole) is not installed. Feature flags in presets are skipped and reported.';
$string['counts'] = '{$a->changes} changes, {$a->unchanged} unchanged, {$a->skipped} skipped, {$a->invalid} rejected.';
$string['delete_confirm'] = 'Delete the imported preset "{$a}"? The log of its runs is kept.';
$string['delete_done'] = 'The preset "{$a}" was deleted.';
$string['delete_title'] = 'Delete preset: {$a}';
$string['error_filenotfound'] = 'The file {$a} cannot be read.';
$string['error_filetoolarge'] = 'The file is larger than {$a}.';
$string['error_idreserved'] = 'The identifier {$a} belongs to a shipped preset. Change the identifier in the file.';
$string['error_invalidjson'] = 'The file is no valid JSON: {$a}';
$string['error_invalidpreset'] = 'The preset is invalid: {$a}';
$string['error_locked'] = 'Another preset run is in progress. Try again in a moment.';
$string['error_notanobject'] = 'The file must contain a JSON object.';
$string['error_pluginfailed'] = 'The plugin {$a} could not be switched.';
$string['error_presetnotfound'] = 'The preset {$a} does not exist.';
$string['error_testfailure'] = 'Failure raised by a test.';
$string['error_unexpected'] = 'Unexpected error; details are in the server log.';
$string['error_writefailed'] = 'The setting {$a->setting} rejected the value: {$a->error}';
$string['event_preset_applied'] = 'Preset applied';
$string['event_preset_deleted'] = 'Imported preset deleted';
$string['event_preset_exported'] = 'Preset exported';
$string['event_preset_failed'] = 'Preset run failed';
$string['event_preset_imported'] = 'Preset imported';
$string['event_preset_undone'] = 'Preset run undone';
$string['export_description'] = 'Export of the configuration of this site (allowlist only).';
$string['export_name'] = 'Export of {$a}';
$string['export_noidnumber'] = '{$a}: a flag of a category or course without idnumber was left out.';
$string['export_notallowedvalue'] = '{$a} has a value that presets may not set; it was left out.';
$string['export_offonly'] = '{$a} is switched on but may only be switched off by a preset; it was left out.';
$string['export_secretvalue'] = '{$a} holds a value that looks like a key or token; it was left out.';
$string['exportcurrent'] = 'Export current configuration';
$string['feature_onboardingtour'] = 'Onboarding tour';
$string['feature_onboardingtour_desc'] = 'Shows a short tour of the dashboard at the first login. Off: the tour is neither started nor offered in the footer.';
$string['flagreason'] = 'Set by a configuration preset';
$string['import'] = 'Import preset';
$string['import_done'] = 'The preset "{$a}" was imported. Check the preview before you apply it.';
$string['import_file'] = 'Preset file';
$string['import_hint'] = 'JSON file in the format ltq-preset, at most {$a}. Passwords, keys and tokens are rejected.';
$string['import_invalid'] = 'The preset is invalid: {$a}';
$string['import_nosource'] = 'Choose a file or paste the JSON text.';
$string['import_replaced'] = 'The preset "{$a}" replaced the imported preset with the same identifier. Check the preview before you apply it.';
$string['import_signature'] = 'Signature';
$string['import_signature_help'] = 'Detached Ed25519 signature of the file, base64 encoded. The operator decides in config.php whether imports need a signature.';
$string['import_submit'] = 'Import';
$string['import_text'] = 'Or paste the JSON text';
$string['import_text_help'] = 'Instead of a file you can paste the content of a preset file. The text is checked like a file.';
$string['import_warnings'] = '{$a} entries are skipped because they are not on the allowlist or unknown; see the preview.';
$string['intro'] = 'A preset bundles core settings, plugin switches, feature flags and theme settings. Every preset is shown as a preview before it is applied, every run is logged and the most recent run can be undone.';
$string['invalid_checkbox'] = 'Allowed values are {$a->yes} and {$a->no}.';
$string['invalid_choice'] = '{$a->value} is no option. Allowed: {$a->allowed}';
$string['invalid_nochoices'] = 'The setting offers no options.';
$string['invalid_notstored'] = 'The setting stored a different value.';
$string['invalid_number'] = 'The value must be a whole number.';
$string['invalid_value'] = 'The value is invalid.';
$string['invalid_weakens'] = 'The preset would remove {$a}. Presets may add entries to this list but never remove them, because that would lower the protection.';
$string['issues_heading'] = 'Notes on the file';
$string['kind_feature'] = 'Feature flag';
$string['kind_plugin'] = 'Plugin';
$string['kind_setting'] = 'Setting';
$string['kind_theme'] = 'Theme';
$string['lastrun_heading'] = 'Most recent run';
$string['lastrun_none'] = 'There is no run that can be undone.';
$string['lastrun_text'] = '{$a->name} {$a->version}, applied on {$a->time} with {$a->changes} changes.';
$string['log'] = 'Log';
$string['log_caption'] = 'Preset runs, newest first';
$string['log_empty'] = 'No preset was applied yet.';
$string['log_intro'] = 'Every application and every undo with time, person or command line, preset and changes. Values of protected settings are never stored.';
$string['ltqpresets:manage'] = 'Manage configuration presets';
$string['nosecrets'] = 'Presets never contain passwords, keys, tokens or personal data.';
$string['note_itemsdropped'] = 'Not offered by this version and left out: {$a}';
$string['origin_file'] = 'File';
$string['origin_imported'] = 'Imported';
$string['origin_shipped'] = 'Shipped';
$string['plan_caption'] = 'Planned changes of {$a}';
$string['pluginname'] = 'Configuration presets';
$string['presets_caption'] = 'Available presets';
$string['presets_heading'] = 'Presets';
$string['preview_meta'] = 'Identifier {$a->id}, version {$a->version}, origin: {$a->origin}';
$string['preview_nothing'] = 'This site already has all values of the preset. There is nothing to apply.';
$string['preview_result'] = 'Result of the dry run';
$string['preview_title'] = 'Preview: {$a}';
$string['privacy:metadata:core_files'] = 'The preset file of each run is kept for 90 days. It holds configuration values, no personal data.';
$string['privacy:metadata:preset'] = 'Presets imported into the site.';
$string['privacy:metadata:preset:presetid'] = 'Identifier of the imported preset.';
$string['privacy:metadata:preset:timemodified'] = 'Time of the import.';
$string['privacy:metadata:preset:userid'] = 'Person who imported the preset.';
$string['privacy:metadata:run'] = 'Log of the preset runs.';
$string['privacy:metadata:run:action'] = 'Apply or undo.';
$string['privacy:metadata:run:presetid'] = 'Identifier of the preset.';
$string['privacy:metadata:run:status'] = 'Result of the run.';
$string['privacy:metadata:run:timecreated'] = 'Time of the run.';
$string['privacy:metadata:run:userid'] = 'Person who started the run.';
$string['reason_approvalmissing'] = 'No documented approval (ADR-0007); the function is not switched on.';
$string['reason_changedsince'] = 'The value was changed after the run.';
$string['reason_consolemissing'] = 'The control console (local_ltqconsole) is not installed; feature flags are skipped.';
$string['reason_contextmissing'] = 'No category or course with the idnumber {$a}.';
$string['reason_dependencymissing'] = 'The optional plugin {$a} is not installed.';
$string['reason_featureunknown'] = 'No installed plugin declares this function.';
$string['reason_forced'] = 'Set by the operator in config.php.';
$string['reason_levelnotallowed'] = 'The function cannot be switched on this level.';
$string['reason_notallowed'] = 'Not on the allowlist of the presets.';
$string['reason_notswitchable'] = 'Plugins of this type cannot be switched.';
$string['reason_offonlyundo'] = 'May only be switched off by a preset; undo does not switch it on again. Switch it on in the site administration if needed.';
$string['reason_packagerestricted'] = 'Not included in the booked package.';
$string['reason_pluginmissing'] = 'The plugin {$a} is not installed.';
$string['reason_protected'] = 'Protected values cannot be restored.';
$string['reason_sideeffect'] = 'Changed by the core as a consequence of switching an authentication method.';
$string['reason_thememissing'] = 'theme_ltq is not installed.';
$string['reason_unknownsetting'] = 'The setting does not exist in this version.';
$string['result_applied'] = 'Preset applied: {$a->changes} changes, {$a->skipped} skipped, {$a->unchanged} unchanged.';
$string['result_conflict'] = '{$a} values are rejected; the preset cannot be applied.';
$string['result_failed'] = 'Applying failed, all changes were rolled back: {$a}';
$string['result_invalid'] = 'The preset has {$a} errors and cannot be used.';
$string['result_planned'] = 'Dry run: {$a->changes} changes, {$a->skipped} skipped, {$a->unchanged} unchanged. Nothing was written.';
$string['result_undone'] = 'The run of "{$a->name}" was undone: {$a->changes} values restored.';
$string['result_valid'] = 'The preset is valid ({$a} notes).';
$string['run_nochanges'] = 'This run changed nothing.';
$string['run_presetfile'] = 'Download the preset file of this run';
$string['run_summary'] = 'Summary';
$string['run_title'] = 'Run of {$a}';
$string['runstatus_applied'] = 'Applied';
$string['runstatus_failed'] = 'Failed, rolled back';
$string['runstatus_undone'] = 'Undone';
$string['severity_error'] = 'Error:';
$string['severity_warning'] = 'Note:';
$string['signature_invalid'] = 'The signature does not match the file or was not made with a trusted key.';
$string['signature_missing'] = 'This site only accepts signed presets. Give the signature of the file.';
$string['signature_nokeys'] = 'A signature was given, but no trusted key is configured in config.php.';
$string['startedby_cli'] = 'Command line ({$a})';
$string['startedby_unknown'] = 'Unknown person';
$string['state_inherit'] = 'Inherit';
$string['state_off'] = 'Off';
$string['state_on'] = 'On';
$string['status_change'] = 'Change';
$string['status_invalid'] = 'Rejected';
$string['status_skipped'] = 'Skipped';
$string['status_unchanged'] = 'Unchanged';
$string['task_cleanup'] = 'Clean up the preset log';
$string['tour_onboarding_courses_content'] = 'Under My courses you find the courses that you are enrolled in.';
$string['tour_onboarding_courses_title'] = 'Your courses';
$string['tour_onboarding_deadlines_content'] = 'The timeline on the dashboard and the calendar show what is due next.';
$string['tour_onboarding_deadlines_title'] = 'Your deadlines';
$string['tour_onboarding_desc'] = 'Short tour of the dashboard at the first login: courses, deadlines and help';
$string['tour_onboarding_help_content'] = 'The question mark button at the bottom of the page opens help and support. There you can also start this tour again.';
$string['tour_onboarding_help_title'] = 'Help';
$string['tour_onboarding_name'] = 'Onboarding: dashboard';
$string['tour_onboarding_welcome_content'] = 'This short tour shows you where to find your courses, deadlines and help.';
$string['tour_onboarding_welcome_title'] = 'Welcome';
$string['undo'] = 'Undo most recent run';
$string['undo_caption'] = 'Values that are restored';
$string['undo_confirmtitle'] = 'Undo the run?';
$string['undo_nothing'] = 'There is no run that can be undone.';
$string['undo_preview'] = 'Undo the run of "{$a->name}": {$a->changes} values are restored.';
$string['undo_skipped'] = '{$a} entries are not restored; see the reason in the table.';
$string['undo_title'] = 'Undo most recent run';
$string['validation_critical'] = '{$a} is security critical and may only be set in config.php.';
$string['validation_duplicate'] = '{$a} appears more than once.';
$string['validation_engineversion'] = 'The preset needs version {$a->required} of the preset engine; installed is {$a->current}.';
$string['validation_htmlnotallowed'] = '{$a}: texts of a preset must not contain HTML.';
$string['validation_idnumbernotallowed'] = '{$a}: an idnumber is only allowed for the levels category and course.';
$string['validation_idnumberrequired'] = '{$a}: the levels category and course need an idnumber.';
$string['validation_notallowed'] = '{$a} is not on the allowlist and is skipped.';
$string['validation_offonly'] = '{$a} may only be switched off by a preset.';
$string['validation_schema'] = '{$a->path}: {$a->detail}';
$string['validation_schema_additionalproperties'] = '{$a->path}: the property {$a->property} is not allowed.';
$string['validation_schema_const'] = '{$a->path}: the value must be {$a->allowed}.';
$string['validation_schema_enum'] = '{$a->path}: the value is not one of the allowed values: {$a->allowed}';
$string['validation_schema_false'] = '{$a->path}: no value is allowed here.';
$string['validation_schema_format'] = '{$a->path}: the value must have the format {$a->format}.';
$string['validation_schema_maximum'] = '{$a->path}: the value must be at most {$a->limit}.';
$string['validation_schema_maxitems'] = '{$a->path}: at most {$a->limit} entries are allowed.';
$string['validation_schema_maxlength'] = '{$a->path}: the text must have at most {$a->limit} characters.';
$string['validation_schema_minimum'] = '{$a->path}: the value must be at least {$a->limit}.';
$string['validation_schema_minitems'] = '{$a->path}: at least {$a->limit} entries are needed.';
$string['validation_schema_minlength'] = '{$a->path}: the text must have at least {$a->limit} characters.';
$string['validation_schema_pattern'] = '{$a->path}: the value has an invalid format.';
$string['validation_schema_required'] = '{$a->path}: the property {$a->property} is missing.';
$string['validation_schema_type'] = '{$a->path}: wrong type, expected {$a->expected}, found {$a->actual}.';
$string['validation_schema_uniqueitems'] = '{$a->path}: the entries must be unique.';
$string['validation_schemaversionunsupported'] = 'The schema version {$a} is not supported; this site reads version 1.x.';
$string['validation_secret'] = '{$a} holds a password, key or token and must not be part of a preset.';
$string['validation_secretvalue'] = 'The value of {$a} looks like a key or token and must not be part of a preset.';
$string['validation_themeinsettings'] = '{$a}: settings of theme_ltq belong in the section theme.';
$string['validation_unknownproperty'] = 'The property {$a} is unknown and ignored.';
$string['validation_valuenotallowed'] = '{$a->setting}: presets may only set the protecting values: {$a->allowed}';
$string['value_disabled'] = 'Disabled';
$string['value_empty'] = '(empty)';
$string['value_enabled'] = 'Enabled';
$string['value_filteroff'] = 'Off, but available';
$string['value_notset'] = '(not set)';
$string['value_protected'] = '[protected]';
$string['warning_authsessions'] = 'Switching off an authentication method ends the sessions of everyone who logged in with it and switches off the self-registration that uses it. Undo switches the method on again, but cannot restore the sessions.';
$string['warning_deleteunconfirmed'] = 'The next cron run deletes unconfirmed accounts that have passed the configured period. Undo restores the setting, but not the deleted accounts.';
$string['warning_label'] = 'Warning:';
$string['warning_loglifetime'] = 'A shorter lifetime deletes older log entries on the next cron run. Undo restores the setting, but not the deleted entries.';
