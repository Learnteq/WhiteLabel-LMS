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
 * Fixtures of the tests: external functions with and without descriptions and records of external_functions.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_ltqapidocs\tests\fixtures;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/deprecated_function.php');
require_once(__DIR__ . '/undocumented_function.php');

/**
 * Record of external_functions for a fixture, as the core stores it.
 *
 * @param string $name Function name.
 * @param string $classname Class.
 * @return \stdClass
 */
function tool_ltqapidocs_fixture_record(string $name, string $classname): \stdClass {
    return (object) [
        'id' => 0,
        'name' => $name,
        'classname' => $classname,
        'methodname' => 'execute',
        'classpath' => null,
        'component' => 'tool_ltqapidocs',
        'capabilities' => 'tool/ltqapidocs:view, moodle/site:config',
        'services' => null,
    ];
}
