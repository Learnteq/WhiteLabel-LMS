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

namespace theme_ltq;

use theme_ltq\local\template_contract;

/**
 * Contract tests of the template overrides against the core templates (ADR-0014 decision 1).
 *
 * The core template of each override must exist on this branch and must use exactly one of the recorded sets of
 * context variables and partials (tests/fixtures/template_contracts.json); all watched templates, including the
 * partials of Boost that an override replaces, must match the same branch. Every variable used by the override must
 * be provided by the core template on some branch or be one of the documented additions of the theme.
 * When the core changes a template, this test fails: review the override, then record the new state with
 * cli/record_template_contracts.php.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(template_contract::class)]
final class template_contract_test extends \advanced_testcase {
    /**
     * Recorded contracts.
     *
     * @return array
     */
    private static function fixture(): array {
        return json_decode(file_get_contents(template_contract::fixture_file()), true);
    }

    /**
     * Overrides to check.
     *
     * @return array
     */
    public static function override_provider(): array {
        $cases = [];
        foreach (array_keys(template_contract::OVERRIDES) as $template) {
            $cases[$template] = [$template];
        }
        return $cases;
    }

    /**
     * Watched templates: overrides and replaced partials.
     *
     * @return array
     */
    public static function watched_provider(): array {
        $cases = [];
        foreach (template_contract::watched() as $template) {
            $cases[$template] = [$template];
        }
        return $cases;
    }

    /**
     * Branches whose recorded contract of a template matches the template of the running site.
     *
     * @param string $template Watched template.
     * @return string[]
     */
    private static function matching_branches(string $template): array {
        $file = template_contract::core_file($template);
        $current = is_readable($file) ? template_contract::extract(file_get_contents($file)) : [];
        $branches = [];
        foreach (self::fixture()['templates'][$template] ?? [] as $branch => $recorded) {
            if ($recorded === $current) {
                $branches[] = (string) $branch;
            }
        }
        return $branches;
    }

    /**
     * The core template exists and matches a recorded branch.
     *
     * Overridden templates must exist, except overrides of templates that exist only from a later branch; replaced
     * partials may be missing where they are recorded as missing.
     *
     * @param string $template Watched template.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('watched_provider')]
    public function test_core_template_matches_contract(string $template): void {
        if (isset(template_contract::OVERRIDES[$template]) && !template_contract::may_be_missing($template)) {
            $file = template_contract::core_file($template);
            $this->assertFileExists($file, "Core template {$template} is missing; the override {$template} must be reviewed.");
        }
        $this->assertNotEmpty(self::fixture()['templates'][$template] ?? []);
        $this->assertNotEmpty(
            self::matching_branches($template),
            "Core template {$template} has changed; review the override and record the new contract."
        );
    }

    /**
     * All watched templates match the same recorded branch (QA-T0.1.0-010).
     *
     * The branch is found from the templates themselves, not from version numbers (ADR-0012). A template that
     * matches only another branch, for example after a backport, or a mix of branches, is reported.
     */
    public function test_all_templates_match_one_branch(): void {
        $common = null;
        $matches = [];
        foreach (template_contract::watched() as $template) {
            $matches[$template] = self::matching_branches($template);
            $common = $common === null ? $matches[$template] : array_values(array_intersect($common, $matches[$template]));
        }
        $this->assertNotEmpty($common, 'The core templates match different branches: ' . json_encode($matches));
    }

    /**
     * Every watched template is recorded for the same branches, so a missing record is noticed.
     */
    public function test_fixture_records_all_branches(): void {
        $fixture = self::fixture();
        $branches = array_keys($fixture['templates'][array_key_first(template_contract::OVERRIDES)]);
        foreach (template_contract::watched() as $template) {
            $this->assertSame($branches, array_keys($fixture['templates'][$template] ?? []), $template);
        }
    }

    /**
     * The override uses only variables that the core provides or that the theme adds.
     *
     * @param string $template Overridden template.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('override_provider')]
    public function test_override_uses_known_variables(string $template): void {
        $fixture = self::fixture();
        $known = $fixture['additions'][$template] ?? [];
        foreach ($fixture['templates'][$template] as $variables) {
            $known = array_merge($known, $variables);
        }
        $override = dirname(__DIR__) . '/' . template_contract::OVERRIDES[$template];
        foreach (template_contract::extract(file_get_contents($override)) as $variable) {
            $this->assertContains($variable, $known, "{$template} uses {$variable}");
        }
    }

    /**
     * Theme additions are methods of the renderer of the theme.
     */
    public function test_additions_are_renderer_methods(): void {
        foreach (self::fixture()['additions'] as $variables) {
            foreach ($variables as $variable) {
                if (str_starts_with($variable, 'output.')) {
                    $this->assertTrue(method_exists(output\core_renderer::class, substr($variable, 7)), $variable);
                }
            }
        }
    }

    /**
     * Every override is rendered through the theme on this branch.
     *
     * @param string $template Overridden template.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('override_provider')]
    public function test_override_is_used(string $template): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->theme = 'ltq';
        $this->assertStringStartsWith(
            $CFG->dirroot . '/theme/ltq/templates/',
            \core\output\mustache_template_finder::get_template_filepath($template, 'ltq')
        );
    }

    /**
     * Extraction of variables and partials.
     */
    public function test_extract(): void {
        $this->assertSame(
            ['.', '>core/x', 'a', 'b.c'],
            template_contract::extract("{{! {{ignored}} }}{{#a}}{{{.}}}{{/a}}{{> core/x }}{{b.c}}{{#str}}k, c{{/str}}")
        );
        $this->assertSame(
            ['$block', '$core/y', '<core/z', 'v'],
            template_contract::extract("{{< core/z }}{{\$block}}{{v}}{{/block}}{{\$ core/y }}{{/ core/y }}{{/ core/z }}")
        );
    }

    /**
     * Every override names its core template, the branches and the reason (upstream note), and keeps the licence
     * before the example context, as the template linter of the CI requires.
     *
     * @param string $template Overridden template.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('override_provider')]
    public function test_override_has_upstream_note(string $template): void {
        $source = file_get_contents(dirname(__DIR__) . '/' . template_contract::OVERRIDES[$template]);
        $this->assertStringContainsString('@template ' . $template, $source);
        $this->assertMatchesRegularExpression('~Upstream: public/\S+\.mustache, MOODLE_50[123]_STABLE~', $source);
        $this->assertMatchesRegularExpression('~\n\s*Reason: \S~', $source);
        $copyright = strpos($source, '@copyright  2026 Learnteq UG (haftungsbeschränkt)');
        $license = strpos($source, '@license');
        $example = strpos($source, 'Example context (json):');
        $this->assertNotFalse($copyright);
        $this->assertNotFalse($example);
        $this->assertLessThan($example, $copyright);
        $this->assertLessThan($example, $license);
    }

    /**
     * Templates around an override may be missing on a branch where they are recorded as missing.
     */
    public function test_may_be_missing(): void {
        $this->assertTrue(template_contract::may_be_missing('core_courseformat/local/content/cm/restricted'));
        $this->assertTrue(template_contract::may_be_missing('core/login_panel'));
        $this->assertFalse(template_contract::may_be_missing('core/full_header'));
        $this->assertTrue(template_contract::may_be_missing('core_courseformat/local/linearnavigation/footer_content'));
        $this->assertFalse(template_contract::may_be_missing('core_course/activity_navigation'));
        $this->assertSame(
            '/x/course/format/templates/local/content/cm/completion.mustache',
            template_contract::core_file('core_courseformat/local/content/cm/completion', '/x')
        );
        $this->assertSame(
            '/x/blocks/myoverview/templates/view-cards.mustache',
            template_contract::core_file('block_myoverview/view-cards', '/x')
        );
        $this->assertSame('/x/theme/boost/templates/navbar.mustache', template_contract::core_file('theme_boost/navbar', '/x'));
        $this->assertSame('/x/lib/templates/skip_links.mustache', template_contract::core_file('core/skip_links', '/x'));
        $this->assertSame(
            '/x/mod/assign/templates/grading_actions.mustache',
            template_contract::core_file('mod_assign/grading_actions', '/x')
        );
        $this->assertSame(
            '/x/course/format/templates/local/activitychooser/item.mustache',
            template_contract::core_file('core_courseformat/local/activitychooser/item', '/x')
        );
        $this->assertSame(
            \core_component::get_component_directory('mod_assign') . '/templates/grading_actions.mustache',
            template_contract::core_file('mod_assign/grading_actions')
        );
    }

    /**
     * Overrides that copy their core template are watched by checksum: the core template of the running site matches
     * the recorded checksum of one branch, the same branch as the contracts (AK-P2a-6, AK-P2c-6).
     */
    public function test_checksums(): void {
        $fixture = self::fixture();
        $branches = null;
        foreach (template_contract::watched() as $template) {
            $matches = self::matching_branches($template);
            $branches = $branches === null ? $matches : array_values(array_intersect($branches, $matches));
        }
        foreach (template_contract::CHECKSUM_OVERRIDES as $template) {
            $this->assertArrayHasKey($template, template_contract::OVERRIDES);
            $recorded = $fixture['checksums'][$template] ?? [];
            $this->assertSame(
                array_map('strval', array_keys($fixture['templates'][$template])),
                array_map('strval', array_keys($recorded))
            );
            $current = template_contract::checksum(template_contract::core_file($template));
            $matching = array_map('strval', array_keys($recorded, $current, true));
            $this->assertNotEmpty($matching, "Core template {$template} has changed; review the override and record it again.");
            $this->assertNotEmpty(array_intersect($matching, $branches), $template);
        }
        // Grading actions: 5.1 and 5.2 are the same, 5.3 differs; the chooser item differs on every branch.
        $actions = $fixture['checksums']['mod_assign/grading_actions'];
        $this->assertSame($actions['501'], $actions['502']);
        $this->assertNotSame($actions['502'], $actions['503']);
        $this->assertCount(3, array_unique($fixture['checksums']['core_courseformat/local/activitychooser/item']));
    }
}
