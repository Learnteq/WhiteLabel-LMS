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

namespace tool_ltqapidocs\local;

/**
 * Rule of the pipeline (US-E17-011 AK1): every installed web service function of the suite has a description, and
 * every parameter and return value is described, so that the OpenAPI document has 0 undocumented functions.
 *
 * The test reads whatever plugins of the suite the pipeline installs; it fails with the list of missing descriptions.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(describer::class)]
final class documentation_test extends \advanced_testcase {
    /**
     * No installed function of the suite is undocumented, and every one is in the OpenAPI document.
     */
    public function test_no_undocumented_function(): void {
        $this->resetAfterTest();
        $functions = catalogue::functions();
        $names = array_column($functions, 'name');
        $this->assertContains('tool_ltqapidocs_get_openapi', $names);
        $problems = [];
        foreach ($functions as $function) {
            foreach ($function->errors as $issue) {
                $problems[] = $function->name . ': ' . catalogue::issue_message($issue);
            }
        }
        $this->assertSame([], $problems, 'Undocumented web service functions of the suite');
        $this->assertSame(0, catalogue::count_undocumented($functions));

        $document = openapi::build($functions);
        foreach ($names as $name) {
            $this->assertArrayHasKey(openapi::REST_PATH . '#' . $name, $document['paths']);
        }
    }

    /**
     * Every installed function of the suite is found: the catalogue covers all components of the suite that the core
     * lists in external_functions, and nothing else.
     */
    public function test_catalogue_covers_suite(): void {
        global $DB;
        $this->resetAfterTest();
        $expected = [];
        foreach ($DB->get_records('external_functions', null, 'name', 'id, name, component') as $record) {
            if (preg_match('/^[a-z]+_ltq/', $record->component)) {
                $expected[] = $record->name;
            }
        }
        $this->assertSame($expected, array_column(catalogue::records(), 'name'));
        $this->assertSame(['tool_ltqapidocs_get_openapi'], array_column(catalogue::records('tool_ltqapidocs'), 'name'));
    }
}
