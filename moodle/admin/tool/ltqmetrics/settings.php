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
 * Admin pages of tool_ltqmetrics: settings and diagnostics under Site administration > Server.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('server', new admin_category('tool_ltqmetrics', new lang_string('pluginname', 'tool_ltqmetrics')));

    $settings = new admin_settingpage('tool_ltqmetrics_settings', new lang_string('settings_page', 'tool_ltqmetrics'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'tool_ltqmetrics/enabled',
            new lang_string('settings_enabled', 'tool_ltqmetrics'),
            new lang_string('settings_enabled_desc', 'tool_ltqmetrics'),
            0
        ));
        // The path of the token file is set in config.php only, the page shows it.
        $tokenfile = trim((string) get_config('tool_ltqmetrics', 'tokenfile'));
        $settings->add(new admin_setting_description(
            'tool_ltqmetrics/tokenfileinfo',
            new lang_string('settings_tokenfile', 'tool_ltqmetrics'),
            $tokenfile === ''
                ? get_string('settings_tokenfile_unset', 'tool_ltqmetrics')
                : get_string('settings_tokenfile_set', 'tool_ltqmetrics', s($tokenfile))
        ));
        $settings->add(new admin_setting_encryptedpassword(
            'tool_ltqmetrics/token',
            new lang_string('settings_token', 'tool_ltqmetrics'),
            new lang_string('settings_token_desc', 'tool_ltqmetrics', \tool_ltqmetrics\local\access::MIN_TOKEN_LENGTH)
        ));
        $settings->add(new admin_setting_configcheckbox(
            'tool_ltqmetrics/listeneronly',
            new lang_string('settings_listeneronly', 'tool_ltqmetrics'),
            new lang_string('settings_listeneronly_desc', 'tool_ltqmetrics', \tool_ltqmetrics\local\access::LISTENER_VARIABLE),
            0
        ));
        $settings->add(new admin_setting_configiplist(
            'tool_ltqmetrics/allowedips',
            new lang_string('settings_allowedips', 'tool_ltqmetrics'),
            new lang_string('settings_allowedips_desc', 'tool_ltqmetrics'),
            ''
        ));
    }
    $ADMIN->add('tool_ltqmetrics', $settings);

    $ADMIN->add('tool_ltqmetrics', new admin_externalpage(
        'tool_ltqmetrics_diagnostics',
        new lang_string('diagnostics', 'tool_ltqmetrics'),
        new moodle_url('/admin/tool/ltqmetrics/index.php'),
        'moodle/site:config'
    ));
}
