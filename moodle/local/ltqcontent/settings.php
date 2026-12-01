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
 * Admin pages of local_ltqcontent under Site administration > Plugins > Local plugins.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('localplugins', new admin_category('local_ltqcontent', new lang_string('pluginname', 'local_ltqcontent')));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqcontent_settings', new lang_string('settings_page', 'local_ltqcontent'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_ltqcontent/display',
            new lang_string('settings_display', 'local_ltqcontent'),
            new lang_string('settings_display_desc', 'local_ltqcontent'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_ltqcontent/maxtextlength',
            new lang_string('settings_maxtextlength', 'local_ltqcontent'),
            new lang_string('settings_maxtextlength_desc', 'local_ltqcontent'),
            \local_ltqcontent\api\content::MAXTEXT_DEFAULT,
            // Whole numbers from 1000 to 100000, see content::MAXTEXT_MIN and content::MAXTEXT_MAX.
            '/^([1-9][0-9]{3,4}|100000)$/'
        ));
    }
    $ADMIN->add('local_ltqcontent', $settings);
}

$ADMIN->add('local_ltqcontent', new admin_externalpage(
    'local_ltqcontent_profiles',
    new lang_string('profilespage', 'local_ltqcontent'),
    new moodle_url('/local/ltqcontent/profiles.php'),
    'local/ltqcontent:managefieldprofiles'
));
