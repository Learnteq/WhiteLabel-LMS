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
 * Personal appearance: text size, easier to read font and reduced motion (US-E01-008, US-E18-008 AK1, US-E12-004 AK1).
 *
 * The choices are user preferences, so they apply on every device (AK3). Without a choice nothing is stored and the
 * page follows the site and the device (prefers-reduced-motion, prefers-color-scheme), which fulfils AK2 without a
 * stored default. The choices are rendered as attributes of the html element; the tokens of the theme react to them.
 * The colour mode keeps its own layer (colour_mode).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class appearance {
    /** @var string Preference of the text size in percent. */
    public const PREF_FONTSCALE = 'theme_ltq_fontscale';

    /** @var string Preference of the easier to read font (1) or the font of the site (0). */
    public const PREF_READABLEFONT = 'theme_ltq_readablefont';

    /** @var string Preference of the motion: follow the system or reduce. */
    public const PREF_MOTION = 'theme_ltq_motion';

    /** @var string[] Text sizes in percent. */
    public const FONTSCALES = ['100', '125', '150'];

    /** @var string[] Font choices: the font of the site or Atkinson Hyperlegible. */
    public const FONTS = ['0', '1'];

    /** @var string[] Motion choices. */
    public const MOTIONS = ['system', 'reduce'];

    /** @var array Preferences with their choices and default. */
    public const PREFERENCES = [
        self::PREF_FONTSCALE => ['choices' => self::FONTSCALES, 'default' => '100'],
        self::PREF_READABLEFONT => ['choices' => self::FONTS, 'default' => '0'],
        self::PREF_MOTION => ['choices' => self::MOTIONS, 'default' => 'system'],
    ];

    /**
     * Whether a value is a valid choice of a preference.
     *
     * @param string $preference Name of the preference.
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_valid(string $preference, mixed $value): bool {
        return isset(self::PREFERENCES[$preference]) && is_string($value)
            && in_array($value, self::PREFERENCES[$preference]['choices'], true);
    }

    /**
     * Current choices of a user; the defaults for people who are not logged in, guests or without a choice.
     *
     * @param int|null $userid User id, the current user by default.
     * @return array Preference name => value.
     */
    public static function get(?int $userid = null): array {
        global $USER;
        $userid = $userid ?? (int) ($USER->id ?? 0);
        $values = [];
        foreach (self::PREFERENCES as $name => $definition) {
            $value = null;
            if ($userid && !isguestuser($userid)) {
                $value = get_user_preferences($name, null, $userid);
            }
            $values[$name] = self::is_valid($name, $value) ? $value : $definition['default'];
        }
        return $values;
    }

    /**
     * Store a choice. The default is stored as removal of the preference.
     *
     * @param string $preference Name of the preference.
     * @param string $value Value.
     * @param int|null $userid User id, the current user by default.
     * @throws \InvalidArgumentException On an unknown preference or value.
     */
    public static function set(string $preference, string $value, ?int $userid = null): void {
        global $USER;
        if (!self::is_valid($preference, $value)) {
            throw new \InvalidArgumentException('Unknown appearance choice: ' . $preference);
        }
        $userid = $userid ?? (int) $USER->id;
        if ($value === self::PREFERENCES[$preference]['default']) {
            unset_user_preference($preference, $userid);
            return;
        }
        set_user_preference($preference, $value, $userid);
    }

    /**
     * Attributes of the html element for the choices of the current user.
     *
     * @return array Attribute => value.
     */
    public static function html_attributes(): array {
        $values = self::get();
        return [
            'data-ltq-fontscale' => $values[self::PREF_FONTSCALE],
            'data-ltq-font' => $values[self::PREF_READABLEFONT] === '1' ? 'readable' : 'theme',
            'data-ltq-motion' => $values[self::PREF_MOTION],
        ];
    }

    /**
     * Definition of the user preferences for theme_ltq_user_preferences().
     *
     * @return array[]
     */
    public static function user_preferences(): array {
        $preferences = [];
        foreach (self::PREFERENCES as $name => $definition) {
            $preferences[$name] = [
                'type' => PARAM_ALPHANUM,
                'null' => NULL_NOT_ALLOWED,
                'choices' => $definition['choices'],
                'default' => $definition['default'],
                'permissioncallback' => [\core_user::class, 'is_current_user'],
            ];
        }
        return $preferences;
    }

    /**
     * Readable label of a stored value, for the privacy export.
     *
     * @param string $preference Name of the preference.
     * @param string $value Value.
     * @return string
     */
    public static function label(string $preference, string $value): string {
        return match ($preference) {
            self::PREF_FONTSCALE => $value,
            self::PREF_READABLEFONT => get_string(
                $value === '1' ? 'appearance:font:readable' : 'appearance:font:theme',
                'theme_ltq'
            ),
            default => get_string('appearance:motion:' . $value, 'theme_ltq'),
        };
    }
}
