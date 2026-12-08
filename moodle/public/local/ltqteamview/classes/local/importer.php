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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;

/**
 * Import of line managers from a CSV file (US-E16-014 AK2 and AK4).
 *
 * Columns: personalnummer and personalnummer_fuehrungskraft (aliases idnumber and manageridnumber), matched against
 * the ID number of the accounts. A valid row writes the value of the matching column of the line manager into the
 * locked profile field of the person and derives the role assignment at once; an empty column of the line manager
 * removes the assignment (decision D5). Faulty rows are reported with their line in the file and a reason; the
 * report is not stored. A preview checks the file without writing. An import names the line manager explicitly and
 * therefore releases a value of a deleted line manager (relations::release_value(), QA-TV0.1.0-001).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class importer {
    /** @var int Largest accepted file in bytes. */
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** @var int Rows per transaction when the import is applied. */
    public const BATCH = 500;

    /** @var array Accepted names of the two columns (lower case). */
    public const COLUMNS = [
        'person' => ['personalnummer', 'idnumber'],
        'manager' => ['personalnummer_fuehrungskraft', 'manageridnumber'],
    ];

    /** @var string[] Reasons of faulty rows; every reason has the language string error:REASON. */
    public const REASONS = ['columncount', 'emptyperson', 'unknownperson', 'ambiguousperson', 'unknownmanager',
        'ambiguousmanager', 'managernovalue', 'managersuspended', 'selfassignment', 'duplicaterow'];

    /**
     * Why an import is not possible, empty if it is: norole, nofield, fieldunlocked, matchunsafe (from the source of
     * the derivation) or idnumberunlocked (persons could change the ID number used for matching).
     *
     * @return string
     */
    public static function precondition(): string {
        $problem = relations::source_problem();
        if ($problem !== '') {
            return $problem;
        }
        return relations::match_column_safe('idnumber') ? '' : 'idnumberunlocked';
    }

    /**
     * Read the rows of a CSV file line by line (QA-TV0.1.0-006). Conversion of the encoding, removal of the byte order
     * mark and the delimiters follow the reader of the core (public/lib/csvlib.class.php, load_csv_content()); unlike
     * it, a row with a different number of columns does not reject the whole file, and the number of a row is its line
     * in the file. Empty lines are skipped but counted. A row with fewer columns than the header has empty values in
     * the missing columns (an empty column of the line manager removes the assignment, decision D5); a row with more
     * columns gets the reason columncount.
     *
     * @param string $content Content of the file.
     * @param string $encoding Encoding.
     * @param string $delimiter Name of the delimiter (comma, semicolon, colon, tab, cfg).
     * @return array Keys error (message, empty if fine) and rows (line, person, manager, reason). The header is the
     *     first line that is not empty.
     */
    public static function parse(string $content, string $encoding, string $delimiter): array {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        if (strlen($content) > self::MAX_BYTES) {
            return ['error' => get_string('error:toolarge', 'local_ltqteamview'), 'rows' => []];
        }
        $content = \core_text::trim_utf8_bom(\core_text::convert($content, $encoding, 'utf-8'));
        $content = preg_replace('!\r\n?!', "\n", $content);
        $handle = fopen('php://temp', 'w+b');
        fwrite($handle, $content);
        rewind($handle);
        $separator = \csv_import_reader::get_delimiter($delimiter);
        $map = null;
        $columns = 0;
        $rows = [];
        $line = 1;
        $position = 0;
        try {
            while (true) {
                $start = ftell($handle);
                $record = fgetcsv($handle, 0, $separator, '"', '\\');
                if ($record === false) {
                    break;
                }
                $line += substr_count($content, "\n", $position, $start - $position);
                $position = $start;
                if (count($record) === 1 && trim((string) $record[0]) === '') {
                    continue;
                }
                if ($map === null) {
                    $map = self::map_columns($record);
                    if (!isset($map['person'], $map['manager'])) {
                        return ['error' => get_string('error:missingcolumns', 'local_ltqteamview'), 'rows' => []];
                    }
                    $columns = count($record);
                    continue;
                }
                $rows[] = [
                    'line' => $line,
                    'person' => trim((string) ($record[$map['person']] ?? '')),
                    'manager' => trim((string) ($record[$map['manager']] ?? '')),
                    'reason' => count($record) > $columns ? 'columncount' : '',
                ];
            }
        } finally {
            fclose($handle);
        }
        if ($map === null) {
            return ['error' => get_string('csvemptyfile', 'error'), 'rows' => []];
        }
        return ['error' => '', 'rows' => $rows];
    }

    /**
     * Positions of the two columns in the header row.
     *
     * @param array $header Fields of the header row.
     * @return array Keys person and manager, missing if not found.
     */
    private static function map_columns(array $header): array {
        $map = [];
        foreach ($header as $index => $name) {
            $name = \core_text::strtolower(trim((string) $name));
            foreach (self::COLUMNS as $key => $aliases) {
                if (in_array($name, $aliases, true) && !isset($map[$key])) {
                    $map[$key] = $index;
                }
            }
        }
        return $map;
    }

    /**
     * Accounts that are not deleted, by ID number.
     *
     * @param string[] $idnumbers ID numbers.
     * @return array ID number to list of records with id, suspended and the matching column as value.
     */
    private static function accounts(array $idnumbers): array {
        global $DB;
        $result = [];
        $idnumbers = array_values(array_unique(array_filter($idnumbers, fn($value) => $value !== '')));
        $column = relations::match_column();
        foreach (array_chunk($idnumbers, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $records = $DB->get_records_select(
                'user',
                "deleted = 0 AND idnumber {$in}",
                $params,
                'id',
                "id, idnumber, suspended, {$column} AS value"
            );
            foreach ($records as $record) {
                $result[(string) $record->idnumber][] = $record;
            }
        }
        return $result;
    }

    /**
     * Check the rows and, if asked, apply them.
     *
     * @param array $rows Rows from parse().
     * @param bool $apply False for the preview, true to write.
     * @return array Keys rows, valid, created, changed, removed, unchanged, errors (line, reason, person, manager).
     * @throws \moodle_exception If the precondition fails.
     */
    public static function process(array $rows, bool $apply): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        access::require_manage_relations();
        $problem = self::precondition();
        if ($problem !== '') {
            throw new \moodle_exception('error:' . $problem, 'local_ltqteamview');
        }
        $accounts = self::accounts(array_merge(array_column($rows, 'person'), array_column($rows, 'manager')));
        $report = ['rows' => count($rows), 'valid' => 0, 'created' => 0, 'changed' => 0, 'removed' => 0, 'unchanged' => 0,
            'errors' => []];
        $valid = [];
        $seen = [];
        foreach ($rows as $row) {
            $reason = self::check($row, $accounts, $seen);
            if ($reason !== '') {
                $report['errors'][] = ['line' => $row['line'], 'reason' => $reason, 'person' => $row['person'],
                    'manager' => $row['manager']];
                continue;
            }
            $person = $accounts[$row['person']][0];
            $manager = $row['manager'] === '' ? null : $accounts[$row['manager']][0];
            $valid[] = ['userid' => (int) $person->id, 'managerid' => $manager ? (int) $manager->id : 0,
                'value' => $manager ? trim((string) $manager->value) : ''];
        }
        $report['valid'] = count($valid);
        $field = relations::field();
        foreach (array_chunk($valid, self::BATCH) as $chunk) {
            $transaction = $apply ? $DB->start_delegated_transaction() : null;
            foreach ($chunk as $item) {
                $before = self::derived_manager($item['userid']);
                if ($apply) {
                    if ($item['value'] !== '') {
                        relations::release_value($item['value']);
                    }
                    profile_save_custom_fields($item['userid'], [$field => $item['value']]);
                    // The core triggers no event for profile fields; local_ltqcompliance and local_ltqaudit observe
                    // user_updated (QA-TV0.1.0-013).
                    \core\event\user_updated::create_from_userid($item['userid'])->trigger();
                    relations::derive($item['userid']);
                    $after = self::derived_manager($item['userid']);
                } else {
                    $after = $item['managerid'];
                }
                $report[self::outcome($before, $after)]++;
            }
            if ($transaction) {
                $transaction->allow_commit();
            }
        }
        if ($apply) {
            \local_ltqteamview\event\relations_imported::create([
                'context' => \context_system::instance(),
                'other' => [
                    'rows' => $report['rows'],
                    'created' => $report['created'],
                    'changed' => $report['changed'],
                    'removed' => $report['removed'],
                    'errors' => count($report['errors']),
                ],
            ])->trigger();
        }
        return $report;
    }

    /**
     * Reason why a row is faulty, empty if it is valid.
     *
     * @param array $row Row with line, person, manager and the reason of parse().
     * @param array $accounts Accounts by ID number.
     * @param array $seen ID numbers of persons of earlier rows, updated.
     * @return string
     */
    private static function check(array $row, array $accounts, array &$seen): string {
        if (($row['reason'] ?? '') !== '') {
            return $row['reason'];
        }
        if ($row['person'] === '') {
            return 'emptyperson';
        }
        if (isset($seen[$row['person']])) {
            return 'duplicaterow';
        }
        $seen[$row['person']] = true;
        $persons = $accounts[$row['person']] ?? [];
        if (!$persons) {
            return 'unknownperson';
        }
        if (count($persons) > 1) {
            return 'ambiguousperson';
        }
        if ($row['manager'] === '') {
            return '';
        }
        $managers = $accounts[$row['manager']] ?? [];
        if (!$managers) {
            return 'unknownmanager';
        }
        if (count($managers) > 1) {
            return 'ambiguousmanager';
        }
        $manager = $managers[0];
        if ((int) $manager->id === (int) $persons[0]->id) {
            return 'selfassignment';
        }
        if ((int) $manager->suspended === 1) {
            return 'managersuspended';
        }
        if (trim((string) $manager->value) === '') {
            return 'managernovalue';
        }
        if (relations::resolve((string) $manager->value, (int) $persons[0]->id, true) !== (int) $manager->id) {
            // The value of the matching column of the line manager does not name exactly this account.
            return 'ambiguousmanager';
        }
        return '';
    }

    /**
     * Line manager of a derived assignment of a person, 0 if none.
     *
     * @param int $userid Person.
     * @return int
     */
    private static function derived_manager(int $userid): int {
        global $DB;
        $id = $DB->get_field_sql(
            'SELECT MIN(ra.userid)
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND ra.component = :component',
            ['level' => CONTEXT_USER, 'userid' => $userid, 'component' => relations::COMPONENT]
        );
        return (int) $id;
    }

    /**
     * Kind of change of a row.
     *
     * @param int $before Line manager before, 0 for none.
     * @param int $after Line manager after, 0 for none.
     * @return string created, changed, removed or unchanged.
     */
    private static function outcome(int $before, int $after): string {
        if ($before === $after) {
            return 'unchanged';
        }
        if ($before === 0) {
            return 'created';
        }
        return $after === 0 ? 'removed' : 'changed';
    }

    /**
     * Protect a value of the CSV report against formulas in spreadsheets: values that start with =, +, -, @, tab or
     * carriage return get a leading apostrophe (as the compliance matrix).
     *
     * @param string $value Value.
     * @return string
     */
    public static function csv_safe(string $value): string {
        return $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false ? "'" . $value : $value;
    }

    /**
     * Send the error report as a CSV download.
     *
     * @param array $errors Errors of process().
     * @return void
     */
    public static function download_errors(array $errors): void {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        $writer = new \csv_export_writer('comma');
        $writer->set_filename('ltqteamview-import-errors');
        $writer->add_data([
            get_string('report:line', 'local_ltqteamview'),
            get_string('report:reason', 'local_ltqteamview'),
            get_string('report:person', 'local_ltqteamview'),
            get_string('report:manager', 'local_ltqteamview'),
        ]);
        foreach ($errors as $error) {
            $writer->add_data([
                (string) $error['line'],
                self::csv_safe(get_string('error:' . $error['reason'], 'local_ltqteamview')),
                self::csv_safe((string) $error['person']),
                self::csv_safe((string) $error['manager']),
            ]);
        }
        $writer->download_file();
    }
}
