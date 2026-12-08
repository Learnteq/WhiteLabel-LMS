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

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * Tests of the command line script, in-process.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\cli::class)]
final class cli_test extends \advanced_testcase {
    use \tool_ltqmetrics\metrics_setup;

    /**
     * Reset caches and overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->reset_metrics();
    }

    /**
     * Reset overrides.
     */
    protected function tearDown(): void {
        $this->reset_metrics();
        parent::tearDown();
    }

    /**
     * Text output, check, JSON, help and invalid calls with their exit codes.
     */
    public function test_cli(): void {
        $options = cli::long_options();
        $this->assertSame(['h' => 'help'], cli::short_options());

        $text = cli::run($options);
        $this->assertSame(cli::EXIT_OK, $text['exitcode']);
        $this->assertSame('', $text['errors']);
        $this->assertStringContainsString('# TYPE ltq_adhoc_queue_length gauge', $text['output']);
        $this->assertSame([], format::validate($text['output']));

        $check = cli::run(['check' => true, 'refresh' => true] + $options);
        $this->assertSame(cli::EXIT_OK, $check['exitcode']);

        $json = cli::run(['json' => true] + $options);
        $this->assertSame(cli::EXIT_OK, $json['exitcode']);
        $data = json_decode($json['output'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('1.0.0', $data['schemaVersion']);
        $this->assertSame('metrics', $data['command']);
        $this->assertSame('ok', $data['status']);
        $this->assertSame(0, $data['exitCode']);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $data['runUuid']);
        $this->assertContains('ltq_users_accounts', array_column($data['metrics'], 'name'));
        $this->assertContains('adhoc', array_column($data['collectors'], 'name'));

        $help = cli::run(['help' => true] + $options);
        $this->assertSame(cli::EXIT_OK, $help['exitcode']);
        $this->assertStringContainsString('--check', $help['output']);

        $usage = cli::run($options, ['--bogus']);
        $this->assertSame(cli::EXIT_USAGE, $usage['exitcode']);
        $this->assertStringContainsString('--bogus', $usage['errors']);
        $usagejson = json_decode(cli::run(['json' => true] + $options, ['--bogus'])['output'], true);
        $this->assertSame(4, $usagejson['exitCode']);
        $this->assertSame('error', $usagejson['status']);
    }

    /**
     * A failing collector leads to exit code 1, the other metrics are still written.
     */
    public function test_failing_collector(): void {
        $this->use_fixture_hooks(['broken']);
        $result = cli::run(cli::long_options());
        $this->assertSame(cli::EXIT_PROBLEM, $result['exitcode']);
        $this->assertStringContainsString('hook:local_ltqmbroken', $result['errors']);
        $this->assertStringContainsString('ltq_users_accounts', $result['output']);
        $this->assertStringContainsString('ltq_metrics_collector_up{collector="hook:local_ltqmbroken"} 0', $result['output']);
    }

    /**
     * Rejected samples are reported as warnings on standard error and in the JSON result; nothing is printed and the
     * exit code stays 0 (QA-M0.1.0-006).
     */
    public function test_warnings(): void {
        $this->use_fixture_hooks(['bad']);
        ob_start();
        $text = cli::run(cli::long_options());
        $json = cli::run(['json' => true] + cli::long_options());
        $this->assertSame('', ob_get_clean());
        $this->assertSame(cli::EXIT_OK, $text['exitcode']);
        $this->assertStringContainsString('Collector hook:local_ltqmbad: Metric', $text['errors']);
        $this->assertSame([], format::validate($text['output']));
        $data = json_decode($json['output'], true, 512, JSON_THROW_ON_ERROR);
        $bad = array_values(array_filter($data['collectors'], fn($c) => $c['name'] === 'hook:local_ltqmbad'));
        $this->assertTrue($bad[0]['ok']);
        $this->assertNotEmpty($bad[0]['warnings']);
        $this->assertSame(0, $data['exitCode']);
    }
}
