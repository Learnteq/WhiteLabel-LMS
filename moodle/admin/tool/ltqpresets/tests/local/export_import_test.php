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

namespace tool_ltqpresets\local;

use tool_ltqpresets\event\preset_imported;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/presets_setup.php');

/**
 * Tests of export, import and the block list of secrets (US-E14-007 AK1 to AK3, N8, N10).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(engine::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(secrets::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(allowlist::class)]
final class export_import_test extends \advanced_testcase {
    use \tool_ltqpresets\presets_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * The export is a valid preset of the current schema with source information and only allowed entries.
     *
     * @return void
     */
    public function test_export_is_valid(): void {
        $export = (new engine())->export('site-export', 'Site export', '2.1.0', 'Description');
        $preset = preset::from_json($export['json']);
        $validation = preset_validator::validate($preset);
        $this->assertSame([], $validation['errors']);
        $this->assertSame([], $validation['warnings']);
        $data = $preset->get_data();
        $this->assertSame(preset::SCHEMA_VERSION, $data->schemaVersion);
        $this->assertSame('2.1.0', $preset->get_version());
        $this->assertNotEmpty($data->source->moodleRelease);
        foreach ($preset->get_entries('settings') as $entry) {
            $this->assertTrue(allowlist::allows_setting($entry->component, $entry->name), $entry->name);
        }
        $components = array_column($preset->get_entries('plugins'), 'component');
        $this->assertContains('media_youtube', $components);
    }

    /**
     * Secrets never reach an export, even when they are set and look like keys (US-E14-007 AK1, N10).
     *
     * @return void
     */
    public function test_export_contains_no_secrets(): void {
        set_config('smtppass', 'Sup3rSecret!');
        set_config('passwordsaltmain', 'saltsaltsalt');
        set_config('recaptchaprivatekey', 'privkey-1234');
        set_config('sessiontimeout', 'ghp_' . str_repeat('aB3', 12));
        $export = (new engine())->export('site-export', 'Site export');
        // The skip messages depend on the defaults of the Moodle version, so only their content is checked.
        $messages = implode("\n", $export['skipped']);
        foreach (['Sup3rSecret!', 'saltsaltsalt', 'privkey-1234', 'ghp_', 'smtppass', 'passwordsaltmain'] as $needle) {
            $this->assertStringNotContainsString($needle, $export['json']);
            $this->assertStringNotContainsString($needle, $messages);
        }
    }

    /**
     * Every password field of the admin tree is recognised as secret, whatever its name.
     *
     * @return void
     */
    public function test_password_fields_are_secrets(): void {
        compat::require_adminlib();
        $index = new settings_index();
        $found = 0;
        $reflection = new \ReflectionProperty(settings_index::class, 'settings');
        foreach ($reflection->getValue($index) as $address => $setting) {
            if (is_a($setting, 'admin_setting_configpasswordunmask')) {
                [$component, $name] = explode('/', $address, 2);
                $this->assertTrue(secrets::is_secret_setting($component, $name, $setting), $address);
                $found++;
            }
        }
        $this->assertGreaterThan(5, $found);
    }

    /**
     * Value patterns of keys and tokens.
     *
     * @return void
     */
    public function test_secret_value_patterns(): void {
        $this->assertTrue(secrets::looks_like_secret("-----BEGIN RSA PRIVATE KEY-----\nabc"));
        $this->assertTrue(secrets::looks_like_secret('eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjM0NTY3ODkwIn0.abc'));
        $this->assertTrue(secrets::looks_like_secret('0123456789abcdef0123456789abcdef'));
        $this->assertTrue(secrets::looks_like_secret('sk-proj-abcdefghijklmnopqrstuvwx'));
        $this->assertFalse(secrets::looks_like_secret('#0f6cbf'));
        $this->assertFalse(secrets::looks_like_secret('city,country,description,email,firstaccess,groups'));
        $this->assertFalse(secrets::looks_like_secret('365'));
        $this->assertFalse(secrets::looks_like_secret('tool_policy'));
    }

    /**
     * Export and import on the same site give no difference (US-E14-007 AK2).
     *
     * @return void
     */
    public function test_roundtrip_has_no_difference(): void {
        set_config('hiddenuserfields', 'email,description');
        set_config('loglifetime', 180, 'logstore_standard');
        $export = (new engine())->export('roundtrip', 'Roundtrip');
        $result = (new engine())->dry_run(preset::from_json($export['json']));
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame(0, $result->changes);
        $this->assertSame(0, $result->skipped);
        $this->assertGreaterThan(10, $result->unchanged);
    }

    /**
     * Import stores the preset, a second import with the same identifier replaces it, delete removes it.
     *
     * @return void
     */
    public function test_import_replace_delete(): void {
        global $DB;
        $json = json_encode(['schemaVersion' => '1.0.0', 'preset' => ['id' => 'my-preset', 'name' => 'Mine',
            'version' => '1.0.0'], 'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        $sink = $this->redirectEvents();
        $imported = repository::import($json, 5);
        $this->assertFalse($imported['replaced']);
        $this->assertSame('5', (string) $DB->get_field('tool_ltqpresets_preset', 'userid', ['presetid' => 'my-preset']));
        $this->assertSame(preset::ORIGIN_IMPORTED, repository::get('my-preset')->origin);
        $this->assertCount(1, array_filter($sink->get_events(), fn($e) => $e instanceof preset_imported));
        $this->assert_other_matches_schema($sink->get_events(), preset_imported::class);
        $sink->close();

        $json2 = str_replace('"1.0.0"}', '"1.1.0"}', $json);
        $this->assertTrue(repository::import($json2, 5)['replaced']);
        $this->assertSame('1.1.0', repository::get('my-preset')->get_version());
        $this->assertSame(1, $DB->count_records('tool_ltqpresets_preset'));

        $this->assertTrue(repository::delete('my-preset'));
        $this->assertNull(repository::get('my-preset'));
        $this->assertFalse(repository::delete('sovereign'));
        $this->assertNotNull(repository::get('sovereign'));
    }

    /**
     * Import rejects files that are too large, no JSON, invalid, contain secrets or reuse a shipped identifier.
     *
     * @return void
     */
    public function test_import_rejections(): void {
        global $DB;
        $cases = [
            'error_filetoolarge' => '{"a": "' . str_repeat('x', preset::MAX_BYTES) . '"}',
            'error_invalidjson' => '{"schemaVersion": ',
            'error_invalidpreset' => '{"schemaVersion": "1.0.0", "preset": {"id": "x"}}',
            'error_idreserved' => '{"schemaVersion": "1.0.0", "preset": {"id": "sovereign", "name": "Fake", "version": "9.0.0"}}',
        ];
        $cases['secret'] = json_encode(['schemaVersion' => '1.0.0', 'preset' => ['id' => 'leak', 'name' => 'Leak',
            'version' => '1.0.0'], 'settings' => [['component' => 'core', 'name' => 'smtppass', 'value' => 'secret']]]);
        foreach ($cases as $code => $json) {
            try {
                repository::import($json, 2);
                $this->fail("Import must fail: {$code}");
            } catch (\moodle_exception $e) {
                $this->assertSame($code === 'secret' ? 'error_invalidpreset' : $code, $e->errorcode, $code);
            }
        }
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_preset'));
    }

    /**
     * Unknown settings are accepted with a warning and skipped when the preset is applied.
     *
     * @return void
     */
    public function test_import_unknown_settings(): void {
        $json = json_encode(['schemaVersion' => '1.0.0', 'preset' => ['id' => 'other-site', 'name' => 'Other',
            'version' => '1.0.0'], 'settings' => [
                ['component' => 'core', 'name' => 'somefuturesetting', 'value' => '1'],
                ['component' => 'local_unknown', 'name' => 'thing', 'value' => '1'],
            ]]);
        $imported = repository::import($json, 2);
        $this->assertCount(2, $imported['warnings']);
        $result = (new engine())->dry_run($imported['preset']);
        $this->assertSame(result::EXIT_OK, $result->exitcode);
        $this->assertSame(2, $result->skipped);
    }
}
