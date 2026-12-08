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
use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\family;

/**
 * Maintenance mode and pending upgrade. Both are read from configuration and code, without database queries.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class site extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'site';
    }

    /**
     * Cheap values are read on every request.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 0;
    }

    /**
     * Collect the site state.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $CFG;
        $maintenance = new family(
            'ltq_maintenance_mode',
            'gauge',
            'Whether the maintenance mode is on (1) or off (0); web is the setting, cli the file of the command line.'
        );
        $maintenance->add(empty($CFG->maintenance_enabled) ? 0 : 1, ['mode' => 'web']);
        $maintenance->add(file_exists($CFG->dataroot . '/climaintenance.html') ? 1 : 0, ['mode' => 'cli']);

        $upgrade = new family(
            'ltq_upgrade_pending',
            'gauge',
            'Whether the code is newer than the database and an upgrade is pending (1) or not (0).'
        );
        $upgrade->add(compat::upgrade_pending() ? 1 : 0);
        return [$maintenance, $upgrade];
    }
}
