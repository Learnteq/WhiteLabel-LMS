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

/**
 * Result of a run of the engine, shared by the admin page and the command line (format ltq-cli-result).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /** @var int Success. */
    public const EXIT_OK = 0;

    /** @var int The file is no valid preset: JSON, schema, secrets or forbidden settings. */
    public const EXIT_SCHEMA = 1;

    /** @var int Conflict: required plugin missing, value rejected by a setting, or values changed since a run. */
    public const EXIT_CONFLICT = 2;

    /** @var int Error while applying; all changes of the run were rolled back. */
    public const EXIT_FAILED = 3;

    /** @var int Invalid call: unknown option, preset not found, nothing to undo or confirmation refused. */
    public const EXIT_USAGE = 4;

    /** @var int Exit code. */
    public int $exitcode = self::EXIT_OK;

    /** @var int|null Id of the recorded run. */
    public ?int $runid = null;

    /** @var string Portable identifier of the recorded run. */
    public string $runuuid = '';

    /** @var int Number of changes. */
    public int $changes = 0;

    /** @var int Number of skipped entries. */
    public int $skipped = 0;

    /** @var int Number of entries that already had the wanted value. */
    public int $unchanged = 0;

    /** @var string[] Messages for people and logs. */
    public array $messages = [];

    /** @var array[] Entries of the plan, if any. */
    public array $entries = [];

    /** @var array[] Validation errors and warnings, each with path, code and message. */
    public array $issues = [];

    /**
     * Create a result with an exit code and a message.
     *
     * @param int $exitcode Exit code.
     * @param string $message Message.
     * @return self
     */
    public static function fail(int $exitcode, string $message): self {
        $result = new self();
        $result->exitcode = $exitcode;
        $result->messages[] = $message;
        return $result;
    }

    /**
     * Whether the run succeeded.
     *
     * @return bool
     */
    public function is_ok(): bool {
        return $this->exitcode === self::EXIT_OK;
    }

    /**
     * Data for the JSON output of the command line, format ltq-cli-result 1.0.0.
     *
     * @param string $command Name of the command.
     * @return array
     */
    public function to_cli_array(string $command): array {
        $data = [
            'schemaVersion' => '1.0.0',
            'command' => $command,
            'status' => $this->is_ok() ? 'ok' : 'error',
            'exitCode' => $this->exitcode,
            'runUuid' => $this->runuuid,
            'changes' => $this->changes,
            'skipped' => $this->skipped,
            'unchanged' => $this->unchanged,
            'messages' => array_values($this->messages),
        ];
        if ($this->issues) {
            $data['issues'] = $this->issues;
        }
        if ($this->entries) {
            $data['entries'] = array_map(fn(array $entry) => engine::public_entry($entry), $this->entries);
        }
        return $data;
    }
}
