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
 * Settings of factor_ltqrecovery (pattern of the factors of the core).
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'factor_ltqrecovery/description',
        '',
        new lang_string('settings:description', 'factor_ltqrecovery')
    ));
    $settings->add(new admin_setting_heading('factor_ltqrecovery/settings', new lang_string('settings', 'moodle'), ''));

    $enabled = new admin_setting_configcheckbox(
        'factor_ltqrecovery/enabled',
        new lang_string('settings:enablefactor', 'tool_mfa'),
        new lang_string('settings:enablefactor_help', 'tool_mfa'),
        0
    );
    $enabled->set_updatedcallback(function () {
        \tool_mfa\manager::do_factor_action(
            'ltqrecovery',
            get_config('factor_ltqrecovery', 'enabled') ? 'enable' : 'disable'
        );
    });
    $settings->add($enabled);

    $settings->add(new admin_setting_configtext(
        'factor_ltqrecovery/weight',
        new lang_string('settings:weight', 'tool_mfa'),
        new lang_string('settings:weight_help', 'factor_ltqrecovery'),
        100,
        PARAM_INT
    ));

    $counts = [];
    for ($i = \factor_ltqrecovery\local\code_manager::MIN_COUNT; $i <= \factor_ltqrecovery\local\code_manager::MAX_COUNT; $i++) {
        $counts[$i] = $i;
    }
    $settings->add(new admin_setting_configselect(
        'factor_ltqrecovery/codecount',
        new lang_string('settings:codecount', 'factor_ltqrecovery'),
        new lang_string('settings:codecount_help', 'factor_ltqrecovery'),
        \factor_ltqrecovery\local\code_manager::DEFAULT_COUNT,
        $counts
    ));

    $settings->add(new admin_setting_configselect(
        'factor_ltqrecovery/warnthreshold',
        new lang_string('settings:warnthreshold', 'factor_ltqrecovery'),
        new lang_string('settings:warnthreshold_help', 'factor_ltqrecovery'),
        \factor_ltqrecovery\local\code_manager::DEFAULT_WARN,
        range(0, 10)
    ));

    $window = new admin_setting_configduration(
        'factor_ltqrecovery/reauthwindow',
        new lang_string('settings:reauthwindow', 'factor_ltqrecovery'),
        new lang_string('settings:reauthwindow_help', 'factor_ltqrecovery'),
        \factor_ltqrecovery\local\reauth::DEFAULT_WINDOW,
        MINSECS
    );
    $window->set_min_duration(MINSECS);
    $window->set_max_duration(HOURSECS);
    $settings->add($window);
}
