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

namespace local_ltqconsole;

use local_ltqconsole\api\features;
use local_ltqconsole\hook\feature_registration;
use local_ltqconsole\local\declaration;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of the feature flag service.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(features::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(feature_registration::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(declaration::class)]
final class features_test extends \advanced_testcase {
    use fixture_setup;

    /** @var string Key with default on and all levels. */
    private const REPORTS = 'local_ltqfixture:reports';

    /** @var string Key with default off that depends on REPORTS. */
    private const BADGES = 'local_ltqfixture:badges';

    /** @var string Key that requires an approval. */
    private const TEAMVIEW = 'local_ltqfixture:teamview';

    /** @var string Key that can only be switched on instance level. */
    private const DASHBOARD = 'local_ltqfixture:dashboard';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_fixture_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->drop_fixture_table();
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * Build category A with subcategory A1 and course CA, category B with course CB.
     *
     * @return array Contexts indexed by catA, catA1, courseA, catB, courseB.
     */
    private function create_tree(): array {
        $generator = $this->getDataGenerator();
        $cata = $generator->create_category(['name' => 'A']);
        $cata1 = $generator->create_category(['name' => 'A1', 'parent' => $cata->id]);
        $catb = $generator->create_category(['name' => 'B']);
        $coursea = $generator->create_course(['category' => $cata1->id]);
        $courseb = $generator->create_course(['category' => $catb->id]);
        return [
            'catA' => \context_coursecat::instance($cata->id),
            'catA1' => \context_coursecat::instance($cata1->id),
            'courseA' => \context_course::instance($coursea->id),
            'catB' => \context_coursecat::instance($catb->id),
            'courseB' => \context_course::instance($courseb->id),
        ];
    }

    public function test_declarations_are_collected_from_hook(): void {
        $declarations = features::get_declarations();
        $this->assertSame([self::BADGES, self::DASHBOARD, self::REPORTS, self::TEAMVIEW], array_keys($declarations));

        $reports = $declarations[self::REPORTS];
        $this->assertSame('local_ltqfixture', $reports->component);
        $this->assertTrue($reports->default);
        $this->assertSame([CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE], $reports->levels);
        $this->assertTrue($reports->has_datacounter());
        $this->assertSame(self::REPORTS, $reports->get_title());
        $this->assertSame('', $reports->get_description());

        $this->assertSame([self::REPORTS], $declarations[self::BADGES]->dependencies);
        $this->assertTrue($declarations[self::TEAMVIEW]->requiresapproval);
        $this->assertFalse($declarations[self::TEAMVIEW]->default);
        $this->assertTrue(features::is_declared(self::DASHBOARD));
        $this->assertFalse(features::is_declared('local_ltqfixture:unknown'));
    }

    public function test_defaults_apply_without_entries(): void {
        $this->assertTrue(features::enabled(self::REPORTS));
        $this->assertFalse(features::enabled(self::BADGES));
        $this->assertTrue(features::enabled(self::DASHBOARD));
        $this->assertFalse(features::enabled(self::TEAMVIEW));
    }

    public function test_resolution_order_course_categories_system_default(): void {
        $tree = $this->create_tree();

        // Default on everywhere.
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseA']));

        // Instance off.
        features::set_state(self::REPORTS, \context_system::instance(), false);
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseB']));

        // Category A on, inherited by subcategory and course, not by category B.
        features::set_state(self::REPORTS, $tree['catA'], true);
        $this->assertTrue(features::enabled(self::REPORTS, $tree['catA1']));
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseB']));

        // The nearest category wins over the upper one.
        features::set_state(self::REPORTS, $tree['catA1'], false);
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertTrue(features::enabled(self::REPORTS, $tree['catA']));

        // The course wins over all categories.
        features::set_state(self::REPORTS, $tree['courseA'], true);
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertTrue(features::get_own_state(self::REPORTS, $tree['courseA']));
        $this->assertFalse(features::get_inherited_state(self::REPORTS, $tree['courseA']));

        // Contexts below a course resolve like the course.
        $page = $this->getDataGenerator()->create_module('page', ['course' => $tree['courseA']->instanceid]);
        $this->assertTrue(features::enabled(self::REPORTS, \context_module::instance($page->cmid)));
    }

    public function test_category_off_applies_to_subcategories_only_in_its_branch(): void {
        $tree = $this->create_tree();
        features::set_state(self::REPORTS, $tree['catA'], false);
        $this->assertFalse(features::enabled(self::REPORTS, $tree['catA1']));
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseB']));
        $this->assertTrue(features::enabled(self::REPORTS));
    }

    public function test_inherit_removes_entry(): void {
        global $DB;
        $tree = $this->create_tree();
        features::set_state(self::REPORTS, $tree['courseA'], false);
        $conditions = ['feature' => self::REPORTS, 'contextid' => $tree['courseA']->id];
        $this->assertTrue($DB->record_exists('local_ltqconsole_flag', $conditions));
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));

        $this->assertTrue(features::set_state(self::REPORTS, $tree['courseA'], null));
        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', ['feature' => self::REPORTS]));
        $this->assertNull(features::get_own_state(self::REPORTS, $tree['courseA']));
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseA']));

        // Nothing to change.
        $this->assertFalse(features::set_state(self::REPORTS, $tree['courseA'], null));
    }

    public function test_unchanged_state_is_not_written_again(): void {
        $sink = $this->redirectEvents();
        $this->assertTrue(features::set_state(self::REPORTS, \context_system::instance(), false, 'Test'));
        $this->assertFalse(features::set_state(self::REPORTS, \context_system::instance(), false));
        $this->assertCount(1, $sink->get_events());
    }

    public function test_course_moved_to_other_category_inherits_new_category(): void {
        $tree = $this->create_tree();
        features::set_state(self::REPORTS, $tree['catA'], false);
        features::set_state(self::BADGES, $tree['courseA'], true);
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));

        move_courses([$tree['courseA']->instanceid], $tree['catB']->instanceid);
        features::reset_caches();
        $coursecontext = \context_course::instance($tree['courseA']->instanceid);
        $this->assertTrue(features::enabled(self::REPORTS, $coursecontext));
        $this->assertTrue(features::get_own_state(self::BADGES, $coursecontext));
        $this->assertTrue(features::enabled(self::BADGES, $coursecontext));
    }

    public function test_level_not_allowed(): void {
        $tree = $this->create_tree();
        try {
            features::set_state(self::DASHBOARD, $tree['courseA'], false);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('levelnotallowed', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('levelnotallowed', 'local_ltqconsole', self::TEAMVIEW));
        features::set_state(self::TEAMVIEW, $tree['courseA'], false);
    }

    public function test_unknown_key_returns_false_with_debugging(): void {
        $this->assertFalse(features::enabled('local_ltqfixture:unknown'));
        $this->assertDebuggingCalled("Unknown feature key 'local_ltqfixture:unknown'.", DEBUG_DEVELOPER);

        $this->expectException(\moodle_exception::class);
        features::set_state('local_ltqfixture:unknown', \context_system::instance(), true);
    }

    public function test_dependency_off_disables_dependent_feature(): void {
        $tree = $this->create_tree();
        features::set_state(self::BADGES, \context_system::instance(), true);
        $this->assertTrue(features::enabled(self::BADGES, $tree['courseA']));

        features::set_state(self::REPORTS, $tree['courseA'], false);
        $this->assertFalse(features::enabled(self::BADGES, $tree['courseA']));
        $this->assertTrue(features::enabled(self::BADGES, $tree['courseB']));

        features::set_state(self::REPORTS, \context_system::instance(), false);
        $this->assertFalse(features::enabled(self::BADGES));
        // The own value of the dependent key stays stored.
        $this->assertTrue(features::get_own_state(self::BADGES, \context_system::instance()));
    }

    public function test_dependency_cycle_is_detected(): void {
        $this->use_fixture_hooks(['local_ltqcycle' => __DIR__ . '/fixtures/hooks_cycle.php']);
        $this->assertFalse(features::enabled('local_ltqcycle:first'));
        $this->assertDebuggingCalled("Dependency cycle detected for feature key 'local_ltqcycle:first'.", DEBUG_DEVELOPER);
    }

    public function test_approval_required_before_switching_on(): void {
        $system = \context_system::instance();
        try {
            features::set_state(self::TEAMVIEW, $system, true);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('approvalrequired', $e->errorcode);
        }
        $this->assertFalse(features::enabled(self::TEAMVIEW));

        $approval = features::record_approval(self::TEAMVIEW, $system, 'Works agreement', 'Works council', 'BV-2026-01');
        $this->assertTrue(features::has_valid_approval(self::TEAMVIEW, $system));
        $this->assertFalse(features::enabled(self::TEAMVIEW), 'An approval alone does not switch on.');

        features::set_state(self::TEAMVIEW, $system, true);
        $this->assertTrue(features::enabled(self::TEAMVIEW));

        features::revoke_approval($approval->get('id'));
        $this->assertFalse(features::has_valid_approval(self::TEAMVIEW, $system));
        $this->assertFalse(features::enabled(self::TEAMVIEW));
        // The stored state and the approval record stay as evidence.
        $this->assertTrue(features::get_own_state(self::TEAMVIEW, $system));
        $this->assertCount(1, features::get_approvals(self::TEAMVIEW));

        // Switching off is always possible.
        $this->assertTrue(features::set_state(self::TEAMVIEW, $system, false));
    }

    public function test_approval_in_category_applies_to_its_branch_only(): void {
        $tree = $this->create_tree();
        features::record_approval(self::TEAMVIEW, $tree['catA'], 'Statute', 'School board');
        features::set_state(self::TEAMVIEW, $tree['catA'], true);
        $this->assertTrue(features::enabled(self::TEAMVIEW, $tree['courseA']));
        $this->assertFalse(features::enabled(self::TEAMVIEW, $tree['courseB']));
        $this->assertFalse(features::has_valid_approval(self::TEAMVIEW, \context_system::instance()));

        $this->expectException(\moodle_exception::class);
        features::set_state(self::TEAMVIEW, $tree['catB'], true);
    }

    public function test_approval_in_system_context_applies_everywhere(): void {
        $tree = $this->create_tree();
        features::record_approval(self::TEAMVIEW, \context_system::instance(), 'Works agreement', 'Works council');
        features::set_state(self::TEAMVIEW, $tree['catB'], true);
        $this->assertTrue(features::enabled(self::TEAMVIEW, $tree['courseB']));
        $this->assertFalse(features::enabled(self::TEAMVIEW, $tree['courseA']));
    }

    public function test_record_approval_validation(): void {
        $system = \context_system::instance();
        try {
            features::record_approval(self::REPORTS, $system, 'Works agreement', 'Works council');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('approvalnotrequired', $e->errorcode);
        }
        try {
            features::record_approval(self::TEAMVIEW, $system, ' ', 'Works council');
            $this->fail('Exception expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('legalbasis', $e->getMessage());
        }
        $approval = features::record_approval(self::TEAMVIEW, $system, 'Consent', 'Data protection officer', '', 12345);
        $this->assertSame(12345, (int) $approval->get('approvedat'));
        $this->assertNull($approval->get('documentref'));
        features::revoke_approval($approval->get('id'));

        $this->expectException(\moodle_exception::class);
        features::revoke_approval($approval->get('id'));
    }

    public function test_application_cache_hit_avoids_database(): void {
        global $DB;
        $tree = $this->create_tree();
        features::set_state(self::REPORTS, $tree['catA'], false);
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));

        // Request cache hit.
        $reads = $DB->perf_get_reads();
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertSame($reads, $DB->perf_get_reads());

        // Application cache hit after the request cache is gone.
        \cache::make('local_ltqconsole', 'resolved')->purge();
        $reads = $DB->perf_get_reads();
        $this->assertFalse(features::enabled(self::REPORTS, $tree['courseA']));
        $this->assertTrue(features::enabled(self::REPORTS, $tree['courseB']));
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    public function test_write_invalidates_only_written_key(): void {
        $cache = \cache::make('local_ltqconsole', 'flags');
        features::enabled(self::REPORTS);
        features::enabled(self::DASHBOARD);
        $this->assertNotFalse($cache->get_versioned(self::REPORTS, 0));
        $this->assertNotFalse($cache->get_versioned(self::DASHBOARD, 0));

        features::set_state(self::DASHBOARD, \context_system::instance(), false);
        $this->assertFalse($cache->get_versioned(self::DASHBOARD, 0));
        $this->assertNotFalse($cache->get_versioned(self::REPORTS, 0));
        $this->assertFalse(features::enabled(self::DASHBOARD));

        features::record_approval(self::TEAMVIEW, \context_system::instance(), 'Consent', 'Works council');
        $this->assertNotFalse($cache->get_versioned(self::REPORTS, 0));
        $this->assertFalse($cache->get_versioned(self::TEAMVIEW, 0));
        $this->assertTrue(features::has_valid_approval(self::TEAMVIEW, \context_system::instance()));
        $this->assertSame([SYSCONTEXTID => true], $cache->get_versioned(self::TEAMVIEW, 0)['approvals']);
    }

    public function test_package_restriction(): void {
        set_config('packagefeatures', json_encode([self::DASHBOARD]), 'local_ltqconsole');
        features::reset_caches();
        $this->assertFalse(features::is_package_allowed(self::REPORTS));
        $this->assertFalse(features::enabled(self::REPORTS));
        $this->assertTrue(features::enabled(self::DASHBOARD));
        try {
            features::set_state(self::REPORTS, \context_system::instance(), true);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('packagerestricted', $e->errorcode);
        }

        set_config('packagefeatures', '["local_ltqfixture", "local_other"]', 'local_ltqconsole');
        features::reset_caches();
        $this->assertTrue(features::enabled(self::REPORTS));
    }

    /**
     * Values of the setting packagefeatures and the expected result for REPORTS and DASHBOARD.
     *
     * @return array
     */
    public static function package_provider(): array {
        return [
            'not set' => ['', true, true, false],
            'empty JSON list' => ['[]', true, true, false],
            'empty JSON list with spaces' => [' [ ] ', true, true, false],
            'component' => ['["local_ltqfixture"]', true, true, false],
            'single key' => ['["local_ltqfixture:dashboard"]', false, true, false],
            'other component' => ['["local_other"]', false, false, false],
            'not JSON' => ['local_ltqfixture', false, false, true],
            'JSON object' => ['{"a": "local_ltqfixture"}', false, false, true],
            'JSON list with numbers' => ['[1]', false, false, true],
            'JSON string' => ['"local_ltqfixture"', false, false, true],
        ];
    }

    /**
     * Regression test for QA-0.1.0-001: packagefeatures is a JSON list (07, section 8.2).
     *
     * @param string $value Setting value.
     * @param bool $reports Expected result for REPORTS.
     * @param bool $dashboard Expected result for DASHBOARD.
     * @param bool $debugging Whether a configuration error is reported.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('package_provider')]
    public function test_package_features_json_list(string $value, bool $reports, bool $dashboard, bool $debugging): void {
        set_config('packagefeatures', $value, 'local_ltqconsole');
        features::reset_caches();
        $this->assertSame($reports, features::is_package_allowed(self::REPORTS));
        $this->assertSame($dashboard, features::is_package_allowed(self::DASHBOARD));
        $this->assertSame($reports, features::enabled(self::REPORTS));
        if ($debugging) {
            $this->assertDebuggingCalled('The setting local_ltqconsole/packagefeatures is not a JSON list of feature keys, ' .
                'all features are blocked.', DEBUG_DEVELOPER);
        } else {
            $this->assertDebuggingNotCalled();
        }
    }

    public function test_package_setting_is_read_once_per_request(): void {
        global $DB;
        set_config('packagefeatures', '["local_ltqfixture"]', 'local_ltqconsole');
        features::reset_caches();
        $this->assertTrue(features::is_package_allowed(self::REPORTS));
        $reads = $DB->perf_get_reads();
        for ($i = 0; $i < 10; $i++) {
            features::is_package_allowed(self::REPORTS);
        }
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * Regression test for QA-0.1.0-002: an entry a parallel request writes after a revocation is not used.
     */
    public function test_stale_cache_entry_after_revocation_is_ignored(): void {
        $system = \context_system::instance();
        $approval = features::record_approval(self::TEAMVIEW, $system, 'Works agreement', 'Works council');
        features::set_state(self::TEAMVIEW, $system, true);
        $this->assertTrue(features::enabled(self::TEAMVIEW));

        // A parallel request has read the state before the revocation ...
        $cache = \cache::make('local_ltqconsole', 'flags');
        $version = null;
        $stale = $cache->get_versioned(self::TEAMVIEW, 0, IGNORE_MISSING, $version);
        $this->assertSame([SYSCONTEXTID => true], $stale['approvals']);
        features::revoke_approval($approval->get('id'));
        // ... and writes it to the application cache afterwards.
        $cache->set_versioned(self::TEAMVIEW, $version, $stale);
        \cache::make('local_ltqconsole', 'resolved')->purge();

        $this->assertFalse(features::has_valid_approval(self::TEAMVIEW, $system));
        $this->assertFalse(features::enabled(self::TEAMVIEW));
    }

    public function test_stale_cache_entry_is_ignored_after_generation_was_lost(): void {
        $system = \context_system::instance();
        features::set_state(self::REPORTS, $system, false);
        $this->assertFalse(features::enabled(self::REPORTS));
        $cache = \cache::make('local_ltqconsole', 'flags');
        $version = null;
        $stale = $cache->get_versioned(self::REPORTS, 0, IGNORE_MISSING, $version);

        // The store evicted the generation and the entry holds an old state.
        $stale['flags'][SYSCONTEXTID] = 1;
        $cache->set_versioned(self::REPORTS, $version, $stale);
        $cache->delete('generation:' . self::REPORTS);
        \cache::make('local_ltqconsole', 'resolved')->purge();

        $this->assertFalse(features::enabled(self::REPORTS));
    }

    /**
     * Regression test for QA-0.1.0-006: a parallel first insert does not fail.
     */
    public function test_parallel_first_insert_updates_the_existing_entry(): void {
        global $DB;
        $system = \context_system::instance();
        // The parallel request inserted the entry after this request found none.
        $DB->insert_record('local_ltqconsole_flag', (object) [
            'feature' => self::REPORTS, 'contextid' => $system->id, 'state' => 1,
            'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        try {
            (new \local_ltqconsole\persistent\flag(0, (object) [
                'feature' => self::REPORTS, 'contextid' => $system->id, 'state' => 0,
            ]))->create();
            $this->fail('The unique index must reject a second entry');
        } catch (\dml_write_exception $e) {
            $this->assertSame(1, $DB->count_records('local_ltqconsole_flag'));
        }

        $method = new \ReflectionMethod(features::class, 'save_flag');
        $record = $method->invoke(null, null, self::REPORTS, $system, 0, 'Parallel');
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag'));
        $this->assertSame(0, (int) $record->get('state'));
        $this->assertSame('Parallel', $DB->get_field('local_ltqconsole_flag', 'reason', ['feature' => self::REPORTS]));
        features::invalidate(self::REPORTS);
        $this->assertFalse(features::enabled(self::REPORTS));
    }

    /**
     * Regression test for QA-0.1.0-017: a dependency on a missing plugin emits no debugging message.
     */
    public function test_dependency_on_missing_plugin_is_not_met_silently(): void {
        $this->use_fixture_hooks(['local_ltqoptional' => __DIR__ . '/fixtures/hooks_optional.php']);
        $this->assertFalse(features::enabled('local_ltqoptional:thing'));
        $this->assertFalse(features::enabled('local_ltqoptional:thing', \context_system::instance()));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Resolution time with many course exceptions (US-E14-006 AK4).
     */
    #[\PHPUnit\Framework\Attributes\Group('ltq_performance')]
    public function test_resolution_time_with_many_course_exceptions(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $subcategory = $generator->create_category(['parent' => $category->id]);
        $contexts = [];
        for ($i = 0; $i < 10; $i++) {
            $course = $generator->create_course(['category' => $i % 2 ? $category->id : $subcategory->id]);
            $contexts[] = \context_course::instance($course->id);
        }
        features::set_state(self::REPORTS, \context_coursecat::instance($category->id), false);
        features::set_state(self::REPORTS, $contexts[0], true);
        // Further exceptions of other courses, stored like the console stores them.
        $records = [];
        for ($i = 1; $i <= 1000; $i++) {
            $records[] = ['feature' => self::REPORTS, 'contextid' => 1000000 + $i, 'state' => $i % 2,
                'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time()];
        }
        $DB->insert_records('local_ltqconsole_flag', $records);
        features::invalidate(self::REPORTS);

        $resolved = \cache::make('local_ltqconsole', 'resolved');
        $calls = 10000;
        $start = microtime(true);
        for ($i = 0; $i < $calls; $i++) {
            // Without the request cache every call resolves the context path.
            $resolved->purge();
            features::enabled(self::REPORTS, $contexts[$i % 10]);
        }
        $average = (microtime(true) - $start) / $calls * 1000;
        $this->assertLessThan(2.0, $average, sprintf('Average resolution time %.4f ms', $average));
        $this->assertTrue(features::enabled(self::REPORTS, $contexts[0]));
        $this->assertFalse(features::enabled(self::REPORTS, $contexts[1]));
    }

    public function test_registration_errors_are_isolated(): void {
        $this->use_fixture_hooks([
            'local_ltqbroken' => __DIR__ . '/fixtures/hooks_broken.php',
            'local_ltqfixture' => __DIR__ . '/fixtures/hooks.php',
        ]);
        $declarations = features::get_declarations();
        $this->assertDebuggingCalled("Feature registration of 'local_ltqbroken' failed: Coding error detected, " .
            "it must be fixed by a programmer: Broken registration", DEBUG_DEVELOPER);
        $this->assertArrayHasKey(self::REPORTS, $declarations);
        $this->assertArrayHasKey('local_ltqbroken:first', $declarations);
        $this->assertTrue(features::enabled(self::REPORTS));
    }

    public function test_invalid_declarations_are_skipped(): void {
        $hook = new feature_registration();
        $hook->set_component('local_ltqfixture');

        $this->assertFalse($hook->add_feature('Local_Bad Key'));
        $this->assertDebuggingCalled("Invalid feature key 'Local_Bad Key'.");
        $this->assertFalse($hook->add_feature('local_other:thing'));
        $this->assertDebuggingCalled("Feature key 'local_other:thing' does not belong to component 'local_ltqfixture'.");
        $this->assertFalse($hook->add_feature('local_ltqfixture:levels', levels: [CONTEXT_MODULE]));
        $this->assertDebuggingCalled("Feature key 'local_ltqfixture:levels' declares invalid levels.");
        $this->assertFalse($hook->add_feature('local_ltqfixture:nosystem', levels: [CONTEXT_COURSE]));
        $this->assertDebuggingCalled("Feature key 'local_ltqfixture:nosystem' must allow the instance level.");
        $this->assertFalse($hook->add_feature('local_ltqfixture:dep', dependencies: ['local_ltqfixture:dep']));
        $this->assertDebuggingCalled("Feature key 'local_ltqfixture:dep' declares an invalid dependency.");

        $this->assertTrue($hook->add_feature('local_ltqfixture', default: true));
        $this->assertFalse($hook->add_feature('local_ltqfixture'));
        $this->assertDebuggingCalled("Feature key 'local_ltqfixture' is declared more than once.");

        $this->assertTrue($hook->add_feature('local_ltqfixture:personal', default: true, requiresapproval: true));
        $this->assertDebuggingCalled("Feature key 'local_ltqfixture:personal' requires an approval and must be off by default.");
        $this->assertFalse($hook->get_declarations()['local_ltqfixture:personal']->default);
        $this->assertCount(2, $hook->get_declarations());
    }

    public function test_switching_off_keeps_data(): void {
        global $DB;
        $this->create_fixture_table();
        foreach (['one', 'two', 'three'] as $index => $name) {
            $DB->insert_record(feature_fixture::TABLE, (object) ['name' => $name, 'value' => $index]);
        }
        $checksum = fn() => sha1(json_encode(array_values($DB->get_records(feature_fixture::TABLE, null, 'id'))));
        $before = $checksum();
        $system = \context_system::instance();
        $this->assertSame(3, features::count_data(self::REPORTS, $system));
        $this->assertNull(features::count_data(self::DASHBOARD, $system));

        features::set_state(self::REPORTS, $system, false);
        $this->assertFalse(features::enabled(self::REPORTS));
        $this->assertSame($before, $checksum());

        features::set_state(self::REPORTS, $system, true);
        $this->assertTrue(features::enabled(self::REPORTS));
        $this->assertSame($before, $checksum());
        $this->assertSame(3, $DB->count_records(feature_fixture::TABLE));
    }

    public function test_package_and_level_names(): void {
        $this->assertSame('system', declaration::level_name(CONTEXT_SYSTEM));
        $this->assertSame('category', declaration::level_name(CONTEXT_COURSECAT));
        $this->assertSame('course', declaration::level_name(CONTEXT_COURSE));
        $this->assertSame('other', declaration::level_name(CONTEXT_MODULE));
    }
}
