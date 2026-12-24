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

namespace tool_ltqpresets\local;

/**
 * Allowlist of settings, plugins and theme settings that presets may set.
 *
 * Only entries of these lists are applied or exported. Settings that do not exist in the running Moodle version are
 * reported as skipped. Values are checked by the admin setting itself; some entries restrict the values further.
 * New entries need a review against the block list in {@see secrets} and a note in the README.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class allowlist {
    /**
     * Settings as `component/name`, core for the main configuration, mapped to options.
     *
     * Option values: list of allowed stored values, or null for every value the admin setting accepts. Settings that
     * protect the site or the people on it only accept the protecting values, so that an imported preset can never
     * lower the protection. Lists that hide data are handled by {@see self::GROW_ONLY}.
     */
    private const SETTINGS = [
        // Data minimisation and external services (US-E19-007, 05 section 9.4).
        'core/enableanalytics' => null,
        'core/enablegravatar' => null,
        'core/updateautocheck' => null,
        'core/badges_allowexternalbackpack' => null,
        'logstore_standard/loglifetime' => null,
        'media_videojs/youtube' => null,
        // Protection of minors (US-E19-016). Only the protecting direction is allowed.
        'core/agedigitalconsentverification' => null,
        'core/autologinguests' => ['0'],
        'core/bloglevel' => null,
        'core/defaultpreference_maildisplay' => null,
        'core/enableblogs' => null,
        'core/enableportfolios' => null,
        'core/forcelogin' => ['1'],
        'core/forceloginforprofileimage' => ['1'],
        'core/forceloginforprofiles' => ['1'],
        'core/guestloginbutton' => ['0'],
        'core/hiddenuserfields' => null,
        'core/messagingallowemailoverride' => ['0'],
        'core/messagingallusers' => ['0'],
        'core/opentowebcrawlers' => ['0'],
        'core/profilesforenrolledusersonly' => ['1'],
        // Self-registration with consent (US-E01-004). Only the email based self-registration can be chosen.
        'core/allowaccountssameemail' => ['0'],
        'core/deleteunconfirmed' => ['24'],
        'core/emailchangeconfirmation' => ['1'],
        'core/passwordpolicy' => ['1'],
        'core/registerauth' => ['', 'email'],
        'core/sitepolicyhandler' => ['', 'tool_policy'],
        'core/verifychangedemail' => ['1'],
        'auth_email/recaptcha' => null,
        // General settings shown in the design of the control console.
        'core/enablebadges' => null,
        'core/enablecompletion' => null,
        // Rules of the accessibility hints in the editor (OP-7.H02).
        'tiny_ltqa11yhint/rules' => null,
    ];

    /**
     * Lists that hide data: a preset may add items but never remove items the site has set.
     *
     * @var string[]
     */
    private const GROW_ONLY = [
        'core/hiddenuserfields',
    ];

    /**
     * Settings whose change can have effects that an undo cannot revert, mapped to the language string of the warning.
     *
     * The standard log store deletes older entries on the next cron run when the lifetime is shortened, and the
     * core deletes older unconfirmed accounts when their period is shortened.
     *
     * @var string[]
     */
    private const IRREVERSIBLE = [
        'logstore_standard/loglifetime' => 'warning_loglifetime',
        'core/deleteunconfirmed' => 'warning_deleteunconfirmed',
    ];

    /** @var string[] Plugins that presets may switch through the plugin management of the core. */
    private const PLUGINS = [
        'aiplacement_courseassist',
        'aiplacement_editor',
        'auth_email',
        'contenttype_h5p',
        'filter_mathjaxloader',
        'media_vimeo',
        'media_youtube',
        'message_airnotifier',
        'tiny_premium',
    ];

    /** @var string[] Settings of theme_ltq that presets may set. */
    private const THEME = [
        'brandcolour',
        'defaultcolourmode',
        'fontfamily',
        'headertoggle',
        'logoalt',
    ];

    /** @var string Component whose settings form the theme section. */
    public const THEME_COMPONENT = 'theme_ltq';

    /**
     * Whether a setting is on the allowlist.
     *
     * @param string $component Component, core for the main configuration.
     * @param string $name Setting name.
     * @return bool
     */
    public static function allows_setting(string $component, string $name): bool {
        return array_key_exists($component . '/' . $name, self::SETTINGS);
    }

    /**
     * Allowed stored values of a setting, null if the admin setting decides alone.
     *
     * @param string $component Component.
     * @param string $name Setting name.
     * @return string[]|null
     */
    public static function allowed_values(string $component, string $name): ?array {
        return self::SETTINGS[$component . '/' . $name] ?? null;
    }

    /**
     * Whether a list setting may only grow, so that a preset never reveals data the site hides.
     *
     * @param string $component Component.
     * @param string $name Setting name.
     * @return bool
     */
    public static function is_grow_only(string $component, string $name): bool {
        return in_array($component . '/' . $name, self::GROW_ONLY, true);
    }

    /**
     * Language string of the warning for a setting whose change cannot be fully undone, null for none.
     *
     * @param string $component Component.
     * @param string $name Setting name.
     * @return string|null
     */
    public static function irreversible_warning(string $component, string $name): ?string {
        return self::IRREVERSIBLE[$component . '/' . $name] ?? null;
    }

    /**
     * Whether a stored value is allowed for a setting by the restrictions of this list.
     *
     * @param string $component Component.
     * @param string $name Setting name.
     * @param string $value Stored value.
     * @return bool
     */
    public static function allows_value(string $component, string $name, string $value): bool {
        $allowed = self::allowed_values($component, $name);
        return $allowed === null || in_array($value, $allowed, true);
    }

    /**
     * All allowed settings as pairs of component and name.
     *
     * @return array[] Each with keys component and name.
     */
    public static function settings(): array {
        $result = [];
        foreach (array_keys(self::SETTINGS) as $address) {
            [$component, $name] = explode('/', $address, 2);
            $result[] = ['component' => $component, 'name' => $name];
        }
        return $result;
    }

    /**
     * Whether a plugin may be switched by a preset.
     *
     * @param string $component Frankenstyle component.
     * @return bool
     */
    public static function allows_plugin(string $component): bool {
        return in_array($component, self::PLUGINS, true);
    }

    /**
     * Plugins that may be switched.
     *
     * @return string[]
     */
    public static function plugins(): array {
        return self::PLUGINS;
    }

    /**
     * Whether a setting of theme_ltq may be set.
     *
     * @param string $name Setting name.
     * @return bool
     */
    public static function allows_theme_setting(string $name): bool {
        return in_array($name, self::THEME, true);
    }

    /**
     * Settings of theme_ltq that may be set.
     *
     * @return string[]
     */
    public static function theme_settings(): array {
        return self::THEME;
    }
}
