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
 * Admin settings and pages of local_ltqbuilder.
 *
 * The page administration sits under Site administration, Appearance. The own switch of the feature only applies
 * without the control console; with the console the flag is switched there (ADR-0013).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/ltqbuilder:edit', context_system::instance())) {
    $ADMIN->add('appearance', new admin_externalpage(
        'local_ltqbuilder_pages',
        new lang_string('pages', 'local_ltqbuilder'),
        new moodle_url('/local/ltqbuilder/index.php'),
        'local/ltqbuilder:edit',
    ));
}

if ($hassiteconfig || has_capability('local/ltqbuilder:managetemplates', context_system::instance())) {
    $ADMIN->add('appearance', new admin_externalpage(
        'local_ltqbuilder_starters',
        new lang_string('starters', 'local_ltqbuilder'),
        new moodle_url('/local/ltqbuilder/starters.php'),
        'local/ltqbuilder:managetemplates',
    ));
}

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ltqbuilder', new lang_string('pluginname', 'local_ltqbuilder'));
    if (\local_ltqbuilder\local\compat::has_console()) {
        $settings->add(new admin_setting_description(
            'local_ltqbuilder/enabledinconsole',
            new lang_string('enabled', 'local_ltqbuilder'),
            new lang_string('enabledinconsole', 'local_ltqbuilder'),
        ));
    } else {
        $settings->add(new admin_setting_configcheckbox(
            'local_ltqbuilder/enabled',
            new lang_string('enabled', 'local_ltqbuilder'),
            new lang_string('enabled_desc', 'local_ltqbuilder'),
            0,
        ));
    }
    $ADMIN->add('localplugins', $settings);
}
