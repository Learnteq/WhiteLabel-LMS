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
 * Admin settings of local_ltqa11y: editor of the statement, list of the reports and the protection of the form.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('localplugins', new admin_category('local_ltqa11y_category', new lang_string('pluginname', 'local_ltqa11y')));
$ADMIN->add('local_ltqa11y_category', new admin_externalpage(
    'local_ltqa11y_statement',
    new lang_string('editstatement', 'local_ltqa11y'),
    new moodle_url('/local/ltqa11y/edit.php'),
    'local/ltqa11y:managestatement'
));
$ADMIN->add('local_ltqa11y_category', new admin_externalpage(
    'local_ltqa11y_reports',
    new lang_string('reports', 'local_ltqa11y'),
    new moodle_url('/local/ltqa11y/reports.php'),
    'local/ltqa11y:managereports'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqa11y', new lang_string('settings', 'local_ltqa11y'));
    $settings->add(new admin_setting_configtext(
        'local_ltqa11y/notifyemail',
        new lang_string('notifyemail', 'local_ltqa11y'),
        new lang_string('notifyemail_desc', 'local_ltqa11y'),
        '',
        PARAM_EMAIL
    ));
    $settings->add(new admin_setting_configtext(
        'local_ltqa11y/ratelimitip',
        new lang_string('ratelimitip', 'local_ltqa11y'),
        new lang_string('ratelimitip_desc', 'local_ltqa11y'),
        \local_ltqa11y\local\spam_guard::DEFAULT_LIMIT_IP,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_ltqa11y/ratelimitsite',
        new lang_string('ratelimitsite', 'local_ltqa11y'),
        new lang_string('ratelimitsite_desc', 'local_ltqa11y'),
        \local_ltqa11y\local\spam_guard::DEFAULT_LIMIT_SITE,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_ltqa11y/minfilltime',
        new lang_string('minfilltime', 'local_ltqa11y'),
        new lang_string('minfilltime_desc', 'local_ltqa11y'),
        \local_ltqa11y\local\spam_guard::DEFAULT_MINTIME,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_ltqa11y/mathchallenge',
        new lang_string('mathchallenge', 'local_ltqa11y'),
        new lang_string('mathchallenge_desc', 'local_ltqa11y'),
        0
    ));
    $retention = new admin_setting_configduration(
        'local_ltqa11y/retention',
        new lang_string('retention', 'local_ltqa11y'),
        new lang_string('retention_desc', 'local_ltqa11y'),
        \local_ltqa11y\local\report::DEFAULT_RETENTION,
        DAYSECS
    );
    $retention->set_min_duration(30 * DAYSECS);
    $settings->add($retention);
    $ADMIN->add('local_ltqa11y_category', $settings);
}
