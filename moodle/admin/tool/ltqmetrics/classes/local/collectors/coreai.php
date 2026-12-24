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

namespace tool_ltqmetrics\local\collectors;

use tool_ltqmetrics\local\collector;
use tool_ltqmetrics\local\family;

/**
 * State of the AI subsystem of the core (US-E19-014 AK5): provider instances and placements.
 *
 * Placements can be locked by forced settings in config.php, provider instances live in the database and can
 * not. The platform therefore watches these numbers on instances without the AI package. The collector counts,
 * it reads neither names nor configuration of an instance.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class coreai extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'coreai';
    }

    /**
     * An instance created by hand should be seen soon, the queries are cheap.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 60;
    }

    /**
     * Collect the numbers of the AI subsystem.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $DB;
        $counts = $DB->get_records_sql_menu('SELECT enabled, COUNT(1) FROM {ai_providers} GROUP BY enabled');
        $enabled = 0;
        $disabled = 0;
        foreach ($counts as $state => $count) {
            if ((int) $state === 0) {
                $disabled += (int) $count;
            } else {
                $enabled += (int) $count;
            }
        }
        $instances = new family(
            'ltq_core_ai_provider_instances',
            'gauge',
            'Number of provider instances of the AI subsystem of the core, by state; 0 on a site without AI.'
        );
        $instances->add($enabled, ['state' => 'enabled']);
        $instances->add($disabled, ['state' => 'disabled']);

        $names = array_keys(\core_plugin_manager::instance()->get_installed_plugins('aiplacement') ?: []);
        sort($names, SORT_STRING);
        $placement = new family(
            'ltq_core_ai_placement_enabled',
            'gauge',
            'Whether a placement of the AI subsystem of the core is on (1) or off (0); forced settings count.'
        );
        $on = 0;
        foreach ($names as $index => $name) {
            $state = \core\plugininfo\aiplacement::is_plugin_enabled((string) $name) ? 1 : 0;
            $on += $state;
            if ($index < self::MAX_COMPONENTS) {
                $placement->add($state, ['component' => self::component_label('aiplacement_' . $name)]);
            }
        }
        $total = new family(
            'ltq_core_ai_placements_enabled',
            'gauge',
            'Number of placements of the AI subsystem of the core that are on; 0 on a site without AI.'
        );
        $total->add($on);
        return [$instances, $placement, $total];
    }
}
