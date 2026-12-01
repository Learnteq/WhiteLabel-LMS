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
 * Admin pages of local_ltqplatform under Site administration > Plugins > Local plugins.
 *
 * The values come from the platform as forced plugin settings in config.php only (07, section 8.2); values stored in
 * the database are ignored. The page shows the forced values and offers no field. Of the token file it shows only
 * whether a token can be read, never the token.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The category also holds the pages for holders of the capabilities without site configuration rights.
$ADMIN->add('localplugins', new admin_category('local_ltqplatform', new lang_string('pluginname', 'local_ltqplatform')));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqplatform_settings', new lang_string('settings_page', 'local_ltqplatform'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'local_ltqplatform/connection',
            new lang_string('settings_connection', 'local_ltqplatform'),
            new lang_string('settings_connection_desc', 'local_ltqplatform')
        ));
        // Only values forced in config.php take effect (07, section 8.2); the page shows them and offers no field.
        foreach (\local_ltqplatform\local\platform::KEYS as $key) {
            $description = html_writer::div(\local_ltqplatform\local\platform::describe($key));
            if (get_string_manager()->string_exists('settings_' . $key . '_desc', 'local_ltqplatform')) {
                $description .= html_writer::div(s(get_string('settings_' . $key . '_desc', 'local_ltqplatform')), 'form-text');
            }
            $settings->add(new admin_setting_description(
                'local_ltqplatform/' . $key . 'info',
                new lang_string('settings_' . $key, 'local_ltqplatform'),
                $description
            ));
        }
    }
    $ADMIN->add('local_ltqplatform', $settings);
}

$ADMIN->add('local_ltqplatform', new admin_externalpage(
    'local_ltqplatform_limits',
    new lang_string('limitspage', 'local_ltqplatform'),
    new moodle_url('/local/ltqplatform/limits.php'),
    'local/ltqplatform:viewlimits'
));
$ADMIN->add('local_ltqplatform', new admin_externalpage(
    'local_ltqplatform_notices',
    new lang_string('noticespage', 'local_ltqplatform'),
    new moodle_url('/local/ltqplatform/notices.php'),
    'local/ltqplatform:viewnotices'
));
