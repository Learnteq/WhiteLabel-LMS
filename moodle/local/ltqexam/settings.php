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
 * Settings of local_ltqexam: retention of the log of the session protection.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqexam', new lang_string('pluginname', 'local_ltqexam'));
    $settings->add(new admin_setting_configtext(
        'local_ltqexam/retentiondays',
        new lang_string('retentiondays', 'local_ltqexam'),
        new lang_string('retentiondays_desc', 'local_ltqexam'),
        \local_ltqexam\local\log::DEFAULT_RETENTION_DAYS,
        PARAM_INT
    ));
    $ADMIN->add('localplugins', $settings);
}
