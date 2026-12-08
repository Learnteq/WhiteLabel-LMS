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

use theme_ltq\local\tokens\color;

/**
 * Regression tests of OP-7.T03: status, feedback and result colours of the core in the dark mode.
 *
 * The colours are read from the generated custom properties in scss/ltq/_tokens.scss, the way the browser resolves
 * them (light block, then the dark block on top), and the contrast of every pair the partials use is computed from
 * them. A second test checks that the partials still bind the core selectors to exactly these tokens; whether these
 * bindings win the cascade against the compiled core CSS of the branch is tested in status_cascade_test.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class status_contrast_test extends \basic_testcase {
    /** @var float WCAG 2.2 AA, text (1.4.3). */
    private const TEXT = 4.5;

    /** @var float WCAG 2.2 AA, non-text (1.4.11). */
    private const UI = 3.0;

    /** @var array<string, array<string, string>>|null Custom properties of the token stylesheet per mode. */
    private static ?array $properties = null;

    /**
     * Custom properties of scss/ltq/_tokens.scss, light (:root) and dark (:root plus [data-bs-theme="dark"]).
     *
     * @return array<string, array<string, string>>
     */
    private static function properties(): array {
        if (self::$properties === null) {
            $blocks = self::rules(self::partial('tokens'));
            $light = [];
            $dark = [];
            foreach ($blocks as [$selector, $declarations]) {
                if ($selector === ':root') {
                    $light = array_merge($light, $declarations);
                } else if ($selector === '[data-bs-theme="dark"]') {
                    $dark = array_merge($dark, $declarations);
                }
            }
            self::$properties = ['light' => $light, 'dark' => array_merge($light, $dark)];
        }
        return self::$properties;
    }

    /**
     * Source of a partial of the theme.
     *
     * @param string $name Name without underscore and extension.
     * @return string
     */
    private static function partial(string $name): string {
        return (string) file_get_contents(dirname(__DIR__, 2) . "/scss/ltq/_{$name}.scss");
    }

    /**
     * Rules of a plain CSS partial as pairs of selector and declarations; comments removed.
     *
     * @param string $css Source.
     * @return array<int, array{0: string, 1: array<string, string>}>
     */
    private static function rules(string $css): array {
        $css = preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', $css);
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);
        $rules = [];
        foreach ($matches as $m) {
            $declarations = [];
            foreach (explode(';', $m[2]) as $declaration) {
                if (str_contains($declaration, ':')) {
                    [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                    $declarations[$property] = trim(str_replace('!important', '', $value));
                }
            }
            $rules[] = [trim(preg_replace('/\s+/', ' ', $m[1])), $declarations];
        }
        return $rules;
    }

    /**
     * Resolve a custom property to its hex colour in a mode.
     *
     * @param string $name Property name with leading dashes.
     * @param string $mode light or dark.
     * @return string
     */
    private static function resolve(string $name, string $mode): string {
        $properties = self::properties()[$mode];
        $seen = [];
        $value = "var({$name})";
        while (preg_match('/^var\((--[a-z0-9-]+)\)$/', $value, $m)) {
            if (isset($seen[$m[1]]) || !isset($properties[$m[1]])) {
                throw new \coding_exception("Custom property {$m[1]} cannot be resolved in {$mode} mode");
            }
            $seen[$m[1]] = true;
            $value = $properties[$m[1]];
        }
        return color::to_hex(color::parse_hex($value));
    }

    /**
     * Token pairs of the corrected core components: foreground, background, minimum and modes.
     *
     * Rules of _status.scss and of the 5.1 and 5.2 part in _boost-dark.scss apply to the dark mode only; the badges,
     * outline buttons and the current page of the course index (_boost.scss) apply to both modes.
     *
     * @return array<string, array{0: string, 1: string, 2: float, 3: string[]}>
     */
    public static function pairs_provider(): array {
        $dark = ['dark'];
        $both = ['light', 'dark'];
        $pairs = [
            // Automatic completion "Done" and "Failed" on the page (5.3), in the activity header (5.2) and on cards.
            'completion done on page' => ['--ltq-color-feedback-success-text', '--ltq-color-surface-page', self::TEXT, $dark],
            'completion done on activity header' => ['--ltq-color-feedback-success-text', '--ltq-color-surface-sunken',
                self::TEXT, $dark],
            'completion done on card' => ['--ltq-color-feedback-success-text', '--ltq-color-surface-default', self::TEXT, $dark],
            'completion failed on page' => ['--ltq-color-feedback-danger-text', '--ltq-color-surface-page', self::TEXT, $dark],
            'completion failed on card' => ['--ltq-color-feedback-danger-text', '--ltq-color-surface-default', self::TEXT, $dark],
            'completion done in course index' => ['--ltq-color-feedback-success-text', '--ltq-color-surface-default',
                self::TEXT, $dark],
            'completion failed in course index' => ['--ltq-color-feedback-danger-text', '--ltq-color-surface-default',
                self::TEXT, $dark],
            // Submission status of mod_assign.
            'assign not graded on page' => ['--ltq-color-text-default', '--ltq-color-surface-page', self::TEXT, $dark],
            'assign not graded in table' => ['--ltq-color-text-default', '--ltq-color-surface-default', self::TEXT, $dark],
            'assign neutral status' => ['--ltq-color-text-default', '--ltq-color-surface-sunken', self::TEXT, $dark],
            'assign overdue' => ['--ltq-color-feedback-danger-text', '--ltq-color-surface-page', self::TEXT, $dark],
            'assign grading table header' => ['--ltq-color-text-default', '--ltq-table-header-bg', self::TEXT, $dark],
            'assign grading table header link' => ['--ltq-color-text-link', '--ltq-table-header-bg', self::TEXT, $dark],
            'assign grading table row link' => ['--ltq-color-text-link', '--ltq-color-surface-default', self::TEXT, $dark],
            'assign selected row' => ['--ltq-color-text-default', '--ltq-table-row-selected-bg', self::TEXT, $dark],
            'assign changed quick grade' => ['--ltq-color-text-default', '--ltq-color-feedback-warning-bg', self::TEXT, $dark],
            // Results of mod_quiz and of the gradebook.
            'quiz graded attempt' => ['--ltq-color-feedback-info-text', '--ltq-color-feedback-info-bg', self::TEXT, $dark],
            'quiz report highlight' => ['--ltq-color-feedback-info-text', '--ltq-color-feedback-info-bg', self::TEXT, $both],
            'grade pass' => ['--ltq-color-feedback-success-text', '--ltq-color-surface-page', self::TEXT, $dark],
            'grade fail' => ['--ltq-color-feedback-danger-text', '--ltq-color-surface-page', self::TEXT, $dark],
            'user report row' => ['--ltq-color-text-default', '--ltq-color-surface-sunken', self::TEXT, $dark],
            'user report item link' => ['--ltq-color-text-link', '--ltq-color-surface-default', self::TEXT, $dark],
            // Question boxes of 5.1 and 5.2.
            'question state box' => ['--ltq-color-text-default', '--ltq-color-surface-sunken', self::TEXT, $dark],
            'question text box' => ['--ltq-color-text-default', '--ltq-color-feedback-info-bg', self::TEXT, $dark],
            'question feedback box' => ['--ltq-color-text-default', '--ltq-color-feedback-warning-bg', self::TEXT, $dark],
            'question feedback link' => ['--ltq-color-text-link', '--ltq-color-feedback-warning-bg', self::TEXT, $dark],
            'question comment box' => ['--ltq-color-text-default', '--ltq-color-feedback-success-bg', self::TEXT, $dark],
            // Current page of the course index.
            'course index current page' => ['--ltq-color-action-primary-fg', '--ltq-color-action-primary-bg', self::TEXT, $both],
            'course index current page hovered' => ['--ltq-color-action-primary-fg', '--ltq-color-action-primary-bg-hover',
                self::TEXT, $both],
        ];
        foreach (['success', 'danger', 'warning', 'info'] as $name) {
            $pairs["{$name} status fill"] = ["--ltq-color-feedback-{$name}-on-solid", "--ltq-color-feedback-{$name}-solid",
                self::TEXT, $both];
            $pairs["{$name} alert link"] = ['--ltq-color-text-link', "--ltq-color-feedback-{$name}-bg", self::TEXT, $dark];
            $pairs["{$name} alert text"] = ["--ltq-color-feedback-{$name}-text", "--ltq-color-feedback-{$name}-bg",
                self::TEXT, $dark];
            $pairs["{$name} assign status"] = ["--ltq-color-feedback-{$name}-text", "--ltq-color-feedback-{$name}-bg",
                self::TEXT, $dark];
        }
        foreach (['success', 'warning', 'info'] as $name) {
            $pairs["{$name} outline button on page"] = ["--ltq-color-feedback-{$name}-text", '--ltq-color-surface-page',
                self::TEXT, $both];
            $pairs["{$name} outline button on card"] = ["--ltq-color-feedback-{$name}-text", '--ltq-color-surface-default',
                self::TEXT, $both];
            $pairs["{$name} outline button border"] = ["--ltq-color-feedback-{$name}-icon", '--ltq-color-surface-page',
                self::UI, $both];
        }
        // Hover and focus of the subtle buttons in the dark mode, among them the completion buttons "Done" and "Mark as
        // done" (QA-TH0.1.3-001); success, danger, warning and info take the status fill pairs above.
        $pairs['subtle primary hovered'] = ['--ltq-color-action-primary-fg', '--ltq-color-action-primary-bg', self::TEXT, $dark];
        $pairs['subtle body and secondary hovered'] = ['--ltq-color-action-secondary-fg',
            '--ltq-color-action-secondary-bg-hover', self::TEXT, $dark];
        $pairs['subtle body border'] = ['--ltq-color-border-control', '--ltq-color-surface-page', self::UI, $dark];
        // Activity header of 5.1 and hidden activity card of 5.1 and 5.2 (QA-TH0.1.3-002).
        $pairs['activity header text'] = ['--ltq-color-text-default', '--ltq-color-surface-sunken', self::TEXT, $dark];
        $pairs['activity header link'] = ['--ltq-color-text-link', '--ltq-color-surface-sunken', self::TEXT, $dark];
        $pairs['activity header dates muted'] = ['--ltq-color-text-muted', '--ltq-color-surface-sunken', self::TEXT, $dark];
        $pairs['hidden activity name'] = ['--ltq-color-text-muted', '--ltq-color-surface-sunken', self::TEXT, $dark];
        // Buttons in alerts keep their own colours (QA-TH0.1.3-003): outline danger on the info alert, primary and
        // secondary on their fills.
        $pairs['outline danger button in info alert'] = ['--ltq-color-feedback-danger-text', '--ltq-color-feedback-info-bg',
            self::TEXT, $both];
        $pairs['secondary button in alert'] = ['--ltq-color-action-secondary-fg', '--ltq-color-action-secondary-bg',
            self::TEXT, $both];
        $pairs['primary status fill'] = ['--ltq-color-action-primary-fg', '--ltq-color-action-primary-bg', self::TEXT, $both];
        $pairs['primary alert link'] = ['--ltq-color-text-link', '--ltq-color-surface-selected', self::TEXT, $dark];
        $pairs['secondary alert link'] = ['--ltq-color-text-link', '--ltq-color-surface-sunken', self::TEXT, $dark];
        return $pairs;
    }

    /**
     * Each token pair reaches its WCAG 2.2 AA minimum in the modes it applies to.
     *
     * @param string $fg Foreground custom property.
     * @param string $bg Background custom property.
     * @param float $min Minimum contrast ratio.
     * @param string[] $modes Modes.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('pairs_provider')]
    public function test_token_pairs_reach_minimum(string $fg, string $bg, float $min, array $modes): void {
        foreach ($modes as $mode) {
            $fghex = self::resolve($fg, $mode);
            $bghex = self::resolve($bg, $mode);
            $ratio = color::contrast($fghex, $bghex);
            $this->assertGreaterThanOrEqual(
                $min,
                $ratio,
                sprintf('%s mode: %s (%s) on %s (%s) is %.2f:1', $mode, $fg, $fghex, $bg, $bghex, $ratio)
            );
        }
    }

    /**
     * The reported values of the core fail on the dark page of the theme, so the binding to the tokens is needed:
     * #357a32 ($success, "Done") reaches 3.5:1 and black ("Not graded") 1.1:1 (OP-7.T03).
     */
    public function test_core_values_fail_on_dark_page(): void {
        $page = self::resolve('--ltq-color-surface-page', 'dark');
        $this->assertSame('#10141a', $page);
        $this->assertEqualsWithDelta(3.5, color::contrast('#357a32', $page), 0.01);
        $this->assertLessThan(self::TEXT, color::contrast('#ca3120', $page));
        $this->assertLessThan(1.2, color::contrast('#000000', $page));
        $this->assertLessThan(self::TEXT, color::contrast('#ffffff', self::resolve('--ltq-color-feedback-success-solid', 'dark')));
    }

    /**
     * Bindings of core selectors to tokens: partial, selector, property and custom property.
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function bindings_provider(): array {
        $d = '[data-bs-theme="dark"] ';
        $conditions = $d . '.path-mod .automatic-completion-conditions li';
        return [
            'done 5.2 and 5.3' => ['status', $conditions . ':has(.automatic-completion-is-complete)', 'color',
                '--ltq-color-feedback-success-text'],
            'failed 5.2 and 5.3' => ['status', $conditions . ':has(.automatic-completion-is-failed)', 'color',
                '--ltq-color-feedback-danger-text'],
            'done 5.1 badge' => ['boost', '.badge.bg-success', 'color', '--ltq-color-feedback-success-on-solid'],
            'done 5.1 badge fill' => ['boost', '.badge.bg-success', 'background-color', '--ltq-color-feedback-success-solid'],
            'not graded' => ['status', $d . '.path-mod-assign td.submissionnotgraded', 'color', '--ltq-color-text-default'],
            'submitted' => ['status', $d . '.path-mod-assign td.submissionstatussubmitted', 'background-color',
                '--ltq-color-feedback-success-bg'],
            'late' => ['status', $d . '.path-mod-assign td.latesubmission', 'color', '--ltq-color-feedback-danger-text'],
            'grading header' => ['status', $d . '.path-mod-assign .gradingtable thead th', 'background-color',
                '--ltq-table-header-bg'],
            'graded attempt' => ['status', $d . 'body.path-mod-quiz table tbody tr.gradedattempt > td', 'background-color',
                '--ltq-color-feedback-info-bg'],
            'grade pass' => ['status', $d . '.path-grade-report-user .gradepass', 'color', '--ltq-color-feedback-success-text'],
            'alert text link' => ['status', $d . '.alert-success a:not(.btn)', 'color', '--ltq-color-text-link'],
            'alert button' => ['status', '[data-bs-theme] .alert a.btn', 'color', '--bs-btn-color'],
            'alert button hovered' => ['status', '[data-bs-theme] .alert a.btn:hover', 'color', '--bs-btn-hover-color'],
            'done hovered text' => ['boost', $d . '.btn-subtle-success', '--bs-btn-hover-color',
                '--ltq-color-feedback-success-on-solid'],
            'done hovered fill' => ['boost', $d . '.btn-subtle-success', '--bs-btn-hover-bg', '--ltq-color-feedback-success-solid'],
            'mark as done hovered text' => ['boost', $d . '.btn-subtle-body', '--bs-btn-hover-color',
                '--ltq-color-action-secondary-fg'],
            'mark as done hovered fill' => ['boost', $d . '.btn-subtle-body', '--bs-btn-hover-bg',
                '--ltq-color-action-secondary-bg-hover'],
            'warning badge light' => ['boost', '.badge.bg-warning:not(.text-dark):not(.text-black):not(.text-body)', 'color',
                '--ltq-color-feedback-warning-on-solid'],
            'warning badge dark' => ['boost', $d . '.text-bg-warning', 'color', '--ltq-color-feedback-warning-on-solid'],
            'activity header 5.1' => ['boost-dark', $d . '.path-mod .activity-header:not(:empty)', 'background-color',
                '--ltq-color-surface-sunken'],
            'hidden activity 5.1 and 5.2' => ['boost-dark', $d . '.activity-item.hiddenactivity', 'background-color',
                '--ltq-color-surface-sunken'],
            'outline success' => ['boost', '[data-bs-theme] .btn-outline-success', '--bs-btn-color',
                '--ltq-color-feedback-success-text'],
            'current page dimmed' => ['boost', '.courseindex .courseindex-item.pageitem .courseindex-link', 'color',
                '--ltq-color-action-primary-fg'],
            'activity header 5.2' => ['boost-dark', $d . '.path-mod .activity-details:not(:empty)', 'background-color',
                '--ltq-color-surface-sunken'],
            'question state 5.1 and 5.2' => ['boost-dark', $d . '.que .info', 'background-color', '--ltq-color-surface-sunken'],
        ];
    }

    /**
     * The partials bind the core selectors to the tested tokens.
     *
     * @param string $partial Partial name.
     * @param string $selector One selector of the selector list of the rule.
     * @param string $property CSS property.
     * @param string $token Custom property the value refers to.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('bindings_provider')]
    public function test_partials_bind_core_selectors_to_tokens(
        string $partial,
        string $selector,
        string $property,
        string $token
    ): void {
        $found = false;
        foreach (self::rules(self::partial($partial)) as [$selectors, $declarations]) {
            if (in_array($selector, array_map('trim', explode(',', $selectors)), true) && isset($declarations[$property])) {
                $this->assertSame("var({$token})", $declarations[$property], "{$selector} {$property}");
                $found = true;
            }
        }
        $this->assertTrue($found, "No rule for {$selector} with {$property} in _{$partial}.scss");
    }

    /**
     * The status partial is compiled in every branch, after the Boost bindings and before the components.
     */
    public function test_status_partial_in_all_branches(): void {
        foreach ([[false, false], [true, true]] as [$colourmode, $react]) {
            compat::override_for_testing(['corecolourmode' => $colourmode, 'reactdesignsystem' => $react]);
            $partials = scss::partials();
            $this->assertContains('status', $partials);
            $this->assertSame(array_search('boost', $partials) + 1, array_search('status', $partials));
            $this->assertSame(!$colourmode, in_array('boost-dark', $partials, true));
        }
    }

    /**
     * Reset the feature detection, also after a failed assertion (QA-TH0.1.3-004).
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }
}
