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
 * Number of courses without the front page, by visibility.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class courses extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'courses';
    }

    /**
     * Course numbers change slowly.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Collect the course numbers.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $DB;
        $counts = $DB->get_records_sql_menu(
            'SELECT visible, COUNT(1) FROM {course} WHERE id <> :siteid GROUP BY visible',
            ['siteid' => SITEID]
        );
        $visible = 0;
        $hidden = 0;
        foreach ($counts as $state => $count) {
            if ((int) $state === 0) {
                $hidden += (int) $count;
            } else {
                $visible += (int) $count;
            }
        }
        $family = new family(
            'ltq_courses',
            'gauge',
            'Number of courses without the front page, by visibility; the sum is the total.'
        );
        $family->add($visible, ['visible' => '1']);
        $family->add($hidden, ['visible' => '0']);
        return [$family];
    }
}
