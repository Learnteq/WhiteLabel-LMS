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

namespace tool_ltqpresets\local\cli;

use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\local\result;
use tool_ltqpresets\local\secrets;
use tool_ltqpresets\local\signature;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/presets_setup.php');

/**
 * Tests of the command line commands: options, exit codes and JSON output (US-E14-008).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(command::class)]
final class command_test extends \advanced_testcase {
    use \tool_ltqpresets\presets_setup;

    /** @var string Temporary directory. */
    private string $dir;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->dir = make_request_directory();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * Run a command with options.
     *
     * @param string $command Command.
     * @param array $options Options besides the defaults.
     * @param bool|null $answer Answer of the confirmation, null for none.
     * @return array Exit code and output.
     */
    private function run_command(string $command, array $options = [], ?bool $answer = null): array {
        $options = array_merge(command::long_options($command), $options);
        return command::run($command, $options, [], $answer === null ? null : fn(string $prompt) => $answer);
    }

    /**
     * Decoded JSON output; exactly one object.
     *
     * @param array $output Output of run_command().
     * @return \stdClass
     */
    private function json(array $output): \stdClass {
        $data = json_decode($output['output'], false, 64, JSON_THROW_ON_ERROR);
        $this->assertInstanceOf(\stdClass::class, $data);
        $this->assertSame('1.0.0', $data->schemaVersion);
        $this->assertSame($output['exitcode'], $data->exitCode);
        $this->assertSame($output['exitcode'] === 0 ? 'ok' : 'error', $data->status);
        return $data;
    }

    /**
     * Write a preset file.
     *
     * @param array $sections Sections.
     * @param string $id Identifier.
     * @return string Path.
     */
    private function preset_file(array $sections, string $id = 'cli-preset'): string {
        $path = $this->dir . '/' . $id . '.json';
        file_put_contents($path, json_encode(['schemaVersion' => '1.0.0',
            'preset' => ['id' => $id, 'name' => 'CLI', 'version' => '1.0.0']] + $sections));
        return $path;
    }

    /**
     * Help and list.
     *
     * @return void
     */
    public function test_help_and_list(): void {
        foreach (['list', 'show', 'validate', 'diff', 'apply', 'export', 'undo'] as $command) {
            $output = $this->run_command($command, ['help' => true]);
            $this->assertSame(0, $output['exitcode']);
            $this->assertStringContainsString('--json', $output['output']);
        }
        $data = $this->json($this->run_command('list', ['json' => true]));
        $this->assertContains('sovereign', array_column($data->presets, 'id'));
        $this->assertStringContainsString('youth-protection', $this->run_command('list')['output']);
    }

    /**
     * Invalid calls end with exit code 4.
     *
     * @return void
     */
    public function test_invalid_calls(): void {
        $output = command::run('apply', command::long_options('apply') + ['json' => true], ['--unknown']);
        $this->assertSame(result::EXIT_USAGE, $output['exitcode']);
        $this->assertSame(result::EXIT_USAGE, $this->run_command('apply')['exitcode']);
        $this->assertSame(result::EXIT_USAGE, $this->run_command('apply', ['preset' => 'x', 'file' => 'y'])['exitcode']);
        $data = $this->json($this->run_command('show', ['preset' => 'does-not-exist', 'json' => true]));
        $this->assertSame(result::EXIT_USAGE, $data->exitCode);
        $this->assertSame(result::EXIT_USAGE, $this->run_command('validate', ['file' => $this->dir . '/none.json'])['exitcode']);
        // Nothing to undo reports 0 changes with exit code 0 (QA-P0.1.0-008).
        $this->assertSame(result::EXIT_OK, $this->run_command('undo', ['yes' => true])['exitcode']);
        $this->assertSame(result::EXIT_USAGE, $this->run_command('export', ['id' => 'Bad ID'])['exitcode']);
    }

    /**
     * Validate and show.
     *
     * @return void
     */
    public function test_validate_and_show(): void {
        $data = $this->json($this->run_command('validate', ['preset' => 'sovereign', 'json' => true]));
        $this->assertSame(0, $data->exitCode);
        $bad = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'smtppass', 'value' => 'x']]]);
        $data = $this->json($this->run_command('validate', ['file' => $bad, 'json' => true]));
        $this->assertSame(result::EXIT_SCHEMA, $data->exitCode);
        $this->assertSame('secret', $data->issues[0]->code);
        file_put_contents($this->dir . '/broken.json', '{"schemaVersion": ');
        $this->assertSame(result::EXIT_SCHEMA, $this->run_command('validate', ['file' => $this->dir . '/broken.json'])['exitcode']);
        $show = $this->run_command('show', ['preset' => 'sovereign']);
        $this->assertStringContainsString('core/enablegravatar = 0', $show['output']);
        $data = $this->json($this->run_command('show', ['preset' => 'sovereign', 'json' => true]));
        $this->assertSame('sovereign', $data->preset->id);
    }

    /**
     * The confirmation names what an undo cannot bring back, before the answer is given.
     *
     * @return void
     */
    public function test_confirmation_shows_warnings(): void {
        set_config('deleteunconfirmed', 168);
        $file = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'deleteunconfirmed', 'value' => '24']]]);
        $asked = '';
        $options = array_merge(command::long_options('apply'), ['file' => $file]);
        command::run('apply', $options, [], function (string $prompt) use (&$asked): bool {
            $asked = $prompt;
            return false;
        });
        $this->assertStringContainsString(get_string('warning_deleteunconfirmed', 'tool_ltqpresets'), $asked);
        $this->assertSame('168', get_config('core', 'deleteunconfirmed'));
    }

    /**
     * Dry run writes nothing; apply asks for confirmation; a second run reports 0 changes (US-E14-008 AK1, AK3).
     *
     * @return void
     */
    public function test_apply_flow(): void {
        global $DB;
        set_config('enablegravatar', 1);
        $file = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);

        $data = $this->json($this->run_command('apply', ['file' => $file, 'dry-run' => true, 'json' => true]));
        $this->assertSame(1, $data->changes);
        $this->assertSame('core/enablegravatar', $data->entries[0]->target);
        $this->assertSame('1', get_config('core', 'enablegravatar'));

        $data = $this->json($this->run_command('apply', ['file' => $file, 'json' => true]));
        $this->assertSame(result::EXIT_USAGE, $data->exitCode);
        $this->assertSame(result::EXIT_USAGE, $this->run_command('apply', ['file' => $file], false)['exitcode']);
        $this->assertSame('1', get_config('core', 'enablegravatar'));

        $output = $this->run_command('apply', ['file' => $file], true);
        $this->assertSame(0, $output['exitcode'], $output['output']);
        $this->assertSame('0', get_config('core', 'enablegravatar'));

        set_config('enablegravatar', 1);
        $data = $this->json($this->run_command('apply', ['file' => $file, 'yes' => true, 'json' => true]));
        $this->assertSame(1, $data->changes);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $data->runUuid);
        $run = $DB->get_record('tool_ltqpresets_run', ['uuid' => $data->runUuid]);
        $this->assertSame('cli', $run->origin);
        $this->assertSame('0', (string) $run->userid);
        $this->assertStringContainsString(':', $run->processid);

        $data = $this->json($this->run_command('apply', ['file' => $file, 'yes' => true, 'json' => true]));
        $this->assertSame(0, $data->exitCode);
        $this->assertSame(0, $data->changes);
        $this->assertSame(1, $data->unchanged);
    }

    /**
     * Conflicts end with exit code 2, rejected files with 1, failures with 3.
     *
     * @return void
     */
    public function test_exit_codes(): void {
        $conflict = $this->preset_file(['settings' => [['component' => 'logstore_standard', 'name' => 'loglifetime',
            'value' => '7']]], 'conflict');
        $this->assertSame(result::EXIT_CONFLICT, $this->run_command('apply', ['file' => $conflict, 'yes' => true])['exitcode']);
        $offonly = $this->preset_file(['plugins' => [['component' => 'aiplacement_editor', 'enabled' => true]]], 'offonly');
        $this->assertSame(result::EXIT_SCHEMA, $this->run_command('apply', ['file' => $offonly, 'yes' => true])['exitcode']);

        $this->preventResetByRollback();
        set_config('enablegravatar', 1);
        $file = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        engine::inject_failure_for_testing(0);
        $data = $this->json($this->run_command('apply', ['file' => $file, 'yes' => true, 'json' => true]));
        $this->assertSame(result::EXIT_FAILED, $data->exitCode);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
    }

    /**
     * Diff against the site and against a second preset.
     *
     * @return void
     */
    public function test_diff(): void {
        $data = $this->json($this->run_command('diff', ['preset' => 'sovereign', 'json' => true]));
        $this->assertNotEmpty($data->entries);
        $data = $this->json($this->run_command('diff', ['preset' => 'sovereign', 'against' => 'youth-protection',
            'json' => true]));
        $statuses = array_column($data->comparison, 'status');
        $this->assertContains('onlya', $statuses);
        $this->assertContains('onlyb', $statuses);
        $this->assertContains('same', $statuses);
    }

    /**
     * Export to a file and as JSON, then undo of an applied run.
     *
     * @return void
     */
    public function test_export_and_undo(): void {
        $path = $this->dir . '/export.json';
        $output = $this->run_command('export', ['output' => $path, 'id' => 'my-export', 'name' => 'Mine']);
        $this->assertSame(0, $output['exitcode']);
        $exported = json_decode(file_get_contents($path));
        $this->assertSame('my-export', $exported->preset->id);
        $data = $this->json($this->run_command('export', ['json' => true]));
        $this->assertSame('1.0.0', $data->preset->schemaVersion);
        $this->assertStringContainsString('"schemaVersion"', $this->run_command('export')['output']);

        set_config('enablegravatar', 1);
        $file = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]);
        $this->run_command('apply', ['file' => $file, 'yes' => true]);
        $data = $this->json($this->run_command('undo', ['dry-run' => true, 'json' => true]));
        $this->assertSame(1, $data->changes);
        $this->assertSame('0', get_config('core', 'enablegravatar'));
        $this->assertSame(result::EXIT_USAGE, $this->run_command('undo', ['json' => true])['exitcode']);
        $data = $this->json($this->run_command('undo', ['yes' => true, 'json' => true]));
        $this->assertSame(0, $data->exitCode);
        $this->assertSame('1', get_config('core', 'enablegravatar'));
    }

    /**
     * show and diff never print secrets, not even of invalid files; show reports invalid files with exit code 1
     * (QA-P0.1.0-005).
     *
     * @return void
     */
    public function test_outputs_mask_secrets(): void {
        $token = 'ghp_' . str_repeat('aB3', 12);
        $file = $this->preset_file(['settings' => [
            ['component' => 'core', 'name' => 'smtppass', 'value' => 'Hunter2-Secret'],
            ['component' => 'core', 'name' => 'enablegravatar', 'value' => '0'],
        ], 'theme' => [['name' => 'logoalt', 'value' => $token]]], 'leaky');
        foreach ([false, true] as $json) {
            $output = $this->run_command('show', ['file' => $file, 'json' => $json]);
            $this->assertSame(result::EXIT_SCHEMA, $output['exitcode']);
            $this->assertStringNotContainsString('Hunter2-Secret', $output['output']);
            $this->assertStringNotContainsString($token, $output['output']);
            $this->assertStringContainsString(secrets::PROTECTED_VALUE, $output['output']);
        }
        $data = $this->json($this->run_command('show', ['file' => $file, 'json' => true]));
        $this->assertSame('0', $data->document->settings[1]->value);

        $other = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '1']]], 'other');
        foreach ([false, true] as $json) {
            $output = $this->run_command('diff', ['file' => $other, 'against-file' => $file, 'json' => $json]);
            $this->assertStringNotContainsString('Hunter2-Secret', $output['output']);
            $this->assertStringNotContainsString($token, $output['output']);
        }
    }

    /**
     * Files with a signature are checked; with the signature duty, unsigned or tampered files are refused with exit
     * code 1 (QA-P0.1.0-007, N7).
     *
     * @return void
     */
    public function test_signatures(): void {
        if (!signature::is_supported()) {
            $this->markTestSkipped('The sodium extension is not available.');
        }
        $keypair = sodium_crypto_sign_keypair();
        $public = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secret = sodium_crypto_sign_secretkey($keypair);
        set_config('enablegravatar', 1);
        $file = $this->preset_file(['settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]], 'signed');
        $content = file_get_contents($file);

        // Without keys and duty, unsigned files are accepted, but a given signature must be valid.
        $this->assertSame(result::EXIT_OK, $this->run_command('validate', ['file' => $file])['exitcode']);
        file_put_contents($file . '.sig', base64_encode(str_repeat('x', 64)));
        $this->assertSame(result::EXIT_SCHEMA, $this->run_command('validate', ['file' => $file])['exitcode']);
        unlink($file . '.sig');

        set_config('trustedkeys', $public, 'tool_ltqpresets');
        set_config('requiresignature', 1, 'tool_ltqpresets');
        $output = $this->json($this->run_command('apply', ['file' => $file, 'yes' => true, 'json' => true]));
        $this->assertSame(result::EXIT_SCHEMA, $output->exitCode);
        $this->assertSame([get_string('signature_missing', 'tool_ltqpresets')], $output->messages);
        $this->assertSame('1', get_config('core', 'enablegravatar'));

        file_put_contents($file . '.sig', base64_encode(sodium_crypto_sign_detached($content, $secret)));
        $output = $this->json($this->run_command('apply', ['file' => $file, 'yes' => true, 'json' => true]));
        $this->assertSame(result::EXIT_OK, $output->exitCode);
        $this->assertSame('0', get_config('core', 'enablegravatar'));

        // A changed file no longer matches its signature; an explicit signature file is used as well.
        file_put_contents($file, str_replace('"0"', '"1"', $content));
        $this->assertSame(result::EXIT_SCHEMA, $this->run_command('apply', ['file' => $file, 'yes' => true])['exitcode']);
        $sigfile = $this->dir . '/elsewhere.sig';
        file_put_contents($sigfile, base64_encode(sodium_crypto_sign_detached(file_get_contents($file), $secret)));
        $this->assertSame(result::EXIT_OK, $this->run_command('validate', ['file' => $file, 'signature' => $sigfile])['exitcode']);
        // A signature of another key is refused.
        $foreign = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        file_put_contents($sigfile, base64_encode(sodium_crypto_sign_detached(file_get_contents($file), $foreign)));
        $output = $this->run_command('validate', ['file' => $file, 'signature' => $sigfile]);
        $this->assertSame(result::EXIT_SCHEMA, $output['exitcode']);

        // Shipped presets need no signature; imports on the admin page do.
        $this->assertSame(result::EXIT_OK, $this->run_command('validate', ['preset' => 'sovereign'])['exitcode']);
        try {
            repository::import($content, 2);
            $this->fail('An unsigned import was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString(get_string('signature_missing', 'tool_ltqpresets'), $e->getMessage());
        }
        $imported = repository::import($content, 2, base64_encode(sodium_crypto_sign_detached($content, $secret)));
        $this->assertSame('signed', $imported['preset']->get_id());
    }

    /**
     * The scripts in cli/ run as separate processes with the documented exit codes.
     *
     * @return void
     */
    public function test_scripts_exist(): void {
        global $CFG;
        foreach (['list', 'show', 'validate', 'diff', 'apply', 'export', 'undo'] as $command) {
            $script = file_get_contents($CFG->dirroot . "/admin/tool/ltqpresets/cli/{$command}.php");
            $this->assertStringContainsString("define('CLI_SCRIPT', true);", $script);
            $this->assertStringContainsString("command::run('{$command}'", $script);
            $this->assertStringContainsString("exit(\$result['exitcode']);", $script);
        }
    }
}
