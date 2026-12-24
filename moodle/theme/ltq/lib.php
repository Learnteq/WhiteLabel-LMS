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
 * Library functions of theme_ltq: SCSS callbacks, file serving, preferences and navigation.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Main SCSS content.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_ltq_get_main_scss_content($theme) {
    return \theme_ltq\local\scss::main($theme);
}

/**
 * SCSS prepended before the main SCSS.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_ltq_get_pre_scss($theme) {
    return \theme_ltq\local\scss::pre($theme);
}

/**
 * SCSS appended after the main SCSS: brand layer and validated additional SCSS.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_ltq_get_extra_scss($theme) {
    return \theme_ltq\local\scss::extra($theme);
}

/**
 * Precompiled CSS used when the SCSS compilation fails (US-E12-015 AK4).
 *
 * @param theme_config|null $theme The theme config object.
 * @return string
 */
function theme_ltq_get_precompiled_css($theme = null) {
    return \theme_ltq\local\scss::precompiled($theme instanceof theme_config ? $theme : null);
}

/**
 * Serve the files of the theme settings (logo, converted login background).
 *
 * @param stdClass $course Course object.
 * @param stdClass $cm Course module object.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Extra arguments.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Additional options.
 * @return bool False if the file was not found.
 */
function theme_ltq_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $areas = ['logo', \theme_ltq\local\login_background::SIZED_AREA];
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, $areas, true)) {
        $theme = theme_config::load('ltq');
        // Logos and the background are public, also on the login page.
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}

/**
 * User preferences of the theme.
 *
 * theme_ltq_colourmode is the colour mode of the theme's own layer (Moodle 5.1 and 5.2). From 5.3 the core
 * preference theme_boost_colourmode is used instead. Text size, font and motion are the personal appearance
 * (\theme_ltq\local\appearance).
 *
 * @return array[]
 */
function theme_ltq_user_preferences(): array {
    return \theme_ltq\local\appearance::user_preferences() + [
        '/^' . \theme_ltq\local\announcement::PREFERENCE_PREFIX . '\d+$/' => [
            'isregex' => true,
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => 0,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        \theme_ltq\local\compat::OWN_COLOUR_PREFERENCE => [
            'type' => PARAM_ALPHA,
            'null' => NULL_NOT_ALLOWED,
            'choices' => \theme_ltq\local\colour_mode::MODES,
            'default' => \theme_ltq\local\colour_mode::AUTO,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}

/**
 * Add the appearance page (text size, colour mode, font, motion) to the preferences of the current user
 * (US-E12-003 AK6, US-E01-008).
 *
 * @param navigation_node $navigation The user settings node.
 * @param stdClass $user The user.
 * @param context_user $usercontext The user context.
 * @param stdClass $course The course.
 * @param context_course $coursecontext The course context.
 */
function theme_ltq_extend_navigation_user_settings($navigation, $user, $usercontext, $course, $coursecontext) {
    global $USER;
    if (
        empty($navigation) || (int) $user->id !== (int) $USER->id || isguestuser()
            || !\theme_ltq\local\colour_mode::applies_to_page()
    ) {
        return;
    }
    $node = navigation_node::create(
        get_string('appearance', 'theme_ltq'),
        new moodle_url('/theme/ltq/colourmode.php'),
        navigation_node::TYPE_SETTING,
        null,
        'theme_ltq_appearance',
        new pix_icon('i/settings', '')
    );
    $navigation->add_node($node);
}

/**
 * Called when the logo changes: removes active content from SVG logos and resets the theme caches.
 */
function theme_ltq_logo_updated() {
    \theme_ltq\local\svg_sanitiser::sanitise_setting_file('logo');
    theme_reset_all_caches();
}

/**
 * Called when the background image of the login page changes: converts it to WebP and resets the theme caches.
 */
function theme_ltq_loginbackground_updated() {
    if (!\theme_ltq\local\login_background::update()) {
        // The core only calls this again for a file that differs from the configured one; forget it to allow a retry.
        set_config('loginbackground', '', 'theme_ltq');
        \core\notification::error(get_string('loginbackgrounderror', 'theme_ltq'));
    }
    theme_reset_all_caches();
}

/**
 * Status checks of the theme: additional SCSS applied, colour mode layer (US-E12-015 AK4, US-E12-003).
 *
 * @return \core\check\check[]
 */
function theme_ltq_status_checks(): array {
    return [new \theme_ltq\check\customscss(), new \theme_ltq\check\colourmode()];
}
