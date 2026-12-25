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

namespace theme_ltq\local;

use core\hook\navigation\primary_extend;
use core\hook\output\before_html_attributes;
use core\hook\output\before_standard_head_html_generation;
use core_user\hook\after_login_completed;
use core_user\hook\extend_user_menu;

/**
 * Hook callbacks of theme_ltq.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Declare the feature keys of the theme in the control console (ADR-0013).
     *
     * @param \local_ltqconsole\hook\feature_registration $hook The hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            announcement::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_announcements',
            description: 'feature_announcements_desc',
        );
        $hook->add_feature(
            learning_path::FEATURE,
            default: false,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_learningpath',
            description: 'feature_learningpath_desc',
        );
    }

    /**
     * Report the known accessibility limitations of the theme for the accessibility statement (US-E18-005 AK2).
     *
     * @param \local_ltqa11y\hook\known_limitations $hook The hook.
     * @return void
     */
    public static function known_limitations(\local_ltqa11y\hook\known_limitations $hook): void {
        global $CFG;
        // Only the theme of the site counts; the admin checks course and user themes.
        if (($CFG->theme ?? '') !== 'ltq') {
            return;
        }
        $sm = get_string_manager();
        $lang = $hook->get_lang();
        $hook->add_limitation(
            'theme_ltq',
            $sm->get_string('limitation:darkalert:title', 'theme_ltq', null, $lang),
            $sm->get_string('limitation:darkalert:description', 'theme_ltq', null, $lang),
            'noncompliance',
            $sm->get_string('limitation:darkalert:alternative', 'theme_ltq', null, $lang),
        );
    }

    /**
     * Render the personal appearance (text size, font, motion) and the colour mode (own layer) on the html element.
     *
     * When the core colour mode is in use (5.3, switched on), the core listener of Boost sets the same attributes
     * from the core preference instead.
     *
     * @param before_html_attributes $hook The hook.
     */
    public static function before_html_attributes(before_html_attributes $hook): void {
        if (!colour_mode::applies_to_page()) {
            return;
        }
        foreach (appearance::html_attributes() as $name => $value) {
            $hook->add_attribute($name, $value);
        }
        if (compat::uses_core_colour_mode() || !colour_mode::is_enabled()) {
            return;
        }
        $mode = colour_mode::get_current_mode();
        $hook->add_attribute('data-bs-theme', colour_mode::rendered_theme($mode));
        $hook->add_attribute('data-colourmode', $mode);
    }

    /**
     * Add the external start script that resolves "follow the system" before the first paint (US-E12-003 AK1).
     *
     * The script is a static file (no inline code, US-E19-002). It is added in the head before the stylesheets.
     * Behat sites keep the mode decided by the server, like the core does, so results do not depend on the machine.
     * When the core adds its own start script (core colour mode in use, listener of Boost not disabled), the theme
     * adds none, so there is only one (QA-T0.1.0-016).
     *
     * @param before_standard_head_html_generation $hook The hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        if (
            !colour_mode::applies_to_page() || !colour_mode::is_enabled() || defined('BEHAT_SITE_RUNNING')
                || compat::core_start_script_active()
        ) {
            return;
        }
        $url = new \moodle_url('/theme/ltq/js/colourmode-boot.js', ['rev' => theme_get_revision()]);
        $hook->add_html(\html_writer::tag('script', '', ['src' => $url->out(false)]) . "\n");
    }

    /**
     * Add the entry "Appearance" to the user menu (US-E01-008 AK1, US-E12-003 AK6).
     *
     * Without JavaScript it leads to the page Appearance; with JavaScript the module theme_ltq/appearance opens a
     * dialog with text size, colour mode, font and motion, each changed with one click. Guests see no entry.
     *
     * @param extend_user_menu $hook The hook.
     */
    public static function extend_user_menu(extend_user_menu $hook): void {
        global $PAGE;
        if (!colour_mode::applies_to_page() || !colour_mode::can_store_preference()) {
            return;
        }
        $return = $PAGE->has_set_url() ? $PAGE->url->out_as_local_url(false) : '/my/';
        $url = new \moodle_url('/theme/ltq/colourmode.php', ['returnurl' => $return]);
        compat::add_user_menu_link($hook, $url, get_string('appearance', 'theme_ltq'));
    }

    /**
     * After login, take over the mode chosen before login if the person has no preference yet (AK7),
     * and migrate a preference of the own layer after an upgrade to 5.3.
     *
     * @param after_login_completed $hook The hook.
     */
    public static function after_login_completed(after_login_completed $hook): void {
        global $USER;
        if (!colour_mode::is_enabled() || !colour_mode::can_store_preference()) {
            return;
        }
        colour_mode::adopt_browser_mode((int) $USER->id);
    }

    /**
     * Flat primary navigation (US-E02-004 AK1, package 2e).
     *
     * For people who are logged in: one entry "Start" for the home page of the person (Dashboard or site home), "My
     * courses", "Calendar", "Messages" (when messaging is on) and "Help" (theme setting helpurl, else the documentation
     * of the site), Site administration only for people who may see it. The custom menu items of the core stay. With
     * the setting flatprimarynav switched off or on other themes the navigation of the core stays unchanged.
     *
     * @param primary_extend $hook The hook.
     */
    public static function primary_extend(primary_extend $hook): void {
        if (!colour_mode::applies_to_page() || !primary_navigation::is_enabled()) {
            return;
        }
        primary_navigation::flatten($hook->get_primaryview());
    }
}
