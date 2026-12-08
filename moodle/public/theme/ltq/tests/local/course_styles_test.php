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

use theme_ltq\api\palette;
use theme_ltq\local\tokens\color;

/**
 * Tests of the partials of the course page and the responsive layout (theme_ltq 0.2.0).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class course_styles_test extends \advanced_testcase {
    /**
     * Content of a partial of the theme.
     *
     * @param string $name Partial name without underscore and extension.
     * @return string
     */
    private static function partial(string $name): string {
        return file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_' . $name . '.scss');
    }

    /**
     * Both partials are part of the stylesheet on every branch, before the reduced motion rules.
     */
    public function test_partials_included(): void {
        $partials = scss::partials();
        $this->assertContains('course', $partials);
        $this->assertContains('responsive', $partials);
        $this->assertLessThan(array_search('motion', $partials), array_search('responsive', $partials));
    }

    /**
     * Colours come from tokens only, with logical properties and without !important.
     */
    public function test_rules(): void {
        foreach (['course', 'responsive'] as $name) {
            $css = preg_replace('~/\*.*?\*/~s', '', self::partial($name));
            $css = preg_replace('~^//.*$~m', '', $css);
            $this->assertDoesNotMatchRegularExpression('~#[0-9a-fA-F]{3,8}\b~', $css, $name);
            $this->assertStringNotContainsString('!important', $css, $name);
            $this->assertDoesNotMatchRegularExpression('~(margin|padding)-(left|right)|\b(left|right):~', $css, $name);
        }
    }

    /**
     * Muted text of dimmed activities in the course index and the texts of the new components reach 4.5:1 on their
     * surfaces in light and dark mode.
     */
    public function test_contrast(): void {
        $this->resetAfterTest();
        palette::reset();
        $pairs = [
            ['ltq-color-text-muted', 'ltq-color-surface-default'],
            ['ltq-color-text-muted', 'ltq-color-surface-page'],
            ['ltq-color-text-default', 'ltq-color-surface-raised'],
            ['ltq-color-text-default', 'ltq-color-surface-sunken'],
            ['ltq-color-feedback-success-text', 'ltq-color-surface-default'],
            ['ltq-color-feedback-danger-text', 'ltq-color-surface-default'],
        ];
        foreach (['light', 'dark'] as $mode) {
            foreach ($pairs as [$text, $surface]) {
                $ratio = color::contrast(palette::colour($text, $mode), palette::colour($surface, $mode));
                $this->assertGreaterThanOrEqual(4.5, $ratio, "{$text} on {$surface} ({$mode})");
            }
        }
        $this->assertStringContainsString(
            '.courseindex .courseindex-item.dimmed:not(.pageitem) .courseindex-link',
            self::partial('course')
        );
    }

    /**
     * Rules of a partial in order of appearance.
     *
     * @param string $name Partial name without underscore and extension.
     * @return array[] Each with the selectors and the declarations of one rule.
     */
    private static function rules(string $name): array {
        $css = preg_replace('~/\*.*?\*/~s', '', self::partial($name));
        $css = preg_replace('~^//.*$~m', '', $css);
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $matches, PREG_SET_ORDER);
        $rules = [];
        foreach ($matches as [, $selectors, $body]) {
            $declarations = [];
            foreach (array_filter(array_map('trim', explode(';', $body))) as $declaration) {
                [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                $declarations[$property] = $value;
            }
            $rules[] = [
                'selectors' => array_map('trim', explode(',', trim($selectors))),
                'declarations' => $declarations,
            ];
        }
        return $rules;
    }

    /**
     * Switches keep their shape (QA-TH0.2.0-001): the 24 px rule for check boxes must not make them square. A rule
     * for switches with higher specificity follows the square rule and sets a width of twice the height, the padding
     * and the negative margin follow the width.
     */
    public function test_switches_keep_their_shape(): void {
        $rules = self::rules('responsive');
        $find = function (string $selector) use ($rules): ?int {
            foreach ($rules as $index => $rule) {
                if (in_array($selector, $rule['selectors'], true)) {
                    return $index;
                }
            }
            return null;
        };
        $square = $find('#page-content .form-check-input');
        $switch = $find('#page-content .form-switch .form-check-input');
        $this->assertNotNull($square);
        $this->assertNotNull($switch, 'Switches need their own size rule.');
        $this->assertGreaterThan($square, $switch);
        $declarations = $rules[$switch]['declarations'];
        $this->assertSame('calc(2 * var(--ltq-size-target-min))', $declarations['inline-size']);
        $this->assertSame('var(--ltq-size-target-min)', $declarations['block-size']);
        $this->assertContains('#page-mod-assign-grader .form-switch .form-check-input', $rules[$switch]['selectors']);

        $padding = $find('#page-content .form-check.form-switch:has(> .form-check-input)');
        $this->assertNotNull($padding);
        $this->assertGreaterThan($find('#page-content .form-check:has(> .form-check-input)'), $padding);
        $this->assertStringContainsString(
            '2 * var(--ltq-size-target-min)',
            $rules[$padding]['declarations']['padding-inline-start']
        );

        $margin = $find('#page-content .form-switch > .form-check-input');
        $this->assertNotNull($margin);
        $this->assertGreaterThan($find('#page-content .form-check > .form-check-input'), $margin);
        $this->assertStringContainsString(
            '2 * var(--ltq-size-target-min)',
            $rules[$margin]['declarations']['margin-inline-start']
        );
    }
}
