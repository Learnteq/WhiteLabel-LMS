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

namespace tool_ltqmetrics\local;

/**
 * Command line script cli/metrics.php, testable without starting a process.
 *
 * Without options the script writes the exposition text to standard output. With --json it writes exactly one JSON
 * object in the format ltq-cli-result 1.0.0 with the families and the status of every collector. Exit codes follow
 * ADR-0013: 0 success, 1 a collector failed or --check found a format problem (the output is still written),
 * 3 unexpected failure, 4 invalid call.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cli {
    /** @var int Success. */
    public const EXIT_OK = 0;

    /** @var int A collector failed or the format check found a problem. */
    public const EXIT_PROBLEM = 1;

    /** @var int Unexpected failure, no metrics written. */
    public const EXIT_FAILED = 3;

    /** @var int Invalid call. */
    public const EXIT_USAGE = 4;

    /**
     * Long options with defaults for cli_get_params().
     *
     * @return array
     */
    public static function long_options(): array {
        return ['help' => false, 'json' => false, 'refresh' => false, 'check' => false];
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
     * @return array With keys exitcode (int), output (string for standard output) and errors (string for standard
     *     error).
     */
    public static function run(array $options, array $unrecognised = []): array {
        $json = !empty($options['json']);
        $uuid = \core\uuid::generate();
        if ($unrecognised) {
            $message = get_string('cli_unknownoption', 'tool_ltqmetrics', implode(' ', $unrecognised));
            return self::finish($json, $uuid, self::EXIT_USAGE, [$message], [], []);
        }
        if (!empty($options['help'])) {
            return ['exitcode' => self::EXIT_OK, 'output' => get_string('cli_help', 'tool_ltqmetrics') . "\n", 'errors' => ''];
        }
        try {
            $result = registry::collect(!empty($options['refresh']));
        } catch (\Throwable $e) {
            $message = get_string('cli_failed', 'tool_ltqmetrics', get_class($e) . ': ' . $e->getMessage());
            return self::finish($json, $uuid, self::EXIT_FAILED, [$message], [], []);
        }
        $messages = [];
        $warnings = [];
        foreach ($result['status'] as $name => $status) {
            if (!$status['ok']) {
                $messages[] = get_string('cli_collectorfailed', 'tool_ltqmetrics', ['name' => $name, 'error' => $status['error']]);
            }
            foreach ($status['warnings'] as $warning) {
                $warnings[] = get_string('cli_collectorwarning', 'tool_ltqmetrics', ['name' => $name, 'warning' => $warning]);
            }
        }
        $text = format::render($result['families']);
        if (!empty($options['check'])) {
            foreach (format::validate($text) as $problem) {
                $messages[] = get_string('cli_formatproblem', 'tool_ltqmetrics', $problem);
            }
        }
        $exitcode = $messages ? self::EXIT_PROBLEM : self::EXIT_OK;
        if (!$json) {
            // Warnings go to standard error like the messages, but do not change the exit code.
            $errors = array_merge($messages, $warnings);
            return [
                'exitcode' => $exitcode,
                'output' => $text,
                'errors' => $errors ? implode("\n", $errors) . "\n" : '',
            ];
        }
        return self::finish($json, $uuid, $exitcode, $messages, $result['families'], $result['status']);
    }

    /**
     * Build the result of a run.
     *
     * @param bool $json JSON output.
     * @param string $uuid Run identifier.
     * @param int $exitcode Exit code.
     * @param string[] $messages Messages.
     * @param family[] $families Families.
     * @param array $status Status per collector.
     * @return array
     */
    private static function finish(
        bool $json,
        string $uuid,
        int $exitcode,
        array $messages,
        array $families,
        array $status
    ): array {
        if (!$json) {
            return ['exitcode' => $exitcode, 'output' => '', 'errors' => implode("\n", $messages) . "\n"];
        }
        $collectors = [];
        foreach ($status as $name => $item) {
            $collectors[] = [
                'name' => (string) $name,
                'ok' => $item['ok'],
                'cached' => $item['cached'],
                'collectedAt' => $item['time'],
                'durationSeconds' => $item['duration'],
                'rejectedSamples' => $item['rejected'],
                'error' => $item['error'],
                'warnings' => array_values($item['warnings']),
            ];
        }
        $data = [
            'schemaVersion' => '1.0.0',
            'command' => 'metrics',
            'status' => $exitcode === self::EXIT_OK ? 'ok' : 'error',
            'exitCode' => $exitcode,
            'runUuid' => $uuid,
            'changes' => 0,
            'skipped' => 0,
            'messages' => array_values($messages),
            'collectors' => $collectors,
            'metrics' => array_map(fn(family $family) => $family->to_array(), $families),
        ];
        return [
            'exitcode' => $exitcode,
            'output' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
            'errors' => '',
        ];
    }
}
