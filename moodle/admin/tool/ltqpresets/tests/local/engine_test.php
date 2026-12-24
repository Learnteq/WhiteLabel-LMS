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

use tool_ltqpresets\event\preset_applied;
use tool_ltqpresets\event\preset_failed;
use tool_ltqpresets\event\preset_undone;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/presets_setup.php');

/**
 * Tests of the engine: dry run, apply, log, undo, rollback and entries that cannot be applied (US-E14-007, US-E14-008).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(engine::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(settings_index::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(result::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class engine_test extends \advanced_testcase {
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
     * Preset with two core settings, a plugin setting and a plugin switch.
     *
     * @return preset
     */
    private function sample_preset(): preset {
        return $this->make_preset([
            'settings' => [
                ['component' => 'core', 'name' => 'enablegravatar', 'value' => true, 'reason' => ['en' => 'No external pictures.']],
                ['component' => 'core', 'name' => 'hiddenuserfields', 'value' => 'email,city'],
                ['component' => 'logstore_standard', 'name' => 'loglifetime', 'value' => 365],
            ],
            'plugins' => [['component' => 'media_youtube', 'enabled' => false]],
        ]);
    }

    /**
     * Status of the entries by target.
     *
     * @param array[] $entries Entries.
     * @return array
     */
    private function statuses(array $entries): array {
        return array_column($entries, 'status', 'target');
    }

    /**
     * The dry run lists current and new values and writes nothing (US-E14-008 AK1).
     *
     * @return void
     */
    public function test_dry_run_writes_nothing(): void {
        global $DB;
        set_config('enablegravatar', 0);
        set_config('hiddenuserfields', '');
        $logs = $DB->count_records('config_log');
        $result = (new engine())->dry_run($this->sample_preset());
        $this->assertSame(result::EXIT_OK, $result->exitcode);
        $this->assertSame(4, $result->changes);
        $entries = array_column($result->entries, null, 'target');
        $this->assertSame('0', $entries['core/enablegravatar']['current']);
        $this->assertSame('1', $entries['core/enablegravatar']['new']);
        $this->assertSame(get_string('no'), $entries['core/enablegravatar']['currentdisplay']);
        $this->assertSame('No external pictures.', $entries['core/enablegravatar']['note']);
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        $this->assertSame($logs, $DB->count_records('config_log'));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_run'));
    }

    /**
     * Apply writes through the admin settings, logs the run and a second run reports no changes (US-E14-008 AK3).
     *
     * @return void
     */
    public function test_apply_is_logged_and_idempotent(): void {
        global $DB;
        set_config('enablegravatar', 0);
        $sink = $this->redirectEvents();
        $result = (new engine())->apply($this->sample_preset(), engine::ORIGIN_UI, '', 42);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame(4, $result->changes);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
        $this->assertSame('email,city', get_config('core', 'hiddenuserfields'));
        $this->assertSame('365', get_config('logstore_standard', 'loglifetime'));
        $this->assertArrayNotHasKey('youtube', \core\plugininfo\media::get_enabled_plugins());
        $logs = $DB->get_records('config_log', ['name' => 'enablegravatar'], 'id DESC', 'id, value, oldvalue', 0, 1);
        $log = reset($logs);
        $this->assertSame(['1', '0'], [$log->value, $log->oldvalue]);

        $run = $DB->get_record('tool_ltqpresets_run', ['id' => $result->runid]);
        $this->assertSame('applied', $run->status);
        $this->assertSame('ui', $run->origin);
        $this->assertSame('42', (string) $run->userid);
        $this->assertSame('test-preset', $run->presetid);
        $this->assertSame(4, (int) $run->changecount);
        $changes = $DB->get_records('tool_ltqpresets_change', ['runid' => $run->id], 'sortorder');
        $this->assertCount(4, $changes);
        $first = reset($changes);
        $this->assertSame('plugin', $first->kind);
        $this->assertSame('media_youtube', $first->target);
        $this->assertSame('1', $first->oldvalue);
        $this->assertSame('0', $first->newvalue);
        $summary = json_decode($run->summary);
        $this->assertSame('1.0.0', $summary->schemaVersion);
        $this->assertSame($run->uuid, $summary->runUuid);

        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof preset_applied));
        $this->assertCount(1, $events);
        $this->assertSame($run->uuid, $events[0]->other['runuuid']);
        $this->assert_other_matches_schema($sink->get_events(), preset_applied::class);
        $sink->close();

        $second = (new engine())->dry_run($this->sample_preset());
        $this->assertSame(0, $second->changes);
        $this->assertSame(4, $second->unchanged);
    }

    /**
     * Undo restores the old values, logs an undo run and marks the original run.
     *
     * @return void
     */
    public function test_undo_restores_values(): void {
        global $DB;
        set_config('enablegravatar', 0);
        set_config('hiddenuserfields', 'city');
        $applied = (new engine())->apply($this->sample_preset(), engine::ORIGIN_UI, '', 2);
        $this->assertNotNull(engine::get_undoable_run());

        $preview = (new engine())->undo(engine::ORIGIN_UI, '', 2, true);
        $this->assertSame(4, $preview->changes);
        $this->assertSame('1', get_config('core', 'enablegravatar'));

        $sink = $this->redirectEvents();
        $undo = (new engine())->undo(engine::ORIGIN_CLI, 'host:123', 0);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        $this->assertSame('city', get_config('core', 'hiddenuserfields'));
        $this->assertSame('0', get_config('logstore_standard', 'loglifetime'));
        $this->assertArrayHasKey('youtube', \core\plugininfo\media::get_enabled_plugins());
        $this->assertSame('undone', $DB->get_field('tool_ltqpresets_run', 'status', ['id' => $applied->runid]));
        $undorun = $DB->get_record('tool_ltqpresets_run', ['id' => $undo->runid]);
        $this->assertSame('undo', $undorun->action);
        $this->assertSame('cli', $undorun->origin);
        $this->assertSame('host:123', $undorun->processid);
        $this->assertSame((string) $applied->runid, (string) $undorun->targetrunid);
        $this->assertSame(4, $DB->count_records('tool_ltqpresets_change', ['runid' => $undorun->id, 'result' => 'reverted']));
        $this->assertCount(1, array_filter($sink->get_events(), fn($e) => $e instanceof preset_undone));
        $this->assert_other_matches_schema($sink->get_events(), preset_undone::class);
        $sink->close();

        // Nothing left to undo is no error, so that a repeated call stays idempotent (QA-P0.1.0-008).
        $again = (new engine())->undo(engine::ORIGIN_UI, '', 2);
        $this->assertSame(result::EXIT_OK, $again->exitcode);
        $this->assertSame(0, $again->changes);
        $this->assertNull($again->runid);
        $this->assertSame([get_string('undo_nothing', 'tool_ltqpresets')], $again->messages);
    }

    /**
     * Undo stops with a conflict if a value was changed after the run.
     *
     * @return void
     */
    public function test_undo_conflict(): void {
        set_config('enablegravatar', 0);
        (new engine())->apply($this->sample_preset(), engine::ORIGIN_UI);
        set_config('loglifetime', 90, 'logstore_standard');
        $result = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_CONFLICT, $result->exitcode);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
        $this->assertStringContainsString('logstore_standard/loglifetime', implode(' ', $result->messages));
    }

    /**
     * A failure during the run rolls back every change and records a failed run (US-E14-008 AK2).
     *
     * @return void
     */
    public function test_failure_rolls_back(): void {
        global $CFG, $DB;
        // On PostgreSQL every test runs in a transaction; the rollback of the engine needs the top level.
        $this->preventResetByRollback();
        set_config('enablegravatar', 0);
        set_config('hiddenuserfields', '');
        $logs = $DB->count_records('config_log');
        engine::inject_failure_for_testing(2);
        $sink = $this->redirectEvents();
        $result = (new engine())->apply($this->sample_preset(), engine::ORIGIN_CLI, 'host:1');
        $this->assertSame(result::EXIT_FAILED, $result->exitcode);
        $this->assertSame('0', $DB->get_field('config', 'value', ['name' => 'enablegravatar']));
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        $this->assertSame('0', (string) $CFG->enablegravatar);
        $this->assertSame('', get_config('core', 'hiddenuserfields'));
        $this->assertArrayHasKey('youtube', \core\plugininfo\media::get_enabled_plugins());
        $this->assertSame($logs, $DB->count_records('config_log'));
        $run = $DB->get_record('tool_ltqpresets_run', ['id' => $result->runid]);
        $this->assertSame('failed', $run->status);
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_change', ['runid' => $run->id]));
        $this->assertNull(engine::get_undoable_run());
        $this->assertCount(1, array_filter($sink->get_events(), fn($e) => $e instanceof preset_failed));
        $this->assert_other_matches_schema($sink->get_events(), preset_failed::class);
        $sink->close();
    }

    /**
     * Values that a setting rejects stop the run before anything is written.
     *
     * @return void
     */
    public function test_invalid_value_is_a_conflict(): void {
        $preset = $this->make_preset(['settings' => [
            ['component' => 'logstore_standard', 'name' => 'loglifetime', 'value' => '7'],
            ['component' => 'core', 'name' => 'enablegravatar', 'value' => 'yes'],
            ['component' => 'core', 'name' => 'bloglevel', 'value' => 'everyone'],
        ]]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_CONFLICT, $result->exitcode);
        $this->assertSame(array_fill(0, 3, engine::STATUS_INVALID), array_column($result->entries, 'status'));
        $this->assertNull(engine::get_undoable_run());
    }

    /**
     * Entries that cannot be applied are skipped with a reason; the run still succeeds (US-E14-007 AK3).
     *
     * @return void
     */
    public function test_not_applicable_entries_are_skipped(): void {
        global $CFG;
        $CFG->disableupdatenotifications = true;
        $CFG->config_php_settings['opentowebcrawlers'] = '0';
        $CFG->forced_plugin_settings['media_videojs']['youtube'] = '1';
        $preset = $this->make_preset([
            'dependencies' => [['component' => 'local_notinstalled', 'optional' => true]],
            'settings' => [
                ['component' => 'core', 'name' => 'updateautocheck', 'value' => '0'],
                ['component' => 'core', 'name' => 'opentowebcrawlers', 'value' => '0'],
                ['component' => 'media_videojs', 'name' => 'youtube', 'value' => '0'],
                ['component' => 'core', 'name' => 'frontpage', 'value' => '1'],
                ['component' => 'local_notinstalled', 'name' => 'x', 'value' => '1'],
            ],
            'plugins' => [['component' => 'media_notthere', 'enabled' => false], ['component' => 'mod_forum', 'enabled' => false]],
        ]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $entries = array_column($result->entries, 'reason', 'target');
        $this->assertSame('unknownsetting', $entries['core/updateautocheck']);
        $this->assertSame('forced', $entries['core/opentowebcrawlers']);
        $this->assertSame('forced', $entries['media_videojs/youtube']);
        $this->assertSame('notallowed', $entries['core/frontpage']);
        $this->assertSame('notallowed', $entries['local_notinstalled/x']);
        $this->assertSame('notallowed', $entries['media_notthere']);
        $this->assertSame('notallowed', $entries['mod_forum']);
        $this->assertSame(7, $result->skipped);
        $this->assertSame(0, $result->changes);
    }

    /**
     * A missing required dependency is a conflict, an optional one skips its entries.
     *
     * @return void
     */
    public function test_dependencies(): void {
        $preset = $this->make_preset(['dependencies' => [['component' => 'local_notinstalled']]]);
        $this->assertSame(result::EXIT_CONFLICT, (new engine())->dry_run($preset)->exitcode);
        $preset = $this->make_preset(['dependencies' => [['component' => 'logstore_standard', 'minVersion' => 9999999999]]]);
        $this->assertSame(result::EXIT_CONFLICT, (new engine())->dry_run($preset)->exitcode);
        $preset = $this->make_preset([
            'dependencies' => [['component' => 'theme_ltq', 'optional' => true]],
            'theme' => [['name' => 'brandcolour', 'value' => '#0f6cbf']],
        ]);
        compat::override_for_testing(['themeltq' => false]);
        $result = (new engine())->dry_run($preset);
        $this->assertSame(result::EXIT_OK, $result->exitcode);
        $this->assertSame(engine::STATUS_SKIPPED, $result->entries[0]['status']);
    }

    /**
     * Without the control console feature flags are skipped with a clear message, the rest is applied.
     *
     * @return void
     */
    public function test_missing_console_skips_features(): void {
        compat::override_for_testing(['console' => false]);
        set_config('enablegravatar', 0);
        $preset = $this->make_preset([
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '1']],
            'features' => [['key' => 'local_ltqbuilder', 'state' => 'on']],
        ]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode);
        $this->assertSame(1, $result->changes);
        $this->assertSame(1, $result->skipped);
        $feature = $result->entries[1];
        $this->assertSame('consolemissing', $feature['reason']);
        $this->assertSame(get_string('reason_consolemissing', 'tool_ltqpresets'), $feature['reasontext']);
    }

    /**
     * Feature flags on system, category and course level through the flag service, with undo.
     *
     * @return void
     */
    public function test_feature_flags(): void {
        $this->require_console();
        $this->use_fixture_hooks();
        $category = $this->getDataGenerator()->create_category(['idnumber' => 'school-a']);
        $course = $this->getDataGenerator()->create_course(['idnumber' => 'c-101', 'category' => $category->id]);
        $features = \local_ltqconsole\api\features::class;
        $preset = $this->make_preset(['features' => [
            ['key' => 'local_ltqpfixture', 'state' => 'on'],
            ['key' => 'local_ltqpfixture:reports', 'state' => 'off', 'level' => 'category', 'idnumber' => 'school-a'],
            ['key' => 'local_ltqpfixture:reports', 'state' => 'on', 'level' => 'course', 'idnumber' => 'c-101'],
            ['key' => 'local_ltqpfixture:reports', 'state' => 'off', 'level' => 'category', 'idnumber' => 'missing'],
            ['key' => 'local_ltqpfixture:teamview', 'state' => 'on'],
            ['key' => 'local_ltqpfixture:unknown', 'state' => 'on'],
        ]]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame(3, $result->changes);
        $reasons = array_column($result->entries, 'reason', 'target');
        $this->assertSame('contextmissing', $reasons['local_ltqpfixture:reports@category:missing']);
        $this->assertSame('approvalmissing', $reasons['local_ltqpfixture:teamview@system']);
        $this->assertSame('featureunknown', $reasons['local_ltqpfixture:unknown@system']);
        $this->assertTrue($features::enabled('local_ltqpfixture'));
        $this->assertFalse($features::enabled('local_ltqpfixture:reports', \context_coursecat::instance($category->id)));
        $this->assertTrue($features::enabled('local_ltqpfixture:reports', \context_course::instance($course->id)));

        $undo = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertNull($features::get_own_state('local_ltqpfixture', \context_system::instance()));
        $this->assertNull($features::get_own_state('local_ltqpfixture:reports', \context_coursecat::instance($category->id)));
    }

    /**
     * Keys outside the booked package are skipped.
     *
     * @return void
     */
    public function test_package_restriction(): void {
        $this->require_console();
        $this->use_fixture_hooks();
        set_config('packagefeatures', '["local_other"]', 'local_ltqconsole');
        \local_ltqconsole\api\features::reset_caches();
        $preset = $this->make_preset(['features' => [['key' => 'local_ltqpfixture', 'state' => 'on']]]);
        $result = (new engine())->dry_run($preset);
        $this->assertSame('packagerestricted', $result->entries[0]['reason']);
    }

    /**
     * The self-registration needs the authentication method switched on first; the dry run already accepts it.
     *
     * @return void
     */
    public function test_plugins_before_settings(): void {
        global $CFG;
        \core\plugininfo\auth::enable_plugin('email', 0);
        set_config('registerauth', '');
        $preset = $this->make_preset([
            'plugins' => [['component' => 'auth_email', 'enabled' => true]],
            'settings' => [['component' => 'core', 'name' => 'registerauth', 'value' => 'email']],
        ]);
        $plan = (new engine())->dry_run($preset);
        $this->assertSame(result::EXIT_OK, $plan->exitcode, implode(' ', $plan->messages));
        $this->assertStringNotContainsString('email', (string) $CFG->auth);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame('email', get_config('core', 'registerauth'));
        $this->assertContains('email', explode(',', $CFG->auth));
    }

    /**
     * Comparison of two presets.
     *
     * @return void
     */
    public function test_compare(): void {
        $a = $this->make_preset([
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0'],
                ['component' => 'core', 'name' => 'forcelogin', 'value' => '1']],
            'plugins' => [['component' => 'media_youtube', 'enabled' => false]],
        ], 'preset-a');
        $b = $this->make_preset([
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => false]],
            'plugins' => [['component' => 'media_youtube', 'enabled' => true]],
            'features' => [['key' => 'local_x', 'state' => 'on']],
        ], 'preset-b');
        $rows = array_column(engine::compare($a, $b), 'status', 'target');
        $this->assertSame('same', $rows['core/enablegravatar']);
        $this->assertSame('onlya', $rows['core/forcelogin']);
        $this->assertSame('different', $rows['media_youtube']);
        $this->assertSame('onlyb', $rows['local_x@system']);
    }
}
