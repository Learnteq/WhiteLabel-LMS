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

namespace local_ltqplatform\local;

/**
 * Logic of cli/refresh.php, separated for unit tests. Exit codes after ADR-0013: 0 success, 1 problem in the
 * setting, 4 invalid call. With --json the output is one object after ltq-cli-result 1.0.0 (07, section 8.2).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cli {
    /** @var int Exit code: success. */
    public const EXIT_OK = 0;

    /** @var int Exit code: the setting limits has problems. */
    public const EXIT_CONFIG = 1;

    /** @var int Exit code: invalid call. */
    public const EXIT_USAGE = 4;

    /**
     * Run the command.
     *
     * @param array $options Recognised options (help, json).
     * @param array $unrecognised Unrecognised options.
     * @return array With keys output (stdout), errors (stderr) and exitcode.
     */
    public static function run(array $options, array $unrecognised): array {
        $json = !empty($options['json']);
        if (!empty($options['help'])) {
            return ['output' => get_string('cli_help', 'local_ltqplatform') . "\n", 'errors' => '', 'exitcode' => self::EXIT_OK];
        }
        if ($unrecognised) {
            $message = get_string('cliunknowoption', 'core_admin', implode(PHP_EOL . '  ', $unrecognised));
            return self::finish($json, 'error', self::EXIT_USAGE, [$message], [], $message . "\n");
        }
        $problems = [];
        foreach (limits::parse()['errors'] as [$identifier, $detail]) {
            $problems[] = get_string($identifier, 'local_ltqplatform', $detail);
        }
        $snapshot = limits::refresh();
        $lines = [];
        foreach ($snapshot['limits'] as $key => $state) {
            $lines[] = sprintf(
                '%s: %s / %s (%s %%), level %d',
                $key,
                banner::number($state['value']),
                banner::number($state['max']),
                format_float($state['ratio'] * 100, 1),
                $state['level']
            );
        }
        $status = $problems === [] ? 'ok' : 'error';
        $exitcode = $problems === [] ? self::EXIT_OK : self::EXIT_CONFIG;
        return self::finish(
            $json,
            $status,
            $exitcode,
            $problems,
            $snapshot['limits'],
            $problems === [] ? '' : implode("\n", $problems) . "\n",
            $lines
        );
    }

    /**
     * Build the result in text or JSON form.
     *
     * @param bool $json Whether JSON is written.
     * @param string $status ok or error.
     * @param int $exitcode Exit code.
     * @param string[] $messages Messages.
     * @param array $limits Calculated limits.
     * @param string $errors Text for stderr in text mode.
     * @param string[] $lines Lines for stdout in text mode.
     * @return array
     */
    private static function finish(
        bool $json,
        string $status,
        int $exitcode,
        array $messages,
        array $limits,
        string $errors,
        array $lines = []
    ): array {
        if (!$json) {
            return ['output' => $lines === [] ? '' : implode("\n", $lines) . "\n", 'errors' => $errors,
                'exitcode' => $exitcode];
        }
        $result = [
            'schemaVersion' => '1.0.0',
            'command' => 'local_ltqplatform/cli/refresh.php',
            'status' => $status,
            'exitCode' => $exitcode,
            'runUuid' => compat::uuid(),
            'changes' => count($limits),
            'skipped' => 0,
            'messages' => array_values($messages),
            'limits' => $limits,
        ];
        return ['output' => json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", 'errors' => '',
            'exitcode' => $exitcode];
    }
}
