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

namespace tool_ltqmetrics;

use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\family;
use tool_ltqmetrics\local\registry;

/**
 * Helpers of the unit tests of tool_ltqmetrics.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait metrics_setup {
    /**
     * Start every test with an empty cache and the real collectors.
     *
     * @return void
     */
    protected function reset_metrics(): void {
        registry::set_collectors_for_testing(null);
        compat::override_for_testing(null);
        registry::purge();
    }

    /**
     * Use only the hook callbacks of the given fixture contributors.
     *
     * The contributor "platform" is registered as local_ltqplatform, the others as local_ltqm and their name.
     *
     * @param string[] $contributors Names of the fixture files without prefix and extension (good, bad, broken, flood,
     *     noisy, platform).
     * @return void
     */
    protected function use_fixture_hooks(array $contributors): void {
        require_once(__DIR__ . '/metrics_fixture.php');
        $files = [];
        foreach ($contributors as $name) {
            $component = $name === 'platform' ? \tool_ltqmetrics\local\registry::PLATFORM_COMPONENT : 'local_ltqm' . $name;
            $files[$component] = __DIR__ . '/hooks_' . $name . '.php';
        }
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($files));
        if (compat::has_console()) {
            \local_ltqconsole\api\features::reset_caches();
        }
        registry::purge();
    }

    /**
     * Find a family by name.
     *
     * @param family[] $families Families.
     * @param string $name Name.
     * @return family|null
     */
    protected function find_family(array $families, string $name): ?family {
        foreach ($families as $family) {
            if ($family->name === $name) {
                return $family;
            }
        }
        return null;
    }

    /**
     * Value of the series with exactly the given labels.
     *
     * @param family[] $families Families.
     * @param string $name Metric name.
     * @param array $labels Labels.
     * @return int|float|null Null if the series does not exist.
     */
    protected function sample_value(array $families, string $name, array $labels = []): int|float|null {
        $family = $this->find_family($families, $name);
        if ($family === null) {
            return null;
        }
        foreach ($family->get_samples() as $sample) {
            if ($sample['labels'] == $labels) {
                return $sample['value'];
            }
        }
        return null;
    }
}
