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
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\preset_validator;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\local\result;
use tool_ltqpresets\local\secrets;
use tool_ltqpresets\local\signature;

/**
 * Commands of the command line scripts in cli/, testable without starting a process.
 *
 * With --json every command writes exactly one JSON object in the format ltq-cli-result 1.0.0 to standard output.
 * Exit codes: 0 success, 1 invalid preset or signature, 2 conflict or another run in progress, 3 failure with rollback,
 * 4 invalid call (see {@see result}). Secrets are never written to the output.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class command {
    /** @var string[] Commands and their options besides help and json. */
    private const OPTIONS = [
        'list' => [],
        'show' => ['preset', 'file', 'signature'],
        'validate' => ['preset', 'file', 'signature'],
        'diff' => ['preset', 'file', 'signature', 'against', 'against-file'],
        'apply' => ['preset', 'file', 'signature', 'dry-run', 'yes'],
        'export' => ['output', 'id', 'name', 'version', 'description'],
        'undo' => ['dry-run', 'yes'],
    ];

    /** @var string[] Options without value. */
    private const FLAGS = ['help', 'json', 'dry-run', 'yes'];

    /**
     * Long options with defaults for cli_get_params().
     *
     * @param string $command Command.
     * @return array
     */
    public static function long_options(string $command): array {
        $options = ['help' => false, 'json' => false];
        foreach (self::OPTIONS[$command] as $option) {
            $options[$option] = in_array($option, self::FLAGS, true) ? false : '';
        }
        return $options;
    }

    /**
     * Short options for cli_get_params().
     *
     * @return array
     */
    public static function short_options(): array {
        return ['h' => 'help'];
    }

    /**
     * Run a command.
     *
     * @param string $command One of the commands.
     * @param array $options Options from cli_get_params().
     * @param array $unrecognised Unrecognised options.
     * @param callable|null $confirm Callback function(string $prompt): bool for the confirmation, null refuses.
     * @return array With keys exitcode (int) and output (string).
     */
    public static function run(string $command, array $options, array $unrecognised = [], ?callable $confirm = null): array {
        $json = !empty($options['json']);
        if (!array_key_exists($command, self::OPTIONS)) {
            return self::output($command, result::fail(result::EXIT_USAGE, "Unknown command {$command}."), $json);
        }
        if ($unrecognised) {
            return self::output($command, result::fail(result::EXIT_USAGE, get_string(
                'cli_unknownoption',
                'tool_ltqpresets',
                implode(' ', $unrecognised)
            )), $json);
        }
        if (!empty($options['help'])) {
            return ['exitcode' => result::EXIT_OK, 'output' => get_string('cli_help_' . $command, 'tool_ltqpresets') . "\n"];
        }
        $method = 'cmd_' . $command;
        return self::$method($options, $json, $confirm);
    }

    /**
     * List the shipped and imported presets.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_list(array $options, bool $json, ?callable $confirm): array {
        $result = new result();
        $presets = [];
        foreach (repository::all() as $preset) {
            $presets[] = [
                'id' => $preset->get_id(),
                'name' => $preset->get_name(),
                'version' => $preset->get_version(),
                'origin' => $preset->origin,
            ];
        }
        if ($json) {
            return self::json_output('list', $result, ['presets' => $presets]);
        }
        $lines = [];
        foreach ($presets as $item) {
            $lines[] = sprintf('%-28s %-8s %-9s %s', $item['id'], $item['version'], $item['origin'], $item['name']);
        }
        return ['exitcode' => result::EXIT_OK, 'output' => implode("\n", $lines) . "\n"];
    }

    /**
     * Show metadata and entries of a preset.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_show(array $options, bool $json, ?callable $confirm): array {
        [$preset, $error] = self::load($options);
        if ($error) {
            return self::output('show', $error, $json);
        }
        $result = new result();
        $validation = preset_validator::validate($preset);
        foreach ($validation['errors'] as $issue) {
            $result->issues[] = $issue + ['severity' => 'error'];
        }
        if ($validation['errors']) {
            $result->exitcode = result::EXIT_SCHEMA;
            $result->messages[] = get_string('result_invalid', 'tool_ltqpresets', count($validation['errors']));
        }
        $data = [
            'preset' => [
                'id' => $preset->get_id(),
                'name' => $preset->get_name(),
                'description' => $preset->get_description(),
                'version' => $preset->get_version(),
                'schemaVersion' => $preset->get_schema_version(),
                'sha256' => $preset->get_sha256(),
                'origin' => $preset->origin,
            ],
            'document' => self::masked_document($preset->get_data()),
        ];
        if ($json) {
            return self::json_output('show', $result, $data);
        }
        $lines = [
            $preset->get_name() . ' (' . $preset->get_id() . ' ' . $preset->get_version() . ')',
            $preset->get_description(),
            'sha256: ' . $preset->get_sha256(),
            '',
        ];
        foreach (preset::SECTIONS as $section) {
            foreach ($preset->get_entries($section) as $entry) {
                $lines[] = $section . ': ' . self::entry_text($section, $entry);
            }
        }
        foreach ($result->issues as $issue) {
            $lines[] = sprintf('%s %s: %s', strtoupper($issue['severity']), $issue['path'], $issue['message']);
        }
        foreach ($result->messages as $message) {
            $lines[] = $message;
        }
        return ['exitcode' => $result->exitcode, 'output' => implode("\n", $lines) . "\n"];
    }

    /**
     * Copy of a preset document with secrets masked: values of secret or critical settings and every text that looks
     * like a key or token.
     *
     * @param mixed $value Document or part of it.
     * @param string $section Section the value belongs to, for the entries of settings and theme.
     * @return mixed
     */
    private static function masked_document(mixed $value, string $section = ''): mixed {
        if ($value instanceof \stdClass) {
            $copy = new \stdClass();
            foreach (get_object_vars($value) as $key => $item) {
                $copy->{$key} = self::masked_document($item, $section === '' && is_array($item) ? (string) $key : '');
            }
            if (in_array($section, ['settings', 'theme'], true) && property_exists($copy, 'value')) {
                $component = $section === 'theme' ? 'theme_ltq' : (string) ($value->component ?? '');
                $name = (string) ($value->name ?? '');
                $masked = engine::mask_value($component, $name, engine::normalise_value($value->value));
                if ($masked === secrets::PROTECTED_VALUE) {
                    $copy->value = $masked;
                }
            }
            return $copy;
        }
        if (is_array($value)) {
            return array_map(fn($item) => self::masked_document($item, $section), $value);
        }
        if (is_string($value) && secrets::looks_like_secret($value)) {
            return secrets::PROTECTED_VALUE;
        }
        return $value;
    }

    /**
     * Validate a preset.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_validate(array $options, bool $json, ?callable $confirm): array {
        [$preset, $error] = self::load($options);
        if ($error) {
            return self::output('validate', $error, $json);
        }
        $result = new result();
        $validation = preset_validator::validate($preset);
        foreach ($validation['errors'] as $issue) {
            $result->issues[] = $issue + ['severity' => 'error'];
        }
        foreach ($validation['warnings'] as $issue) {
            $result->issues[] = $issue + ['severity' => 'warning'];
        }
        if ($validation['errors']) {
            $result->exitcode = result::EXIT_SCHEMA;
            $result->messages[] = get_string('result_invalid', 'tool_ltqpresets', count($validation['errors']));
        } else {
            $result->messages[] = get_string('result_valid', 'tool_ltqpresets', count($validation['warnings']));
        }
        return self::output('validate', $result, $json);
    }

    /**
     * Dry run against the site, or comparison with a second preset.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_diff(array $options, bool $json, ?callable $confirm): array {
        [$preset, $error] = self::load($options);
        if ($error) {
            return self::output('diff', $error, $json);
        }
        if ($options['against'] !== '' || $options['against-file'] !== '') {
            [$other, $error] = self::load(['preset' => $options['against'], 'file' => $options['against-file']]);
            if ($error) {
                return self::output('diff', $error, $json);
            }
            $rows = engine::compare($preset, $other);
            $result = new result();
            $different = count(array_filter($rows, fn($row) => $row['status'] !== 'same'));
            $result->changes = $different;
            $result->messages[] = get_string('cli_compared', 'tool_ltqpresets', $different);
            if ($json) {
                return self::json_output('diff', $result, ['comparison' => $rows]);
            }
            $lines = [];
            foreach ($rows as $row) {
                $lines[] = sprintf(
                    '[%s] %s %s: %s | %s',
                    $row['status'],
                    $row['kind'],
                    $row['target'],
                    $row['a'] ?? '-',
                    $row['b'] ?? '-'
                );
            }
            $lines[] = $result->messages[0];
            return ['exitcode' => result::EXIT_OK, 'output' => implode("\n", $lines) . "\n"];
        }
        return self::output('diff', (new engine())->dry_run($preset), $json);
    }

    /**
     * Apply a preset.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_apply(array $options, bool $json, ?callable $confirm): array {
        [$preset, $error] = self::load($options);
        if ($error) {
            return self::output('apply', $error, $json);
        }
        $engine = new engine();
        $plan = $engine->dry_run($preset);
        if (!empty($options['dry-run']) || !$plan->is_ok() || $plan->changes === 0) {
            return self::output('apply', $plan, $json);
        }
        if (empty($options['yes'])) {
            $prompt = get_string('cli_confirm_apply', 'tool_ltqpresets', (object) [
                'name' => $preset->get_name(),
                'changes' => $plan->changes,
            ]);
            // What an undo cannot bring back is said before the answer, not only after the run.
            $prompt = implode(' ', [...engine::warnings($plan->entries), $prompt]);
            if ($json || $confirm === null || !$confirm($prompt)) {
                return self::output(
                    'apply',
                    result::fail(result::EXIT_USAGE, get_string('cli_notconfirmed', 'tool_ltqpresets')),
                    $json
                );
            }
        }
        return self::output('apply', $engine->apply($preset, engine::ORIGIN_CLI, self::process_id()), $json);
    }

    /**
     * Export the current configuration.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_export(array $options, bool $json, ?callable $confirm): array {
        $id = $options['id'] !== '' ? (string) $options['id'] : 'export-' . gmdate('Ymd');
        if (!preg_match('/^[a-z][a-z0-9-]{1,62}[a-z0-9]$/', $id)) {
            return self::output('export', result::fail(result::EXIT_USAGE, get_string('cli_invalidid', 'tool_ltqpresets')), $json);
        }
        $version = $options['version'] !== '' ? (string) $options['version'] : '1.0.0';
        if (!preg_match('/^[0-9]{1,4}\.[0-9]{1,4}\.[0-9]{1,4}$/', $version)) {
            return self::output(
                'export',
                result::fail(result::EXIT_USAGE, get_string('cli_invalidversion', 'tool_ltqpresets')),
                $json
            );
        }
        $name = $options['name'] !== '' ? (string) $options['name']
            : get_string('export_name', 'tool_ltqpresets', userdate(time()));
        $export = (new engine())->export($id, $name, $version, (string) $options['description']);
        \tool_ltqpresets\event\preset_exported::create_for('configuration', $id, $version, engine::ORIGIN_CLI)->trigger();
        $result = new result();
        $result->skipped = count($export['skipped']);
        $result->messages = $export['skipped'];
        if ($options['output'] !== '') {
            if (@file_put_contents((string) $options['output'], $export['json']) === false) {
                return self::output('export', result::fail(result::EXIT_USAGE, get_string(
                    'cli_cannotwrite',
                    'tool_ltqpresets',
                    $options['output']
                )), $json);
            }
            $result->messages[] = get_string('cli_written', 'tool_ltqpresets', $options['output']);
            return self::output('export', $result, $json);
        }
        if ($json) {
            return self::json_output('export', $result, ['preset' => json_decode($export['json'])]);
        }
        return ['exitcode' => result::EXIT_OK, 'output' => $export['json']];
    }

    /**
     * Revert the most recent run.
     *
     * @param array $options Options.
     * @param bool $json JSON output.
     * @param callable|null $confirm Confirmation callback.
     * @return array
     */
    private static function cmd_undo(array $options, bool $json, ?callable $confirm): array {
        $engine = new engine();
        $preview = $engine->undo(engine::ORIGIN_CLI, self::process_id(), 0, true);
        if (!empty($options['dry-run']) || !$preview->is_ok() || $preview->changes === 0) {
            return self::output('undo', $preview, $json);
        }
        if (empty($options['yes'])) {
            if (
                $json || $confirm === null || !$confirm(implode(' ', $preview->messages) . ' ' .
                    get_string('cli_confirm_undo', 'tool_ltqpresets'))
            ) {
                return self::output(
                    'undo',
                    result::fail(result::EXIT_USAGE, get_string('cli_notconfirmed', 'tool_ltqpresets')),
                    $json
                );
            }
        }
        return self::output('undo', $engine->undo(engine::ORIGIN_CLI, self::process_id()), $json);
    }

    /**
     * Load the preset named by --preset or --file.
     *
     * @param array $options Options.
     * @return array Preset or null, and a result with the error or null.
     */
    private static function load(array $options): array {
        $id = (string) ($options['preset'] ?? '');
        $file = (string) ($options['file'] ?? '');
        if (($id === '') === ($file === '')) {
            return [null, result::fail(result::EXIT_USAGE, get_string('cli_presetorfile', 'tool_ltqpresets'))];
        }
        if ($id !== '') {
            $preset = repository::get($id);
            return $preset ? [$preset, null] : [null, result::fail(
                result::EXIT_USAGE,
                get_string('error_presetnotfound', 'tool_ltqpresets', $id)
            )];
        }
        try {
            $preset = preset::from_file($file);
        } catch (\moodle_exception $e) {
            $code = $e->errorcode === 'error_filenotfound' ? result::EXIT_USAGE : result::EXIT_SCHEMA;
            return [null, result::fail($code, $e->getMessage())];
        }
        // Package presets of the SaaS layer are signed (N7): the signature is read from --signature or the file
        // next to the preset.
        $signaturefile = (string) ($options['signature'] ?? '');
        if ($signaturefile === '' && is_readable($file . signature::FILE_SUFFIX)) {
            $signaturefile = $file . signature::FILE_SUFFIX;
        }
        $signaturetext = null;
        if ($signaturefile !== '') {
            if (!is_file($signaturefile) || !is_readable($signaturefile)) {
                $message = get_string('error_filenotfound', 'tool_ltqpresets', $signaturefile);
                return [null, result::fail(result::EXIT_USAGE, $message)];
            }
            $signaturetext = (string) file_get_contents($signaturefile);
        }
        $error = signature::check((string) file_get_contents($file), $signaturetext);
        if ($error !== null) {
            return [null, result::fail(result::EXIT_SCHEMA, $error)];
        }
        return [$preset, null];
    }

    /**
     * Output of a result as text or JSON.
     *
     * @param string $command Command.
     * @param result $result Result.
     * @param bool $json JSON output.
     * @return array
     */
    private static function output(string $command, result $result, bool $json): array {
        if ($json) {
            return self::json_output($command, $result);
        }
        $lines = [];
        foreach ($result->issues as $issue) {
            $lines[] = sprintf('%s %s: %s', strtoupper($issue['severity']), $issue['path'], $issue['message']);
        }
        foreach ($result->entries as $entry) {
            $line = sprintf(
                '[%s] %s %s: %s -> %s',
                $entry['status'],
                $entry['kind'],
                $entry['target'],
                $entry['currentdisplay'] !== '' ? $entry['currentdisplay'] : '-',
                $entry['newdisplay']
            );
            if ($entry['reasontext'] !== '') {
                $line .= ' (' . $entry['reasontext'] . ')';
            }
            $lines[] = $line;
        }
        foreach ($result->messages as $message) {
            $lines[] = $message;
        }
        if ($result->runuuid !== '') {
            $lines[] = 'run: ' . $result->runuuid;
        }
        return ['exitcode' => $result->exitcode, 'output' => implode("\n", $lines) . "\n"];
    }

    /**
     * JSON output in the format ltq-cli-result, with additional data.
     *
     * @param string $command Command.
     * @param result $result Result.
     * @param array $extra Additional properties.
     * @return array
     */
    private static function json_output(string $command, result $result, array $extra = []): array {
        $data = $result->to_cli_array($command) + $extra;
        return [
            'exitcode' => $result->exitcode,
            'output' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
        ];
    }

    /**
     * One entry of a preset as text.
     *
     * @param string $section Section.
     * @param \stdClass $entry Entry.
     * @return string
     */
    private static function entry_text(string $section, \stdClass $entry): string {
        return match ($section) {
            'settings' => ($entry->component ?? '') . '/' . ($entry->name ?? '') . ' = ' . engine::mask_value(
                (string) ($entry->component ?? ''),
                (string) ($entry->name ?? ''),
                engine::normalise_value($entry->value ?? '')
            ),
            'theme' => 'theme_ltq/' . ($entry->name ?? '') . ' = ' . engine::mask_value(
                'theme_ltq',
                (string) ($entry->name ?? ''),
                engine::normalise_value($entry->value ?? '')
            ),
            'plugins' => ($entry->component ?? '') . ' = ' . (!empty($entry->enabled) ? 'enabled' : 'disabled'),
            default => engine::feature_target(
                (string) ($entry->key ?? ''),
                (string) ($entry->level ?? 'system'),
                (string) ($entry->idnumber ?? '')
            ) . ' = ' . ($entry->state ?? ''),
        };
    }

    /**
     * Host and process of the command line run (US-E14-011).
     *
     * @return string
     */
    private static function process_id(): string {
        return gethostname() . ':' . getmypid();
    }
}
