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
 * Admin pages of tool_ltqexport: the export page under Courses and the settings of expiry, retention and limits.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('courses', new admin_externalpage(
    'tool_ltqexport',
    new lang_string('pluginname', 'tool_ltqexport'),
    new moodle_url('/admin/tool/ltqexport/index.php'),
    'tool/ltqexport:export'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('tool_ltqexport_settings', new lang_string('settings', 'tool_ltqexport'));
    $filelifetime = new admin_setting_configduration(
        'tool_ltqexport/filelifetime',
        new lang_string('filelifetime', 'tool_ltqexport'),
        new lang_string('filelifetime_desc', 'tool_ltqexport'),
        \tool_ltqexport\local\job::DEFAULT_FILELIFETIME,
        DAYSECS
    );
    $filelifetime->set_min_duration(HOURSECS);
    $filelifetime->set_max_duration(\tool_ltqexport\local\job::MAX_FILELIFETIME);
    $settings->add($filelifetime);
    $settings->add(new admin_setting_configcheckbox(
        'tool_ltqexport/expireafterdownload',
        new lang_string('expireafterdownload', 'tool_ltqexport'),
        new lang_string('expireafterdownload_desc', 'tool_ltqexport'),
        1
    ));
    $joblifetime = new admin_setting_configduration(
        'tool_ltqexport/joblifetime',
        new lang_string('joblifetime', 'tool_ltqexport'),
        new lang_string('joblifetime_desc', 'tool_ltqexport'),
        \tool_ltqexport\local\job::DEFAULT_JOBLIFETIME,
        DAYSECS
    );
    $joblifetime->set_min_duration(30 * DAYSECS);
    $joblifetime->set_max_duration(\tool_ltqexport\local\job::MAX_JOBLIFETIME);
    $settings->add($joblifetime);
    $settings->add(new admin_setting_configtext(
        'tool_ltqexport/maxcourses',
        new lang_string('maxcourses', 'tool_ltqexport'),
        new lang_string('maxcourses_desc', 'tool_ltqexport'),
        \tool_ltqexport\local\job::DEFAULT_MAXCOURSES,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'tool_ltqexport/maxactivejobs',
        new lang_string('maxactivejobs', 'tool_ltqexport'),
        new lang_string('maxactivejobs_desc', 'tool_ltqexport'),
        \tool_ltqexport\local\job::DEFAULT_MAXACTIVE,
        PARAM_INT
    ));
    $ADMIN->add('courses', $settings);
}
