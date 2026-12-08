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

namespace tool_ltqmetrics\local;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * Tests of the registry: cache with time to live, error boundaries, status metrics, scheduled task and the whole
 * output of a real site.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\registry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\task\refresh_metrics::class)]
final class registry_test extends \advanced_testcase {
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
     * A collector for the tests that counts its runs.
     *
     * @param string $name Name.
     * @param int $ttl Time to live.
     * @param bool $fail Whether it throws.
     * @param string $metric Name of its metric.
     * @return collector
     */
    private function counting_collector(string $name, int $ttl, bool $fail = false, string $metric = ''): collector {
        return new class ($name, $ttl, $fail, $metric ?: 'ltq_test_' . $name) extends collector {
            /** @var int Number of runs. */
            public int $runs = 0;

            /**
             * Create the collector.
             *
             * @param string $name Name.
             * @param int $ttl Time to live.
             * @param bool $fail Whether it throws.
             * @param string $metric Metric name.
             */
            public function __construct(
                /** @var string Name. */
                private string $name,
                /** @var int Time to live. */
                private int $ttl,
                /** @var bool Whether it throws. */
                private bool $fail,
                /** @var string Metric name. */
                private string $metric,
            ) {
            }

            /**
             * Name.
             *
             * @return string
             */
            public function get_name(): string {
                return $this->name;
            }

            /**
             * Time to live.
             *
             * @return int
             */
            public function get_ttl(): int {
                return $this->ttl;
            }

            /**
             * Collect one gauge with the number of runs.
             *
             * @param int $now Current time.
             * @return family[]
             */
            public function collect(int $now): array {
                $this->runs++;
                if ($this->fail) {
                    throw new \moodle_exception('error');
                }
                $family = new family($this->metric, 'gauge', 'Runs of a test collector.');
                $family->add($this->runs);
                return [$family];
            }
        };
    }

    /**
     * Values are served from the cache within the time to live and collected again afterwards or on request.
     */
    public function test_cache_and_ttl(): void {
        $clock = $this->mock_clock_with_frozen(1800000000);
        $cached = $this->counting_collector('cached', 60);
        $live = $this->counting_collector('live', 0);
        registry::set_collectors_for_testing([$cached, $live]);

        $first = registry::collect();
        $this->assertSame(1, $this->sample_value($first['families'], 'ltq_test_cached'));
        $this->assertFalse($first['status']['cached']['cached']);
        $second = registry::collect();
        $this->assertSame(1, $cached->runs);
        $this->assertSame(2, $live->runs);
        $this->assertTrue($second['status']['cached']['cached']);
        $this->assertSame(1, $this->sample_value($second['families'], 'ltq_test_cached'));

        $clock->bump(59);
        registry::collect();
        $this->assertSame(1, $cached->runs);
        $clock->bump(1);
        $third = registry::collect();
        $this->assertSame(2, $cached->runs);
        $this->assertSame(2, $this->sample_value($third['families'], 'ltq_test_cached'));

        registry::collect(true);
        $this->assertSame(3, $cached->runs);

        // The task collects values that expire before its next run.
        $clock->bump(10);
        registry::collect(false, 30);
        $this->assertSame(3, $cached->runs);
        $clock->bump(25);
        registry::collect(false, 30);
        $this->assertSame(4, $cached->runs);

        registry::purge();
        registry::collect();
        $this->assertSame(5, $cached->runs);
    }

    /**
     * A failing collector only removes its own metrics; its status is 0 and the error is recorded.
     */
    public function test_failing_collector_is_isolated(): void {
        $this->mock_clock_with_frozen(1800000000);
        registry::set_collectors_for_testing([
            $this->counting_collector('first', 60),
            $this->counting_collector('broken', 60, true),
            $this->counting_collector('last', 0),
        ]);
        $result = registry::collect();
        $families = $result['families'];
        $this->assertSame(1, $this->sample_value($families, 'ltq_test_first'));
        $this->assertNull($this->find_family($families, 'ltq_test_broken'));
        $this->assertSame(1, $this->sample_value($families, 'ltq_test_last'));
        $this->assertSame(1, $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'first']));
        $this->assertSame(0, $this->sample_value($families, 'ltq_metrics_collector_up', ['collector' => 'broken']));
        $this->assertSame(1800000000, $this->sample_value(
            $families,
            'ltq_metrics_collected_timestamp_seconds',
            ['collector' => 'broken']
        ));
        $this->assertStringContainsString('moodle_exception', $result['status']['broken']['error']);
        $rendered = registry::render();
        $this->assertSame(1, $rendered['failed']);
        $this->assertSame([], format::validate($rendered['text']));
        $this->assertStringNotContainsString('moodle_exception', $rendered['text']);
    }

    /**
     * A failed run is kept for a short time only, so that a passing error does not hide the values for the whole time
     * to live of the collector (QA-M0.1.0-011).
     */
    public function test_failed_run_is_cached_briefly(): void {
        $clock = $this->mock_clock_with_frozen(1800000000);
        $collector = $this->counting_collector('flaky', 300, true);
        registry::set_collectors_for_testing([$collector]);
        $first = registry::collect();
        $this->assertFalse($first['status']['flaky']['ok']);
        $this->assertSame(1, $collector->runs);
        $clock->bump(registry::FAILURE_TTL - 1);
        registry::collect();
        $this->assertSame(1, $collector->runs);

        // The error is gone: the next request after the short time collects again and gets valid values.
        $recovered = $this->counting_collector('flaky', 300);
        registry::set_collectors_for_testing([$recovered]);
        $clock->bump(1);
        $second = registry::collect();
        $this->assertSame(1, $recovered->runs);
        $this->assertTrue($second['status']['flaky']['ok']);
        $this->assertSame(1, $this->sample_value($second['families'], 'ltq_test_flaky'));
        // A successful run is kept for the whole time to live.
        $clock->bump(299);
        registry::collect();
        $this->assertSame(1, $recovered->runs);
    }

    /**
     * A collector that prints counts as failed, its output is discarded; a slow collector gets a warning
     * (QA-M0.1.0-006).
     */
    public function test_printing_and_slow_collectors(): void {
        $printing = new class extends collector {
            /**
             * Name.
             *
             * @return string
             */
            public function get_name(): string {
                return 'printing';
            }

            /**
             * Time to live.
             *
             * @return int
             */
            public function get_ttl(): int {
                return 0;
            }

            /**
             * Print something next to a family, also from a nested buffer that is left open.
             *
             * @param int $now Current time.
             * @return family[]
             */
            public function collect(int $now): array {
                echo 'zq printed';
                ob_start();
                echo 'zq nested';
                $family = new family('ltq_test_printing', 'gauge', 'Printing collector.');
                $family->add(1);
                return [$family];
            }
        };
        registry::set_collectors_for_testing([$printing, $this->counting_collector('quiet', 0)]);
        $level = ob_get_level();
        ob_start();
        $rendered = registry::render();
        $printed = ob_get_clean();
        $this->assertSame($level, ob_get_level());
        $this->assertSame('', $printed);
        $this->assertSame(1, $rendered['failed']);
        $this->assertStringNotContainsString('zq ', $rendered['text']);
        $this->assertStringNotContainsString('ltq_test_printing', $rendered['text']);
        $this->assertStringContainsString('ltq_test_quiet 1', $rendered['text']);
        $this->assertSame([], format::validate($rendered['text']));
        $status = registry::collect()['status'];
        $this->assertStringContainsString('Unexpected output of 19 bytes', $status['printing']['error']);
        $this->assertSame([], $status['quiet']['warnings']);
    }

    /**
     * Refused requests are counted per reason and exposed as counter, without token or address.
     */
    public function test_auth_failure_counter(): void {
        registry::set_collectors_for_testing([]);
        $text = registry::render()['text'];
        $this->assertStringContainsString('# TYPE ltq_metrics_auth_failures_total counter', $text);
        $this->assertStringContainsString('ltq_metrics_auth_failures_total{reason="token"} 0', $text);
        access::record_failure(access::FAILURE_TOKEN);
        access::record_failure(access::FAILURE_TOKEN);
        access::record_failure(access::FAILURE_ADDRESS);
        $text = registry::render()['text'];
        $this->assertStringContainsString('ltq_metrics_auth_failures_total{reason="token"} 2', $text);
        $this->assertStringContainsString('ltq_metrics_auth_failures_total{reason="address"} 1', $text);
        $this->assertSame([], format::validate($text));
    }

    /**
     * Two collectors with the same metric name: the first one wins, the second is reported as failed.
     */
    public function test_duplicate_names(): void {
        registry::set_collectors_for_testing([
            $this->counting_collector('one', 0, false, 'ltq_test_same'),
            $this->counting_collector('two', 0, false, 'ltq_test_same'),
        ]);
        $result = registry::collect();
        $this->assertCount(1, $this->find_family($result['families'], 'ltq_test_same')->get_samples());
        $this->assertTrue($result['status']['one']['ok']);
        $this->assertFalse($result['status']['two']['ok']);
        $this->assertSame([], format::validate(format::render($result['families'])));
    }

    /**
     * The whole output of the real collectors is valid, uses only known families and documented labels.
     */
    public function test_real_output_is_valid(): void {
        $this->getDataGenerator()->create_user();
        $result = registry::render(true);
        $this->assertSame(0, $result['failed']);
        $this->assertSame([], format::validate($result['text']));
        preg_match_all('/^# TYPE (\S+) (\S+)$/m', $result['text'], $matches);
        foreach ($matches[1] as $name) {
            $this->assertContains($name, array_merge(registry::reserved_names(), ['ltq_limit_usage_ratio']), $name);
        }
        $this->assertContains('ltq_adhoc_queue_length', $matches[1]);
        $this->assertContains('ltq_users_accounts', $matches[1]);
        preg_match_all('/[{,]([a-z_]+)="/', $result['text'], $labels);
        $allowed = ['moodle_version', 'moodle_release', 'moodle_branch', 'php_version', 'db_type', 'db_version', 'theme',
            'suite_version', 'component', 'version', 'release', 'source', 'state', 'window', 'visible', 'mode', 'feature',
            'collector', 'reason'];
        $this->assertSame([], array_values(array_diff(array_unique($labels[1]), $allowed)));
    }

    /**
     * The scheduled task fills the cache, so that a request reads only cached values.
     */
    public function test_task_fills_the_cache(): void {
        $clock = $this->mock_clock_with_frozen(1800000000);
        $cached = $this->counting_collector('cached', 300);
        registry::set_collectors_for_testing([$cached]);
        $task = new \tool_ltqmetrics\task\refresh_metrics();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertSame(1, $cached->runs);
        $result = registry::collect();
        $this->assertSame(1, $cached->runs);
        $this->assertTrue($result['status']['cached']['cached']);
        // The next run within the time to live and outside the margin collects nothing.
        $clock->bump(60);
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertSame(1, $cached->runs);
        $clock->bump(180);
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertSame(2, $cached->runs);
    }
}
