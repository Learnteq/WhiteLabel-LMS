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

namespace tool_ltqexport\local\cli;

use tool_ltqexport\local\compat;
use tool_ltqexport\local\manifest;

/**
 * Tests of the command line manifest of the instance (US-E20-001 AK2; 07, section 8.2, CLI contract).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(manifest_command::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(manifest::class)]
final class manifest_command_test extends \advanced_testcase {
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
        return $options + manifest_command::long_options();
    }

    /**
     * With --json the command writes exactly one object ltq-cli-result 1.0.0 with the manifest: Moodle, PHP, database
     * and all plugins with version and licence, and the checksums of the files of the operator.
     */
    public function test_json_with_files(): void {
        global $CFG;
        $this->resetAfterTest();
        $dir = make_request_directory();
        file_put_contents($dir . '/db.sql.gz', 'dump');
        file_put_contents($dir . '/moodledata.tar', 'data');
        $result = manifest_command::run($this->options(['json' => true,
            'files' => $dir . '/db.sql.gz, ' . $dir . '/moodledata.tar']));
        $this->assertSame(0, $result['exitcode']);
        $data = json_decode($result['output'], true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error());
        foreach (['schemaVersion', 'command', 'status', 'exitCode', 'runUuid', 'changes', 'skipped', 'messages'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertSame('1.0.0', $data['schemaVersion']);
        $this->assertSame('manifest', $data['command']);
        $this->assertSame('ok', $data['status']);
        $this->assertSame(0, $data['exitCode']);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $data['runUuid']);
        $manifest = $data['manifest'];
        $this->assertSame('1.0.0', $manifest['schemaVersion']);
        $this->assertSame('instance', $manifest['kind']);
        $this->assertTrue($manifest['personalData']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $manifest['createdAt']);
        $this->assertSame(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $manifest['source']['php']);
        $this->assertSame((string) $CFG->version, $manifest['source']['moodleVersion']);
        $this->assertNotSame('', $manifest['source']['database']);
        $plugins = array_column($manifest['source']['plugins'], null, 'component');
        $this->assertSame('GPL-3.0-or-later', $plugins['mod_forum']['license']);
        $this->assertTrue($plugins['mod_forum']['standard']);
        $this->assertFalse($plugins['tool_ltqexport']['standard']);
        $this->assertSame('GPL-3.0-or-later', $plugins['tool_ltqexport']['license']);
        $this->assertSame('versionfile', $plugins['tool_ltqexport']['licenseSource']);
        $this->assertSame((string) get_config('tool_ltqexport', 'version'), $plugins['tool_ltqexport']['version']);
        $this->assertSame([
            ['path' => 'db.sql.gz', 'format' => 'application/gzip', 'size' => 4, 'sha256' => hash('sha256', 'dump')],
            ['path' => 'moodledata.tar', 'format' => 'application/x-tar', 'size' => 4, 'sha256' => hash('sha256', 'data')],
        ], $manifest['files']);
        $this->assertSame(hash('sha256', manifest::to_json($manifest)), $data['sha256']);
    }

    /**
     * Only additional plugins with --additional-only; the manifest goes to a file with --output; without --json the
     * output is the manifest itself.
     */
    public function test_additional_only_output_and_text(): void {
        $this->resetAfterTest();
        $file = make_request_directory() . '/manifest.json';
        $result = manifest_command::run($this->options(['additional-only' => true, 'output' => $file, 'json' => true]));
        $this->assertSame(0, $result['exitcode']);
        $data = json_decode($result['output'], true);
        $this->assertSame(1, $data['changes']);
        $this->assertSame($file, $data['output']);
        $written = json_decode(file_get_contents($file), true);
        $this->assertNotEmpty($written['source']['plugins']);
        $this->assertSame([], array_filter($written['source']['plugins'], fn($p) => $p['standard']));

        $text = manifest_command::run($this->options());
        $this->assertSame('instance', json_decode($text['output'], true)['kind']);
        $help = manifest_command::run($this->options(['help' => true]));
        $this->assertStringContainsString('--files', $help['output']);
    }

    /**
     * Invalid calls end with exit code 4, a manifest that cannot be written with 3; both as JSON with status error.
     */
    public function test_errors(): void {
        $this->resetAfterTest();
        $result = manifest_command::run($this->options(['json' => true]), ['--nope']);
        $this->assertSame(4, $result['exitcode']);
        $this->assertSame('error', json_decode($result['output'], true)['status']);
        $result = manifest_command::run($this->options(['json' => true, 'files' => '/nonexistent/dump.sql']));
        $this->assertSame(4, $result['exitcode']);
        $result = manifest_command::run($this->options(['json' => true, 'output' => '/nonexistent/dir/m.json']));
        $this->assertSame(3, $result['exitcode']);
        $this->assertSame(3, json_decode($result['output'], true)['exitCode']);
    }

    /**
     * Licences from the tag of version.php, from composer.json and unknown licences.
     */
    public function test_licences(): void {
        $this->resetAfterTest();
        $this->assertSame('GPL-3.0-or-later', manifest::spdx_from_text('http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later'));
        $this->assertSame('GPL-2.0-or-later', manifest::spdx_from_text('GNU GPL v2 or later'));
        $this->assertSame('GPL-3.0-only', manifest::spdx_from_text('https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3'));
        $this->assertSame('Apache-2.0', manifest::spdx_from_text('Apache-2.0'));
        $this->assertSame('MIT', manifest::spdx_from_text('MIT License'));
        $this->assertNull(manifest::spdx_from_text('All rights reserved'));

        $dir = make_request_directory();
        file_put_contents($dir . '/composer.json', json_encode(['license' => ['MIT', 'GPL-3.0-or-later']]));
        $info = \core_plugin_manager::instance()->get_plugin_info('tool_ltqexport');
        $info->rootdir = $dir;
        $this->assertSame(['MIT OR GPL-3.0-or-later', 'composer'], manifest::plugin_license($info, false));
        unlink($dir . '/composer.json');
        $this->assertSame([manifest::NOASSERTION, 'none'], manifest::plugin_license($info, false));
        $this->assertSame([manifest::CORE_LICENSE, 'core'], manifest::plugin_license($info, true));
        $this->assertSame('application/sql', manifest::media_type('/x/db.sql'));
        $this->assertSame('application/zstd', manifest::media_type('/x/data.tar.zst'));
        \core_plugin_manager::reset_caches();
    }

    /**
     * The release is shortened to the version, the suite version comes from the platform when set.
     */
    public function test_versions(): void {
        $this->resetAfterTest();
        $this->assertMatchesRegularExpression('/^[0-9]+\.[0-9]+/', compat::moodle_release());
        $this->assertSame('unknown', compat::suite_version());
        set_config('suiteversion', '2027.1', 'tool_ltqmetrics');
        $this->assertSame('2027.1', compat::suite_version());
        set_config('suiteversion', '<script>', 'tool_ltqmetrics');
        $this->assertSame('unknown', compat::suite_version());
    }
}
