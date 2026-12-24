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

namespace tool_ltqpresets;

use tool_ltqpresets\local\allowlist;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\preset_validator;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\local\restrictions;
use tool_ltqpresets\local\result;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/presets_setup.php');

/**
 * Tests of the shipped presets: schema, dry run on a fresh site, apply, reasons and AI rule (US-E19-007, US-E19-016,
 * US-E01-004, US-E22-001).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(engine::class)]
final class shipped_presets_test extends \advanced_testcase {
    use presets_setup;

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
     * Identifiers of the shipped presets.
     *
     * @return array
     */
    public static function shipped_provider(): array {
        return [
            'sovereign' => ['sovereign'],
            'youth-protection' => ['youth-protection'],
            'self-registration-consent' => ['self-registration-consent'],
            'package-starter' => ['package-starter'],
            'package-professional' => ['package-professional'],
            'package-enterprise' => ['package-enterprise'],
        ];
    }

    /**
     * All expected presets are shipped and file names match identifiers.
     *
     * @return void
     */
    public function test_all_presets_are_shipped(): void {
        $expected = array_keys(self::shipped_provider());
        sort($expected);
        $this->assertSame($expected, array_keys(repository::shipped()));
        foreach (glob(repository::shipped_dir() . '/*.json') as $file) {
            $this->assertSame(basename($file, '.json'), preset::from_file($file)->get_id());
        }
    }

    /**
     * Each shipped preset passes the schema and the rules without warnings, has English and German texts and a
     * reason per entry in both languages.
     *
     * @param string $id Identifier.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('shipped_provider')]
    public function test_preset_is_valid(string $id): void {
        $preset = repository::get($id);
        $validation = preset_validator::validate($preset);
        $this->assertSame([], $validation['errors']);
        $this->assertSame([], $validation['warnings']);
        $this->assertNotSame($preset->get_name('en'), $preset->get_name('de'));
        $this->assertNotSame('', $preset->get_description('de'));
        foreach (preset::SECTIONS as $section) {
            foreach ($preset->get_entries($section) as $entry) {
                $this->assertNotEmpty($entry->reason->en ?? '', "{$id} {$section}");
                $this->assertNotEmpty($entry->reason->de ?? '', "{$id} {$section}");
            }
        }
        $this->assertStringNotContainsString("\u{2013}", $preset->get_json());
        $this->assertStringNotContainsString("\u{2014}", $preset->get_json());
    }

    /**
     * Each shipped preset runs as dry run without conflicts and is applied idempotently on a fresh site; settings
     * are never skipped because they would not exist.
     *
     * @param string $id Identifier.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('shipped_provider')]
    public function test_preset_applies_on_fresh_site(string $id): void {
        $preset = repository::get($id);
        $engine = new engine();
        $plan = $engine->dry_run($preset);
        $this->assertSame(result::EXIT_OK, $plan->exitcode, implode(' ', $plan->messages));
        foreach ($plan->entries as $entry) {
            $this->assertNotSame(engine::STATUS_INVALID, $entry['status'], $entry['target']);
            if (($entry['kind'] === 'setting' || $entry['kind'] === 'plugin') && !self::update_check_hidden($entry['target'])) {
                $this->assertNotSame(engine::STATUS_SKIPPED, $entry['status'], $entry['target'] . ' ' . $entry['reasontext']);
            }
        }
        $applied = $engine->apply($preset, engine::ORIGIN_CLI, 'test:1');
        $this->assertSame(result::EXIT_OK, $applied->exitcode, implode(' ', $applied->messages));
        $again = $engine->dry_run($preset);
        $this->assertSame(0, $again->changes);
    }

    /**
     * No shipped preset switches on a function that may only be switched off, and package presets contain only
     * feature flags.
     *
     * @return void
     */
    public function test_no_ai_and_packages_only_flags(): void {
        foreach (repository::shipped() as $id => $preset) {
            foreach ($preset->get_entries('plugins') as $entry) {
                if ($entry->enabled) {
                    $this->assertFalse(restrictions::plugin_is_offonly($entry->component), $id);
                }
            }
            foreach ($preset->get_entries('features') as $entry) {
                if ($entry->state === 'on') {
                    $this->assertFalse(restrictions::feature_is_offonly($entry->key), $id);
                }
            }
            if (str_starts_with($id, 'package-')) {
                $this->assertSame([], $preset->get_entries('settings'));
                $this->assertSame([], $preset->get_entries('plugins'));
                $this->assertNotSame([], $preset->get_entries('features'));
                $this->assertStringNotContainsStringIgnoringCase('price', $preset->get_json());
            }
        }
    }

    /**
     * The sovereign preset leaves no core default with an external service (N17, US-E19-007 AK1 and AK3), switches the
     * premium plugins of the editor off (QA-P0.1.0-006) and leaves the retention of the logs alone (QA-P0.1.0-016).
     *
     * @return void
     */
    public function test_sovereign_effect(): void {
        $tiny = \core_plugin_manager::resolve_plugininfo_class('tiny');
        $tiny::enable_plugin('premium', 1);
        \core_plugin_manager::reset_caches();
        $this->assertArrayHasKey('premium', $tiny::get_enabled_plugins());
        set_config('loglifetime', 0, 'logstore_standard');
        $this->assertSame(result::EXIT_OK, (new engine())->apply(repository::get('sovereign'), engine::ORIGIN_UI)->exitcode);
        $this->assertArrayNotHasKey('premium', $tiny::get_enabled_plugins());
        $this->assertSame('0', get_config('logstore_standard', 'loglifetime'));
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        if (!self::update_check_hidden('core/updateautocheck')) {
            $this->assertSame('0', get_config('core', 'updateautocheck'));
        }
        $this->assertSame('0', get_config('core', 'enableanalytics'));
        $this->assertArrayNotHasKey('mathjaxloader', \core\plugininfo\filter::get_enabled_plugins());
        $this->assertArrayNotHasKey('airnotifier', \core\plugininfo\message::get_enabled_plugins() ?? []);
        $this->assertArrayNotHasKey('youtube', \core\plugininfo\media::get_enabled_plugins());
        $this->assertArrayNotHasKey('editor', \core\plugininfo\aiplacement::get_enabled_plugins() ?? []);
    }

    /**
     * With the school presets, self-registration checks the age of digital consent, and the defaults of the core
     * set the limit to 16 years for Germany and 14 years for Austria (US-E16-012 AK1, AK2).
     *
     * @return void
     */
    public function test_age_of_digital_consent_for_schools(): void {
        set_config('registerauth', 'email');
        $engine = new engine();
        $this->assertSame(result::EXIT_OK, $engine->apply(repository::get('youth-protection'), engine::ORIGIN_UI)->exitcode);
        $this->assertSame('', get_config('core', 'registerauth'));
        $applied = $engine->apply(repository::get('self-registration-consent'), engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $applied->exitcode);
        $this->assertSame('email', get_config('core', 'registerauth'));
        // The confirmation link works for 24 hours (US-E16-004 AK1), and the run warns that accounts are deleted.
        $this->assertSame('24', get_config('core', 'deleteunconfirmed'));
        $this->assertContains(
            get_string('warning_deleteunconfirmed', 'tool_ltqpresets'),
            array_column($applied->entries, 'warning')
        );
        $this->assertTrue(\core_auth\digital_consent::is_age_digital_consent_verification_enabled());
        $this->assertTrue(\core_auth\digital_consent::is_minor(15, 'DE'));
        $this->assertFalse(\core_auth\digital_consent::is_minor(16, 'DE'));
        $this->assertTrue(\core_auth\digital_consent::is_minor(13, 'AT'));
        $this->assertFalse(\core_auth\digital_consent::is_minor(14, 'AT'));
    }

    /**
     * The youth protection preset limits messages to course contacts and hides profile fields (US-E19-016 AK1, AK4),
     * and undo restores the previous core settings (AK6).
     *
     * @return void
     */
    public function test_youth_protection_effect_and_undo(): void {
        set_config('messagingallusers', 1);
        set_config('hiddenuserfields', '');
        $this->assertSame(
            result::EXIT_OK,
            (new engine())->apply(repository::get('youth-protection'), engine::ORIGIN_UI)->exitcode
        );
        $this->assertSame('0', get_config('core', 'messagingallusers'));
        // Every standard profile field that this version offers is hidden (AK4, QA-P0.1.0-015).
        $hidden = explode(',', get_config('core', 'hiddenuserfields'));
        $setting = (new \tool_ltqpresets\local\settings_index())->get('core', 'hiddenuserfields');
        $setting->load_choices();
        foreach (array_keys($setting->choices) as $field) {
            $this->assertContains((string) $field, $hidden);
        }
        $this->assertSame('1', get_config('core', 'profilesforenrolledusersonly'));
        $this->assertSame(result::EXIT_OK, (new engine())->undo(engine::ORIGIN_UI)->exitcode);
        $this->assertSame('1', get_config('core', 'messagingallusers'));
        $this->assertSame('', get_config('core', 'hiddenuserfields'));
    }

    /**
     * Self-registration uses the policies tool of the core and creates no policy texts (US-E01-004).
     *
     * @return void
     */
    public function test_self_registration_effect(): void {
        global $DB;
        $policies = $DB->count_records('tool_policy');
        $this->assertSame(
            result::EXIT_OK,
            (new engine())->apply(repository::get('self-registration-consent'), engine::ORIGIN_UI)->exitcode
        );
        $this->assertSame('email', get_config('core', 'registerauth'));
        $this->assertSame('tool_policy', get_config('core', 'sitepolicyhandler'));
        $this->assertContains('email', get_enabled_auth_plugins());
        $this->assertSame($policies, $DB->count_records('tool_policy'));
    }

    /**
     * Every package preset names the whole catalogue of package flags, so that a change of package switches off what
     * the new package does not include (QA-P0.1.0-014, US-E22-004).
     *
     * @return void
     */
    public function test_packages_cover_the_catalogue(): void {
        $keys = [];
        foreach (['package-starter', 'package-professional', 'package-enterprise'] as $id) {
            $entries = array_map(fn($entry) => (array) $entry, repository::get($id)->get_entries('features'));
            $flags = array_column($entries, 'state', 'key');
            ksort($flags);
            $keys[$id] = array_keys($flags);
        }
        $this->assertSame($keys['package-enterprise'], $keys['package-starter']);
        $this->assertSame($keys['package-enterprise'], $keys['package-professional']);
        $starter = array_column(
            array_map(fn($entry) => (array) $entry, repository::get('package-starter')->get_entries('features')),
            'state',
            'key'
        );
        $this->assertSame('on', $starter['local_ltqbuilder']);
        $this->assertSame('off', $starter['local_ltqreports']);
        $this->assertSame('off', $starter['local_ltqcompliance']);
        $this->assertSame('off', $starter['local_ltqreports:aggregation']);
    }

    /**
     * A downgrade from a larger package to a smaller one switches the functions of the larger package off. If the
     * operator already restricted the booked package, the flags outside it are skipped and resolve as off
     * (QA-P0.1.0-014).
     *
     * @return void
     */
    public function test_package_downgrade_switches_off(): void {
        $this->require_console();
        $this->use_fixture_hooks();
        $features = \local_ltqconsole\api\features::class;
        $larger = $this->make_preset(['features' => [
            ['key' => 'local_ltqpfixture', 'state' => 'on'],
            ['key' => 'local_ltqpfixture:reports', 'state' => 'on'],
        ]], 'package-larger');
        $smaller = $this->make_preset(['features' => [
            ['key' => 'local_ltqpfixture', 'state' => 'on'],
            ['key' => 'local_ltqpfixture:reports', 'state' => 'off'],
        ]], 'package-smaller');
        $this->assertSame(result::EXIT_OK, (new engine())->apply($larger, engine::ORIGIN_CLI)->exitcode);
        $this->assertTrue($features::enabled('local_ltqpfixture:reports'));
        $result = (new engine())->apply($smaller, engine::ORIGIN_CLI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $entries = array_column($result->entries, 'status', 'target');
        $this->assertSame(engine::STATUS_CHANGE, $entries['local_ltqpfixture:reports@system']);
        $this->assertSame(false, $features::get_own_state('local_ltqpfixture:reports', \context_system::instance()));
        $this->assertFalse($features::enabled('local_ltqpfixture:reports'));

        // Upgrade again, then the operator restricts the package before the downgrade runs.
        $this->assertSame(result::EXIT_OK, (new engine())->apply($larger, engine::ORIGIN_CLI)->exitcode);
        set_config('packagefeatures', '["local_other"]', 'local_ltqconsole');
        $features::reset_caches();
        $result = (new engine())->apply($smaller, engine::ORIGIN_CLI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $reasons = array_column($result->entries, 'reason', 'target');
        $this->assertSame('packagerestricted', $reasons['local_ltqpfixture:reports@system']);
        $this->assertFalse($features::enabled('local_ltqpfixture:reports'));
    }

    /**
     * Package presets switch the included functions on with the control console and are skipped without it.
     *
     * @return void
     */
    public function test_package_without_console(): void {
        \tool_ltqpresets\local\compat::override_for_testing(['console' => false]);
        $result = (new engine())->dry_run(repository::get('package-professional'));
        $this->assertSame(result::EXIT_OK, $result->exitcode);
        $this->assertSame(4, $result->skipped);
        $this->assertSame(['consolemissing'], array_values(array_unique(array_column($result->entries, 'reason'))));
    }

    /**
     * Every setting of the allowlist that a shipped preset uses exists on this site (the CI proves it for 5.1 to 5.3).
     *
     * @return void
     */
    public function test_shipped_settings_exist(): void {
        $index = new \tool_ltqpresets\local\settings_index();
        foreach (repository::shipped() as $preset) {
            foreach ($preset->get_entries('settings') as $entry) {
                $this->assertTrue(allowlist::allows_setting($entry->component, $entry->name));
                $address = $entry->component . '/' . $entry->name;
                if (!self::update_check_hidden($address)) {
                    $this->assertNotNull($index->get($entry->component, $entry->name), $address);
                }
            }
        }
    }

    /**
     * Whether the setting is the update check that the core hides when config.php disables update notifications.
     *
     * The operator sets disableupdatenotifications in config.php (05, section 7.4); then the preset entry is skipped.
     *
     * @param string $address Address of the setting.
     * @return bool
     */
    private static function update_check_hidden(string $address): bool {
        global $CFG;
        return $address === 'core/updateautocheck' && !empty($CFG->disableupdatenotifications);
    }
}
