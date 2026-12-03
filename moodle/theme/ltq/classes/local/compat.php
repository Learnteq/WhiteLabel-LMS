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

/**
 * Compatibility layer of theme_ltq (ADR-0012 decision 3, US-E12-010).
 *
 * The only place where differences between the Moodle versions of the matrix (5.1 to 5.3) are detected.
 * Detection uses class_exists, interface_exists and method_exists, plus the state of a detected core feature (switched
 * on, hook listener disabled), never version numbers. Every switch has a fallback that works on the oldest supported
 * version.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Name of the colour mode preference and cookie of the theme's own layer (5.1, 5.2). */
    public const OWN_COLOUR_PREFERENCE = 'theme_ltq_colourmode';

    /** @var array<string, bool>|null Detection results overridden by tests. */
    private static ?array $overrides = null;

    /**
     * Override detection results, for tests only.
     *
     * @param array|null $overrides Feature name => result (bool), or null to reset.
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
     * Whether Boost brings its own colour mode (preference, cookie, data-bs-theme). Present from 5.3.
     *
     * When it does, the theme uses the core preference and the core settings and never adds a second mode
     * (US-E12-010 AK6).
     *
     * @return bool
     */
    public static function has_core_colour_mode(): bool {
        return self::detect('corecolourmode', fn() => class_exists('\theme_boost\colour_mode'));
    }

    /**
     * Whether the core renders navigation and other surfaces with React and the Moodle Design System, which
     * provides the --mds-* custom properties. Present from 5.3.
     *
     * Primary and secondary navigation then cannot be changed by template overrides (OP-5.FP01); they follow the
     * theme through the token bridge only.
     *
     * @return bool
     */
    public static function has_react_design_system(): bool {
        return self::detect('reactdesignsystem', fn() => interface_exists('\core\output\react_component_renderable'));
    }

    /**
     * Whether the user menu hook takes menu item objects (from 5.3). Before, it takes plain objects.
     *
     * @return bool
     */
    public static function user_menu_takes_items(): bool {
        return self::detect('usermenuitems', fn() => method_exists('\core_user\hook\extend_user_menu', 'add_menu_item'));
    }

    /**
     * Whether the core colour mode exists and is switched on (theme_boost | enablecolourmodes).
     *
     * Only then the theme hands the colour mode over to the core. When the core colour mode exists but is off, the
     * core renders no mode at all, so the theme's own layer runs without conflict (for example right after an
     * upgrade from 5.2 to 5.3, QA-T0.1.0-004).
     *
     * @return bool
     */
    public static function uses_core_colour_mode(): bool {
        return self::has_core_colour_mode() && self::core_colour_mode_class_exists()
            && self::detect('corecolourmodeenabled', fn() => \theme_boost\colour_mode::is_enabled());
    }

    /**
     * Whether the class of the core colour mode can be called.
     *
     * The detection of has_core_colour_mode() can be overridden in tests; the class itself only exists from 5.3. Every
     * call into \theme_boost\colour_mode is guarded by this check, so 5.1 and 5.2 never reach a missing class.
     *
     * @return bool
     */
    private static function core_colour_mode_class_exists(): bool {
        return class_exists('\theme_boost\colour_mode');
    }

    /**
     * Whether the core adds its own start script for the colour mode to the head.
     *
     * True when the core colour mode is in use and the listener of Boost for before_standard_head_html_generation
     * is not disabled through $CFG->hooks_callback_overrides. The theme then leaves out its own start script, so
     * there is only one (QA-T0.1.0-016).
     *
     * @return bool
     */
    public static function core_start_script_active(): bool {
        return self::uses_core_colour_mode() && self::detect('corestartscript', function (): bool {
            $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(
                \core\hook\output\before_standard_head_html_generation::class
            );
            foreach ($callbacks as $callback) {
                if (($callback['component'] ?? '') === 'theme_boost' && empty($callback['disabled'])) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Name of the colour mode preference, which is also the name of the cookie for visitors who are not logged in.
     *
     * @return string
     */
    public static function colour_preference(): string {
        return self::uses_core_colour_mode() ? \theme_boost\colour_mode::PREFERENCE : self::OWN_COLOUR_PREFERENCE;
    }

    /**
     * Whether colour modes are available.
     *
     * Always, apart from the initial installation: from 5.3 through the core colour mode when it is switched on,
     * otherwise through the theme's own layer. The theme never changes the configuration of theme_boost.
     *
     * @return bool
     */
    public static function colour_modes_enabled(): bool {
        return !during_initial_install();
    }

    /**
     * Site default colour mode (light, dark or auto).
     *
     * @return string
     */
    public static function colour_site_default(): string {
        if (self::uses_core_colour_mode()) {
            return \theme_boost\colour_mode::get_site_default();
        }
        $default = get_config('theme_ltq', 'defaultcolourmode');
        return in_array($default, colour_mode::MODES, true) ? $default : colour_mode::AUTO;
    }

    /**
     * Mode the core resolves for the current request. Only meaningful when the core colour mode is in use.
     *
     * @return string|null
     */
    public static function core_current_mode(): ?string {
        return self::uses_core_colour_mode() ? \theme_boost\colour_mode::get_current_mode() : null;
    }

    /**
     * Attributes of the colour mode cookie, beginning with a separator.
     *
     * Same attributes as the core cookie: one year, site cookie path and domain, SameSite=Lax, Secure when the
     * session cookie is secure.
     *
     * @return string
     */
    public static function colour_cookie_attributes(): string {
        global $CFG;
        if (self::has_core_colour_mode() && self::core_colour_mode_class_exists()) {
            return \theme_boost\colour_mode::get_cookie_attributes();
        }
        $attributes = ['Max-Age=' . YEARSECS, 'Path=' . ($CFG->sessioncookiepath ?? '/'), 'SameSite=Lax'];
        if (!empty($CFG->sessioncookiedomain)) {
            $attributes[] = 'Domain=' . $CFG->sessioncookiedomain;
        }
        if (is_moodle_cookie_secure()) {
            $attributes[] = 'Secure';
        }
        return '; ' . implode('; ', $attributes);
    }

    /**
     * Add a link to the user menu.
     *
     * @param \core_user\hook\extend_user_menu $hook The hook.
     * @param \moodle_url $url Target.
     * @param string $title Visible text.
     * @param string $icon Pix icon identifier of the core component, or empty.
     */
    public static function add_user_menu_link(
        \core_user\hook\extend_user_menu $hook,
        \moodle_url $url,
        string $title,
        string $icon = ''
    ): void {
        if (self::user_menu_takes_items()) {
            $hook->add_menu_item(new \core_user\output\user_action_menu\link(
                $url,
                $title,
                null,
                $icon !== '' ? new \pix_icon($icon, '') : null,
            ));
            return;
        }
        $item = (object) [
            'itemtype' => 'link',
            'url' => $url,
            'title' => $title,
            'titleidentifier' => '',
        ];
        if ($icon !== '') {
            $item->pix = $icon;
        }
        $hook->add_navitem($item);
    }
}
