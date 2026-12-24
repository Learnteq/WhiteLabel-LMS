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
 * Settings of theme_ltq in levels (progressive disclosure): basics, colour mode, advanced.
 *
 * All settings are regular admin settings and therefore found by the admin search.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new \theme_ltq\admin\settingspage_tabs('themesettingltq', get_string('configtitle', 'theme_ltq'));

    // Level 1: basics (logo, brand colour, font).
    $page = new admin_settingpage('theme_ltq_basics', get_string('settingsbasics', 'theme_ltq'));
    $page->add(new admin_setting_heading(
        'theme_ltq/basicsheading',
        '',
        get_string('settingsbasics_desc', 'theme_ltq')
    ));

    $setting = new admin_setting_configstoredfile(
        'theme_ltq/logo',
        get_string('logo', 'theme_ltq'),
        get_string('logo_desc', 'theme_ltq'),
        'logo',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.svg', '.png']]
    );
    $setting->set_updatedcallback('theme_ltq_logo_updated');
    $page->add($setting);

    $setting = new \theme_ltq\admin\setting_logoalt(
        'theme_ltq/logoalt',
        get_string('logoalt', 'theme_ltq'),
        get_string('logoalt_desc', 'theme_ltq'),
        '',
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new \theme_ltq\admin\setting_brandcolour(
        'theme_ltq/brandcolour',
        get_string('brandcolour', 'theme_ltq'),
        get_string('brandcolour_desc', 'theme_ltq'),
        ''
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configstoredfile(
        'theme_ltq/loginbackground',
        get_string('loginbackground', 'theme_ltq'),
        get_string('loginbackground_desc', 'theme_ltq'),
        \theme_ltq\local\login_background::SOURCE_AREA,
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.jpg', '.jpeg', '.png', '.webp']]
    );
    $setting->set_updatedcallback('theme_ltq_loginbackground_updated');
    $page->add($setting);

    $choices = [];
    foreach (array_keys(\theme_ltq\local\scss::FONTS) as $font) {
        $choices[$font] = get_string('font:' . $font, 'theme_ltq');
    }
    $setting = new admin_setting_configselect(
        'theme_ltq/fontfamily',
        get_string('fontfamily', 'theme_ltq'),
        get_string('fontfamily_desc', 'theme_ltq'),
        'inter',
        $choices
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $settings->add($page);

    // Level 2: colour mode (US-E12-003).
    $page = new admin_settingpage('theme_ltq_colourmode', get_string('settingscolourmode', 'theme_ltq'));
    $page->add(new admin_setting_configcheckbox(
        'theme_ltq/headertoggle',
        get_string('headertoggle', 'theme_ltq'),
        get_string('headertoggle_desc', 'theme_ltq'),
        1
    ));
    $boosturl = new moodle_url('/admin/settings.php', ['section' => 'themesettingboost']);
    if (\theme_ltq\local\compat::uses_core_colour_mode()) {
        // When the core colour mode is switched on (5.3), the core settings apply, so there is only one colour mode
        // (US-E12-010 AK6).
        $page->add(new admin_setting_description(
            'theme_ltq/corecolourmode',
            get_string('corecolourmode', 'theme_ltq'),
            get_string('corecolourmode_desc', 'theme_ltq', $boosturl->out(false))
        ));
    } else {
        if (\theme_ltq\local\compat::has_core_colour_mode()) {
            // The core colour mode exists but is off: the theme keeps its own layer and offers the switch (QA-T0.1.0-004).
            $page->add(new admin_setting_description(
                'theme_ltq/corecolourmodeoff',
                get_string('corecolourmodeoff', 'theme_ltq'),
                get_string('corecolourmodeoff_desc', 'theme_ltq', $boosturl->out(false))
            ));
        }
        $choices = [];
        foreach (\theme_ltq\local\colour_mode::MODES as $mode) {
            $choices[$mode] = get_string('colourmode:' . $mode, 'theme_ltq');
        }
        $page->add(new admin_setting_configselect(
            'theme_ltq/defaultcolourmode',
            get_string('defaultcolourmode', 'theme_ltq'),
            get_string('defaultcolourmode_desc', 'theme_ltq'),
            \theme_ltq\local\colour_mode::AUTO,
            $choices
        ));
    }
    $settings->add($page);

    // Level 2: navigation (US-E02-004 AK1).
    $page = new admin_settingpage('theme_ltq_navigation', get_string('settingsnavigation', 'theme_ltq'));
    $page->add(new admin_setting_configcheckbox(
        'theme_ltq/flatprimarynav',
        get_string('flatprimarynav', 'theme_ltq'),
        get_string('flatprimarynav_desc', 'theme_ltq'),
        1
    ));
    $page->add(new admin_setting_configtext(
        'theme_ltq/helpurl',
        get_string('helpurl', 'theme_ltq'),
        get_string('helpurl_desc', 'theme_ltq'),
        '',
        PARAM_URL
    ));
    $settings->add($page);

    // Level 4: additional SCSS for experts, only with the capability (US-E12-015).
    if (has_capability('theme/ltq:editexpertscss', context_system::instance())) {
        $page = new admin_settingpage('theme_ltq_advanced', get_string('settingsadvanced', 'theme_ltq'));
        $failure = \theme_ltq\local\scss::custom_scss_failure();
        if ($failure !== null) {
            // The stored code no longer compiles; it is left out of the live CSS (QA-T0.1.0-002).
            $page->add(new admin_setting_description(
                'theme_ltq/customscssfailure',
                get_string('check_customscss', 'theme_ltq'),
                html_writer::div(
                    s(get_string('check_customscss_error', 'theme_ltq', userdate($failure['time'])) . ' ' . $failure['error']),
                    'alert alert-danger',
                    ['role' => 'alert']
                )
            ));
        }
        $setting = new \theme_ltq\admin\setting_customscss(
            'theme_ltq/customscss',
            get_string('customscss', 'theme_ltq'),
            get_string('customscss_desc', 'theme_ltq'),
            '',
            PARAM_RAW
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
        $settings->add($page);
    }
}
