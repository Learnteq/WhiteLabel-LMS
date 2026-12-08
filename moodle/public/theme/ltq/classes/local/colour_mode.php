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
 * Colour mode of theme_ltq after US-E12-003.
 *
 * One state for all places of choice (header toggle, user menu, profile): the user preference for people who are
 * logged in, a cookie for everybody else. From 5.3 the core colour mode of Boost is used (preference and cookie
 * theme_boost_colourmode); for 5.1 and 5.2 the theme provides the same behaviour under theme_ltq_colourmode.
 * Values are the same in both layers: light, dark and auto (follow the system setting).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class colour_mode {
    /** @var string Light mode. */
    public const LIGHT = 'light';

    /** @var string Dark mode. */
    public const DARK = 'dark';

    /** @var string Follow the colour scheme of the device. */
    public const AUTO = 'auto';

    /** @var string[] All modes. */
    public const MODES = [self::LIGHT, self::DARK, self::AUTO];

    /**
     * Whether a value is a valid mode.
     *
     * @param mixed $mode Value.
     * @return bool
     */
    public static function is_valid(mixed $mode): bool {
        return is_string($mode) && in_array($mode, self::MODES, true);
    }

    /**
     * Whether the current page is rendered with theme_ltq or a child of it.
     *
     * Hook callbacks run whatever theme is active, so they check this first.
     *
     * @return bool
     */
    public static function applies_to_page(): bool {
        global $PAGE;
        if (during_initial_install() || empty($PAGE)) {
            return false;
        }
        $theme = $PAGE->theme;
        return $theme->name === 'ltq' || in_array('ltq', $theme->parents ?? [], true);
    }

    /**
     * Whether colour modes are available.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return compat::colour_modes_enabled();
    }

    /**
     * Whether the admin shows the one click toggle in the header (US-E12-003 AK8). Default on.
     *
     * @return bool
     */
    public static function header_toggle_enabled(): bool {
        $value = get_config('theme_ltq', 'headertoggle');
        return $value === false || (bool) $value;
    }

    /**
     * Whether the current user can store a preference (logged in and not a guest).
     *
     * @return bool
     */
    public static function can_store_preference(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Stored preference of a user, or null.
     *
     * @param int|null $userid User id, the current user by default.
     * @return string|null
     */
    public static function get_user_mode(?int $userid = null): ?string {
        global $USER;
        $userid = $userid ?? (int) $USER->id;
        if (!$userid) {
            return null;
        }
        $mode = get_user_preferences(compat::colour_preference(), null, $userid);
        return self::is_valid($mode) ? $mode : null;
    }

    /**
     * Store the preference of a user.
     *
     * @param string $mode Mode.
     * @param int|null $userid User id, the current user by default.
     * @throws \InvalidArgumentException On an unknown mode.
     */
    public static function set_user_mode(string $mode, ?int $userid = null): void {
        global $USER;
        if (!self::is_valid($mode)) {
            throw new \InvalidArgumentException('Unknown colour mode: ' . $mode);
        }
        set_user_preference(compat::colour_preference(), $mode, $userid ?? (int) $USER->id);
    }

    /**
     * Store a choice made with one click in the user menu (colourmode.php with mode and sesskey).
     *
     * @param string $mode Chosen mode.
     * @throws \moodle_exception On a missing or wrong session key or an unknown mode.
     */
    public static function store_choice(string $mode): void {
        require_sesskey();
        if (!self::is_valid($mode)) {
            throw new \moodle_exception('invalidparameter', 'debug');
        }
        self::set_user_mode($mode);
    }

    /**
     * Page to return to after a choice: a local URL only, else the given default.
     *
     * @param string $returnurl Requested return URL.
     * @param \moodle_url $default Default page.
     * @return \moodle_url
     */
    public static function return_url(string $returnurl, \moodle_url $default): \moodle_url {
        $returnurl = clean_param($returnurl, PARAM_LOCALURL);
        return $returnurl !== '' ? new \moodle_url($returnurl) : $default;
    }

    /**
     * Mode stored in this browser (cookie), validated, or null.
     *
     * @return string|null
     */
    public static function get_browser_mode(): ?string {
        $mode = $_COOKIE[compat::colour_preference()] ?? null;
        return self::is_valid($mode) ? $mode : null;
    }

    /**
     * Mode to render the page with: preference, else cookie, else site default.
     *
     * @return string
     */
    public static function get_current_mode(): string {
        if (!self::is_enabled()) {
            return self::LIGHT;
        }
        if (compat::uses_core_colour_mode()) {
            self::migrate_own_preference();
            return compat::core_current_mode();
        }
        if (self::can_store_preference()) {
            $mode = self::get_user_mode();
        } else {
            $mode = self::get_browser_mode();
        }
        return $mode ?? compat::colour_site_default();
    }

    /**
     * Value of data-bs-theme rendered by the server. "auto" is resolved in the browser by the start script.
     *
     * @param string $mode Chosen mode.
     * @return string light or dark.
     */
    public static function rendered_theme(string $mode): string {
        return $mode === self::DARK ? self::DARK : self::LIGHT;
    }

    /**
     * Take over a preference of the theme's own layer into the core preference, once (ADR-0012 decision 7).
     *
     * Runs when the core colour mode is in use, that is after it was switched on in 5.3. Afterwards the own preference
     * is deleted, so there are never two competing modes.
     *
     * @param int|null $userid User id, the current user by default.
     * @return bool Whether a value was migrated or removed.
     */
    public static function migrate_own_preference(?int $userid = null): bool {
        global $USER;
        $userid = $userid ?? (int) ($USER->id ?? 0);
        if (!$userid || !compat::uses_core_colour_mode()) {
            return false;
        }
        $own = get_user_preferences(compat::OWN_COLOUR_PREFERENCE, null, $userid);
        if ($own === null) {
            return false;
        }
        if (self::is_valid($own) && get_user_preferences(compat::colour_preference(), null, $userid) === null) {
            set_user_preference(compat::colour_preference(), $own, $userid);
        }
        unset_user_preference(compat::OWN_COLOUR_PREFERENCE, $userid);
        return true;
    }

    /**
     * After login, take over the mode chosen before login, but only if the person has no preference yet (AK7).
     *
     * @param int $userid User id.
     * @return bool Whether the browser mode was taken over.
     */
    public static function adopt_browser_mode(int $userid): bool {
        self::migrate_own_preference($userid);
        $browser = self::get_browser_mode();
        if ($browser === null || self::get_user_mode($userid) !== null) {
            return false;
        }
        self::set_user_mode($browser, $userid);
        return true;
    }
}
