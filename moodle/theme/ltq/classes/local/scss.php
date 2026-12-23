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

use theme_ltq\local\tokens\brand;
use theme_ltq\local\tokens\color;

/**
 * Assembly of the theme SCSS (callbacks pre, main, extra and precompiled of config.php).
 *
 * Order: Boost, tokens, bridges (feature detected), base and components of the theme, then the brand layer and the
 * validated additional SCSS. Brand layer and tokens are plain CSS (custom properties only), so a brand change cannot
 * break the compilation (ADR-0014 decision 4).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scss {
    /** @var array<string, string> Font choices and their font stacks. */
    public const FONTS = [
        'inter' => 'var(--ltq-g-font-family-sans)',
        'atkinson' => 'var(--ltq-g-font-family-readable)',
        'noto' => '"Noto Sans", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
        'system' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif',
    ];

    /**
     * Partials of the theme in the order they are compiled.
     *
     * @return string[] Names below scss/ltq without underscore and extension.
     */
    public static function partials(): array {
        $partials = ['fonts', 'tokens'];
        if (compat::has_react_design_system()) {
            $partials[] = 'bridge-mds';
        }
        // Boost brings its own dark styles where the core colour mode exists, whether it is switched on or not.
        if (!compat::has_core_colour_mode()) {
            $partials[] = 'boost-dark';
        }
        return array_merge(
            $partials,
            [
                'base', 'boost', 'status', 'components', 'course', 'surfaces',
                'assign', 'editor', 'appearance', 'responsive', 'motion',
            ]
        );
    }

    /**
     * Main SCSS: Boost with its default preset, then the partials of the theme.
     *
     * @param \theme_config $theme Theme config.
     * @return string
     */
    public static function main(\theme_config $theme): string {
        global $CFG;
        require_once($CFG->dirroot . '/theme/boost/lib.php');
        $boosttheme = clone $theme;
        $boosttheme->settings = clone ($theme->settings ?? new \stdClass());
        $boosttheme->settings->preset = 'default.scss';
        $scss = theme_boost_get_main_scss_content($boosttheme);
        foreach (self::partials() as $partial) {
            $scss .= "\n@import \"ltq/{$partial}\";";
        }
        return $scss . "\n";
    }

    /**
     * Pre SCSS: compile time variables of Bootstrap that follow the brand.
     *
     * @param \theme_config $theme Theme config.
     * @return string
     */
    public static function pre(\theme_config $theme): string {
        $primary = '#4164ed';
        $brandcolour = (string) ($theme->settings->brandcolour ?? '');
        if ($brandcolour !== '' && color::is_valid_hex($brandcolour)) {
            $result = (new brand())->compute($brandcolour);
            if ($result['ok']) {
                $primary = $result['conformant']['light'];
            }
        }
        return "\$primary: {$primary};\n";
    }

    /**
     * Brand layer: tokens computed from the brand colour and the chosen font, as plain CSS.
     *
     * @param \theme_config $theme Theme config.
     * @return string
     */
    public static function brand_css(\theme_config $theme): string {
        $css = '';
        $brandcolour = (string) ($theme->settings->brandcolour ?? '');
        if ($brandcolour !== '' && color::is_valid_hex($brandcolour)) {
            $result = (new brand())->compute($brandcolour);
            $css .= $result['ok'] ? $result['css'] : '';
        }
        $font = (string) ($theme->settings->fontfamily ?? 'inter');
        if ($font !== 'inter' && isset(self::FONTS[$font])) {
            $css .= ":root {\n    --ltq-font-family-body: " . self::FONTS[$font] . ";\n    --ltq-font-family-heading: "
                . self::FONTS[$font] . ";\n}\n";
        }
        return $css;
    }

    /**
     * Extra SCSS: brand layer and the validated additional SCSS.
     *
     * The stored additional SCSS is checked again before it is compiled (QA-T0.1.0-002), because it may have been
     * set without the admin form (config.php, CLI) or stop compiling after an upgrade. Code with an error is left
     * out, so tokens, theme and brand layer still compile; the error is kept for the admin (status check and
     * settings page, US-E12-015 AK3, AK4).
     *
     * @param \theme_config $theme Theme config.
     * @return string
     */
    public static function extra(\theme_config $theme): string {
        $scss = self::brand_css($theme) . login_background::css($theme);
        $custom = (string) ($theme->settings->customscss ?? '');
        if (trim($custom) !== '' && self::custom_scss_error($theme, $custom) === null) {
            $scss .= "\n" . $custom . "\n";
        }
        return $scss;
    }

    /**
     * Error of the stored additional SCSS, checked once per code, brand, font and code base.
     *
     * @param \theme_config $theme Theme config.
     * @param string $code Additional SCSS.
     * @return string|null Error message, or null if the code is valid.
     */
    public static function custom_scss_error(\theme_config $theme, string $code): ?string {
        global $CFG;
        $key = sha1(implode('|', [
            $code,
            $CFG->allversionshash ?? '',
            (string) ($theme->settings->brandcolour ?? ''),
            (string) ($theme->settings->fontfamily ?? ''),
        ]));
        $state = self::custom_scss_state();
        if ($state !== null && $state['key'] === $key) {
            return $state['error'];
        }
        $error = (new scss_validator())->validate($code);
        set_config('customscssstate', json_encode(['key' => $key, 'error' => $error, 'time' => time()]), 'theme_ltq');
        return $error;
    }

    /**
     * Result of the last check of the stored additional SCSS.
     *
     * @return array{key: string, error: ?string, time: int}|null
     */
    public static function custom_scss_state(): ?array {
        $state = json_decode((string) get_config('theme_ltq', 'customscssstate'), true);
        if (!is_array($state) || !isset($state['key'], $state['time'])) {
            return null;
        }
        return [
            'key' => (string) $state['key'],
            'error' => isset($state['error']) ? (string) $state['error'] : null,
            'time' => (int) $state['time'],
        ];
    }

    /**
     * Error of the stored additional SCSS as found by the last compilation, if it is still stored.
     *
     * @return array{error: string, time: int}|null
     */
    public static function custom_scss_failure(): ?array {
        $code = (string) get_config('theme_ltq', 'customscss');
        $state = self::custom_scss_state();
        if (trim($code) === '' || $state === null || $state['error'] === null) {
            return null;
        }
        return ['error' => $state['error'], 'time' => $state['time']];
    }

    /**
     * Precompiled fallback CSS of the theme, appended to the precompiled CSS of Boost when the SCSS compilation
     * fails (US-E12-015 AK4). The partials of the theme are plain CSS, so they serve as fallback directly.
     * The additional SCSS is left out on purpose: it may be the reason of the failure.
     *
     * @param \theme_config|null $theme Theme config.
     * @return string
     */
    public static function precompiled(?\theme_config $theme = null): string {
        $css = '';
        foreach (self::partials() as $partial) {
            $file = dirname(__DIR__, 2) . "/scss/ltq/_{$partial}.scss";
            if (is_readable($file)) {
                $css .= preg_replace('#^\s*//.*$#m', '', file_get_contents($file)) . "\n";
            }
        }
        if ($theme) {
            $css .= self::brand_css($theme) . login_background::css($theme);
        }
        return $css;
    }
}
