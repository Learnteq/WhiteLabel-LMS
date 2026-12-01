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

/**
 * Behat data generator of local_ltqcontent.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqcontent_generator extends behat_generator_base {
    /**
     * Entities that scenarios can create, for example "local_ltqcontent > metadata".
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'metadata' => [
                'singular' => 'metadata',
                'datagenerator' => 'metadata',
                'required' => [],
                'switchids' => ['course' => 'courseid'],
            ],
        ];
    }
}
