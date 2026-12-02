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
 * Admin settings of local_ltqsso: the assistant under "Plugins > Authentication" and the emergency access switch.
 *
 * Only admins with moodle/site:config open the assistant. The OAuth 2 API of the core and the settings of the
 * authentication plugins require this capability anyway, so the plugin defines no own capability.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The page is part of the tree for everybody, so that persons without the capability get the message "Access denied".
$ADMIN->add('authsettings', new admin_externalpage(
    'local_ltqsso_wizard',
    new lang_string('wizard', 'local_ltqsso'),
    new moodle_url('/local/ltqsso/index.php'),
    'moodle/site:config'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqsso', new lang_string('pluginname', 'local_ltqsso'));
    $settings->add(new admin_setting_heading(
        'local_ltqsso/intro',
        '',
        new lang_string('settings_intro', 'local_ltqsso', (new moodle_url('/local/ltqsso/index.php'))->out(false))
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_ltqsso/emergencyaccess',
        new lang_string('emergencyaccess', 'local_ltqsso'),
        new lang_string('emergencyaccess_help', 'local_ltqsso'),
        1
    ));
    $ADMIN->add('localplugins', $settings);
}
