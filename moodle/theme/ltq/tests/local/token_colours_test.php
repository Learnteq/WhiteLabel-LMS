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
 * Colours of the theme SCSS come from the token file only (US-E12-001 AK1).
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class token_colours_test extends \basic_testcase {
    /** @var string Hex colour literal. */
    private const HEX = '~#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})(?![\w-])~';

    /**
     * No SCSS partial except the token file contains a hex colour literal outside of comments.
     */
    public function test_no_hex_literals_outside_token_file(): void {
        $this->assertMatchesRegularExpression(self::HEX, 'color: #1d2125;');
        $files = glob(dirname(__DIR__, 2) . '/scss/ltq/*.scss');
        $this->assertNotEmpty($files);
        $found = [];
        foreach ($files as $file) {
            if (basename($file) === '_tokens.scss') {
                continue;
            }
            $scss = preg_replace(['~/\*.*?\*/~s', '~(?<!:)//.*$~m'], '', file_get_contents($file));
            if (preg_match_all(self::HEX, $scss, $matches)) {
                $found[basename($file)] = $matches[0];
            }
        }
        $this->assertSame([], $found);
    }
}
