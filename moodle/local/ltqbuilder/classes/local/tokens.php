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
 * Design tokens the builder offers and their colours in light and dark mode (US-E18-007, rule R02).
 *
 * Builder documents never contain colours. They contain token names from fixed enumerations, which the blocks
 * render as classes; the stylesheet maps the classes to the custom properties of theme_ltq, always with a
 * fallback. Contrast is computed on the colours of theme_ltq including the brand colour when theme_ltq renders
 * the site, otherwise on the fallback values below, which are the default values of the design system.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tokens {
    /** @var string[] Modes the checks compute. */
    public const MODES = ['light', 'dark'];

    /** @var string[] Section backgrounds. */
    public const BACKGROUNDS = ['surface', 'surface-alt', 'brand', 'brand-subtle'];

    /** @var array Builder token => theme token for backgrounds and their text colours. */
    private const MAP = [
        'surface' => 'ltq-color-surface-default',
        'surface-alt' => 'ltq-color-surface-sunken',
        'brand' => 'ltq-color-action-primary-bg',
        'brand-subtle' => 'ltq-color-surface-selected',
        'text' => 'ltq-color-text-default',
        'text-heading' => 'ltq-color-text-heading',
        'text-link' => 'ltq-color-text-link',
        'text-on-brand' => 'ltq-color-action-primary-fg',
        'button-primary-bg' => 'ltq-color-action-primary-bg',
        'button-primary-fg' => 'ltq-color-action-primary-fg',
        'button-secondary-bg' => 'ltq-color-action-secondary-bg',
        'button-secondary-fg' => 'ltq-color-action-secondary-fg',
        'button-secondary-border' => 'ltq-color-action-secondary-border',
        'hero-overlay' => 'ltq-hero-overlay',
        'text-on-overlay' => 'ltq-g-color-neutral-0',
    ];

    /** @var array Fallback colours per builder token: light and dark. */
    private const FALLBACK = [
        'surface' => ['#ffffff', '#1a1e26'],
        'surface-alt' => ['#f1f3f6', '#10141a'],
        'brand' => ['#4164ed', '#84a5ff'],
        'brand-subtle' => ['#f3f7ff', '#122061'],
        'text' => ['#1a1e26', '#f1f3f6'],
        'text-heading' => ['#10141a', '#f8f9fb'],
        'text-link' => ['#3351cc', '#b0c6ff'],
        'text-on-brand' => ['#ffffff', '#10141a'],
        'button-primary-bg' => ['#4164ed', '#84a5ff'],
        'button-primary-fg' => ['#ffffff', '#10141a'],
        'button-secondary-bg' => ['#ffffff', '#262a33'],
        'button-secondary-fg' => ['#1a1e26', '#f8f9fb'],
        'button-secondary-border' => ['#c8ccd4', '#4a505a'],
        'hero-overlay' => ['#000000a6', '#000000a6'],
        'text-on-overlay' => ['#ffffff', '#ffffff'],
    ];

    /** @var array Minimum contrast per kind (WCAG 2.2: 1.4.3 text, 1.4.11 non-text). */
    public const THRESHOLDS = ['text' => 4.5, 'large' => 3.0, 'ui' => 3.0];

    /**
     * Text token on a section background.
     *
     * @param string $background Background token.
     * @return string
     */
    public static function text_on(string $background): string {
        return $background === 'brand' ? 'text-on-brand' : 'text';
    }

    /**
     * Link token on a section background. On the brand background links use the text colour and an underline.
     *
     * @param string $background Background token.
     * @return string
     */
    public static function link_on(string $background): string {
        return $background === 'brand' ? 'text-on-brand' : 'text-link';
    }

    /**
     * Colour of a builder token in a mode.
     *
     * @param string $token Builder token name.
     * @param string $mode light or dark.
     * @return string Hex colour, #rrggbb or #rrggbbaa.
     */
    public static function colour(string $token, string $mode): string {
        if (!isset(self::FALLBACK[$token])) {
            throw new \coding_exception('Unknown builder token ' . $token);
        }
        $theme = compat::theme_colour(self::MAP[$token], $mode);
        return $theme ?? self::FALLBACK[$token][$mode === 'dark' ? 1 : 0];
    }

    /**
     * Contrast ratio of two colours after compositing the foreground on the background (WCAG 2.2).
     *
     * @param string $fg Foreground hex colour, alpha allowed.
     * @param string $bg Background hex colour, alpha composited on white.
     * @return float
     */
    public static function contrast(string $fg, string $bg): float {
        $background = self::composite(self::parse($bg), [255, 255, 255, 1.0]);
        $foreground = self::composite(self::parse($fg), $background);
        $l1 = self::luminance($foreground);
        $l2 = self::luminance($background);
        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /**
     * Contrast of text on a translucent overlay above an unknown image: the lower value over a white and a black
     * image pixel (rule R06).
     *
     * @param string $text Text colour.
     * @param string $overlay Overlay colour with alpha.
     * @return float
     */
    public static function contrast_on_overlay(string $text, string $overlay): float {
        $results = [];
        foreach ([[255, 255, 255, 1.0], [0, 0, 0, 1.0]] as $pixel) {
            $bg = self::composite(self::parse($overlay), $pixel);
            $results[] = self::contrast($text, sprintf('#%02x%02x%02x', $bg[0], $bg[1], $bg[2]));
        }
        return min($results);
    }

    /**
     * Parse a hex colour.
     *
     * @param string $hex #rgb, #rrggbb or #rrggbbaa.
     * @return array Red, green, blue (0 to 255) and alpha (0 to 1).
     */
    private static function parse(string $hex): array {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $alpha = strlen($hex) === 8 ? hexdec(substr($hex, 6, 2)) / 255 : 1.0;
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $alpha];
    }

    /**
     * Composite a colour on an opaque background.
     *
     * @param array $fg Colour with alpha.
     * @param array $bg Opaque background.
     * @return array Opaque colour.
     */
    private static function composite(array $fg, array $bg): array {
        $a = $fg[3];
        return [
            (int) round($fg[0] * $a + $bg[0] * (1 - $a)),
            (int) round($fg[1] * $a + $bg[1] * (1 - $a)),
            (int) round($fg[2] * $a + $bg[2] * (1 - $a)),
            1.0,
        ];
    }

    /**
     * Relative luminance (WCAG 2.2).
     *
     * @param array $c Opaque colour.
     * @return float
     */
    private static function luminance(array $c): float {
        $channels = array_map(function (int $v): float {
            $s = $v / 255;
            return $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        }, array_slice($c, 0, 3));
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
