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

namespace local_ltqbuilder\local;

/**
 * Compatibility layer of local_ltqbuilder (ADR-0012 decision 3).
 *
 * The only place where the builder detects optional plugins and differences between Moodle versions. Detection
 * uses class_exists() and method_exists(), never version numbers or $CFG->branch.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var array|null Detection results overridden by tests. */
    private static ?array $overrides = null;

    /**
     * Override detection results, for tests only.
     *
     * @param array|null $overrides Feature name => result (bool), or null to reset.
     * @return void
     */
    public static function override_for_testing(?array $overrides): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('compat::override_for_testing() is only available in unit tests.');
        }
        self::$overrides = $overrides;
    }

    /**
     * Result of a detection, honouring test overrides.
     *
     * @param string $feature Feature name.
     * @param callable $detect Detection.
     * @return bool
     */
    private static function detect(string $feature, callable $detect): bool {
        if (self::$overrides !== null && array_key_exists($feature, self::$overrides)) {
            return self::$overrides[$feature];
        }
        return (bool) $detect();
    }

    /**
     * Whether the feature flag service of the control console is installed (ADR-0013).
     *
     * @return bool
     */
    public static function has_console(): bool {
        return self::detect('console', fn() => class_exists('\local_ltqconsole\api\features'));
    }

    /**
     * Whether theme_ltq is installed and provides its public palette.
     *
     * @return bool
     */
    public static function has_theme_palette(): bool {
        return self::detect('themepalette', fn() => class_exists('\theme_ltq\api\palette'));
    }

    /**
     * Whether theme_ltq renders the site, so its tokens are the colours visitors see.
     *
     * @return bool
     */
    public static function theme_palette_applies(): bool {
        global $CFG;
        return self::has_theme_palette() && self::detect('themeinuse', fn() => ($CFG->theme ?? '') === 'ltq');
    }

    /**
     * Colour of a theme token, or null if the theme does not apply or does not know the token.
     *
     * @param string $token CSS name without leading dashes.
     * @param string $mode light or dark.
     * @return string|null
     */
    public static function theme_colour(string $token, string $mode): ?string {
        if (!self::theme_palette_applies()) {
            return null;
        }
        return \theme_ltq\api\palette::colour($token, $mode);
    }

    /**
     * Marker by which theme_ltq places the output of the core inside the content of a slot, or null if the theme
     * cannot wrap the output of the core (theme missing or older than the login slot).
     *
     * @return string|null
     */
    public static function slot_core_marker(): ?string {
        $constant = '\\theme_ltq\\hook\\slot_content::CORE_MARKER';
        if (!self::detect('slotcoremarker', fn() => class_exists('\\theme_ltq\\hook\\slot_content') && defined($constant))) {
            return null;
        }
        return defined($constant) ? (string) constant($constant) : null;
    }

    /**
     * Whether theme_ltq offers its brand colour setting, which a starter site sets (token set, US-E12-007).
     *
     * @return bool
     */
    public static function has_theme_brand_colour(): bool {
        return self::detect('themebrandcolour', function (): bool {
            global $CFG;
            // The setting extends a class of adminlib; without it the autoloader fails with a fatal error.
            require_once($CFG->libdir . '/adminlib.php');
            return class_exists('\\theme_ltq\\admin\\setting_brandcolour');
        });
    }

    /**
     * Current brand colour of theme_ltq, empty if none is set or the theme is missing.
     *
     * @return string
     */
    public static function get_theme_brand_colour(): string {
        if (!self::has_theme_brand_colour()) {
            return '';
        }
        return (string) get_config('theme_ltq', 'brandcolour');
    }

    /**
     * Set the brand colour of theme_ltq through its admin setting, which checks the contrast and normalises the
     * value. Theme caches are reset so the new tokens apply.
     *
     * @param string $colour Colour as #rrggbb, empty for the colour of the design system.
     * @return bool True if the colour was stored.
     */
    public static function set_theme_brand_colour(string $colour): bool {
        global $CFG;
        if (!self::has_theme_brand_colour()) {
            return false;
        }
        require_once($CFG->libdir . '/adminlib.php');
        $setting = new \theme_ltq\admin\setting_brandcolour('theme_ltq/brandcolour', '', '', '');
        if ($setting->write_setting($colour) !== '') {
            return false;
        }
        theme_reset_all_caches();
        return true;
    }

    /**
     * Options of the rich text editor of the site for text fields that the editor creates in the browser.
     *
     * TinyMCE, the default editor of the core, can be set up for any text area with the options it would get through
     * the editor API (texteditor::use_editor()). Other editors or a plain text preference leave rich text fields as
     * text areas with HTML; the server cleans the text in both cases.
     *
     * @param \context $context Context of the page.
     * @return array|null Options for editor_tiny/editor setupForTarget(), null if TinyMCE is not the editor.
     */
    public static function richtext_options(\context $context): ?array {
        global $CFG, $PAGE;
        $usable = self::detect('tiny', function (): bool {
            global $CFG;
            require_once($CFG->libdir . '/editorlib.php');
            if (!class_exists('\\editor_tiny\\editor') || !class_exists('\\editor_tiny\\manager')) {
                return false;
            }
            if (!method_exists('\\editor_tiny\\manager', 'get_plugin_configuration')) {
                return false;
            }
            return editors_get_preferred_editor(FORMAT_HTML) instanceof \editor_tiny\editor;
        });
        if (!$usable) {
            return null;
        }
        require_once($CFG->libdir . '/editorlib.php');
        $editor = editors_get_preferred_editor(FORMAT_HTML);
        $siteconfig = get_config('editor_tiny');
        $options = ['context' => $context, 'maxfiles' => 0, 'noclean' => false, 'trusttext' => false];
        return [
            'css' => $PAGE->theme->editor_css_url()->out(false),
            'context' => $context->id,
            'filepicker' => new \stdClass(),
            'draftitemid' => 0,
            'currentLanguage' => current_language(),
            'branding' => property_exists($siteconfig, 'branding') ? !empty($siteconfig->branding) : true,
            'language' => [
                'currentlang' => current_language(),
                'installed' => get_string_manager()->get_list_of_translations(true),
                'available' => get_string_manager()->get_list_of_languages(),
            ],
            'placeholderSelectors' => [],
            'plugins' => (new \editor_tiny\manager())->get_plugin_configuration($context, $options, [], $editor),
        ];
    }
}
