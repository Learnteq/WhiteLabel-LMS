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

namespace theme_ltq\local\tokens;

/**
 * Colour functions of the token system: sRGB, OKLCH, WCAG 2 contrast and tone scales.
 *
 * The functions follow the token build of the design system (design/tools/lib/color.mjs) so that
 * the theme computes exactly the same scales and contrast values as the design build.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class color {
    /** @var array<string, float> Lightness (OKLCH L) of each step of a tone scale. */
    public const SCALE_STEPS = [
        '50' => 0.975, '100' => 0.948, '200' => 0.9, '300' => 0.83, '400' => 0.735, '500' => 0.645,
        '600' => 0.56, '700' => 0.49, '800' => 0.42, '900' => 0.36, '950' => 0.28,
    ];

    /** @var array<string, float> Relative chroma of each step of a tone scale. */
    private const CHROMA_CURVE = [
        '50' => 0.14, '100' => 0.24, '200' => 0.42, '300' => 0.66, '400' => 0.88, '500' => 1,
        '600' => 1, '700' => 0.92, '800' => 0.8, '900' => 0.68, '950' => 0.55,
    ];

    /**
     * Whether a value is a colour in the form #rgb or #rrggbb, as accepted from administrators.
     *
     * @param string $value The value to check.
     * @return bool
     */
    public static function is_valid_hex(string $value): bool {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value));
    }

    /**
     * Parse a hex colour (#rgb, #rgba, #rrggbb, #rrggbbaa).
     *
     * @param string $hex The colour.
     * @return array{r: float, g: float, b: float, a: float} Channels 0 to 255 and alpha 0 to 1.
     * @throws \InvalidArgumentException If the value is no hex colour.
     */
    public static function parse_hex(string $hex): array {
        $h = ltrim(trim($hex), '#');
        if (strlen($h) === 3 || strlen($h) === 4) {
            $h = implode('', array_map(fn($c) => $c . $c, str_split($h)));
        }
        if (!preg_match('/^[0-9a-f]{6}([0-9a-f]{2})?$/i', $h)) {
            throw new \InvalidArgumentException('Invalid colour: ' . $hex);
        }
        $n = fn(int $i): float => (float) hexdec(substr($h, $i, 2));
        return ['r' => $n(0), 'g' => $n(2), 'b' => $n(4), 'a' => strlen($h) === 8 ? $n(6) / 255 : 1.0];
    }

    /**
     * Format channels as lower case hex colour; alpha is added only when below 1.
     *
     * @param array $c Channels r, g, b (0 to 255) and optional a (0 to 1).
     * @return string
     */
    public static function to_hex(array $c): string {
        $f = fn(float $v): string => str_pad(dechex((int) round(min(255, max(0, $v)))), 2, '0', STR_PAD_LEFT);
        $a = $c['a'] ?? 1;
        return '#' . $f($c['r']) . $f($c['g']) . $f($c['b']) . ($a < 1 ? $f($a * 255) : '');
    }

    /**
     * Composite a translucent colour over an opaque background.
     *
     * @param string|array $fg Foreground.
     * @param string|array $bg Background.
     * @return array Opaque channels.
     */
    public static function composite(string|array $fg, string|array $bg): array {
        $f = is_string($fg) ? self::parse_hex($fg) : $fg;
        $b = is_string($bg) ? self::parse_hex($bg) : $bg;
        $a = $f['a'] ?? 1;
        return [
            'r' => $f['r'] * $a + $b['r'] * (1 - $a),
            'g' => $f['g'] * $a + $b['g'] * (1 - $a),
            'b' => $f['b'] * $a + $b['b'] * (1 - $a),
            'a' => 1.0,
        ];
    }

    /**
     * Linearise an sRGB channel.
     *
     * @param float $v Channel 0 to 255.
     * @return float
     */
    private static function lin(float $v): float {
        $v /= 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }

    /**
     * Gamma encode a linear channel.
     *
     * @param float $v Linear value 0 to 1.
     * @return float Channel 0 to 255.
     */
    private static function gam(float $v): float {
        return 255 * ($v <= 0.0031308 ? 12.92 * $v : 1.055 * $v ** (1 / 2.4) - 0.055);
    }

    /**
     * Cube root that keeps the sign.
     *
     * @param float $v Value.
     * @return float
     */
    private static function cbrt(float $v): float {
        return $v < 0 ? -((-$v) ** (1 / 3)) : $v ** (1 / 3);
    }

    /**
     * Relative luminance after WCAG 2.
     *
     * @param string|array $c Colour.
     * @return float
     */
    public static function luminance(string|array $c): float {
        $c = is_string($c) ? self::parse_hex($c) : $c;
        return 0.2126 * self::lin($c['r']) + 0.7152 * self::lin($c['g']) + 0.0722 * self::lin($c['b']);
    }

    /**
     * Contrast ratio after WCAG 2. A translucent foreground is composited over the background.
     *
     * @param string|array $fg Foreground.
     * @param string|array $bg Background.
     * @return float
     */
    public static function contrast(string|array $fg, string|array $bg): float {
        $b = is_string($bg) ? self::parse_hex($bg) : $bg;
        $f = self::composite($fg, $b);
        $l1 = self::luminance($f);
        $l2 = self::luminance($b);
        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /**
     * Convert sRGB to OKLCH.
     *
     * @param string|array $c Colour.
     * @return array{l: float, c: float, h: float}
     */
    public static function rgb_to_oklch(string|array $c): array {
        $c = is_string($c) ? self::parse_hex($c) : $c;
        $r = self::lin($c['r']);
        $g = self::lin($c['g']);
        $b = self::lin($c['b']);
        $l = self::cbrt(0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b);
        $m = self::cbrt(0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b);
        $s = self::cbrt(0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b);
        $ll = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
        $aa = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $bb = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
        $h = rad2deg(atan2($bb, $aa));
        if ($h < 0) {
            $h += 360;
        }
        return ['l' => $ll, 'c' => hypot($aa, $bb), 'h' => $h];
    }

    /**
     * Convert OKLCH to linear sRGB.
     *
     * @param float $ll Lightness.
     * @param float $cc Chroma.
     * @param float $hh Hue in degrees.
     * @return float[] Linear r, g, b.
     */
    private static function oklch_to_linear(float $ll, float $cc, float $hh): array {
        $a = $cc * cos(deg2rad($hh));
        $b = $cc * sin(deg2rad($hh));
        $l = ($ll + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($ll - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($ll - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;
        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }

    /**
     * Whether linear channels lie within the sRGB gamut.
     *
     * @param float[] $rgb Linear channels.
     * @return bool
     */
    private static function in_gamut(array $rgb): bool {
        foreach ($rgb as $v) {
            if ($v < -1e-4 || $v > 1 + 1e-4) {
                return false;
            }
        }
        return true;
    }

    /**
     * Convert OKLCH to hex; chroma is reduced until the colour lies within sRGB.
     *
     * @param float $l Lightness.
     * @param float $c Chroma.
     * @param float $h Hue in degrees.
     * @return string
     */
    public static function oklch_to_hex(float $l, float $c, float $h): string {
        $lo = 0.0;
        $hi = $c;
        $rgb = self::oklch_to_linear($l, $c, $h);
        if (!self::in_gamut($rgb)) {
            for ($i = 0; $i < 24; $i++) {
                $mid = ($lo + $hi) / 2;
                if (self::in_gamut(self::oklch_to_linear($l, $mid, $h))) {
                    $lo = $mid;
                } else {
                    $hi = $mid;
                }
            }
            $rgb = self::oklch_to_linear($l, $lo, $h);
        }
        [$r, $g, $b] = array_map(fn(float $v): float => self::gam(min(1, max(0, $v))), $rgb);
        return self::to_hex(['r' => $r, 'g' => $g, 'b' => $b]);
    }

    /**
     * Tone scale 50 to 950 from a brand colour. The brand colour replaces the step of the nearest lightness.
     *
     * @param string $anchor Brand colour as hex.
     * @return array{steps: array<string, string>, anchorstep: string}
     */
    public static function scale(string $anchor): array {
        $o = self::rgb_to_oklch($anchor);
        $h = $o['h'];
        $c = max($o['c'], 0.02);
        $anchorhex = self::to_hex(self::parse_hex($anchor));
        $anchorstep = '500';
        foreach (self::SCALE_STEPS as $step => $l) {
            if (abs($l - $o['l']) < abs(self::SCALE_STEPS[$anchorstep] - $o['l'])) {
                $anchorstep = (string) $step;
            }
        }
        $steps = [];
        foreach (self::SCALE_STEPS as $step => $l) {
            $steps[(string) $step] = (string) $step === $anchorstep
                ? $anchorhex
                : self::oklch_to_hex($l, $c * self::CHROMA_CURVE[$step], $h);
        }
        return ['steps' => $steps, 'anchorstep' => $anchorstep];
    }

    /**
     * Channel values for Bootstrap variables such as --bs-primary-rgb.
     *
     * @param string $hex Colour.
     * @return string For example "65, 100, 237".
     */
    public static function rgb_triplet(string $hex): string {
        $c = self::parse_hex($hex);
        return (int) $c['r'] . ', ' . (int) $c['g'] . ', ' . (int) $c['b'];
    }
}
