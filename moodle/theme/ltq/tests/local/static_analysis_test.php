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
 * Static checks of the theme code: feature detection instead of version numbers, no Bootstrap 4 compatibility classes or
 * attributes (US-E12-010 AK1, AK5).
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class static_analysis_test extends \basic_testcase {
    /** @var string Version numbers of the core. */
    private const VERSION = '~\$CFG->(version|release|branch)\b~';

    /** @var string Classes and attributes of the Bootstrap 4 compatibility layer (data-target alone is used by drawers). */
    private const BOOTSTRAP4 = '~data-(toggle|dismiss|ride|spy)\s*=|(?<![\w-])((m|p)[lr]-((sm|md|lg|xl)-)?([0-5]|auto)'
        . '|(float|text)-((sm|md|lg|xl)-)?(left|right)|sr-only(-focusable)?|no-gutters|btn-block|custom-(select|control)'
        . '|badge-(primary|secondary|success|danger|warning|info|light|dark)|font-weight-(bold|normal|light))(?![\w-])~';

    /**
     * No version comparison outside of the compatibility layer.
     */
    public function test_no_version_numbers_outside_compat(): void {
        $this->assertMatchesRegularExpression(self::VERSION, 'if ($CFG->branch >= 502) {');
        $this->assertSame([], self::find(self::VERSION, ['php'], ['classes/local/compat.php']));
    }

    /**
     * No Bootstrap 4 classes or attributes in templates, JavaScript and SCSS.
     */
    public function test_no_bootstrap4(): void {
        foreach (['<a data-toggle="tab">', 'class="ml-2"', '.float-left {', 'class="sr-only"'] as $sample) {
            $this->assertMatchesRegularExpression(self::BOOTSTRAP4, $sample);
        }
        $this->assertSame([], self::find(self::BOOTSTRAP4, ['mustache', 'js', 'scss'], []));
    }

    /**
     * Matches of a pattern in the files of the theme, without comments, tests and built JavaScript.
     *
     * @param string $pattern Regular expression.
     * @param string[] $extensions File extensions.
     * @param string[] $skip Paths relative to the theme that are not checked.
     * @return array Relative path to matches.
     */
    private static function find(string $pattern, array $extensions, array $skip): array {
        $root = dirname(__DIR__, 2);
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if (!in_array($file->getExtension(), $extensions) || in_array($path, $skip)) {
                continue;
            }
            if (preg_match('~^(tests|amd/build)/~', $path)) {
                continue;
            }
            $code = preg_replace(['~\{\{!.*?\}\}~s', '~/\*.*?\*/~s', '~(?<![:\'"])//.*$~m'], '', file_get_contents($file));
            if (preg_match_all($pattern, $code, $matches)) {
                $found[$path] = $matches[0];
            }
        }
        return $found;
    }
}
