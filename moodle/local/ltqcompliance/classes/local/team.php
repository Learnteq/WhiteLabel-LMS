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

namespace local_ltqcompliance\local;

/**
 * Assignment of persons to their line manager (US-E11-005, US-E11-006; shared with US-E10-003).
 *
 * The assignment lives in the core and is not copied (07, section 4.5): either a custom profile field of the employee
 * holds the user name, the ID number or the e-mail address of the line manager (setting managersource profile), or
 * the line manager has a role in the user context of the employee (setting managersource role). Without a source
 * nobody has a team.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class team {
    /** @var string[] Columns of the account that the profile field can refer to. */
    public const MATCH_COLUMNS = ['username', 'idnumber', 'email'];

    /**
     * Configured source: profile, role or an empty string.
     *
     * @return string
     */
    public static function source(): string {
        $source = (string) get_config('local_ltqcompliance', 'managersource');
        if ($source === 'profile') {
            return self::profile_source_safe() ? 'profile' : '';
        }
        if ($source === 'role' && (int) get_config('local_ltqcompliance', 'managerroleid') > 0) {
            return 'role';
        }
        return '';
    }

    /**
     * Whether the source profile can be used: a locked profile field and a column of the line manager that persons
     * cannot set to the value of another person.
     *
     * @return bool
     */
    public static function profile_source_safe(): bool {
        $field = trim((string) get_config('local_ltqcompliance', 'managerfield'));
        if ($field === '' || !fieldlock::profile_field_locked($field)) {
            return false;
        }
        return self::match_column_safe(self::match_column());
    }

    /**
     * Whether persons cannot set a column of their account to the value of another person.
     *
     * @param string $column username, idnumber or email.
     * @return bool
     */
    public static function match_column_safe(string $column): bool {
        global $CFG;
        switch ($column) {
            case 'username':
                return true;
            case 'idnumber':
                return fieldlock::user_field_locked('idnumber');
            case 'email':
                return empty($CFG->allowaccountssameemail);
        }
        return false;
    }

    /**
     * Column of the account that the profile field refers to.
     *
     * @return string
     */
    private static function match_column(): string {
        $column = (string) get_config('local_ltqcompliance', 'managermatch');
        return in_array($column, self::MATCH_COLUMNS, true) ? $column : 'username';
    }

    /**
     * Active accounts whose column of the line manager holds a value, compared without case.
     *
     * @param string $value Value of the profile field.
     * @return int[]
     */
    private static function accounts_with_value(string $value): array {
        global $DB;
        $ids = $DB->get_fieldset_select(
            'user',
            'id',
            'deleted = 0 AND suspended = 0 AND ' . $DB->sql_equal(self::match_column(), ':value', false),
            ['value' => $value]
        );
        return array_map('intval', $ids);
    }

    /**
     * Line managers of a person.
     *
     * @param int $userid Person.
     * @return int[]
     */
    public static function managers_of(int $userid): array {
        global $DB;
        switch (self::source()) {
            case 'profile':
                $value = $DB->get_field_sql(
                    'SELECT d.data
                       FROM {user_info_data} d
                       JOIN {user_info_field} f ON f.id = d.fieldid
                      WHERE d.userid = :userid AND f.shortname = :shortname',
                    ['userid' => $userid, 'shortname' => get_config('local_ltqcompliance', 'managerfield')]
                );
                $value = trim((string) $value);
                if ($value === '') {
                    return [];
                }
                $ids = self::accounts_with_value($value);
                // A value of several accounts names nobody for sure.
                if (count($ids) !== 1 || $ids[0] === $userid) {
                    return [];
                }
                return $ids;
            case 'role':
                $ids = $DB->get_fieldset_sql(
                    'SELECT DISTINCT ra.userid
                       FROM {role_assignments} ra
                       JOIN {context} ctx ON ctx.id = ra.contextid
                       JOIN {user} u ON u.id = ra.userid
                      WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND ra.roleid = :roleid
                        AND u.deleted = 0 AND u.suspended = 0 AND ra.userid <> :self',
                    ['level' => CONTEXT_USER, 'userid' => $userid, 'self' => $userid,
                        'roleid' => (int) get_config('local_ltqcompliance', 'managerroleid')]
                );
                return array_map('intval', $ids);
        }
        return [];
    }

    /**
     * Members of the team of a line manager: active accounts assigned to the person.
     *
     * @param int $managerid Line manager.
     * @return int[]
     */
    public static function members_of(int $managerid): array {
        global $DB;
        switch (self::source()) {
            case 'profile':
                $column = self::match_column();
                $value = trim((string) $DB->get_field('user', $column, ['id' => $managerid, 'deleted' => 0,
                    'suspended' => 0]));
                if ($value === '' || self::accounts_with_value($value) !== [$managerid]) {
                    return [];
                }
                $ids = $DB->get_fieldset_sql(
                    'SELECT DISTINCT d.userid
                       FROM {user_info_data} d
                       JOIN {user_info_field} f ON f.id = d.fieldid
                       JOIN {user} u ON u.id = d.userid
                      WHERE f.shortname = :shortname AND u.deleted = 0 AND u.suspended = 0 AND u.id <> :managerid
                        AND ' . $DB->sql_equal($DB->sql_compare_text('d.data', 255), ':value', false),
                    ['shortname' => get_config('local_ltqcompliance', 'managerfield'), 'value' => $value,
                        'managerid' => $managerid]
                );
                return array_map('intval', $ids);
            case 'role':
                $ids = $DB->get_fieldset_sql(
                    'SELECT DISTINCT ctx.instanceid
                       FROM {role_assignments} ra
                       JOIN {context} ctx ON ctx.id = ra.contextid
                       JOIN {user} u ON u.id = ctx.instanceid
                      WHERE ctx.contextlevel = :level AND ra.userid = :managerid AND ra.roleid = :roleid
                        AND u.deleted = 0 AND u.suspended = 0 AND u.id <> :self',
                    ['level' => CONTEXT_USER, 'managerid' => $managerid, 'self' => $managerid,
                        'roleid' => (int) get_config('local_ltqcompliance', 'managerroleid')]
                );
                return array_map('intval', $ids);
        }
        return [];
    }

    /**
     * Whether a person belongs to the team of a line manager.
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return bool
     */
    public static function is_member(int $managerid, int $userid): bool {
        return in_array($managerid, self::managers_of($userid), true);
    }

    /**
     * Minimum group size for aggregated values (US-E10-004: default 5, range 3 to 20).
     *
     * @return int
     */
    public static function min_group_size(): int {
        $value = (int) get_config('local_ltqcompliance', 'mingroupsize');
        return $value >= 3 && $value <= 20 ? $value : 5;
    }
}
