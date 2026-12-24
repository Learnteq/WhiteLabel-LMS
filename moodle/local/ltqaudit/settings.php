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
 * Admin settings and pages of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('reports', new admin_externalpage(
    'local_ltqaudit_seclog',
    new lang_string('securitylog', 'local_ltqaudit'),
    new moodle_url('/local/ltqaudit/index.php'),
    'local/ltqaudit:viewsecuritylog'
));
$ADMIN->add('reports', new admin_externalpage(
    'local_ltqaudit_auditors',
    new lang_string('auditors', 'local_ltqaudit'),
    new moodle_url('/local/ltqaudit/auditors.php'),
    'local/ltqaudit:manageauditors'
));
$ADMIN->add('reports', new admin_externalpage(
    'local_ltqaudit_changes',
    new lang_string('changes', 'local_ltqaudit'),
    new moodle_url('/local/ltqaudit/changes.php'),
    'local/ltqaudit:viewsecuritylog'
));

$ADMIN->add('reports', new admin_externalpage(
    'local_ltqaudit_dataprotection',
    new lang_string('dataprotection', 'local_ltqaudit'),
    new moodle_url('/local/ltqaudit/dataprotection.php'),
    'local/ltqaudit:viewsecuritylog'
));

// Without a visible report source there is no menu entry; the page stays reachable to answer direct calls.
$ADMIN->add('reports', new admin_externalpage(
    'local_ltqaudit_sources',
    new lang_string('sources', 'local_ltqaudit'),
    new moodle_url('/local/ltqaudit/sources.php'),
    'local/ltqaudit:viewsecuritylog',
    !\local_ltqaudit\local\sources::visible()
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqaudit', new lang_string('pluginname', 'local_ltqaudit'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configselect(
            'local_ltqaudit/forward',
            new lang_string('forward', 'local_ltqaudit'),
            new lang_string('forward_desc', 'local_ltqaudit'),
            \local_ltqaudit\local\forwarder::TARGET_STDERR,
            [
                \local_ltqaudit\local\forwarder::TARGET_STDERR => new lang_string('forward:stderr', 'local_ltqaudit'),
                \local_ltqaudit\local\forwarder::TARGET_ERRORLOG => new lang_string('forward:errorlog', 'local_ltqaudit'),
                \local_ltqaudit\local\forwarder::TARGET_SYSLOG => new lang_string('forward:syslog', 'local_ltqaudit'),
                \local_ltqaudit\local\forwarder::TARGET_NONE => new lang_string('forward:none', 'local_ltqaudit'),
            ]
        ));
        $retention = new admin_setting_configduration(
            'local_ltqaudit/retention',
            new lang_string('retention', 'local_ltqaudit'),
            new lang_string('retention_desc', 'local_ltqaudit'),
            \local_ltqaudit\local\seclog::DEFAULT_RETENTION_DAYS * DAYSECS,
            DAYSECS
        );
        $retention->set_min_duration(\local_ltqaudit\local\seclog::MIN_RETENTION_DAYS * DAYSECS);
        $retention->set_max_duration(\local_ltqaudit\local\seclog::MAX_RETENTION_DAYS * DAYSECS);
        $settings->add($retention);
    }
    $ADMIN->add('localplugins', $settings);
}
