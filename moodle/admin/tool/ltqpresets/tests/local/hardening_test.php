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
use tool_ltqpresets\event\preset_deleted;
use tool_ltqpresets\event\preset_exported;
use tool_ltqpresets\task\cleanup_runs;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/presets_setup.php');

/**
 * Regression tests for the findings of the review of version 0.1.0 (QA-P0.1.0-nnn in the QA report).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(engine::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(allowlist::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preset_validator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(cleanup_runs::class)]
final class hardening_test extends \advanced_testcase {
    use \tool_ltqpresets\presets_setup;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->libdir . '/filterlib.php');
    }

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * Names and texts with HTML are rejected, so that no markup reaches the pages or the logs (QA-P0.1.0-002).
     *
     * @return void
     */
    public function test_html_in_texts_is_rejected(): void {
        $preset = preset::from_json(json_encode([
            'schemaVersion' => '1.0.0',
            'preset' => ['id' => 'xss', 'name' => 'QA <img src=x onerror=alert(1)>', 'version' => '1.0.0',
                'i18n' => ['de' => ['name' => '<b>X</b>', 'description' => 'a < b and c > d']]],
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0',
                'reason' => ['en' => '<script>x</script>']]],
        ]));
        $errors = array_column(preset_validator::validate($preset)['errors'], 'code', 'path');
        $this->assertSame('htmlnotallowed', $errors['/preset/name']);
        $this->assertSame('htmlnotallowed', $errors['/preset/i18n/de/name']);
        $this->assertSame('htmlnotallowed', $errors['/settings/0/reason/en']);
        // Comparisons in plain text are no markup.
        $this->assertArrayNotHasKey('/preset/i18n/de/description', $errors);
        $this->expectException(\moodle_exception::class);
        repository::import($preset->get_json(), 2);
    }

    /**
     * Settings that protect the site only accept the protecting values; lists that hide data may only grow; settings
     * without a safe range are not on the allowlist (QA-P0.1.0-003).
     *
     * @return void
     */
    public function test_protection_cannot_be_lowered(): void {
        $weakening = [
            ['component' => 'core', 'name' => 'forcelogin', 'value' => '0'],
            ['component' => 'core', 'name' => 'opentowebcrawlers', 'value' => '1'],
            ['component' => 'core', 'name' => 'autologinguests', 'value' => '1'],
            ['component' => 'core', 'name' => 'guestloginbutton', 'value' => '1'],
            ['component' => 'core', 'name' => 'messagingallusers', 'value' => '1'],
        ];
        $errors = preset_validator::validate($this->make_preset(['settings' => $weakening]))['errors'];
        $this->assertSame(array_fill(0, 5, 'valuenotallowed'), array_column($errors, 'code'));

        foreach (['sessiontimeout', 'showuseridentity', 'maxbytes'] as $name) {
            $this->assertFalse(allowlist::allows_setting('core', $name), $name);
        }

        set_config('hiddenuserfields', 'email,lastip');
        $result = (new engine())->dry_run($this->make_preset(['settings' => [
            ['component' => 'core', 'name' => 'hiddenuserfields', 'value' => 'email,city'],
        ]]));
        $this->assertSame(result::EXIT_CONFLICT, $result->exitcode);
        $this->assertSame(engine::STATUS_INVALID, $result->entries[0]['status']);
        $this->assertStringContainsString('lastip', $result->entries[0]['reasontext']);
        $grow = (new engine())->apply($this->make_preset(['settings' => [
            ['component' => 'core', 'name' => 'hiddenuserfields', 'value' => 'email,lastip,city'],
        ]]), engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $grow->exitcode, implode(' ', $grow->messages));

        // An export leaves out values that a preset may not set.
        set_config('forcelogin', 0);
        $export = (new engine())->export('weak', 'Weak');
        $this->assertStringNotContainsString('"forcelogin"', $export['json']);
        $this->assertContains(get_string('export_notallowedvalue', 'tool_ltqpresets', 'core/forcelogin'), $export['skipped']);
    }

    /**
     * Undo restores the exact state of a filter: off but available and the filtering of strings (QA-P0.1.0-004).
     *
     * @return void
     */
    public function test_undo_restores_filter_state(): void {
        filter_set_global_state('mathjaxloader', TEXTFILTER_OFF);
        filter_set_applies_to_strings('mathjaxloader', true);
        \core_plugin_manager::reset_caches();
        $preset = $this->make_preset(['plugins' => [['component' => 'filter_mathjaxloader', 'enabled' => false]]]);
        $applied = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $applied->exitcode, implode(' ', $applied->messages));
        $this->assertSame(TEXTFILTER_DISABLED, \core\plugininfo\filter::get_enabled_plugin('mathjaxloader'));

        $preview = (new engine())->undo(engine::ORIGIN_UI, '', 0, true);
        $this->assertSame(get_string('value_filteroff', 'tool_ltqpresets'), $preview->entries[0]['newdisplay']);
        $undo = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertSame(TEXTFILTER_OFF, \core\plugininfo\filter::get_enabled_plugin('mathjaxloader'));
        $this->assertArrayHasKey('mathjaxloader', filter_get_string_filters());
    }

    /**
     * A second run waits for the lock and reports a conflict if it cannot get it (QA-P0.1.0-010).
     *
     * @return void
     */
    public function test_runs_take_a_lock(): void {
        global $DB;
        set_config('enablegravatar', 1);
        $preset = $this->make_preset(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        engine::simulate_lock_for_testing(true);
        $result = (new engine())->apply($preset, engine::ORIGIN_CLI);
        $this->assertSame(result::EXIT_CONFLICT, $result->exitcode);
        $this->assertSame([get_string('error_locked', 'tool_ltqpresets')], $result->messages);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_run'));
        engine::simulate_lock_for_testing(false);
        $this->assertSame(result::EXIT_OK, (new engine())->apply($preset, engine::ORIGIN_CLI)->exitcode);
        engine::simulate_lock_for_testing(true);
        $this->assertSame(result::EXIT_CONFLICT, (new engine())->undo(engine::ORIGIN_CLI)->exitcode);
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        // The dry run of the undo needs no lock.
        $this->assertSame(result::EXIT_OK, (new engine())->undo(engine::ORIGIN_CLI, '', 0, true)->exitcode);
        engine::simulate_lock_for_testing(false);
        // The lock is released after each run.
        $this->assertSame(result::EXIT_OK, (new engine())->undo(engine::ORIGIN_CLI)->exitcode);
    }

    /**
     * The preset file of a run is kept for 90 days, the person is removed after the retention period
     * (QA-P0.1.0-011).
     *
     * @return void
     */
    public function test_cleanup_task(): void {
        global $DB;
        set_config('enablegravatar', 1);
        $preset = $this->make_preset(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI, '', 2);
        $file = engine::get_preset_file($result->runid);
        $this->assertNotNull($file);
        $this->assertSame($preset->get_json(), $file->get_content());
        repository::import($this->make_preset([], 'imported-one')->get_json(), 2);

        $task = new cleanup_runs();
        $this->expectOutputRegex('/0 preset files deleted, person removed from 0 runs and 0 imports/');
        $task->execute();
        $this->assertNotNull(engine::get_preset_file($result->runid));

        // Files older than 90 days are deleted; people are removed after the retention period.
        $DB->set_field('files', 'timecreated', time() - 91 * DAYSECS, ['component' => 'tool_ltqpresets', 'filearea' => 'run']);
        $DB->set_field('tool_ltqpresets_run', 'timecreated', time() - 1096 * DAYSECS, ['id' => $result->runid]);
        $DB->set_field('tool_ltqpresets_preset', 'timemodified', time() - 1096 * DAYSECS, ['presetid' => 'imported-one']);
        $task->execute();
        $this->assertNull(engine::get_preset_file($result->runid));
        $this->assertSame('0', (string) $DB->get_field('tool_ltqpresets_run', 'userid', ['id' => $result->runid]));
        $this->assertSame('0', (string) $DB->get_field('tool_ltqpresets_preset', 'userid', ['presetid' => 'imported-one']));
        $this->assertSame(cleanup_runs::DEFAULT_USER_DAYS, cleanup_runs::user_days());
        set_config('userretentiondays', 30, 'tool_ltqpresets');
        $this->assertSame(30, cleanup_runs::user_days());
    }

    /**
     * Deleting an imported preset and exporting trigger events; applying names the process and the schema
     * (QA-P0.1.0-012, QA-P0.1.0-008).
     *
     * @return void
     */
    public function test_events(): void {
        set_config('enablegravatar', 1);
        $sink = $this->redirectEvents();
        repository::import($this->make_preset([], 'to-delete')->get_json(), 2);
        $this->assertTrue(repository::delete('to-delete'));
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof preset_deleted));
        $this->assertCount(1, $events);
        $this->assertSame('to-delete', $events[0]->other['presetid']);
        $this->assertSame('d', $events[0]->crud);

        preset_exported::create_for('configuration', 'export-1', '1.0.0', engine::ORIGIN_CLI)->trigger();
        $preset = $this->make_preset(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        (new engine())->apply($preset, engine::ORIGIN_CLI, 'host:7');
        $exported = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof preset_exported));
        $this->assertCount(1, $exported);
        $this->assertSame('r', $exported[0]->crud);
        $this->assertSame('1.0.0', $exported[0]->other['schemaversion']);
        $applied = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof preset_applied));
        $this->assertSame('host:7', $applied[0]->other['processid']);
        $this->assertSame('1.0.0', $applied[0]->other['schemaversion']);
        $this->assert_other_matches_schema($sink->get_events(), preset_deleted::class);
        $this->assert_other_matches_schema($sink->get_events(), preset_exported::class);
        $sink->close();
    }

    /**
     * Items of a list that this version does not offer are left out with a note (feature detection, QA-P0.1.0-015).
     *
     * @return void
     */
    public function test_unoffered_list_items_are_left_out(): void {
        set_config('hiddenuserfields', '');
        $result = (new engine())->apply($this->make_preset(['settings' => [
            ['component' => 'core', 'name' => 'hiddenuserfields', 'value' => 'email,notafield'],
        ]]), engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame('email', get_config('core', 'hiddenuserfields'));
        $this->assertSame(
            get_string('note_itemsdropped', 'tool_ltqpresets', 'notafield'),
            $result->entries[0]['reasontext']
        );
    }

    /**
     * An undo that restores a shorter period for unconfirmed accounts warns as well.
     *
     * @return void
     */
    public function test_undo_that_shortens_a_period_is_warned(): void {
        set_config('deleteunconfirmed', 6);
        $preset = $this->make_preset(['settings' => [['component' => 'core', 'name' => 'deleteunconfirmed', 'value' => '24']]]);
        $engine = new engine();
        $this->assertSame(result::EXIT_OK, $engine->apply($preset, engine::ORIGIN_CLI)->exitcode);
        $preview = $engine->undo(engine::ORIGIN_CLI, '', 0, true);
        $this->assertContains(
            'core/deleteunconfirmed: ' . get_string('warning_deleteunconfirmed', 'tool_ltqpresets'),
            $preview->messages
        );
    }

    /**
     * Changes that an undo cannot fully revert carry a warning in the plan (QA-P0.1.0-016, QA-P0.1.0-021).
     *
     * @return void
     */
    public function test_irreversible_changes_are_warned(): void {
        set_config('loglifetime', 0, 'logstore_standard');
        $result = (new engine())->dry_run($this->make_preset(['settings' => [
            ['component' => 'logstore_standard', 'name' => 'loglifetime', 'value' => '365'],
        ]]));
        $this->assertSame(get_string('warning_loglifetime', 'tool_ltqpresets'), $result->entries[0]['warning']);
        $this->assertContains(
            'logstore_standard/loglifetime: ' . get_string('warning_loglifetime', 'tool_ltqpresets'),
            $result->messages
        );
        set_config('loglifetime', 180, 'logstore_standard');
        $longer = (new engine())->dry_run($this->make_preset(['settings' => [
            ['component' => 'logstore_standard', 'name' => 'loglifetime', 'value' => '365'],
        ]]));
        $this->assertSame('', $longer->entries[0]['warning']);

        $auth = (new engine())->dry_run($this->make_preset(['plugins' => [['component' => 'auth_email', 'enabled' => false]]]));
        if ($auth->entries[0]['status'] === engine::STATUS_CHANGE) {
            $this->assertSame(get_string('warning_authsessions', 'tool_ltqpresets'), $auth->entries[0]['warning']);
        }
    }

    /**
     * After applying, the message reports the run only, not the dry run (QA-P0.1.0-018).
     *
     * @return void
     */
    public function test_apply_message(): void {
        set_config('enablegravatar', 1);
        $result = (new engine())->apply($this->make_preset(['settings' => [
            ['component' => 'core', 'name' => 'enablegravatar', 'value' => '0'],
        ]]), engine::ORIGIN_UI);
        $this->assertSame([get_string('result_applied', 'tool_ltqpresets', (object) [
            'changes' => 1,
            'skipped' => 0,
            'unchanged' => 0,
        ])], $result->messages);
    }

    /**
     * Undo does not switch on functions that presets may only switch off (QA-P0.1.0-020).
     *
     * @return void
     */
    public function test_undo_does_not_switch_on_offonly_functions(): void {
        if (!compat::is_installed('aiplacement_editor')) {
            $this->markTestSkipped('aiplacement_editor is not installed.');
        }
        $class = compat::switchable_plugininfo('aiplacement');
        $class::enable_plugin('editor', 1);
        set_config('enablegravatar', 1);
        \core_plugin_manager::reset_caches();
        $preset = $this->make_preset([
            'plugins' => [['component' => 'aiplacement_editor', 'enabled' => false]],
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']],
        ]);
        $this->assertSame(result::EXIT_OK, (new engine())->apply($preset, engine::ORIGIN_UI)->exitcode);
        $preview = (new engine())->undo(engine::ORIGIN_UI, '', 0, true);
        $reasons = array_column($preview->entries, 'reason', 'target');
        $this->assertSame('offonlyundo', $reasons['aiplacement_editor']);
        $this->assertSame(1, $preview->changes);
        $undo = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertSame('1', get_config('core', 'enablegravatar'));
        $this->assertArrayNotHasKey('editor', $class::get_enabled_plugins() ?? []);
    }

    /**
     * Undo checks the approval of flags that it would switch on again and reports a predictable skip
     * (QA-P0.1.0-020).
     *
     * @return void
     */
    public function test_undo_checks_approval_and_offonly_flags(): void {
        global $DB;
        $this->require_console();
        $this->use_fixture_hooks();
        $features = \local_ltqconsole\api\features::class;
        $system = \context_system::instance();
        $features::set_state('local_ltqpfixture', $system, true, 'test');
        $preset = $this->make_preset(['features' => [
            ['key' => 'local_ltqpfixture', 'state' => 'off'],
            ['key' => 'local_ltqpfixture:assistant', 'state' => 'off'],
        ]]);
        $applied = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $applied->exitcode, implode(' ', $applied->messages));
        // Pretend that the previous state of the function that may only be switched off was on.
        $DB->set_field('tool_ltqpresets_change', 'oldvalue', 'on', ['runid' => $applied->runid,
            'target' => 'local_ltqpfixture:assistant@system']);
        $preview = (new engine())->undo(engine::ORIGIN_UI, '', 0, true);
        $reasons = array_column($preview->entries, 'reason', 'target');
        if (array_key_exists('local_ltqpfixture:assistant@system', $reasons)) {
            $this->assertSame('offonlyundo', $reasons['local_ltqpfixture:assistant@system']);
        }
        $this->assertSame('', $reasons['local_ltqpfixture@system']);
        $undo = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertTrue($features::get_own_state('local_ltqpfixture', $system));
    }

    /**
     * Switching off an authentication method records the self-registration that the core switches off, and undo
     * restores it (QA-P0.1.0-021).
     *
     * @return void
     */
    public function test_auth_switch_records_registerauth(): void {
        global $DB;
        \core\plugininfo\auth::enable_plugin('email', 1);
        set_config('registerauth', 'email');
        $preset = $this->make_preset(['plugins' => [['component' => 'auth_email', 'enabled' => false]]]);
        $result = (new engine())->apply($preset, engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $result->exitcode, implode(' ', $result->messages));
        $this->assertSame('', get_config('core', 'registerauth'));
        $change = $DB->get_record('tool_ltqpresets_change', ['runid' => $result->runid, 'target' => 'core/registerauth']);
        $this->assertSame(['email', '', 'sideeffect'], [$change->oldvalue, $change->newvalue, $change->reason]);
        $undo = (new engine())->undo(engine::ORIGIN_UI);
        $this->assertSame(result::EXIT_OK, $undo->exitcode, implode(' ', $undo->messages));
        $this->assertSame('email', get_config('core', 'registerauth'));
        $this->assertContains('email', get_enabled_auth_plugins());
    }

    /**
     * Unexpected errors are rolled back and logged with their class (QA-P0.1.0-022).
     *
     * @return void
     */
    public function test_unexpected_error_is_logged(): void {
        global $DB;
        $this->preventResetByRollback();
        set_config('enablegravatar', 1);
        engine::inject_failure_for_testing(0, true);
        $result = (new engine())->apply($this->make_preset(['settings' => [
            ['component' => 'core', 'name' => 'enablegravatar', 'value' => '0'],
        ]]), engine::ORIGIN_CLI);
        $this->assertDebuggingCalled();
        $this->assertSame(result::EXIT_FAILED, $result->exitcode);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
        $summary = json_decode($DB->get_field('tool_ltqpresets_run', 'summary', ['id' => $result->runid]));
        $this->assertSame('Error', $summary->errorClass);
    }

    /**
     * The protected marker is language neutral and shown in the language of the page; schema errors are localised
     * (QA-P0.1.0-023).
     *
     * @return void
     */
    public function test_protected_marker_and_localised_schema_errors(): void {
        $this->assertSame('[protected]', secrets::PROTECTED_VALUE);
        $this->assertTrue(secrets::is_protected_marker('[geschützt]'));
        $this->assertSame(get_string('value_protected', 'tool_ltqpresets'), secrets::display(secrets::PROTECTED_VALUE));
        $preset = preset::from_json('{"schemaVersion": "1.0.0", "preset": {"id": "x1y", "name": "N", "version": 3}}');
        $errors = preset_validator::validate($preset)['errors'];
        $type = array_values(array_filter($errors, fn($error) => $error['code'] === 'schema_type'))[0];
        $this->assertSame(get_string('validation_schema_type', 'tool_ltqpresets', (object) [
            'path' => '/preset/version',
            'expected' => 'string',
            'actual' => 'integer',
        ]), $type['message']);
    }
    /**
     * A preset may choose the rules of the accessibility hints of the editor (OP-7.H02).
     *
     * @return void
     */
    public function test_editor_rules_are_allowed(): void {
        $this->assertTrue(allowlist::allows_setting('tiny_ltqa11yhint', 'rules'));
        $errors = preset_validator::validate($this->make_preset(['settings' => [
            ['component' => 'tiny_ltqa11yhint', 'name' => 'rules', 'value' => 'imagealt'],
        ]]))['errors'];
        $this->assertSame([], $errors);
    }
}
