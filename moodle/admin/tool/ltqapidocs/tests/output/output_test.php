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

namespace tool_ltqapidocs\output;

use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\tests\fixtures\deprecated_function;
use tool_ltqapidocs\tests\fixtures\undocumented_function;

use function tool_ltqapidocs\tests\fixtures\tool_ltqapidocs_fixture_record;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fixture_functions.php');

/**
 * Tests of the documentation page: navigation, search, tables, deprecation, problems and escaping.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(docs_page::class)]
final class output_test extends \advanced_testcase {
    /**
     * Render the page.
     *
     * @param \stdClass[] $functions Functions.
     * @param string $query Search text.
     * @return string
     */
    private function render(array $functions, string $query = ''): string {
        global $OUTPUT, $PAGE;
        $PAGE->set_url('/admin/tool/ltqapidocs/index.php');
        $OUTPUT = $PAGE->get_renderer('core');
        $page = new docs_page($functions, $query, new \moodle_url('/admin/tool/ltqapidocs/index.php'));
        return $OUTPUT->render_from_template('tool_ltqapidocs/page', $page->export_for_template($OUTPUT));
    }

    /**
     * The page of the installed functions has a search, the navigation per component and per function the tables
     * with caption and header cells.
     */
    public function test_installed_functions(): void {
        $this->resetAfterTest();
        $html = $this->render(catalogue::functions());
        $this->assertStringContainsString('role="search"', $html);
        $this->assertStringContainsString('href="#tool-ltqapidocs-c-tool_ltqapidocs"', $html);
        $this->assertStringContainsString('id="tool-ltqapidocs-f-tool_ltqapidocs_get_openapi"', $html);
        $this->assertStringContainsString('<caption>Parameters of tool_ltqapidocs_get_openapi</caption>', $html);
        $this->assertStringContainsString('<caption>Return values of tool_ltqapidocs_get_openapi</caption>', $html);
        $this->assertStringContainsString('<th scope="col">Presence</th>', $html);
        $this->assertStringContainsString('Undocumented functions: 0.', $html);
        $this->assertStringContainsString('download.php', $html);
        $this->assertStringNotContainsString('role="status"', $html);
    }

    /**
     * The search shows only matching functions and announces the number of results.
     */
    public function test_search(): void {
        $this->resetAfterTest();
        $functions = catalogue::functions();
        $html = $this->render($functions, 'openapi');
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('Functions matching &quot;openapi&quot;: 1.', $html);
        $this->assertStringContainsString('value="openapi"', $html);
        $html = $this->render($functions, 'no function has this text');
        $this->assertStringContainsString('No function matches.', $html);
        $this->assertStringNotContainsString('<nav', $html);
    }

    /**
     * Deprecation, problems and hints are shown as text; descriptions from code are escaped.
     */
    public function test_deprecated_problems_and_escaping(): void {
        $this->resetAfterTest();
        $functions = catalogue::functions([
            tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_old', deprecated_function::class),
            tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_bare', undocumented_function::class),
        ]);
        $html = $this->render($functions);
        $this->assertStringContainsString(
            'Yes. Since 0.2.0. Use tool_ltqapidocs_fixture_v2 instead. Not removed before 2.0.0.',
            $html
        );
        $this->assertStringContainsString('Missing descriptions:', $html);
        $this->assertStringContainsString('Value without description: parameters: id', $html);
        $this->assertStringContainsString('List or object without description: parameters: items', $html);
        $this->assertStringContainsString('Undocumented functions: 2.', $html);
        $this->assertStringContainsString('<code class="tool-ltqapidocs-code tool-ltqapidocs-break">filter.name</code>', $html);
        $this->assertStringContainsString('tool-ltqapidocs-depth-1', $html);
        $this->assertStringContainsString('No return value.', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
