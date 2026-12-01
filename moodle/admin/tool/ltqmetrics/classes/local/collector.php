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

/**
 * Source of one group of metrics.
 *
 * Each collector runs in its own error boundary and its result is kept in the application cache for the time to
 * live of the collector. Collectors return counts and timestamps only, never data about single persons.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class collector {
    /** @var int Largest number of component labels per family; further components are summed up as "other". */
    public const MAX_COMPONENTS = 50;

    /**
     * Name of the collector, used as label value of the status metrics and as cache key.
     *
     * @return string Lower case letters, digits, underscores and one optional colon.
     */
    abstract public function get_name(): string;

    /**
     * Seconds for which a collected value may be served from the cache.
     *
     * @return int
     */
    abstract public function get_ttl(): int;

    /**
     * Collect the metric families.
     *
     * @param int $now Current time.
     * @return family[]
     */
    abstract public function collect(int $now): array;

    /**
     * Number of rejected samples of the last run, for collectors that check foreign input.
     *
     * @return int
     */
    public function get_rejected(): int {
        return 0;
    }

    /**
     * Warnings of the last run, for example the reasons of rejected samples; shown in the status, never in the output.
     *
     * @return string[]
     */
    public function get_warnings(): array {
        return [];
    }

    /**
     * Label value for a component as stored in the task tables. Core tasks are stored as "moodle" or empty.
     *
     * @param string $component Stored component.
     * @return string Frankenstyle component, "core" or "other" for values that are no component name.
     */
    public static function component_label(string $component): string {
        $component = trim($component);
        if ($component === '' || $component === 'moodle' || $component === 'core') {
            return 'core';
        }
        if (!preg_match('/^[a-z][a-z0-9]*(_[a-z][a-z0-9_]*)?$/D', $component) || strlen($component) > 100) {
            return 'other';
        }
        return $component;
    }

    /**
     * Limit counts per component to the largest {@see self::MAX_COMPONENTS} entries, the rest is summed up as other.
     *
     * @param array $counts Component label to count.
     * @return array Component label to count, sorted by component.
     */
    public static function limit_components(array $counts): array {
        $merged = [];
        foreach ($counts as $component => $count) {
            $label = self::component_label((string) $component);
            $merged[$label] = ($merged[$label] ?? 0) + (int) $count;
        }
        if (count($merged) > self::MAX_COMPONENTS) {
            $other = $merged['other'] ?? 0;
            unset($merged['other']);
            arsort($merged);
            $kept = array_slice($merged, 0, self::MAX_COMPONENTS - 1, true);
            $merged = $kept + ['other' => $other + array_sum(array_slice($merged, self::MAX_COMPONENTS - 1))];
        }
        ksort($merged);
        return $merged;
    }
}
