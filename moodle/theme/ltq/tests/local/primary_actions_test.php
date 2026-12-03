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
 * Tests of the list of primary actions (US-E04-002 AK3).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(primary_actions::class)]
final class primary_actions_test extends \advanced_testcase {
    /**
     * The stylesheet applies the target size of 44 px to exactly the listed actions.
     */
    public function test_stylesheet_matches_list(): void {
        $scss = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_responsive.scss');
        $this->assertSame(array_values(primary_actions::SELECTORS), primary_actions::selectors_in_stylesheet($scss));
        $this->assertMatchesRegularExpression(
            '~primary-actions:start \*/[^{]+\{[^}]*min-block-size: var\(--ltq-size-target-touch\);[^}]*'
                . 'min-inline-size: var\(--ltq-size-target-touch\);~s',
            $scss
        );
    }

    /**
     * The token of the touch target is 44 px (2.75rem at 16 px).
     */
    public function test_touch_token(): void {
        $tokens = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_tokens.scss');
        $this->assertStringContainsString('--ltq-size-target-touch: var(--ltq-g-space-11);', $tokens);
        $this->assertStringContainsString('--ltq-g-space-11: 2.75rem;', $tokens);
        $this->assertStringContainsString('--ltq-size-target-min: var(--ltq-g-space-6);', $tokens);
        $this->assertStringContainsString('--ltq-g-space-6: 1.5rem;', $tokens);
    }

    /**
     * Without markers there are no selectors.
     */
    public function test_without_markers(): void {
        $this->assertSame([], primary_actions::selectors_in_stylesheet('.a { color: red; }'));
    }
}
