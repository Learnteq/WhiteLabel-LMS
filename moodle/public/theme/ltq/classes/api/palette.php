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

namespace theme_ltq\api;

use theme_ltq\local\tokens\brand;
use theme_ltq\local\tokens\color;
use theme_ltq\local\tokens\model;

/**
 * Public read access to the colour tokens of the site, including the brand colour (ADR-0014).
 *
 * Other plugins, for example the page builder, use it to check contrast on the values that the theme actually
 * renders in light and dark mode. Token names are the CSS names without the leading dashes, for example
 * ltq-color-surface-default.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class palette {
    /** @var string[] Modes the palette knows. */
    public const MODES = model::MODES;

    /** @var array|null Resolved token set of the current brand colour, per request. */
    private static ?array $set = null;

    /** @var model|null Token model, per request. */
    private static ?model $model = null;

    /**
     * Hex value of a colour token in a mode.
     *
     * @param string $token CSS name without leading dashes, for example ltq-color-text-default.
     * @param string $mode light or dark.
     * @return string|null Hex colour (#rrggbb or #rrggbbaa), null if the token is unknown or not a colour.
     */
    public static function colour(string $token, string $mode): ?string {
        if (!in_array($mode, self::MODES, true)) {
            return null;
        }
        [$model, $set] = self::load();
        foreach (array_keys($set) as $path) {
            if (model::css_name($path) === '--' . $token) {
                try {
                    return $model->hex_of($set, $path, $mode);
                } catch (\moodle_exception $e) {
                    return null;
                }
            }
        }
        return null;
    }

    /**
     * Reset the per request values, after the brand colour changed or in tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$set = null;
        self::$model = null;
    }

    /**
     * Token model and the token set with the configured brand colour.
     *
     * @return array Model and token set.
     */
    private static function load(): array {
        if (self::$set === null) {
            self::$model = model::load();
            self::$set = self::$model->get_tokens();
            $brandcolour = (string) get_config('theme_ltq', 'brandcolour');
            if ($brandcolour !== '' && color::is_valid_hex($brandcolour)) {
                $result = (new brand(self::$model))->compute($brandcolour);
                if ($result['ok']) {
                    self::$set = $result['set'];
                }
            }
        }
        return [self::$model, self::$set];
    }
}
