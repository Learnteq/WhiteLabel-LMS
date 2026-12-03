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
 * Tests of the styles of package 2 (theme_ltq 0.3.0): partials, dark mode of the core surfaces, logical properties.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class package2_styles_test extends \advanced_testcase {
    /**
     * Content of a partial.
     *
     * @param string $name Partial without underscore and extension.
     * @return string
     */
    private static function partial(string $name): string {
        return file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_' . $name . '.scss');
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * The new partials are compiled on every branch, before the responsive rules and the motion rules.
     */
    public function test_partials(): void {
        foreach ([false, true] as $core) {
            compat::override_for_testing(['corecolourmode' => $core, 'reactdesignsystem' => $core]);
            $partials = scss::partials();
            foreach (['assign', 'editor', 'appearance'] as $name) {
                $this->assertContains($name, $partials);
                $this->assertLessThan(array_search('responsive', $partials), array_search($name, $partials));
            }
            $this->assertSame('motion', end($partials));
        }
    }

    /**
     * The fixed colours of the core surfaces touched by package 2 are bound to tokens in the dark mode: the activity
     * chooser and the course editor of Boost 5.1 and 5.2 in _boost-dark.scss, the grader of mod_assign (all
     * branches) in _assign.scss.
     */
    public function test_dark_mode_of_core_surfaces(): void {
        $boostdark = self::partial('boost-dark');
        foreach (
            [
                '[data-bs-theme="dark"] .modchoosernav .nav-link',
                '[data-bs-theme="dark"] .course-content .section.hidden .section-item',
                '[data-bs-theme="dark"] .section li.movehere a',
            ] as $selector
        ) {
            $this->assertStringContainsString($selector, $boostdark);
        }
        $assign = self::partial('assign');
        $this->assertStringContainsString('[data-bs-theme="dark"] .path-mod-assign [data-region="configure-filters"]', $assign);
        $this->assertStringContainsString(
            '[data-bs-theme="dark"] .path-mod-assign [data-region="review-panel"] [data-region="review-panel-toggle"]',
            $assign
        );
        $editor = self::partial('editor');
        $this->assertStringContainsString('.modchoosercontent .optionscontainer .option.selected', $editor);
    }

    /**
     * New partials use tokens and logical properties only, without !important.
     */
    public function test_tokens_and_logical_properties(): void {
        foreach (['assign', 'editor', 'appearance'] as $name) {
            $css = preg_replace('~/\*.*?\*/~s', '', self::partial($name));
            $this->assertStringNotContainsString('!important', $css, $name);
            $this->assertDoesNotMatchRegularExpression('/(^|[\s;{])(margin|padding|border)-(left|right)\s*:/m', $css, $name);
            $this->assertDoesNotMatchRegularExpression('/(^|[\s;{])(left|right|width|height)\s*:/m', $css, $name);
            $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,6}\b/i', $css, $name);
        }
    }

    /**
     * The action "Submit now" is a primary action of 48 px and the chooser tiles keep one line of description.
     */
    public function test_targets(): void {
        $assign = self::partial('assign');
        $this->assertMatchesRegularExpression(
            '/\.ltq-assign-status__action\.ltq-primary-action \{\s*min-block-size: var\(--ltq-g-space-12\);/',
            $assign
        );
        $editor = self::partial('editor');
        $this->assertMatchesRegularExpression(
            '/\.ltq-chooser-description \{[^}]*white-space: nowrap;[^}]*text-overflow: ellipsis;/s',
            $editor
        );
        // The icon of a tile does not shrink and does not cover the name (QA-TH0.3.0-003).
        $this->assertStringContainsString('> div:not(.optionicon) {', $editor);
        $this->assertMatchesRegularExpression('/> \.optionicon \{\s*flex-shrink: 0;/', $editor);
        $this->assertDoesNotMatchRegularExpression('/info-container"\] > div \{/', $editor);
    }
}
