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
 * Admin settings and pages of local_ltqcompliance.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('localplugins', new admin_category(
    'local_ltqcompliance_category',
    new lang_string('pluginname', 'local_ltqcompliance')
));
$ADMIN->add('local_ltqcompliance_category', new admin_externalpage(
    'local_ltqcompliance_rules',
    new lang_string('rules', 'local_ltqcompliance'),
    new moodle_url('/local/ltqcompliance/index.php'),
    'local/ltqcompliance:managerules'
));
$ADMIN->add('local_ltqcompliance_category', new admin_externalpage(
    'local_ltqcompliance_assignments',
    new lang_string('assignments', 'local_ltqcompliance'),
    new moodle_url('/local/ltqcompliance/assignments.php'),
    'local/ltqcompliance:viewall'
));
$ADMIN->add('local_ltqcompliance_category', new admin_externalpage(
    'local_ltqcompliance_matrix',
    new lang_string('matrix', 'local_ltqcompliance'),
    new moodle_url('/local/ltqcompliance/matrix.php'),
    'local/ltqcompliance:viewall'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqcompliance', new lang_string('settings', 'local_ltqcompliance'));
    if ($ADMIN->fulltree) {
        global $DB;
        $profilefields = [];
        $lockedfields = [];
        foreach ($DB->get_records('user_info_field', null, 'sortorder', 'id, shortname, name, datatype, locked') as $field) {
            $profilefields[$field->shortname] = format_string($field->name) . ' (' . $field->shortname . ')';
            if ((int) $field->locked === 1) {
                // Only locked fields can name the line manager (QA-K0.1.0-001).
                $lockedfields[$field->shortname] = $profilefields[$field->shortname];
            }
        }
        $roles = [0 => new lang_string('none')]
            + role_fix_names(get_all_roles(), context_system::instance(), ROLENAME_ORIGINAL, true);

        $settings->add(new admin_setting_heading(
            'local_ltqcompliance/managerheading',
            new lang_string('managerheading', 'local_ltqcompliance'),
            new lang_string('managerheading_desc', 'local_ltqcompliance')
        ));
        // Effective source and scope of the approval (QA-K0.1.1-003, QA-K0.1.1-009).
        $settings->add(new admin_setting_description(
            'local_ltqcompliance/effectivesource',
            new lang_string('effectivesource', 'local_ltqcompliance'),
            \local_ltqcompliance\local\team::settings_notice()
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/managersource',
            new lang_string('managersource', 'local_ltqcompliance'),
            new lang_string('managersource_desc', 'local_ltqcompliance'),
            '',
            [
                '' => new lang_string('managersource:none', 'local_ltqcompliance'),
                'profile' => new lang_string('managersource:profile', 'local_ltqcompliance'),
                'role' => new lang_string('managersource:role', 'local_ltqcompliance'),
            ]
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/managerfield',
            new lang_string('managerfield', 'local_ltqcompliance'),
            new lang_string('managerfield_desc', 'local_ltqcompliance'),
            '',
            ['' => new lang_string('none')] + $lockedfields
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/managermatch',
            new lang_string('managermatch', 'local_ltqcompliance'),
            new lang_string('managermatch_desc', 'local_ltqcompliance'),
            'username',
            [
                'username' => new lang_string('username'),
                'idnumber' => new lang_string('idnumber'),
                'email' => new lang_string('email'),
            ]
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/managerroleid',
            new lang_string('managerroleid', 'local_ltqcompliance'),
            new lang_string('managerroleid_desc', 'local_ltqcompliance'),
            0,
            $roles
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/escalationfallbackroleid',
            new lang_string('escalationfallbackroleid', 'local_ltqcompliance'),
            new lang_string('escalationfallbackroleid_desc', 'local_ltqcompliance'),
            0,
            $roles
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/escalationroleid',
            new lang_string('escalationroleid', 'local_ltqcompliance'),
            new lang_string('escalationroleid_desc', 'local_ltqcompliance'),
            0,
            $roles
        ));
        $settings->add(new admin_setting_configtext(
            'local_ltqcompliance/teamreminddays',
            new lang_string('teamreminddays', 'local_ltqcompliance'),
            new lang_string('teamreminddays_desc', 'local_ltqcompliance'),
            14,
            PARAM_INT
        ));
        $sizes = array_combine(range(3, 20), range(3, 20));
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/mingroupsize',
            new lang_string('mingroupsize', 'local_ltqcompliance'),
            new lang_string('mingroupsize_desc', 'local_ltqcompliance'),
            5,
            $sizes
        ));
        $units = [];
        foreach (\local_ltqcompliance\local\rule::USER_FIELDS as $field) {
            $units[$field] = new lang_string($field);
        }
        foreach ($profilefields as $shortname => $name) {
            $units[\local_ltqcompliance\local\rule::PROFILE_PREFIX . $shortname] = $name;
        }
        $settings->add(new admin_setting_configselect(
            'local_ltqcompliance/orgunitfield',
            new lang_string('orgunitfield', 'local_ltqcompliance'),
            new lang_string('orgunitfield_desc', 'local_ltqcompliance'),
            'department',
            $units
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_ltqcompliance/allowunlockedfields',
            new lang_string('allowunlockedfields', 'local_ltqcompliance'),
            new lang_string('allowunlockedfields_desc', 'local_ltqcompliance'),
            0
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_ltqcompliance/resetonrecert',
            new lang_string('resetonrecert', 'local_ltqcompliance'),
            new lang_string('resetonrecert_desc', 'local_ltqcompliance'),
            1
        ));
        $retention = new admin_setting_configduration(
            'local_ltqcompliance/retention',
            new lang_string('retention', 'local_ltqcompliance'),
            new lang_string('retention_desc', 'local_ltqcompliance'),
            \local_ltqcompliance\local\retention::DEFAULT_RETENTION,
            DAYSECS
        );
        $retention->set_min_duration(365 * DAYSECS);
        $settings->add($retention);
        $settings->add(new admin_setting_configduration(
            'local_ltqcompliance/synctimelimit',
            new lang_string('synctimelimit', 'local_ltqcompliance'),
            new lang_string('synctimelimit_desc', 'local_ltqcompliance'),
            1800,
            MINSECS
        ));
    }
    $ADMIN->add('local_ltqcompliance_category', $settings);
}
