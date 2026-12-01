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

namespace local_ltqbuilder\local\checks;

/**
 * Structured result of the accessibility checks of a page (ADR-0015 decision 9, US-E13-009).
 *
 * Every finding refers to a block (id, type, position) and a field (JSON pointer in the document), so the editor
 * can move the focus to the field. Messages are stored as string identifiers with parameters and localised when
 * they are shown.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /** @var string Blocks publication. */
    public const ERROR = 'error';

    /** @var string Shown, does not block publication. */
    public const WARNING = 'warning';

    /** @var string[] Identifiers of all rules. */
    public const RULES = ['R01', 'R02', 'R03', 'R04', 'R05', 'R06', 'R07', 'R08', 'R09', 'R10', 'R11'];

    /** @var array[] Findings. */
    private array $findings = [];

    /** @var int Time of the check. */
    private int $checkedat;

    /**
     * Constructor.
     *
     * @param int|null $checkedat Time of the check.
     */
    public function __construct(?int $checkedat = null) {
        $this->checkedat = $checkedat ?? time();
    }

    /**
     * Add a finding.
     *
     * @param string $rule Rule identifier, R01 to R11, or UNAVAILABLE for unknown block types.
     * @param string $severity ERROR or WARNING.
     * @param string $message String identifier in local_ltqbuilder.
     * @param array $params Parameters of the string.
     * @param array|null $block Block entry of the document (see document::blocks()) or null for the page.
     * @param string $field JSON pointer relative to the block properties, or absolute if there is no block.
     * @return void
     */
    public function add(
        string $rule,
        string $severity,
        string $message,
        array $params = [],
        ?array $block = null,
        string $field = ''
    ): void {
        $this->findings[] = [
            'rule' => $rule,
            'severity' => $severity,
            'message' => $message,
            'params' => $params,
            'blockid' => $block ? (string) $block['block']->id : '',
            'blocktype' => $block ? (string) $block['block']->type : '',
            'section' => $block ? $block['section'] + 1 : 0,
            'position' => $block['position'] ?? 0,
            'pointer' => $block ? $block['pointer'] . '/props' . $field : $field,
        ];
    }

    /**
     * Findings in the order they were added.
     *
     * @return array[]
     */
    public function get_findings(): array {
        return $this->findings;
    }

    /**
     * Findings of one severity.
     *
     * @param string $severity ERROR or WARNING.
     * @return array[]
     */
    public function get_by_severity(string $severity): array {
        return array_values(array_filter($this->findings, fn($f) => $f['severity'] === $severity));
    }

    /**
     * Whether any error is open.
     *
     * @return bool
     */
    public function has_errors(): bool {
        return $this->count_errors() > 0;
    }

    /**
     * Number of errors.
     *
     * @return int
     */
    public function count_errors(): int {
        return count($this->get_by_severity(self::ERROR));
    }

    /**
     * Number of warnings.
     *
     * @return int
     */
    public function count_warnings(): int {
        return count($this->get_by_severity(self::WARNING));
    }

    /**
     * Rules without findings.
     *
     * @return string[]
     */
    public function get_passed_rules(): array {
        $failed = array_unique(array_column($this->findings, 'rule'));
        return array_values(array_diff(self::RULES, $failed));
    }

    /**
     * Localised message of a finding.
     *
     * @param array $finding Finding.
     * @return string
     */
    public static function message(array $finding): string {
        return get_string('check:' . $finding['message'], 'local_ltqbuilder', (object) $finding['params']);
    }

    /**
     * Data for storage and web services.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'version' => 1,
            'checkedat' => $this->checkedat,
            'errors' => $this->count_errors(),
            'warnings' => $this->count_warnings(),
            'passed' => $this->get_passed_rules(),
            'findings' => $this->findings,
        ];
    }

    /**
     * Result from stored data.
     *
     * @param string|null $json Stored JSON.
     * @return self|null
     */
    public static function from_json(?string $json): ?self {
        $data = $json ? json_decode($json, true) : null;
        if (!is_array($data) || !isset($data['findings'])) {
            return null;
        }
        $result = new self((int) ($data['checkedat'] ?? 0));
        $result->findings = $data['findings'];
        return $result;
    }
}
