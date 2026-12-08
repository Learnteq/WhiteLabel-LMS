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

namespace tool_ltqmetrics\hook;

use tool_ltqmetrics\local\format;
use tool_ltqmetrics\local\registry;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * Tests of the hook through which plugins contribute metrics.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\hook\metrics_collection::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\contribution::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\registry::class)]
final class metrics_collection_test extends \advanced_testcase {
    use \tool_ltqmetrics\metrics_setup;

    /**
     * Reset caches and overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->reset_metrics();
    }

    /**
     * Reset overrides.
     */
    protected function tearDown(): void {
        $this->reset_metrics();
        parent::tearDown();
    }

    /**
     * A valid contributor adds gauges and counters and is cached; only the platform plugin may use its reserved names.
     */
    public function test_valid_contributor(): void {
        $this->use_fixture_hooks(['good', 'platform']);
        \tool_ltqmetrics\metrics_fixture::$calls = 0;
        $result = registry::collect();
        $families = $result['families'];
        $this->assertSame(3, $this->sample_value($families, 'ltq_fixture_queue_items', ['state' => 'open']));
        $this->assertSame(1.5, $this->sample_value($families, 'ltq_fixture_queue_items', ['state' => 'closed']));
        $this->assertSame('counter', $this->find_family($families, 'ltq_fixture_runs_total')->type);
        $this->assertSame(0.25, $this->sample_value($families, 'ltq_limit_usage_ratio', ['limit' => 'users']));
        $this->assertSame(
            40,
            $this->sample_value($families, 'ltq_exam_reserved_participants', ['window_start' => '2026-12-01T10'])
        );
        $this->assertSame(
            1,
            $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'hook:local_ltqplatform'])
        );
        $this->assertSame(1, $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'hook:local_ltqmgood']));
        $this->assertSame(
            0,
            $this->sample_value($families, 'ltq_metrics_rejected_samples', ['collector' => 'hook:local_ltqmgood'])
        );
        registry::collect();
        $this->assertSame(1, \tool_ltqmetrics\metrics_fixture::$calls);
        $this->assertSame([], format::validate(format::render($families)));
    }

    /**
     * Invalid samples are rejected and counted without printing anything; the valid sample of the same contributor
     * stays. Label names that point to persons are refused also as part of longer names (QA-M0.1.0-005).
     */
    public function test_invalid_samples_are_rejected(): void {
        $this->use_fixture_hooks(['bad']);
        ob_start();
        $result = registry::collect();
        $this->assertSame('', ob_get_clean());
        $families = $result['families'];
        $this->assertSame(1, $this->sample_value($families, 'ltq_fixture_valid'));
        $this->assertSame(1, $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'hook:local_ltqmbad']));
        $this->assertSame(
            26,
            $this->sample_value($families, 'ltq_metrics_rejected_samples', ['collector' => 'hook:local_ltqmbad'])
        );
        // The reasons are shown in the status, limited in number.
        $warnings = $result['status']['hook:local_ltqmbad']['warnings'];
        $this->assertCount(registry::MAX_WARNINGS, $warnings);
        $this->assertStringContainsString('fixture_without_prefix', $warnings[0]);
        $this->assertNull($this->find_family($families, 'ltq_limit_usage_ratio'));
        $text = format::render($families);
        $this->assertSame([], format::validate($text));
        $absent = [
            'fixture_without_prefix', 'ltq_Fixture_Upper', 'ltq_metrics_own', 'ltq_fixture_gauge_total',
            'ltq_fixture_counter', 'ltq_fixture_negative_total', 'ltq_fixture_nan', 'ltq_fixture_help', 'ltq_fixture_email',
            'ltq_fixture_ip', 'ltq_fixture_id', 'ltq_fixture_username', 'ltq_fixture_long', 'ltq_fixture_many',
            'ltq_fixture_user_id', 'ltq_fixture_learner', 'ltq_fixture_student', 'ltq_fixture_email_address',
            'ltq_fixture_course_name', 'ltq_fixture_full_name', 'ltq_fixture_client_ip', 'ltq_fixture_person_name',
            'zq.marker', '203.0.113.77', '4711', 'zqmarker', 'Zq Mustermann', 'Invalid sample of the fixture.',
        ];
        foreach ($absent as $value) {
            $this->assertStringNotContainsString($value, $text, $value);
        }
        // The built-in family keeps its single sample.
        $this->assertSame(1, $this->find_family($families, 'ltq_build_info')->count());
    }

    /**
     * A contributor that throws only loses its own metrics; the endpoint output stays valid.
     */
    public function test_exception_in_contributor(): void {
        $this->use_fixture_hooks(['good', 'broken']);
        $result = registry::collect();
        $families = $result['families'];
        $this->assertNull($this->find_family($families, 'ltq_fixture_broken'));
        $this->assertSame(
            0,
            $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'hook:local_ltqmbroken'])
        );
        $this->assertSame(1, $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'hook:local_ltqmgood']));
        $this->assertSame(3, $this->sample_value($families, 'ltq_fixture_queue_items', ['state' => 'open']));
        $this->assertNotNull($this->find_family($families, 'ltq_users_accounts'));
        $this->assertSame([], format::validate(format::render($families)));
    }

    /**
     * The number of series per contributor is limited.
     */
    public function test_series_limit(): void {
        $this->use_fixture_hooks(['flood']);
        $result = registry::collect();
        $this->assertSame(metrics_collection::MAX_SERIES, $this->find_family($result['families'], 'ltq_fixture_flood')->count());
        $this->assertSame(
            10,
            $this->sample_value($result['families'], 'ltq_metrics_rejected_samples', ['collector' => 'hook:local_ltqmflood'])
        );
    }

    /**
     * The hook offers the current time and returns the reasons of rejections.
     */
    public function test_hook_api(): void {
        $hook = new metrics_collection(1800000000);
        $this->assertSame(1800000000, $hook->now);
        $this->assertSame('', $hook->component);
        $this->assertTrue($hook->gauge('ltq_demo', 'Demo.', 1, ['state' => 'a', 'kind' => 7]));
        $this->assertFalse($hook->gauge('ltq_demo', 'Demo.', 1, ['state' => 'a', 'kind' => 7]));
        $this->assertFalse($hook->gauge('ltq_demo', 'Demo.', 1, ['state' => 'b']));
        $this->assertFalse($hook->gauge('ltq_demo2', 'Demo.', 1, ['state' => ['x']]));
        $this->assertCount(3, $hook->get_rejected());
        $this->assertCount(1, $hook->get_families());
        $this->assertDebuggingNotCalled();
    }

    /**
     * Label names: technical names pass, names that point to persons or single records are refused, also as part of
     * longer names; label values with white space are refused (QA-M0.1.0-005).
     */
    public function test_label_rules(): void {
        $hook = new metrics_collection(1800000000, 'local_ltqmdemo');
        foreach (['limit', 'window', 'window_start', 'state', 'component', 'feature', 'kind', 'valid', 'visible'] as $name) {
            $this->assertTrue($hook->gauge('ltq_demo_' . $name, 'Demo.', 1, [$name => 'x']), $name);
        }
        $denied = ['user_id', 'userid', 'learner', 'student_count', 'teacher', 'email_address', 'mail', 'course_name',
            'coursename', 'full_name', 'display_name', 'client_ip', 'ip', 'id', 'record_id', 'session_key', 'phone_number',
            'participant', 'group', 'cohort_label', 'login'];
        foreach ($denied as $name) {
            $this->assertFalse($hook->gauge('ltq_demo_denied', 'Demo.', 1, [$name => 'x']), $name);
        }
        $this->assertFalse($hook->gauge('ltq_demo_value', 'Demo.', 1, ['state' => 'Zq Mustermann']));
        $this->assertFalse($hook->gauge('ltq_demo_value', 'Demo.', 1, ['state' => "tab\tinside"]));
        $this->assertFalse($hook->gauge('ltq_limit_usage_ratio', 'Usage.', 0.5, ['limit' => 'users']));
        $platform = new metrics_collection(1800000000, registry::PLATFORM_COMPONENT);
        $this->assertTrue($platform->gauge('ltq_limit_usage_ratio', 'Usage.', 0.5, ['limit' => 'users']));
    }

    /**
     * A contributor that prints loses its metrics; the output of the endpoint and of the command line stays valid and
     * nothing is printed (QA-M0.1.0-006).
     */
    public function test_printing_contributor(): void {
        $this->use_fixture_hooks(['good', 'noisy']);
        ob_start();
        $rendered = registry::render(true);
        $cli = \tool_ltqmetrics\local\cli::run(['json' => true, 'refresh' => true]);
        $printed = ob_get_clean();
        $this->assertSame('', $printed);
        $this->assertSame(1, $rendered['failed']);
        $this->assertSame([], format::validate($rendered['text']));
        $this->assertStringNotContainsString('zq noisy output', $rendered['text']);
        $this->assertStringNotContainsString('ltq_fixture_noisy', $rendered['text']);
        $this->assertStringContainsString('ltq_metrics_collector_up{collector="hook:local_ltqmnoisy"} 0', $rendered['text']);
        $this->assertStringContainsString('ltq_fixture_queue_items', $rendered['text']);

        $data = json_decode($cli['output'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(\tool_ltqmetrics\local\cli::EXIT_PROBLEM, $cli['exitcode']);
        $this->assertStringNotContainsString('zq noisy output', $cli['output']);
        $noisy = array_values(array_filter($data['collectors'], fn($c) => $c['name'] === 'hook:local_ltqmnoisy'));
        $this->assertFalse($noisy[0]['ok']);
        $this->assertStringContainsString('Unexpected output', $noisy[0]['error']);
    }
}
