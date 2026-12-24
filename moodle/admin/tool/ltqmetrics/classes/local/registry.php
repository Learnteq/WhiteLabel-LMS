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

use tool_ltqmetrics\hook\metrics_collection;
use tool_ltqmetrics\local\collectors\contribution;

/**
 * Collects all metrics, keeps them in the application cache and adds the status of every collector.
 *
 * A request serves each collector from the cache while its value is younger than the time to live of the collector.
 * Older values are collected again, so that the endpoint still reports a stopped cron. The scheduled task
 * {@see \tool_ltqmetrics\task\refresh_metrics} renews the values before they expire, so that requests normally read
 * the cache only. Every collector runs in its own error boundary: exceptions and printed output only remove the
 * metrics of that collector, and a failed run is kept for a short time only, so that a passing error does not hide
 * the values until the time to live of the collector ends.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var string[] Names of the built-in families, reserved for this plugin. */
    private const BUILTIN_NAMES = [
        'ltq_build_info', 'ltq_plugin_info', 'ltq_plugin_info_truncated',
        'ltq_cron_last_start_timestamp_seconds', 'ltq_cron_last_success_timestamp_seconds',
        'ltq_cron_last_success_age_seconds', 'ltq_scheduled_task_failures', 'ltq_task_failures',
        'ltq_adhoc_queue_length', 'ltq_adhoc_queue_length_by_component', 'ltq_adhoc_oldest_age_seconds',
        'ltq_adhoc_failed', 'ltq_adhoc_running', 'ltq_adhoc_scheduled',
        'ltq_users_accounts', 'ltq_users_active', 'ltq_courses',
        'ltq_maintenance_mode', 'ltq_upgrade_pending', 'ltq_feature_enabled',
        'ltq_core_ai_provider_instances', 'ltq_core_ai_placement_enabled', 'ltq_core_ai_placements_enabled',
        'ltq_metrics_collector_up', 'ltq_metrics_collector_duration_seconds',
        'ltq_metrics_collected_timestamp_seconds', 'ltq_metrics_rejected_samples', 'ltq_metrics_auth_failures_total',
        // Reserved for the platform plugin (07, section 8.4).
        'ltq_limit_usage_ratio', 'ltq_exam_reserved_participants',
    ];

    /** @var string[] Names reserved for the platform plugin, which may contribute them through the hook. */
    public const PLATFORM_NAMES = ['ltq_limit_usage_ratio', 'ltq_exam_reserved_participants'];

    /** @var string The only component that may contribute the names in {@see self::PLATFORM_NAMES}. */
    public const PLATFORM_COMPONENT = 'local_ltqplatform';

    /** @var int Seconds for which a failed run of a collector is kept before it is collected again. */
    public const FAILURE_TTL = 15;

    /** @var float Duration of a collector in seconds above which its status carries a warning. */
    public const SLOW_SECONDS = 2.0;

    /** @var int Largest number of warnings kept per collector. */
    public const MAX_WARNINGS = 5;

    /** @var collector[]|null Collectors for unit tests, null for the real ones. */
    private static ?array $testcollectors = null;

    /**
     * Names that contributors must not use.
     *
     * @return string[]
     */
    public static function reserved_names(): array {
        return array_values(array_diff(self::BUILTIN_NAMES, self::PLATFORM_NAMES));
    }

    /**
     * Use other collectors in unit tests.
     *
     * @param collector[]|null $collectors Collectors, null to reset.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function set_collectors_for_testing(?array $collectors): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('registry::set_collectors_for_testing() is only available in unit tests.');
        }
        self::$testcollectors = $collectors;
    }

    /**
     * All collectors: built-in ones first, then one per contributing component, sorted by component.
     *
     * @return collector[]
     */
    public static function collectors(): array {
        if (self::$testcollectors !== null) {
            return self::$testcollectors;
        }
        $collectors = [
            new collectors\build(),
            new collectors\plugins(),
            new collectors\cron(),
            new collectors\adhoc(),
            new collectors\users(),
            new collectors\courses(),
            new collectors\site(),
            new collectors\coreai(),
        ];
        if (compat::has_console()) {
            $collectors[] = new collectors\features();
        }
        $bycomponent = [];
        foreach (compat::hook_callbacks(metrics_collection::class) as $definition) {
            $bycomponent[$definition['component']][] = $definition['callback'];
        }
        ksort($bycomponent);
        foreach ($bycomponent as $component => $callbacks) {
            $collectors[] = new contribution((string) $component, $callbacks);
        }
        return $collectors;
    }

    /**
     * Collect all families and the status of every collector.
     *
     * @param bool $refresh Collect everything again instead of using cached values.
     * @param int|null $margin With a value, only collectors whose cached value expires within this many seconds are
     *     collected again; used by the scheduled task.
     * @return array With keys families (family[]) and status (collector name to array with the keys ok, time,
     *     duration, rejected, error, warnings, cached and ttl).
     */
    public static function collect(bool $refresh = false, ?int $margin = null): array {
        $now = compat::now();
        $cache = \cache::make('tool_ltqmetrics', 'snapshot');
        $families = [];
        $status = [];
        foreach (self::collectors() as $collector) {
            $name = $collector->get_name();
            $key = self::cache_key($name);
            $entry = $refresh ? false : $cache->get($key);
            $ttl = max(0, $collector->get_ttl());
            $age = is_array($entry) ? $now - (int) $entry['time'] : PHP_INT_MAX;
            // A failed run is kept for a shorter time than a successful one.
            $entryttl = is_array($entry) ? min($ttl, (int) ($entry['ttl'] ?? $ttl)) : 0;
            $fresh = is_array($entry) && $age >= 0 && $age < $entryttl
                && ($margin === null || $age + $margin < $entryttl);
            if ($fresh) {
                $entry['cached'] = true;
            } else {
                $entry = self::run($collector, $now);
                $entry['ttl'] = $entry['ok'] ? $ttl : min($ttl, self::FAILURE_TTL);
                if ($entry['ttl'] > 0) {
                    $cache->set($key, $entry);
                }
                $entry['cached'] = false;
            }
            $status[$name] = [
                'ok' => (bool) $entry['ok'],
                'time' => (int) $entry['time'],
                'duration' => (float) $entry['duration'],
                'rejected' => (int) $entry['rejected'],
                'error' => (string) $entry['error'],
                'warnings' => array_map('strval', (array) ($entry['warnings'] ?? [])),
                'cached' => (bool) $entry['cached'],
                'ttl' => $ttl,
            ];
            foreach ($entry['families'] as $data) {
                $family = family::from_array($data);
                if (isset($families[$family->name])) {
                    // A second family with the same name would make the output invalid; the first one wins.
                    $status[$name]['ok'] = false;
                    $status[$name]['error'] = "Metric '{$family->name}' is already provided by another collector.";
                    continue;
                }
                $families[$family->name] = $family;
            }
        }
        $families = array_values($families);
        foreach (self::status_families($status) as $family) {
            $families[] = $family;
        }
        return ['families' => $families, 'status' => $status];
    }

    /**
     * Collect and render the exposition text.
     *
     * @param bool $refresh Collect everything again.
     * @return array With keys text (string) and failed (int, number of failed collectors).
     */
    public static function render(bool $refresh = false): array {
        $result = self::collect($refresh);
        $failed = count(array_filter($result['status'], fn(array $status) => !$status['ok']));
        return ['text' => format::render($result['families']), 'failed' => $failed];
    }

    /**
     * Forget all cached values.
     *
     * @return void
     */
    public static function purge(): void {
        \cache::make('tool_ltqmetrics', 'snapshot')->purge();
    }

    /**
     * Run one collector inside an error boundary.
     *
     * Everything the collector prints is captured and discarded: printed output would end up in front of the answer
     * of the endpoint or in the output of the command line script. A collector that prints counts as failed. The
     * error is kept in the status (diagnostics page, command line), not printed.
     *
     * @param collector $collector Collector.
     * @param int $now Current time.
     * @return array Cache entry with keys time, ok, duration, rejected, error, warnings and families.
     */
    private static function run(collector $collector, int $now): array {
        $start = microtime(true);
        $entry = ['time' => $now, 'ok' => true, 'rejected' => 0, 'error' => '', 'warnings' => [], 'families' => []];
        $level = ob_get_level();
        ob_start();
        try {
            foreach ($collector->collect($now) as $family) {
                if (!$family instanceof family) {
                    throw new \coding_exception('A collector returned something that is not a metric family.');
                }
                $entry['families'][] = $family->to_array();
            }
            $entry['rejected'] = $collector->get_rejected();
            $entry['warnings'] = array_slice($collector->get_warnings(), 0, self::MAX_WARNINGS);
        } catch (\Throwable $e) {
            // The families of a failing collector are left out completely, partial values could mislead alerts.
            $entry['ok'] = false;
            $entry['families'] = [];
            $entry['error'] = get_class($e) . ': ' . \core_text::substr($e->getMessage(), 0, 300);
        } finally {
            $printed = '';
            while (ob_get_level() > $level) {
                $printed = (string) ob_get_clean() . $printed;
            }
        }
        if ($printed !== '' && $entry['ok']) {
            $entry['ok'] = false;
            $entry['families'] = [];
            $entry['error'] = 'Unexpected output of ' . strlen($printed) . ' bytes; the values of the collector were discarded.';
        }
        $entry['duration'] = round(microtime(true) - $start, 6);
        if ($entry['duration'] > self::SLOW_SECONDS) {
            $entry['warnings'][] = 'The collector took ' . round($entry['duration'], 1) . ' seconds.';
        }
        return $entry;
    }

    /**
     * Families with the status of every collector.
     *
     * @param array $status Status per collector.
     * @return family[]
     */
    private static function status_families(array $status): array {
        $up = new family(
            'ltq_metrics_collector_up',
            'gauge',
            'Whether the last run of a collector of this endpoint succeeded (1) or failed (0).'
        );
        $duration = new family(
            'ltq_metrics_collector_duration_seconds',
            'gauge',
            'Duration of the last run of a collector in seconds.'
        );
        $time = new family(
            'ltq_metrics_collected_timestamp_seconds',
            'gauge',
            'Unix time at which the values of a collector were collected.'
        );
        $rejected = new family(
            'ltq_metrics_rejected_samples',
            'gauge',
            'Number of samples of a collector that were rejected by the checks of the endpoint.'
        );
        foreach ($status as $name => $item) {
            $labels = ['collector' => $name];
            $up->add($item['ok'] ? 1 : 0, $labels);
            $duration->add($item['duration'], $labels);
            $time->add($item['time'], $labels);
            $rejected->add($item['rejected'], $labels);
        }
        $failures = new family(
            'ltq_metrics_auth_failures_total',
            'counter',
            'Requests to this endpoint refused because of the address or the token, since the cache was purged.'
        );
        foreach (access::failure_counts() as $reason => $count) {
            $failures->add($count, ['reason' => $reason]);
        }
        return [$up, $duration, $time, $rejected, $failures];
    }

    /**
     * Cache key of a collector.
     *
     * @param string $name Collector name.
     * @return string
     */
    private static function cache_key(string $name): string {
        return 'c_' . preg_replace('/[^a-z0-9_]/', '_', $name) . '_' . substr(sha1($name), 0, 8);
    }
}
