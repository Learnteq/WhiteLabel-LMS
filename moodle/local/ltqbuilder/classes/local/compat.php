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
}
