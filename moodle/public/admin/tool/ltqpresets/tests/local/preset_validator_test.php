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

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/presets_setup.php');

/**
 * Tests of parsing, schema validation, allowlist, block list and off-only rules (US-E14-007 AK1, N8, N10).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(preset::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preset_validator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(schema\validator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(restrictions::class)]
final class preset_validator_test extends \advanced_testcase {
    use \tool_ltqpresets\presets_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * Codes of the errors of a preset.
     *
     * @param preset $preset Preset.
     * @param string $type errors or warnings.
     * @return string[]
     */
    private function codes(preset $preset, string $type = 'errors'): array {
        return array_column(preset_validator::validate($preset)[$type], 'code');
    }

    /**
     * The schema file is valid JSON and only uses keywords the validator implements.
     *
     * @return void
     */
    public function test_schema_is_supported(): void {
        global $CFG;
        $validator = schema\validator::from_file($CFG->dirroot . '/admin/tool/ltqpresets' . preset::SCHEMA_FILE);
        $this->assertInstanceOf(schema\validator::class, $validator);
    }

    /**
     * A minimal preset is valid.
     *
     * @return void
     */
    public function test_minimal_preset_is_valid(): void {
        $preset = $this->make_preset([]);
        $this->assertSame([], preset_validator::validate($preset)['errors']);
        $this->assertSame('test-preset', $preset->get_id());
        $this->assertSame('Test preset', $preset->get_name());
        $this->assertSame(64, strlen($preset->get_sha256()));
    }

    /**
     * Missing properties, wrong types and patterns are reported with paths.
     *
     * @return void
     */
    public function test_schema_errors(): void {
        $preset = preset::from_json('{"schemaVersion": "1.0.0", "preset": {"id": "X", "name": "", "version": 1},
            "settings": [{"component": "core", "name": "enablegravatar"}], "features": [{"key": "bad key", "state": "maybe"}]}');
        $errors = preset_validator::validate($preset)['errors'];
        $paths = array_column($errors, 'path');
        $codes = array_column($errors, 'code');
        $this->assertContains('/preset/id', $paths);
        $this->assertContains('/preset/version', $paths);
        $this->assertContains('/settings/0/value', $paths);
        $this->assertContains('schema_required', $codes);
        $this->assertContains('schema_type', $codes);
        $this->assertContains('schema_pattern', $codes);
        $this->assertContains('schema_enum', $codes);
        foreach ($errors as $error) {
            $this->assertNotSame('', $error['message']);
        }
    }

    /**
     * A file without preset metadata is invalid.
     *
     * @return void
     */
    public function test_missing_metadata(): void {
        $this->assertContains('schema_required', $this->codes(preset::from_json('{"schemaVersion": "1.0.0"}')));
    }

    /**
     * Another major version of the schema is rejected; a newer minor version is read.
     *
     * @return void
     */
    public function test_schema_version(): void {
        $preset = preset::from_json('{"schemaVersion": "2.0.0", "preset": {"id": "abc", "name": "A", "version": "1.0.0"}}');
        $this->assertContains('schemaversionunsupported', $this->codes($preset));
        $preset = preset::from_json('{"schemaVersion": "1.4.0", "preset": {"id": "abc", "name": "A", "version": "1.0.0"},
            "newsection": []}');
        $this->assertSame([], $this->codes($preset));
        $this->assertContains('unknownproperty', $this->codes($preset, 'warnings'));
    }

    /**
     * A preset that needs a newer engine is rejected.
     *
     * @return void
     */
    public function test_engine_version(): void {
        $preset = preset::from_json('{"schemaVersion": "1.0.0", "preset": {"id": "abc", "name": "A", "version": "1.0.0",
            "minEngineVersion": "99.0.0"}}');
        $this->assertContains('engineversion', $this->codes($preset));
        $this->assertSame(-1, preset_validator::compare_semver('0.1.0', '0.10.0'));
        $this->assertSame(0, preset_validator::compare_semver('1.2.3', '1.2.3'));
    }

    /**
     * Invalid JSON, objects that are no preset and too large or too deep files are rejected before validation.
     *
     * @return void
     */
    public function test_parse_limits(): void {
        foreach (['{"a": ', '[1, 2]', str_repeat('[', 40) . str_repeat(']', 40)] as $json) {
            try {
                preset::from_json($json);
                $this->fail('Exception expected for ' . substr($json, 0, 10));
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, ['error_invalidjson', 'error_notanobject']);
            }
        }
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_filetoolarge', 'tool_ltqpresets', display_size(preset::MAX_BYTES)));
        preset::from_json('{"x": "' . str_repeat('a', preset::MAX_BYTES) . '"}');
    }

    /**
     * A byte order mark is accepted, translations are picked by language.
     *
     * @return void
     */
    public function test_bom_and_translations(): void {
        $preset = preset::from_json("\xEF\xBB\xBF" . '{"schemaVersion": "1.0.0", "preset": {"id": "abc", "name": "Sovereign",
            "version": "1.0.0", "i18n": {"de": {"name": "Souverän"}}}}');
        $this->assertSame('Souverän', $preset->get_name('de'));
        $this->assertSame('Souverän', $preset->get_name('de_du'));
        $this->assertSame('Sovereign', $preset->get_name('en'));
        $this->assertSame('Grund', preset::localise((object) ['de' => 'Grund', 'en' => 'Reason'], 'de'));
        $this->assertSame('Reason', preset::localise((object) ['en' => 'Reason'], 'fr'));
    }

    /**
     * Passwords, keys and tokens are rejected by name, by core list and by value (block list).
     *
     * @return void
     */
    public function test_secrets_are_rejected(): void {
        $settings = [];
        foreach (
            ['smtppass', 'passwordsaltmain', 'recaptchaprivatekey', 'cronremotepassword', 'airnotifieraccesskey',
                'some_apikey', 'secretphrase'] as $name
        ) {
            $settings[] = ['component' => 'core', 'name' => $name, 'value' => 'x'];
        }
        $settings[] = ['component' => 'auth_ldap', 'name' => 'bind_pw', 'value' => 'x'];
        $settings[] = ['component' => 'core', 'name' => 'sessiontimeout', 'value' => 'ghp_' . str_repeat('a1', 20)];
        $preset = $this->make_preset(['settings' => $settings]);
        $errors = preset_validator::validate($preset)['errors'];
        $this->assertCount(9, $errors);
        $this->assertSame(['secret'], array_values(array_unique(array_slice(array_column($errors, 'code'), 0, 7))));
        $this->assertSame('secretvalue', $errors[8]['code']);
    }

    /**
     * Security critical settings can only be set in config.php (N8).
     *
     * @return void
     */
    public function test_critical_settings_are_rejected(): void {
        $preset = $this->make_preset([
            'settings' => [
                ['component' => 'core', 'name' => 'preventexecpath', 'value' => '0'],
                ['component' => 'core', 'name' => 'pathtophp', 'value' => '/bin/sh'],
                ['component' => 'core', 'name' => 'curlsecurityblockedhosts', 'value' => ''],
                ['component' => 'core', 'name' => 'allowframembedding', 'value' => '1'],
                ['component' => 'filter_mathjaxloader', 'name' => 'httpsurl', 'value' => 'https://example.org/x.js'],
            ],
            'theme' => [['name' => 'customscss', 'value' => '@import "x";']],
        ]);
        $this->assertSame(array_fill(0, 6, 'critical'), $this->codes($preset));
    }

    /**
     * The allowlist and the block lists never overlap.
     *
     * @return void
     */
    public function test_allowlist_contains_no_blocked_setting(): void {
        foreach (allowlist::settings() as $setting) {
            $this->assertFalse(secrets::is_secret_setting($setting['component'], $setting['name']), $setting['name']);
            $this->assertFalse(secrets::is_critical_setting($setting['component'], $setting['name']), $setting['name']);
        }
        foreach (allowlist::theme_settings() as $name) {
            $this->assertFalse(secrets::is_secret_setting(allowlist::THEME_COMPONENT, $name), $name);
            $this->assertFalse(secrets::is_critical_setting(allowlist::THEME_COMPONENT, $name), $name);
        }
    }

    /**
     * Settings, plugins and theme settings outside the allowlist are warnings, not errors.
     *
     * @return void
     */
    public function test_not_allowed_entries_are_warnings(): void {
        $preset = $this->make_preset([
            'settings' => [['component' => 'core', 'name' => 'frontpage', 'value' => '1']],
            'plugins' => [['component' => 'mod_forum', 'enabled' => true]],
            'theme' => [['name' => 'unknownthing', 'value' => '1']],
        ]);
        $this->assertSame([], $this->codes($preset));
        $this->assertSame(['notallowed', 'notallowed', 'notallowed'], $this->codes($preset, 'warnings'));
    }

    /**
     * Restricted values, duplicates and theme settings in the wrong section are errors.
     *
     * @return void
     */
    public function test_value_restrictions_and_duplicates(): void {
        $preset = $this->make_preset([
            'settings' => [
                ['component' => 'core', 'name' => 'registerauth', 'value' => 'ldap'],
                ['component' => 'core', 'name' => 'enablegravatar', 'value' => '0'],
                ['component' => 'core', 'name' => 'enablegravatar', 'value' => '1'],
                ['component' => 'theme_ltq', 'name' => 'brandcolour', 'value' => '#000000'],
            ],
            'plugins' => [
                ['component' => 'media_youtube', 'enabled' => false],
                ['component' => 'media_youtube', 'enabled' => true],
            ],
        ]);
        $codes = $this->codes($preset);
        $this->assertContains('valuenotallowed', $codes);
        $this->assertContains('themeinsettings', $codes);
        $this->assertSame(2, count(array_keys($codes, 'duplicate')));
    }

    /**
     * Functions of the AI subsystem of the core are never switched on (ADR-0006).
     *
     * @return void
     */
    public function test_ai_plugins_are_offonly(): void {
        $preset = $this->make_preset(['plugins' => [
            ['component' => 'aiplacement_editor', 'enabled' => true],
            ['component' => 'aiplacement_courseassist', 'enabled' => true],
            ['component' => 'aiprovider_openai', 'enabled' => true],
            ['component' => 'tiny_aiplacement', 'enabled' => true],
        ]]);
        $this->assertSame(array_fill(0, 4, 'offonly'), $this->codes($preset));
        $preset = $this->make_preset(['plugins' => [['component' => 'aiplacement_editor', 'enabled' => false]]]);
        $this->assertSame([], $this->codes($preset));
    }

    /**
     * Feature keys registered through the hook may only be switched off.
     *
     * @return void
     */
    public function test_registered_features_are_offonly(): void {
        $this->use_fixture_hooks();
        $preset = $this->make_preset(['features' => [['key' => 'local_ltqpfixture:assistant', 'state' => 'on']]]);
        $this->assertSame(['offonly'], $this->codes($preset));
        $preset = $this->make_preset(['features' => [['key' => 'local_ltqpfixture:assistant', 'state' => 'off']]]);
        $this->assertSame([], $this->codes($preset));
        $this->assertFalse(restrictions::feature_is_offonly('local_ltqpfixture:reports'));
    }

    /**
     * If a registration fails, nothing may be switched on.
     *
     * @return void
     */
    public function test_failing_registration_blocks_switching_on(): void {
        $this->use_fixture_hooks('hooks_broken.php');
        $this->assertTrue(restrictions::feature_is_offonly('local_ltqpfixture:reports'));
        $this->assertDebuggingCalled();
        $this->assertTrue(restrictions::plugin_is_offonly('media_youtube'));
    }

    /**
     * Levels and idnumbers of feature entries.
     *
     * @return void
     */
    public function test_feature_levels(): void {
        $preset = $this->make_preset(['features' => [
            ['key' => 'local_x', 'state' => 'on', 'level' => 'category'],
            ['key' => 'local_x', 'state' => 'on', 'idnumber' => 'abc'],
            ['key' => 'local_y', 'state' => 'off', 'level' => 'course', 'idnumber' => 'c1'],
            ['key' => 'local_y', 'state' => 'on', 'level' => 'course', 'idnumber' => 'c1'],
        ]]);
        $codes = $this->codes($preset);
        $this->assertContains('idnumberrequired', $codes);
        $this->assertContains('idnumbernotallowed', $codes);
        $this->assertContains('duplicate', $codes);
    }
}
