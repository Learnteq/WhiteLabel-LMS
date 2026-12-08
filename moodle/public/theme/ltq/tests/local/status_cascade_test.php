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
 * Cascade tests of OP-7.T03 on the compiled CSS of the running Moodle branch (QA-TH0.1.3-004).
 *
 * The theme is compiled with the Boost of the installed branch, after the stylesheets of mod_assign, mod_quiz and the
 * user report, in the order Moodle serves them. For every binding of a core selector to a token, the rule of the theme
 * has to win the cascade (importance, specificity, order) against every rule of the core that sets the same property
 * on the same element in that branch. The CI matrix runs this on 5.1, 5.2 and 5.3, so a binding that loses against
 * the core of one branch turns the test red there.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class status_cascade_test extends \advanced_testcase {
    /** @var string Dark mode prefix of the theme and of the core in 5.3. */
    private const D = '[data-bs-theme="dark"] ';

    /** @var array<int, array{0: string[], 1: array<string, array{0: string, 1: bool}>, 2: int}>|null Parsed rules. */
    private static ?array $compiled = null;

    /**
     * Compiled CSS of the theme with the plugin stylesheets in front, parsed once per run.
     *
     * @return array<int, array{0: string[], 1: array<string, array{0: string, 1: bool}>, 2: int}>
     */
    private static function compiled(): array {
        global $CFG;
        if (self::$compiled === null) {
            $theme = \theme_config::load('ltq');
            $method = new \ReflectionMethod($theme, 'get_css_content_from_scss');
            $css = '';
            foreach (['/mod/assign/styles.css', '/mod/quiz/styles.css', '/grade/report/user/styles.css'] as $file) {
                $css .= file_get_contents($CFG->dirroot . $file) . "\n";
            }
            $css .= (string) $method->invoke($theme, false);
            self::$compiled = self::parse($css);
        }
        return self::$compiled;
    }

    /**
     * Rules of a stylesheet in source order, including those inside conditional group rules (media, supports, layer
     * and container rules); other at-rules (keyframes, font faces) are skipped.
     *
     * @param string $css CSS.
     * @return array<int, array{0: string[], 1: array<string, array{0: string, 1: bool}>, 2: int}> Selectors,
     *         declarations (value, important) and position.
     */
    public static function parse(string $css): array {
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        $rules = [];
        $stack = [];
        $buffer = '';
        $length = strlen($css);
        for ($i = 0; $i < $length; $i++) {
            $char = $css[$i];
            if ($char === '"' || $char === "'") {
                $end = $i + 1;
                while ($end < $length && $css[$end] !== $char) {
                    $end += ($css[$end] === '\\') ? 2 : 1;
                }
                $buffer .= substr($css, $i, $end - $i + 1);
                $i = $end;
            } else if ($char === '{') {
                $prelude = trim($buffer);
                $buffer = '';
                if (in_array('skip', $stack, true)) {
                    $stack[] = 'skip';
                } else if (str_starts_with($prelude, '@')) {
                    $stack[] = preg_match('/^@(media|supports|layer|container)\b/', $prelude) ? 'group' : 'skip';
                } else {
                    $stack[] = $prelude;
                }
            } else if ($char === '}') {
                $top = array_pop($stack);
                if ($top !== null && $top !== 'group' && $top !== 'skip' && !in_array('skip', $stack, true)) {
                    $rules[] = [self::split_selectors($top), self::declarations($buffer), count($rules)];
                }
                $buffer = '';
            } else if ($char === ';' && (empty($stack) || end($stack) === 'group')) {
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }
        return $rules;
    }

    /**
     * Normalised selectors of a selector list.
     *
     * @param string $list Selector list.
     * @return string[]
     */
    private static function split_selectors(string $list): array {
        $selectors = [];
        $depth = 0;
        $current = '';
        foreach (str_split($list) as $char) {
            $depth += ($char === '(') - ($char === ')');
            if ($char === ',' && $depth === 0) {
                $selectors[] = self::normalise($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }
        $selectors[] = self::normalise($current);
        return $selectors;
    }

    /**
     * Normalised selector: single spaces, no spaces around combinators, attribute values without quotes.
     *
     * @param string $selector Selector.
     * @return string
     */
    public static function normalise(string $selector): string {
        $selector = preg_replace('/\s+/', ' ', trim($selector));
        $selector = preg_replace('/\s*([>+~])\s*/', '$1', $selector);
        return preg_replace('/=\s*["\']([^"\']*)["\']\s*\]/', '=$1]', $selector);
    }

    /**
     * Declarations of a rule body.
     *
     * @param string $body Rule body.
     * @return array<string, array{0: string, 1: bool}> Property, value and importance.
     */
    private static function declarations(string $body): array {
        $declarations = [];
        foreach (preg_split('/;(?![^(]*\))/', $body) as $declaration) {
            if (!str_contains($declaration, ':')) {
                continue;
            }
            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $important = (bool) preg_match('/!\s*important\s*$/i', $value);
            $value = trim(preg_replace('/!\s*important\s*$/i', '', $value));
            $declarations[strtolower($property)] = [preg_replace('/\s+/', '', $value), $important];
        }
        return $declarations;
    }

    /**
     * Specificity of a complex selector (Selectors Level 4): ids, classes with attributes and pseudo-classes, types
     * with pseudo-elements. :is(), :not() and :has() take their most specific argument, :where() counts nothing.
     *
     * @param string $selector Selector.
     * @return int[] Three counts.
     */
    public static function specificity(string $selector): array {
        $result = [0, 0, 0];
        $length = strlen($selector);
        for ($i = 0; $i < $length; $i++) {
            $char = $selector[$i];
            if ($char === '#' || $char === '.' || $char === '[') {
                $end = ($char === '[') ? strpos($selector, ']', $i) : $i + 1;
                if ($char !== '[') {
                    while ($end < $length && preg_match('/[\w-]/', $selector[$end])) {
                        $end++;
                    }
                    $end--;
                }
                $result[$char === '#' ? 0 : 1]++;
                $i = $end;
            } else if ($char === ':') {
                $element = ($selector[$i + 1] ?? '') === ':';
                preg_match('/^:{1,2}([\w-]+)/', substr($selector, $i), $m);
                $i += strlen($m[0]) - 1;
                $argument = null;
                if (($selector[$i + 1] ?? '') === '(') {
                    $depth = 0;
                    for ($end = $i + 1; $end < $length; $end++) {
                        $depth += ($selector[$end] === '(') - ($selector[$end] === ')');
                        if ($depth === 0) {
                            break;
                        }
                    }
                    $argument = substr($selector, $i + 2, $end - $i - 2);
                    $i = $end;
                }
                $name = strtolower($m[1]);
                if ($element || in_array($name, ['before', 'after', 'first-line', 'first-letter'], true)) {
                    $result[2]++;
                } else if (in_array($name, ['is', 'not', 'has', 'matches'], true) && $argument !== null) {
                    $max = [0, 0, 0];
                    foreach (self::split_selectors($argument) as $inner) {
                        $max = max($max, self::specificity($inner));
                    }
                    $result = [$result[0] + $max[0], $result[1] + $max[1], $result[2] + $max[2]];
                } else if ($name !== 'where') {
                    $result[1]++;
                }
            } else if (preg_match('/[a-zA-Z]/', $char) && ($i === 0 || preg_match('/[\s>+~(]/', $selector[$i - 1]))) {
                while ($i + 1 < $length && preg_match('/[\w-]/', $selector[$i + 1])) {
                    $i++;
                }
                $result[2]++;
            }
        }
        return $result;
    }

    /**
     * Declarations of a property for a selector in the compiled CSS.
     *
     * @param array $rules Parsed rules.
     * @param string $selector Selector.
     * @param string $property Property.
     * @return array<int, array{value: string, important: bool, position: int}>
     */
    private static function find(array $rules, string $selector, string $property): array {
        $found = [];
        $selector = self::normalise($selector);
        foreach ($rules as [$selectors, $declarations, $position]) {
            if (isset($declarations[$property]) && in_array($selector, $selectors, true)) {
                $found[] = ['value' => $declarations[$property][0], 'important' => $declarations[$property][1],
                    'position' => $position];
            }
        }
        return $found;
    }

    /**
     * Assert that the theme rule wins against every competing core rule of the compiled CSS.
     *
     * @param array $rules Parsed rules.
     * @param string $selector Selector of the theme.
     * @param string $property Property.
     * @param string $value Expected value of the theme.
     * @param string[] $competitors Selectors of the core that set the property on the same element.
     * @return int Number of competing core rules found.
     */
    private function assert_wins(array $rules, string $selector, string $property, string $value, array $competitors): int {
        $value = preg_replace('/\s+/', '', $value);
        $own = array_values(array_filter(self::find($rules, $selector, $property), fn($d) => $d['value'] === $value));
        $this->assertNotEmpty($own, "No rule {$selector} { {$property}: {$value} } in the compiled CSS");
        $own = end($own);
        $ownkey = [(int) $own['important'], ...self::specificity(self::normalise($selector)), $own['position']];
        $count = 0;
        foreach ($competitors as $competitor) {
            foreach (self::find($rules, $competitor, $property) as $core) {
                if ($core['value'] === $value) {
                    continue;
                }
                $count++;
                $corekey = [(int) $core['important'], ...self::specificity(self::normalise($competitor)), $core['position']];
                $this->assertGreaterThan(
                    $corekey,
                    $ownkey,
                    "{$selector} { {$property} } loses against {$competitor} { {$property}: {$core['value']} }"
                );
            }
        }
        return $count;
    }

    /**
     * Bindings that do not mirror a core selector: theme selector, property, value, core competitors and branches.
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: string[], 4: string}>
     */
    public static function bindings_provider(): array {
        $d = self::D;
        $conditions = '.path-mod .automatic-completion-conditions';
        $hover = '.editing .activity-item:hover:not(:has(.activity:hover))';
        $cases = [
            'completion badges 5.1 not blended' => [$d . $conditions . ' .badge', 'mix-blend-mode', 'normal',
                [$conditions . ' .badge'], 'all'],
            'badge done text' => ['.badge.bg-success', 'color', 'var(--ltq-color-feedback-success-on-solid)',
                ['.badge', '.text-bg-success'], 'all'],
            'badge done fill' => ['.badge.bg-success', 'background-color', 'var(--ltq-color-feedback-success-solid)',
                ['.bg-success', '.text-bg-success'], 'all'],
            'current page dimmed' => ['.courseindex .courseindex-item.pageitem .courseindex-link', 'color',
                'var(--ltq-color-action-primary-fg)', ['.courseindex .courseindex-item.dimmed .courseindex-link',
                    '.courseindex .courseindex-item .courseindex-link'], 'all'],
            'activity header 5.1' => [$d . '.path-mod .activity-header:not(:empty)', 'background-color',
                'var(--ltq-color-surface-sunken)', ['.path-mod .activity-header:not(:empty)'], 'legacy'],
            'activity details 5.2' => [$d . '.path-mod .activity-details:not(:empty)', 'background-color',
                'var(--ltq-color-surface-sunken)', ['.path-mod .activity-details:not(:empty)'], 'legacy'],
            'hidden activity card' => [$d . '.activity-item.hiddenactivity', 'background-color',
                'var(--ltq-color-surface-sunken)', ['.activity-item.hiddenactivity'], 'legacy'],
            'hidden activity badge not blended' => [$d . '.activity-item.hiddenactivity .badge', 'mix-blend-mode', 'normal',
                ['.activity-item.hiddenactivity .badge'], 'legacy'],
            'hovered card badge not blended' => [$d . $hover . ' .badge', 'mix-blend-mode', 'normal',
                [$hover . ' .badge'], 'legacy'],
        ];
        $feedback = ['success' => 'feedback-success', 'danger' => 'feedback-danger', 'warning' => 'feedback-warning',
            'info' => 'feedback-info'];
        foreach ($feedback as $colour => $token) {
            $cases["subtle {$colour} hover text"] = [$d . ".btn-subtle-{$colour}", '--bs-btn-hover-color',
                "var(--ltq-color-{$token}-on-solid)", [".btn-subtle-{$colour}", $d . ".btn-subtle-{$colour}"], 'all'];
            $cases["subtle {$colour} hover fill"] = [$d . ".btn-subtle-{$colour}", '--bs-btn-hover-bg',
                "var(--ltq-color-{$token}-solid)", [".btn-subtle-{$colour}", $d . ".btn-subtle-{$colour}"], 'all'];
        }
        $neutral = [
            'primary' => ['action-primary-fg', 'action-primary-bg'],
            'secondary' => ['action-secondary-fg', 'action-secondary-bg-hover'],
            'body' => ['action-secondary-fg', 'action-secondary-bg-hover'],
        ];
        foreach ($neutral as $colour => [$fg, $bg]) {
            $cases["subtle {$colour} hover text"] = [$d . ".btn-subtle-{$colour}", '--bs-btn-hover-color',
                "var(--ltq-color-{$fg})", [".btn-subtle-{$colour}", $d . ".btn-subtle-{$colour}"], 'all'];
            $cases["subtle {$colour} hover fill"] = [$d . ".btn-subtle-{$colour}", '--bs-btn-hover-bg',
                "var(--ltq-color-{$bg})", [".btn-subtle-{$colour}", $d . ".btn-subtle-{$colour}"], 'all'];
        }
        foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger'] as $colour) {
            $links = [".alert-{$colour} a", $d . ".alert-{$colour} a"];
            $cases["alert {$colour} text link"] = [$d . ".alert-{$colour} a:not(.btn)", 'color',
                'var(--ltq-color-text-link)', $links, 'all'];
            $cases["alert {$colour} button"] = ['[data-bs-theme] .alert a.btn', 'color', 'var(--bs-btn-color)',
                $links, 'all'];
            $cases["alert {$colour} button hovered"] = ['[data-bs-theme] .alert a.btn:hover', 'color',
                'var(--bs-btn-hover-color)', array_merge($links, ['[data-bs-theme] .alert a.btn']), 'all'];
            $cases["alert {$colour} button focused"] = ['[data-bs-theme] .alert a.btn:focus-visible', 'color',
                'var(--bs-btn-hover-color)', array_merge($links, ['[data-bs-theme] .alert a.btn']), 'all'];
            $cases["alert {$colour} button active"] = ['[data-bs-theme] .alert a.btn:active', 'color',
                'var(--bs-btn-active-color)', array_merge($links, ['[data-bs-theme] .alert a.btn',
                    '[data-bs-theme] .alert a.btn:hover']), 'all'];
        }
        return $cases;
    }

    /**
     * The theme rule wins the cascade against the core rules of the running branch.
     *
     * @param string $selector Selector of the theme.
     * @param string $property Property.
     * @param string $value Value of the theme.
     * @param string[] $competitors Core selectors.
     * @param string $branches all, or legacy for 5.1 and 5.2 (no core colour mode).
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('bindings_provider')]
    public function test_binding_wins_cascade(
        string $selector,
        string $property,
        string $value,
        array $competitors,
        string $branches
    ): void {
        if ($branches === 'legacy' && compat::has_core_colour_mode()) {
            $value = preg_replace('/\s+/', '', $value);
            $own = array_filter(self::find(self::compiled(), $selector, $property), fn($d) => $d['value'] === $value);
            $this->assertEmpty($own, 'Legacy rule compiled with the core colour mode');
            return;
        }
        $this->assert_wins(self::compiled(), $selector, $property, $value, $competitors);
    }

    /**
     * Every dark mode rule of the status partial wins against the same selector of the core, without the mode prefix
     * or with the dark mode prefix of the core (5.3). At least the reported core rules have to be among them.
     */
    public function test_status_partial_wins_against_mirrored_core_rules(): void {
        global $CFG;
        $rules = self::compiled();
        $source = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_status.scss');
        $source = preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', $source);
        $competing = [];
        foreach (self::parse($source) as [$selectors, $declarations]) {
            foreach ($selectors as $selector) {
                if (!str_starts_with($selector, self::normalise(self::D))) {
                    continue;
                }
                $core = substr($selector, strlen(self::normalise(self::D)) + 1);
                foreach ($declarations as $property => [$value]) {
                    $count = $this->assert_wins($rules, $selector, $property, $value, [$core, self::D . $core]);
                    if ($count) {
                        $competing[] = $core;
                    }
                }
            }
        }
        $reportedrules = [
            '.path-mod .automatic-completion-conditions li:has(.automatic-completion-is-complete)',
            '.path-mod-assign td.submissionnotgraded',
            '.path-mod-assign td.submissionstatussubmitted',
        ];
        foreach ($reportedrules as $reported) {
            // 5.1 shows the completion conditions as badges, without the list item rule.
            if ((int) $CFG->branch >= 502 || !str_contains($reported, ':has(')) {
                $this->assertContains($reported, $competing, "No core rule found for {$reported}");
            }
        }
    }

    /**
     * The specificity calculation of the test follows Selectors Level 4.
     */
    public function test_specificity(): void {
        $this->assertSame([0, 1, 1], self::specificity('.alert-info a'));
        $this->assertSame([0, 3, 1], self::specificity('[data-bs-theme=dark] .alert-info a:not(.btn)'));
        $this->assertSame([1, 2, 1], self::specificity('#course-index .courseindex-item.pageitem a'));
        $this->assertSame([0, 6, 0], self::specificity('.editing .activity-item:hover:not(:has(.activity:hover)) .badge'));
        $this->assertSame([0, 3, 0], self::specificity('.path-mod .activity-header:not(:empty)'));
        $this->assertSame([0, 0, 2], self::specificity('li:where(.a, #b)::before'));
        $this->assertSame([0, 2, 1], self::specificity('.path-mod-assign td.submissionnotgraded'));
    }
}
