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

namespace tool_ltqapidocs\local\cli;

use tool_ltqapidocs\local\compat;
use tool_ltqapidocs\tests\fixtures\undocumented_function;

use function tool_ltqapidocs\tests\fixtures\tool_ltqapidocs_fixture_record;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/fixture_functions.php');

/**
 * Tests of the command line for the OpenAPI document (07, section 8.2, CLI contract).
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(openapi_command::class)]
final class openapi_command_test extends \advanced_testcase {
    /**
     * Reset the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Options with defaults.
     *
     * @param array $options Changed options.
     * @return array
     */
    private function options(array $options = []): array {
        return $options + openapi_command::long_options();
    }

    /**
     * Without options the output is the document; with --json one object ltq-cli-result 1.0.0 with the document.
     */
    public function test_text_and_json(): void {
        $this->resetAfterTest();
        $text = openapi_command::run($this->options());
        $this->assertSame(0, $text['exitcode']);
        $this->assertSame('3.1.0', json_decode($text['output'], true)['openapi']);

        $result = openapi_command::run($this->options(['json' => true, 'check' => true]));
        $this->assertSame(0, $result['exitcode']);
        $data = json_decode($result['output'], true);
        foreach (['schemaVersion', 'command', 'status', 'exitCode', 'runUuid', 'changes', 'skipped', 'messages'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertSame('1.0.0', $data['schemaVersion']);
        $this->assertSame('openapi', $data['command']);
        $this->assertSame('ok', $data['status']);
        $this->assertSame(0, $data['undocumented']);
        $this->assertSame([], $data['problems']);
        $this->assertSame('3.1.0', $data['openapi']['openapi']);
        $this->assertSame(hash('sha256', $text['output']), $data['sha256']);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $data['runUuid']);
    }

    /**
     * With --output the document goes to a file, with --component only the functions of one component.
     */
    public function test_output_and_component(): void {
        $this->resetAfterTest();
        $file = make_request_directory() . '/openapi.json';
        $result = openapi_command::run($this->options(['output' => $file, 'component' => 'tool_ltqapidocs',
            'json' => true]));
        $this->assertSame(0, $result['exitcode']);
        $data = json_decode($result['output'], true);
        $this->assertSame(1, $data['changes']);
        $this->assertSame($file, $data['output']);
        $this->assertArrayNotHasKey('openapi', $data);
        $written = json_decode(file_get_contents($file), true);
        $this->assertSame(['/webservice/rest/server.php#tool_ltqapidocs_get_openapi'], array_keys($written['paths']));
        $this->assertSame(hash('sha256', file_get_contents($file)), $data['sha256']);

        $plain = openapi_command::run($this->options(['output' => $file]));
        $this->assertStringContainsString($file, $plain['output']);
        $help = openapi_command::run($this->options(['help' => true]));
        $this->assertStringContainsString('--check', $help['output']);
        $this->assertStringContainsString('--include-custom-services', $help['output']);
        $custom = openapi_command::run($this->options(['include-custom-services' => true, 'component' => 'tool_ltqapidocs']));
        $this->assertSame(0, $custom['exitcode']);
    }

    /**
     * With --check, undocumented functions end with exit code 3 and the list of problems; invalid calls with 4; a
     * file that cannot be written with 3. The command works while the feature is switched off.
     */
    public function test_check_and_errors(): void {
        $this->resetAfterTest();
        compat::override_for_testing(['feature' => false]);
        $records = [tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_bare', undocumented_function::class)];
        $result = openapi_command::run($this->options(['check' => true, 'json' => true]), [], $records);
        $this->assertSame(3, $result['exitcode']);
        $data = json_decode($result['output'], true);
        $this->assertSame('error', $data['status']);
        $this->assertSame(1, $data['undocumented']);
        $this->assertContains('tool_ltqapidocs_fixture_bare: Value without description: parameters: id', $data['problems']);
        $text = openapi_command::run($this->options(['check' => true]), [], $records);
        $this->assertSame(3, $text['exitcode']);
        $this->assertStringContainsString('Undocumented functions: 1', $text['output']);
        $nocheck = openapi_command::run($this->options(), [], $records);
        $this->assertSame(0, $nocheck['exitcode']);

        $this->assertSame(4, openapi_command::run($this->options(['json' => true]), ['--nope'])['exitcode']);
        $this->assertSame(4, openapi_command::run($this->options(['component' => 'mod_forum']))['exitcode']);
        $failed = openapi_command::run($this->options(['json' => true, 'output' => '/nonexistent/dir/o.json']));
        $this->assertSame(3, $failed['exitcode']);
        $this->assertSame(3, json_decode($failed['output'], true)['exitCode']);
    }
}
