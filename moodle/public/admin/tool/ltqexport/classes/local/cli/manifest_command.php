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

use tool_ltqexport\local\manifest;

/**
 * Command line: manifest of the instance part of a full export (US-E20-001 AK2; 07, sections 8.2 and 9.3).
 *
 * The database dump and the archive of moodledata are made by the operator (07, section 9); this command writes the
 * manifest ltq-export-manifest 1.0.0 with the release of Moodle, PHP, the database and all plugins with version and
 * licence, and adds the SHA-256 checksums of the files of the operator given with --files. With --json it writes
 * exactly one JSON object in the format ltq-cli-result 1.0.0 to standard output. Exit codes (ADR-0013): 0 success, 3
 * the manifest could not be written, 4 invalid call.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class manifest_command {
    /** @var int Success. */
    public const EXIT_OK = 0;

    /** @var int The manifest could not be written. */
    public const EXIT_FAILED = 3;

    /** @var int Invalid call: unknown option or missing file. */
    public const EXIT_USAGE = 4;

    /**
     * Long options with defaults for cli_get_params().
     *
     * @return array
     */
    public static function long_options(): array {
        return ['help' => false, 'json' => false, 'output' => '', 'files' => '', 'additional-only' => false];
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
     * Run the command.
     *
     * @param array $options Options from cli_get_params().
     * @param array $unrecognised Unrecognised options.
     * @return array With keys exitcode (int) and output (string).
     */
    public static function run(array $options, array $unrecognised = []): array {
        $json = !empty($options['json']);
        if ($unrecognised) {
            return self::result(self::EXIT_USAGE, [get_string(
                'cli_unknownoption',
                'tool_ltqexport',
                implode(' ', $unrecognised)
            )], $json);
        }
        if (!empty($options['help'])) {
            return ['exitcode' => self::EXIT_OK, 'output' => get_string('cli_help_manifest', 'tool_ltqexport') . "\n"];
        }
        $paths = [];
        foreach (array_filter(array_map('trim', explode(',', (string) ($options['files'] ?? '')))) as $path) {
            if (!is_file($path) || !is_readable($path)) {
                return self::result(self::EXIT_USAGE, [get_string('cli_filemissing', 'tool_ltqexport', $path)], $json);
            }
            $paths[] = $path;
        }
        $manifest = manifest::for_instance($paths, !empty($options['additional-only']));
        $text = manifest::to_json($manifest);
        $output = trim((string) ($options['output'] ?? ''));
        $messages = [];
        $changes = 0;
        if ($output !== '') {
            $writable = file_exists($output) ? is_writable($output) : is_dir(dirname($output)) && is_writable(dirname($output));
            if (!$writable || file_put_contents($output, $text) === false) {
                return self::result(self::EXIT_FAILED, [get_string('cli_writefailed', 'tool_ltqexport', $output)], $json);
            }
            $messages[] = get_string('cli_written', 'tool_ltqexport', $output);
            $changes = 1;
        }
        if (!$json) {
            return ['exitcode' => self::EXIT_OK, 'output' => $output !== '' ? implode("\n", $messages) . "\n" : $text];
        }
        $extra = ['manifest' => $manifest, 'sha256' => hash('sha256', $text)];
        if ($output !== '') {
            $extra['output'] = $output;
        }
        return self::result(self::EXIT_OK, $messages, true, $changes, $extra);
    }

    /**
     * Result of the command, as JSON object ltq-cli-result 1.0.0 or as text.
     *
     * @param int $exitcode Exit code.
     * @param string[] $messages Messages.
     * @param bool $json JSON output.
     * @param int $changes Number of written files.
     * @param array $extra Further properties of the JSON object.
     * @return array With keys exitcode (int) and output (string).
     */
    private static function result(int $exitcode, array $messages, bool $json, int $changes = 0, array $extra = []): array {
        if (!$json) {
            return ['exitcode' => $exitcode, 'output' => implode("\n", $messages) . "\n"];
        }
        $data = [
            'schemaVersion' => '1.0.0',
            'command' => 'manifest',
            'status' => $exitcode === self::EXIT_OK ? 'ok' : 'error',
            'exitCode' => $exitcode,
            'runUuid' => \core\uuid::generate(),
            'changes' => $changes,
            'skipped' => 0,
            'messages' => array_values($messages),
        ] + $extra;
        return [
            'exitcode' => $exitcode,
            'output' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
        ];
    }
}
