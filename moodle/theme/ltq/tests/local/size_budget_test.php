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
 * Size budgets of the theme, measured with gzip (US-E12-009 AK1): the CSS that theme_ltq adds to Boost and all of its
 * JavaScript modules, which is at least the initially loaded JavaScript of any page.
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class size_budget_test extends \advanced_testcase {
    /** @var int Budget of the additional CSS in bytes (gzip). */
    private const CSS_BUDGET = 60 * 1024;

    /** @var int Budget of the JavaScript in bytes (gzip). */
    private const JS_BUDGET = 40 * 1024;

    /**
     * The compiled CSS of theme_ltq is at most the budget larger than the compiled CSS of Boost.
     */
    public function test_additional_css_within_budget(): void {
        $this->resetAfterTest();
        $additional = self::compiled_size('ltq') - self::compiled_size('boost');
        // The sheet of theme_ltq contains Boost, so a difference of 0 or less means that nothing was measured.
        $this->assertGreaterThan(0, $additional);
        $this->assertLessThanOrEqual(self::CSS_BUDGET, $additional);
    }

    /**
     * The built modules and the script of the head are within the budget.
     */
    public function test_javascript_within_budget(): void {
        $root = dirname(__DIR__, 2);
        $files = array_merge(glob($root . '/amd/build/*.min.js'), glob($root . '/js/*.js'));
        $this->assertNotEmpty($files);
        $size = array_sum(array_map(fn($file) => strlen(gzencode(file_get_contents($file))), $files));
        $this->assertLessThanOrEqual(self::JS_BUDGET, $size);
    }

    /**
     * Gzip size of the compiled CSS of a theme.
     *
     * @param string $name Theme name.
     * @return int
     */
    private static function compiled_size(string $name): int {
        $theme = \theme_config::load($name);
        $css = (new \ReflectionMethod($theme, 'get_css_content_from_scss'))->invoke($theme, false);
        self::assertNotEmpty($css, $name);
        return strlen(gzencode($css));
    }
}
