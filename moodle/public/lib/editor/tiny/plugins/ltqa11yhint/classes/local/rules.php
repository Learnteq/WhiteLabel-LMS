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

namespace tiny_ltqa11yhint\local;

/**
 * The check rules of the editor and their activation by the administration.
 *
 * The rules themselves run in the browser (amd/src/rules.js), because they need the content of the editor and the
 * computed colours. The server only decides which rules are active and hands the list to the editor.
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rules {
    /** @var string Images without alternative text and without the marking "decorative". */
    public const IMAGEALT = 'imagealt';

    /** @var string Skipped heading levels. */
    public const HEADINGS = 'headings';

    /** @var string Text contrast below 4.5:1, or 3:1 for large text, with inline colours. */
    public const CONTRAST = 'contrast';

    /** @var string Video and audio without a caption or subtitle track, also linked media files. */
    public const MEDIACAPTIONS = 'mediacaptions';

    /** @var string Links without a recognisable text. */
    public const LINKTEXT = 'linktext';

    /** @var string Tables without header cells. */
    public const TABLEHEADERS = 'tableheaders';

    /** @var string Name of the admin setting with the active rules. */
    public const SETTING = 'rules';

    /**
     * All rules in the order of the settings page and the result list.
     *
     * @return string[]
     */
    public static function all(): array {
        return [
            self::IMAGEALT,
            self::HEADINGS,
            self::CONTRAST,
            self::MEDIACAPTIONS,
            self::LINKTEXT,
            self::TABLEHEADERS,
        ];
    }

    /**
     * Default of the admin setting: every rule is active.
     *
     * @return array Rule name to 1.
     */
    public static function defaults(): array {
        return array_fill_keys(self::all(), 1);
    }

    /**
     * Rules switched on by the administration. Unknown names in the stored value are ignored, so that a rule removed
     * in a later version does not reach the editor. Without a stored value every rule is active.
     *
     * @return string[]
     */
    public static function enabled(): array {
        $stored = get_config('tiny_ltqa11yhint', self::SETTING);
        if ($stored === false || $stored === null) {
            return self::all();
        }
        $names = array_filter(array_map('trim', explode(',', (string) $stored)));
        return array_values(array_intersect(self::all(), $names));
    }

    /**
     * Store the active rules, for example from a test or a script of the operation. Unknown names are rejected.
     *
     * @param string[] $names Rule names.
     * @return void
     * @throws \coding_exception For unknown rule names.
     */
    public static function set_enabled(array $names): void {
        $unknown = array_diff($names, self::all());
        if ($unknown) {
            throw new \coding_exception('Unknown rule: ' . implode(', ', $unknown));
        }
        $ordered = array_values(array_intersect(self::all(), $names));
        set_config(self::SETTING, implode(',', $ordered), 'tiny_ltqa11yhint');
    }
}
