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

namespace tool_ltqapidocs\local\cli;

use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\local\openapi;

/**
 * Command line: OpenAPI 3.1 document of the web services of the suite (US-E17-011 AK1; 07, section 8.2).
 *
 * Without options the command writes the document to standard output; with --output to a file. With --check it
 * fails with exit code 3 when a function of the suite has missing descriptions, so that a pipeline can enforce AK1.
 * The document names only enabled built-in services; --include-custom-services adds the services of the administration.
 * With --json it writes exactly one JSON object in the format ltq-cli-result 1.0.0. Exit codes (ADR-0013): 0 success,
 * 3 undocumented functions with --check or the file could not be written, 4 invalid call. The command works while the
 * feature key is switched off, because pipelines and operators need the description regardless of the pages.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class openapi_command {
    /** @var int Success. */
    public const EXIT_OK = 0;

    /** @var int Undocumented functions with --check, or the document could not be written. */
    public const EXIT_FAILED = 3;

    /** @var int Invalid call: unknown option or component. */
    public const EXIT_USAGE = 4;

    /**
     * Long options with defaults for cli_get_params().
     *
     * @return array
     */
    public static function long_options(): array {
        return ['help' => false, 'json' => false, 'output' => '', 'component' => '', 'check' => false,
            'include-custom-services' => false];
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
     * @param \stdClass[]|null $records Records of external functions instead of the installed ones, for tests.
     * @return array With keys exitcode (int) and output (string).
     */
    public static function run(array $options, array $unrecognised = [], ?array $records = null): array {
        $json = !empty($options['json']);
        if ($unrecognised) {
            return self::result(self::EXIT_USAGE, [get_string(
                'cli_unknownoption',
                'tool_ltqapidocs',
                implode(' ', $unrecognised)
            )], $json);
        }
        if (!empty($options['help'])) {
            return ['exitcode' => self::EXIT_OK, 'output' => get_string('cli_help_openapi', 'tool_ltqapidocs') . "\n"];
        }
        $component = trim((string) ($options['component'] ?? ''));
        if ($component !== '' && !catalogue::is_suite_component($component)) {
            return self::result(self::EXIT_USAGE, [get_string('cli_unknowncomponent', 'tool_ltqapidocs', $component)], $json);
        }
        $functions = catalogue::functions(
            $records ?? catalogue::records($component),
            !empty($options['include-custom-services'])
        );
        $text = openapi::to_json(openapi::build($functions));
        $undocumented = catalogue::count_undocumented($functions);
        $problems = [];
        $hints = 0;
        foreach ($functions as $function) {
            foreach ($function->errors as $issue) {
                $problems[] = $function->name . ': ' . catalogue::issue_message($issue);
            }
            $hints += count($function->hints);
        }
        $messages = [get_string('cli_summary', 'tool_ltqapidocs', (object) [
            'functions' => count($functions),
            'undocumented' => $undocumented,
            'hints' => $hints,
        ])];
        $exitcode = self::EXIT_OK;
        if (!empty($options['check']) && $undocumented > 0) {
            $exitcode = self::EXIT_FAILED;
            $messages = array_merge($messages, $problems);
        }
        $output = trim((string) ($options['output'] ?? ''));
        $changes = 0;
        if ($output !== '') {
            $writable = file_exists($output) ? is_writable($output) : is_dir(dirname($output)) && is_writable(dirname($output));
            if (!$writable || file_put_contents($output, $text) === false) {
                return self::result(self::EXIT_FAILED, [get_string('cli_writefailed', 'tool_ltqapidocs', $output)], $json);
            }
            $messages[] = get_string('cli_written', 'tool_ltqapidocs', $output);
            $changes = 1;
        }
        if (!$json) {
            if ($output === '' && empty($options['check'])) {
                return ['exitcode' => $exitcode, 'output' => $text];
            }
            return ['exitcode' => $exitcode, 'output' => implode("\n", $messages) . "\n"];
        }
        $extra = [
            'functions' => count($functions),
            'undocumented' => $undocumented,
            'hints' => $hints,
            'problems' => $problems,
            'sha256' => hash('sha256', $text),
        ];
        if ($output !== '') {
            $extra['output'] = $output;
        } else {
            $extra['openapi'] = json_decode($text);
        }
        return self::result($exitcode, $messages, true, $changes, $extra);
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
            'command' => 'openapi',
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
