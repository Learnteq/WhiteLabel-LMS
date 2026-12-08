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
 * From 0.1.1 on the plugin delegates to the public interface \local_ltqteamview\api\relations when local_ltqteamview
 * is installed, its key relations is on and its source is safe (OP-7.Z02, compat::teamview_relations()): one source
 * of truth for both plugins, including the visibility of a person (viewmember, QA-K0.1.1-001). The own settings apply
 * only otherwise. The profile branch keeps the values of deleted line managers (setting
 * retiredvalues) and does not bind them to an account created later, and treats the user name as safe only without
 * self registration, as local_ltqteamview does since QA-TV0.1.0-001.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class team {
    /** @var string[] Columns of the account that the profile field can refer to. */
    public const MATCH_COLUMNS = ['username', 'idnumber', 'email'];

    /** @var string Setting with the values of deleted line managers (column:value to time of deletion). */
    public const RETIRED = 'retiredvalues';

    /**
     * Effective source: teamview (delegated to local_ltqteamview), profile, role or an empty string.
     *
     * @return string
     */
    public static function source(): string {
        if (compat::teamview_relations() !== null) {
            return 'teamview';
        }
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
     * Notice for the settings page: the effective source of line managers and, if the team compliance is switched on
     * with an approval without the field completionstate, a warning (QA-K0.1.1-003, QA-K0.1.1-009). The delegation to
     * local_ltqteamview changes the recipients of escalations and the teams without a change of the own settings; the
     * approvals of the team compliance and the escalation must cover that source.
     *
     * @return string HTML.
     */
    public static function settings_notice(): string {
        $source = self::source();
        $html = \html_writer::tag('p', get_string(
            'effectivesource:' . ($source === '' ? 'none' : $source),
            'local_ltqcompliance'
        ));
        if (compat::team_enabled() && !in_array(compat::FIELD_STATE, compat::team_fields(), true)) {
            $html .= \html_writer::div(get_string('scopewarning', 'local_ltqcompliance'), 'alert alert-warning');
        }
        return $html;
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
     * Whether persons cannot set a column of their account to the value of another person: the user name only without
     * self registration (registerauth; a value that names no account could be claimed by a new account), the ID number
     * only if every authentication method locks it, the e-mail address only without allowaccountssameemail.
     *
     * @param string $column username, idnumber or email.
     * @return bool
     */
    public static function match_column_safe(string $column): bool {
        global $CFG;
        switch ($column) {
            case 'username':
                return empty($CFG->registerauth);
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
    public static function match_column(): string {
        $column = (string) get_config('local_ltqcompliance', 'managermatch');
        return in_array($column, self::MATCH_COLUMNS, true) ? $column : 'username';
    }

    /**
     * The one active account whose column of the line manager holds the value (compared without case), 0 if none or
     * several. An account created at or after the deletion of the former holder of the value is not bound
     * (retired_values()).
     *
     * @param string $value Value of the profile field.
     * @return int
     */
    public static function resolve(string $value): int {
        global $DB;
        $value = trim($value);
        if ($value === '') {
            return 0;
        }
        $records = array_values($DB->get_records_select(
            'user',
            'deleted = 0 AND suspended = 0 AND ' . $DB->sql_equal(self::match_column(), ':value', false),
            ['value' => $value],
            '',
            'id, timecreated'
        ));
        // A value of several accounts names nobody for sure.
        if (count($records) !== 1) {
            return 0;
        }
        $retired = self::retired_values();
        $key = self::retired_key($value);
        if (isset($retired[$key]) && (int) $records[0]->timecreated >= (int) $retired[$key]) {
            return 0;
        }
        return (int) $records[0]->id;
    }

    /**
     * Values of deleted line managers in the matching column. delete_user() frees user name, e-mail address and ID
     * number of the account (public/lib/moodlelib.php), the profile fields of the employees keep the value; an account
     * created later with the same value must not inherit the team.
     *
     * @return array Key column:value (lower case) to time of deletion.
     */
    public static function retired_values(): array {
        $value = json_decode((string) get_config('local_ltqcompliance', self::RETIRED), true);
        return is_array($value) ? $value : [];
    }

    /**
     * Key of a value of the matching column in retired_values().
     *
     * @param string $value Value.
     * @return string
     */
    private static function retired_key(string $value): string {
        return self::match_column() . ':' . \core_text::strtolower(trim($value));
    }

    /**
     * Persons whose profile field of the line manager names a value, compared as resolve() and managers_of() do:
     * trimmed and without case (QA-K0.1.1-007). A LIKE search narrows the rows, the comparison is done in PHP, so that
     * a value with spaces from an import is found on every database.
     *
     * @param int $fieldid Id of the profile field.
     * @param string $value Value.
     * @return int[] Ids of the persons (deleted and suspended accounts included).
     */
    private static function persons_naming(int $fieldid, string $value): array {
        global $DB;
        $value = \core_text::strtolower(trim($value));
        if ($fieldid === 0 || $value === '') {
            return [];
        }
        $records = $DB->get_recordset_select(
            'user_info_data',
            'fieldid = :fieldid AND ' . $DB->sql_like('data', ':value', false, false),
            ['fieldid' => $fieldid, 'value' => '%' . $DB->sql_like_escape($value) . '%'],
            '',
            'id, userid, data'
        );
        $ids = [];
        foreach ($records as $record) {
            if (\core_text::strtolower(trim((string) $record->data)) === $value) {
                $ids[] = (int) $record->userid;
            }
        }
        $records->close();
        return $ids;
    }

    /**
     * Id of the configured profile field of the line manager, 0 if none.
     *
     * @return int
     */
    private static function field_id(): int {
        global $DB;
        $field = trim((string) get_config('local_ltqcompliance', 'managerfield'));
        return $field === '' ? 0 : (int) $DB->get_field('user_info_field', 'id', ['shortname' => $field]);
    }

    /**
     * Remember the value of an account that is being deleted in the matching column, if the profile field of the line
     * manager names it (hook before_user_deleted). Runs independent of the feature key and of the source, because it
     * only prevents access.
     *
     * @param int $userid Account that is being deleted.
     * @param int $time Time of deletion.
     * @return bool Whether the value was remembered.
     */
    public static function retire_account(int $userid, int $time): bool {
        global $DB;
        $fieldid = self::field_id();
        if ($fieldid === 0) {
            return false;
        }
        $value = trim((string) $DB->get_field('user', self::match_column(), ['id' => $userid]));
        if ($value === '') {
            return false;
        }
        if (!self::persons_naming($fieldid, $value)) {
            return false;
        }
        $retired = self::retired_values();
        $retired[self::retired_key($value)] = $time;
        set_config(self::RETIRED, json_encode($retired), 'local_ltqcompliance');
        return true;
    }

    /**
     * Forget remembered values that the profile field no longer names (scheduled task sync_assignments). Changing or
     * emptying the profile fields that name the value is the way to release it.
     *
     * @return int Number of forgotten values.
     */
    public static function prune_retired(): int {
        $retired = self::retired_values();
        if (!$retired) {
            return 0;
        }
        $fieldid = self::field_id();
        $kept = [];
        foreach ($retired as $key => $time) {
            [$column, $value] = explode(':', (string) $key, 2) + [1 => ''];
            if ($fieldid === 0 || $value === '') {
                continue;
            }
            if (in_array($column, self::MATCH_COLUMNS, true) && self::persons_naming($fieldid, $value)) {
                $kept[$key] = $time;
            }
        }
        if (count($kept) === count($retired)) {
            return 0;
        }
        if ($kept) {
            set_config(self::RETIRED, json_encode($kept), 'local_ltqcompliance');
        } else {
            unset_config(self::RETIRED, 'local_ltqcompliance');
        }
        return count($retired) - count($kept);
    }

    /**
     * Line managers of a person.
     *
     * @param int $userid Person.
     * @return int[]
     */
    public static function managers_of(int $userid): array {
        global $DB;
        $relations = compat::teamview_relations();
        if ($relations !== null) {
            return array_values(array_map('intval', $relations::visible_managers_of($userid)));
        }
        switch (self::source()) {
            case 'profile':
                $value = $DB->get_field_sql(
                    'SELECT d.data
                       FROM {user_info_data} d
                       JOIN {user_info_field} f ON f.id = d.fieldid
                      WHERE d.userid = :userid AND f.shortname = :shortname',
                    ['userid' => $userid, 'shortname' => get_config('local_ltqcompliance', 'managerfield')]
                );
                $managerid = self::resolve((string) $value);
                return $managerid > 0 && $managerid !== $userid ? [$managerid] : [];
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
        $relations = compat::teamview_relations();
        if ($relations !== null) {
            return array_values(array_map('intval', $relations::visible_members_of($managerid)));
        }
        switch (self::source()) {
            case 'profile':
                $column = self::match_column();
                $value = trim((string) $DB->get_field('user', $column, ['id' => $managerid, 'deleted' => 0,
                    'suspended' => 0]));
                if ($value === '' || self::resolve($value) !== $managerid) {
                    return [];
                }
                // The same comparison as managers_of(): trimmed and without case (QA-K0.1.1-007).
                $ids = self::persons_naming(self::field_id(), $value);
                if (!$ids) {
                    return [];
                }
                [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
                $ids = $DB->get_fieldset_select(
                    'user',
                    'id',
                    "id {$in} AND deleted = 0 AND suspended = 0 AND id <> :managerid",
                    $params + ['managerid' => $managerid]
                );
                sort($ids);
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
