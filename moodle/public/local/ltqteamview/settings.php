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
 * Admin settings and pages of local_ltqteamview.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('accounts', new admin_externalpage(
    'local_ltqteamview_import',
    new lang_string('import', 'local_ltqteamview'),
    new moodle_url('/local/ltqteamview/import.php'),
    'local/ltqteamview:managerelations'
));
$ADMIN->add('accounts', new admin_externalpage(
    'local_ltqteamview_status',
    new lang_string('statuspage', 'local_ltqteamview'),
    new moodle_url('/local/ltqteamview/status.php'),
    'local/ltqteamview:managerelations'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqteamview', new lang_string('pluginname', 'local_ltqteamview'));
    if ($ADMIN->fulltree) {
        global $DB;
        $lockedfields = ['' => new lang_string('none')];
        $records = $DB->get_records('user_info_field', ['locked' => 1], 'sortorder', 'id, shortname, name');
        foreach ($records as $field) {
            // Only locked fields can name the line manager (QA-K0.1.0-001).
            $lockedfields[$field->shortname] = format_string($field->name) . ' (' . $field->shortname . ')';
        }
        $roles = [0 => new lang_string('none')];
        $userroles = get_roles_for_contextlevels(CONTEXT_USER);
        $allroles = role_fix_names(get_all_roles(), context_system::instance(), ROLENAME_ORIGINAL, true);
        foreach ($userroles as $roleid) {
            if (isset($allroles[$roleid])) {
                $roles[$roleid] = $allroles[$roleid];
            }
        }
        // The default is the role created on installation, so that applying the defaults keeps it selected.
        $defaultrole = (int) $DB->get_field('role', 'id', ['shortname' => \local_ltqteamview\api\relations::ROLE_SHORTNAME]);
        $methods = [];
        foreach (array_keys(core_component::get_plugin_list('enrol')) as $plugin) {
            if (!in_array($plugin, \local_ltqteamview\local\status::NEVER_METHODS, true)) {
                $methods[$plugin] = new lang_string('pluginname', 'enrol_' . $plugin);
            }
        }

        $settings->add(new admin_setting_heading(
            'local_ltqteamview/relationsheading',
            new lang_string('relationsheading', 'local_ltqteamview'),
            new lang_string('relationsheading_desc', 'local_ltqteamview')
        ));
        // Settings that change what line managers see queue the notice to the persons (US-E10-013 AK2).
        $notify = '\\local_ltqteamview\\local\\observer::settings_changed';
        $setting = new admin_setting_configselect(
            'local_ltqteamview/managerroleid',
            new lang_string('managerroleid', 'local_ltqteamview'),
            new lang_string('managerroleid_desc', 'local_ltqteamview'),
            isset($roles[$defaultrole]) ? $defaultrole : 0,
            $roles
        );
        $setting->set_updatedcallback($notify);
        $settings->add($setting);
        $settings->add(new admin_setting_configselect(
            'local_ltqteamview/managerfield',
            new lang_string('managerfield', 'local_ltqteamview'),
            new lang_string('managerfield_desc', 'local_ltqteamview'),
            '',
            $lockedfields
        ));
        $settings->add(new admin_setting_configselect(
            'local_ltqteamview/managermatch',
            new lang_string('managermatch', 'local_ltqteamview'),
            new lang_string('managermatch_desc', 'local_ltqteamview'),
            'username',
            [
                'username' => new lang_string('username'),
                'idnumber' => new lang_string('idnumber'),
                'email' => new lang_string('email'),
            ]
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_ltqteamview/revokemanual',
            new lang_string('revokemanual', 'local_ltqteamview'),
            new lang_string('revokemanual_desc', 'local_ltqteamview'),
            1
        ));
        $settings->add(new admin_setting_heading(
            'local_ltqteamview/teamheading',
            new lang_string('teamheading', 'local_ltqteamview'),
            new lang_string('teamheading_desc', 'local_ltqteamview')
        ));
        $setting = new admin_setting_configmulticheckbox(
            'local_ltqteamview/dutyenrolmethods',
            new lang_string('dutyenrolmethods', 'local_ltqteamview'),
            new lang_string('dutyenrolmethods_desc', 'local_ltqteamview'),
            ['manual' => 1, 'cohort' => 1],
            $methods
        );
        $setting->set_updatedcallback($notify);
        $settings->add($setting);
    }
    $ADMIN->add('localplugins', $settings);
}
