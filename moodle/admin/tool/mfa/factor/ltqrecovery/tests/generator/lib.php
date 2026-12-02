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

/**
 * Data generator of factor_ltqrecovery.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class factor_ltqrecovery_generator extends component_generator_base {
    /**
     * Store known recovery codes for a person as hashes, as the factor does, without the renewed confirmation.
     *
     * @param array $record Keys: userid or username, code (one code) or codes (list), optional revoked.
     * @return array Created rows of tool_mfa.
     */
    public function create_codes(array $record): array {
        global $DB;
        if (empty($record['userid'])) {
            $record['userid'] = $DB->get_field('user', 'id', ['username' => $record['username']], MUST_EXIST);
        }
        $codes = $record['codes'] ?? [$record['code']];
        $offset = \factor_ltqrecovery\local\code_manager::count_total((int) $record['userid']);
        $rows = [];
        foreach (array_values($codes) as $index => $code) {
            $row = (object) [
                'userid' => (int) $record['userid'],
                'factor' => \factor_ltqrecovery\local\code_manager::FACTOR,
                'secret' => \factor_ltqrecovery\local\code_manager::hash($code),
                'label' => get_string('codelabel', 'factor_ltqrecovery', $offset + $index + 1),
                'timecreated' => time(),
                'createdfromip' => '127.0.0.1',
                'timemodified' => time(),
                'lastverified' => 0,
                'revoked' => (int) ($record['revoked'] ?? 0),
                'lockcounter' => 0,
            ];
            $row->id = $DB->insert_record('tool_mfa', $row);
            $rows[] = $row;
        }
        return $rows;
    }
}
