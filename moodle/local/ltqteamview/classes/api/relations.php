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

namespace local_ltqteamview\api;

/**
 * The one source of "who is whose line manager" (US-E16-014): a role assignment of the configured role (default
 * "Line manager", short name ltqlinemanager) in the user context of the employee.
 *
 * The locked custom profile field "Line manager" is only an input. derive() reads it, maps its value to exactly one
 * active account (by user name, ID number or e-mail address) and keeps exactly one derived assignment
 * (component local_ltqteamview) in the user context of the employee; a changed value replaces the old assignment in
 * the same run. Manual assignments of administrators (empty component) stay untouched. local_ltqcompliance reads the
 * same assignments with its source "role" and the same role.
 *
 * The methods check no feature key: the assignment is a basis of data; the team view, the transparency page and the
 * escalation of local_ltqcompliance check their own keys. Switching the key relations off removes the derived
 * assignments (remove_derived(), QA-TV0.1.0-002).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @since      local_ltqteamview 0.1.0
 */
final class relations {
    /** @var string Component of derived role assignments. */
    public const COMPONENT = 'local_ltqteamview';

    /** @var string Short name of the role created on installation. */
    public const ROLE_SHORTNAME = 'ltqlinemanager';

    /** @var string[] Columns of the account that the profile field can refer to. */
    public const MATCH_COLUMNS = ['username', 'idnumber', 'email'];

    /** @var string[] Authentication methods without an own login form, ignored for the lock of account fields. */
    private const NO_LOGIN = ['nologin', 'webservice'];

    /** @var string Setting with the values of deleted line managers (column:value to time of deletion). */
    private const RETIRED = 'retiredvalues';

    /** @var string Setting with the last person of a run of derive_all() stopped at the time limit. */
    private const CURSOR = 'synccursor';

    /**
     * Create or reuse the role "Line manager", allow it only in the user context, grant it viewmember and select it
     * in the setting managerroleid. Called by db/install.php; the capabilities of the plugin are registered first,
     * because the core registers them only after install.php.
     *
     * @return int Id of the role.
     */
    public static function install_role(): int {
        global $DB;
        update_capabilities(self::COMPONENT);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => self::ROLE_SHORTNAME]);
        if ($roleid === 0) {
            $roleid = (int) create_role(
                get_string('role:name', 'local_ltqteamview'),
                self::ROLE_SHORTNAME,
                get_string('role:description', 'local_ltqteamview'),
                ''
            );
            set_role_contextlevels($roleid, [CONTEXT_USER]);
            foreach (get_archetype_roles('manager') as $manager) {
                core_role_set_assign_allowed((int) $manager->id, $roleid);
            }
        }
        assign_capability('local/ltqteamview:viewmember', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        set_config('managerroleid', $roleid, self::COMPONENT);
        if (get_config(self::COMPONENT, 'revokemanual') === false) {
            set_config('revokemanual', 1, self::COMPONENT);
        }
        if (get_config(self::COMPONENT, 'managermatch') === false) {
            set_config('managermatch', 'username', self::COMPONENT);
        }
        return $roleid;
    }

    /**
     * Id of the configured role of line managers, 0 if none or if the role no longer exists.
     *
     * @return int
     */
    public static function role_id(): int {
        global $DB;
        $roleid = (int) get_config(self::COMPONENT, 'managerroleid');
        return $roleid > 0 && $DB->record_exists('role', ['id' => $roleid]) ? $roleid : 0;
    }

    /**
     * Short name of the configured profile field "Line manager", empty if none.
     *
     * @return string
     */
    public static function field(): string {
        return trim((string) get_config(self::COMPONENT, 'managerfield'));
    }

    /**
     * Column of the account that the profile field refers to.
     *
     * @return string
     */
    public static function match_column(): string {
        $column = (string) get_config(self::COMPONENT, 'managermatch');
        return in_array($column, self::MATCH_COLUMNS, true) ? $column : 'username';
    }

    /**
     * Whether the setting revokemanual is on (default): suspension also removes manual assignments of the role.
     *
     * @return bool
     */
    public static function revoke_manual(): bool {
        $value = get_config(self::COMPONENT, 'revokemanual');
        return $value === false ? true : (bool) $value;
    }

    /**
     * Whether a field of the account is locked for all enabled authentication methods with a login (setting
     * field_lock_FIELD with the value locked, unchanged in Moodle 5.1 to 5.3).
     *
     * @param string $field Column of the table user.
     * @return bool
     */
    public static function user_field_locked(string $field): bool {
        foreach (get_enabled_auth_plugins() as $auth) {
            if (in_array($auth, self::NO_LOGIN, true)) {
                continue;
            }
            if (get_config('auth_' . $auth, 'field_lock_' . $field) !== 'locked') {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a custom profile field exists and is locked (user_info_field.locked).
     *
     * @param string $shortname Short name.
     * @return bool
     */
    public static function profile_field_locked(string $shortname): bool {
        global $DB;
        return $shortname !== '' && $DB->record_exists('user_info_field', ['shortname' => $shortname, 'locked' => 1]);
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
        return match ($column) {
            'username' => empty($CFG->registerauth),
            'idnumber' => self::user_field_locked('idnumber'),
            'email' => empty($CFG->allowaccountssameemail),
            default => false,
        };
    }

    /**
     * Why the profile field cannot be used as input, empty if it can: norole, nofield, fieldunlocked, matchunsafe.
     *
     * @return string
     */
    public static function source_problem(): string {
        if (self::role_id() === 0) {
            return 'norole';
        }
        $field = self::field();
        if ($field === '') {
            return 'nofield';
        }
        if (!self::profile_field_locked($field)) {
            return 'fieldunlocked';
        }
        if (!self::match_column_safe(self::match_column())) {
            return 'matchunsafe';
        }
        return '';
    }

    /**
     * Whether the profile field is a safe input (QA-K0.1.0-001): a role, a locked field and a safe column.
     *
     * @return bool
     */
    public static function source_safe(): bool {
        return self::source_problem() === '';
    }

    /**
     * Active line managers of a person: holders of the configured role in the user context of the person, accounts
     * neither deleted nor suspended, never the person.
     *
     * @param int $userid Person.
     * @return int[]
     */
    public static function managers_of(int $userid): array {
        global $DB;
        $roleid = self::role_id();
        if ($roleid === 0) {
            return [];
        }
        $ids = $DB->get_fieldset_sql(
            'SELECT DISTINCT ra.userid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
               JOIN {user} u ON u.id = ra.userid
              WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND ra.roleid = :roleid
                AND u.deleted = 0 AND u.suspended = 0 AND ra.userid <> :self',
            ['level' => CONTEXT_USER, 'userid' => $userid, 'self' => $userid, 'roleid' => $roleid]
        );
        return array_map('intval', $ids);
    }

    /**
     * Members of the team of a line manager: persons in whose user context the manager holds the configured role,
     * accounts neither deleted nor suspended, never the manager.
     *
     * @param int $managerid Line manager.
     * @return int[]
     */
    public static function members_of(int $managerid): array {
        global $DB;
        $roleid = self::role_id();
        if ($roleid === 0) {
            return [];
        }
        $ids = $DB->get_fieldset_sql(
            'SELECT DISTINCT ctx.instanceid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
               JOIN {user} u ON u.id = ctx.instanceid
              WHERE ctx.contextlevel = :level AND ra.userid = :managerid AND ra.roleid = :roleid
                AND u.deleted = 0 AND u.suspended = 0 AND u.id <> :self',
            ['level' => CONTEXT_USER, 'managerid' => $managerid, 'self' => $managerid, 'roleid' => $roleid]
        );
        return array_map('intval', $ids);
    }

    /**
     * Whether a person belongs to the team of a line manager.
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return bool
     */
    public static function is_member(int $managerid, int $userid): bool {
        return $managerid !== $userid && in_array($managerid, self::managers_of($userid), true);
    }

    /**
     * Whether a line manager holds local/ltqteamview:viewmember in the user context of a person. Only the role of line
     * managers grants it; a prohibition in the user context of a person hides that person from the team view.
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return bool
     * @since local_ltqteamview 0.1.1
     */
    public static function can_view_member(int $managerid, int $userid): bool {
        $context = \context_user::instance($userid, IGNORE_MISSING);
        return $context && has_capability('local/ltqteamview:viewmember', $context, $managerid);
    }

    /**
     * Members of the team of a line manager as the team view shows them: members_of() limited to persons in whose
     * user context the manager holds viewmember (QA-K0.1.1-001). local_ltqcompliance delegates to this method, so
     * that both plugins agree on who is visible.
     *
     * @param int $managerid Line manager.
     * @return int[]
     * @since local_ltqteamview 0.1.1
     */
    public static function visible_members_of(int $managerid): array {
        return array_values(array_filter(
            self::members_of($managerid),
            fn(int $id) => self::can_view_member($managerid, $id)
        ));
    }

    /**
     * Line managers of a person who may see the person in the team view: managers_of() limited to holders of
     * viewmember in the user context of the person (QA-K0.1.1-001).
     *
     * @param int $userid Person.
     * @return int[]
     * @since local_ltqteamview 0.1.1
     */
    public static function visible_managers_of(int $userid): array {
        return array_values(array_filter(
            self::managers_of($userid),
            fn(int $id) => self::can_view_member($id, $userid)
        ));
    }

    /**
     * Value of the profile field of a person, trimmed.
     *
     * @param int $userid Person.
     * @return string
     */
    public static function profile_value(int $userid): string {
        global $DB;
        $field = self::field();
        if ($field === '') {
            return '';
        }
        $value = $DB->get_field_sql(
            'SELECT d.data
               FROM {user_info_data} d
               JOIN {user_info_field} f ON f.id = d.fieldid
              WHERE d.userid = :userid AND f.shortname = :shortname',
            ['userid' => $userid, 'shortname' => $field]
        );
        return trim((string) $value);
    }

    /**
     * The one active account whose column of the line manager holds the value (without case), 0 if none, several or
     * the person itself.
     *
     * @param string $value Value of the profile field.
     * @param int $userid Person, never its own line manager.
     * @param bool $ignoreretired Also bind an account created after the deletion of the former holder of the value.
     * @return int
     */
    public static function resolve(string $value, int $userid, bool $ignoreretired = false): int {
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
        if (count($records) !== 1 || (int) $records[0]->id === $userid) {
            return 0;
        }
        if (!$ignoreretired && self::is_retired($value, (int) $records[0]->timecreated)) {
            return 0;
        }
        return (int) $records[0]->id;
    }

    /**
     * Values of deleted line managers in the matching column (QA-TV0.1.0-001). delete_user() frees user name, e-mail
     * address and ID number of the account (public/lib/moodlelib.php), the profile fields of the employees keep the
     * value. An account created after the deletion with the same value is not bound automatically; the import, an
     * explicit act of the administration, releases the value.
     *
     * @return array Key column:value (lower case) to time of deletion.
     */
    public static function retired_values(): array {
        $value = json_decode((string) get_config(self::COMPONENT, self::RETIRED), true);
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
     * Whether a value belonged to a deleted line manager and the account now holding it was created at or after the
     * deletion.
     *
     * @param string $value Value of the profile field.
     * @param int $timecreated Time of creation of the account holding the value now.
     * @return bool
     */
    private static function is_retired(string $value, int $timecreated): bool {
        $retired = self::retired_values();
        $key = self::retired_key($value);
        return isset($retired[$key]) && $timecreated >= (int) $retired[$key];
    }

    /**
     * Remember the value of a deleted account in the matching column if a profile field names it (observer of
     * user_deleted). Runs independent of the feature keys, because it only prevents access (decision D4).
     *
     * @param array $values Values of the deleted account: username, email, idnumber (other of user_deleted).
     * @param int $time Time of deletion.
     * @return bool Whether the value was remembered.
     */
    public static function retire_account(array $values, int $time): bool {
        global $DB;
        $field = self::field();
        $value = trim((string) ($values[self::match_column()] ?? ''));
        if ($field === '' || $value === '') {
            return false;
        }
        $fieldid = (int) $DB->get_field('user_info_field', 'id', ['shortname' => $field]);
        if ($fieldid === 0) {
            return false;
        }
        $referenced = $DB->record_exists_select(
            'user_info_data',
            'fieldid = :fieldid AND ' . $DB->sql_like('data', ':value', false, false),
            ['fieldid' => $fieldid, 'value' => $DB->sql_like_escape($value)]
        );
        if (!$referenced) {
            return false;
        }
        $retired = self::retired_values();
        $retired[self::retired_key($value)] = $time;
        set_config(self::RETIRED, json_encode($retired), self::COMPONENT);
        return true;
    }

    /**
     * Release a remembered value, so that the account holding it can be bound (import of the administration).
     *
     * @param string $value Value of the matching column.
     * @return void
     */
    public static function release_value(string $value): void {
        $retired = self::retired_values();
        $key = self::retired_key($value);
        if (isset($retired[$key])) {
            unset($retired[$key]);
            set_config(self::RETIRED, json_encode($retired), self::COMPONENT);
        }
    }

    /**
     * Forget remembered values that no profile field names any longer.
     *
     * @param array $used Keys column:value of the current values of the profile field.
     * @return void
     */
    private static function prune_retired(array $used): void {
        $retired = self::retired_values();
        $kept = array_intersect_key($retired, $used);
        if (count($kept) !== count($retired)) {
            set_config(self::RETIRED, json_encode($kept), self::COMPONENT);
        }
    }

    /**
     * Derived assignments in the user context of a person.
     *
     * @param int $userid Person.
     * @return \stdClass[] Records with id, roleid, userid, contextid.
     */
    private static function derived_assignments(int $userid): array {
        global $DB;
        return array_values($DB->get_records_sql(
            'SELECT ra.id, ra.roleid, ra.userid, ra.contextid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND ra.component = :component
           ORDER BY ra.id',
            ['level' => CONTEXT_USER, 'userid' => $userid, 'component' => self::COMPONENT]
        ));
    }

    /**
     * Derive the line manager of one person from the profile field. With an unsafe source the derived assignments of
     * the person are removed (fail closed). Writes nothing if nothing differs.
     *
     * @param int $userid Person.
     * @return array Keys added and removed with the ids of the line managers.
     */
    public static function derive(int $userid): array {
        global $DB;
        if (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
            return ['added' => [], 'removed' => []];
        }
        $roleid = self::role_id();
        $target = self::source_safe() ? self::resolve(self::profile_value($userid), $userid) : 0;
        return self::apply($userid, $roleid, $target, self::derived_assignments($userid));
    }

    /**
     * Bring the derived assignments of a person to the target: keep the one matching assignment, remove all others,
     * add the target if missing.
     *
     * @param int $userid Person.
     * @param int $roleid Role.
     * @param int $target Line manager, 0 for none.
     * @param \stdClass[] $current Derived assignments of the person.
     * @return array Keys added and removed.
     */
    private static function apply(int $userid, int $roleid, int $target, array $current): array {
        $result = ['added' => [], 'removed' => []];
        $keep = false;
        foreach ($current as $ra) {
            if (!$keep && $target > 0 && (int) $ra->roleid === $roleid && (int) $ra->userid === $target) {
                $keep = true;
                continue;
            }
            role_unassign((int) $ra->roleid, (int) $ra->userid, (int) $ra->contextid, self::COMPONENT);
            $result['removed'][] = (int) $ra->userid;
        }
        if ($target > 0 && $roleid > 0 && !$keep) {
            role_assign($roleid, $target, \context_user::instance($userid)->id, self::COMPONENT);
            $result['added'][] = $target;
        }
        return $result;
    }

    /**
     * Whether the derived assignments of a person already match the target.
     *
     * @param int $roleid Role.
     * @param int $target Line manager, 0 for none.
     * @param \stdClass[] $current Derived assignments.
     * @return bool
     */
    private static function matches(int $roleid, int $target, array $current): bool {
        if ($target === 0) {
            return $current === [];
        }
        return count($current) === 1 && (int) $current[0]->roleid === $roleid && (int) $current[0]->userid === $target;
    }

    /**
     * Targets of all persons with a value in the profile field, with three queries: values, accounts, nothing per
     * person. Persons whose value names no single active account get the target 0 and are listed as unresolved.
     *
     * @return array Keys targets (person to line manager or 0), unresolved (persons) and used (keys column:value of
     *     the values in the profile field).
     */
    public static function targets(): array {
        global $DB;
        $targets = [];
        $unresolved = [];
        $used = [];
        if (!self::source_safe()) {
            return ['targets' => [], 'unresolved' => [], 'used' => []];
        }
        $column = self::match_column();
        $retired = self::retired_values();
        $accounts = [];
        $created = [];
        $rs = $DB->get_recordset_select(
            'user',
            "deleted = 0 AND suspended = 0 AND {$column} <> ''",
            [],
            '',
            "id, timecreated, {$column} AS value"
        );
        foreach ($rs as $record) {
            $accounts[\core_text::strtolower(trim((string) $record->value))][] = (int) $record->id;
            $created[(int) $record->id] = (int) $record->timecreated;
        }
        $rs->close();
        $rs = $DB->get_recordset_sql(
            'SELECT d.userid, d.data
               FROM {user_info_data} d
               JOIN {user_info_field} f ON f.id = d.fieldid
               JOIN {user} u ON u.id = d.userid
              WHERE f.shortname = :shortname AND u.deleted = 0',
            ['shortname' => self::field()]
        );
        foreach ($rs as $record) {
            $value = \core_text::strtolower(trim((string) $record->data));
            if ($value === '') {
                continue;
            }
            $userid = (int) $record->userid;
            $ids = $accounts[$value] ?? [];
            $target = count($ids) === 1 && $ids[0] !== $userid ? $ids[0] : 0;
            $key = $column . ':' . $value;
            $used[$key] = true;
            if ($target > 0 && isset($retired[$key]) && $created[$target] >= (int) $retired[$key]) {
                $target = 0;
            }
            $targets[$userid] = $target;
            if ($target === 0) {
                $unresolved[] = $userid;
            }
        }
        $rs->close();
        return ['targets' => $targets, 'unresolved' => $unresolved, 'used' => $used];
    }

    /**
     * Derive the line managers of all persons (scheduled task sync_relations, CLI). In the steady state the run needs
     * three queries plus one for the suspended line managers; only differences are written. A run stopped at the time
     * limit remembers the last person; the next run starts after it and goes round to the start (QA-TV0.1.0-014).
     *
     * @param int $timelimit Seconds after which the run stops, 0 for none.
     * @param callable|null $progress Called after every 500 persons with the number of checked persons and the total.
     * @return array Keys persons (checked), total, added, removed, revoked, complete.
     */
    public static function derive_all(int $timelimit = 0, ?callable $progress = null): array {
        global $DB;
        $clock = \core\di::get(\core\clock::class);
        $start = $clock->time();
        $stats = ['persons' => 0, 'total' => 0, 'added' => 0, 'removed' => 0, 'revoked' => self::revoke_suspended(),
            'complete' => true];
        $roleid = self::role_id();
        $current = [];
        $rs = $DB->get_recordset_sql(
            'SELECT ra.id, ra.roleid, ra.userid, ra.contextid, ctx.instanceid AS memberid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ra.component = :component
           ORDER BY ra.id',
            ['level' => CONTEXT_USER, 'component' => self::COMPONENT]
        );
        foreach ($rs as $record) {
            $current[(int) $record->memberid][] = $record;
        }
        $rs->close();
        $result = self::targets();
        $targets = $result['targets'];
        if (self::source_safe()) {
            self::prune_retired($result['used']);
        }
        $persons = array_unique(array_merge(array_keys($targets), array_keys($current)));
        sort($persons);
        $cursor = (int) get_config(self::COMPONENT, self::CURSOR);
        if ($cursor > 0) {
            // Continue after the last person of the stopped run, then the persons before it.
            $after = array_values(array_filter($persons, fn($id) => $id > $cursor));
            $persons = array_merge($after, array_values(array_filter($persons, fn($id) => $id <= $cursor)));
        }
        $stats['total'] = count($persons);
        $last = 0;
        foreach ($persons as $userid) {
            if ($timelimit > 0 && $clock->time() - $start >= $timelimit) {
                $stats['complete'] = false;
                break;
            }
            $stats['persons']++;
            $last = (int) $userid;
            $target = $targets[$userid] ?? 0;
            $assignments = $current[$userid] ?? [];
            if (!self::matches($roleid, $target, $assignments)) {
                $changes = self::apply((int) $userid, $roleid, $target, $assignments);
                $stats['added'] += count($changes['added']);
                $stats['removed'] += count($changes['removed']);
            }
            if ($progress !== null && $stats['persons'] % 500 === 0) {
                $progress($stats['persons'], $stats['total']);
            }
        }
        if ($stats['complete']) {
            if ($cursor > 0) {
                unset_config(self::CURSOR, self::COMPONENT);
            }
        } else {
            set_config(self::CURSOR, $last, self::COMPONENT);
        }
        return $stats;
    }

    /**
     * Remove all derived assignments (QA-TV0.1.0-002): the key relations was switched off, so they are no longer kept
     * up to date and must not give access. Manual assignments stay. Runs independent of the feature keys, because it
     * only takes access away (decision D4).
     *
     * @return int Number of removed assignments.
     */
    public static function remove_derived(): int {
        global $DB;
        $records = $DB->get_records_sql(
            'SELECT ra.id, ra.roleid, ra.userid, ra.contextid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ra.component = :component',
            ['level' => CONTEXT_USER, 'component' => self::COMPONENT]
        );
        foreach ($records as $ra) {
            role_unassign((int) $ra->roleid, (int) $ra->userid, (int) $ra->contextid, self::COMPONENT);
        }
        if (get_config(self::COMPONENT, self::CURSOR) !== false) {
            unset_config(self::CURSOR, self::COMPONENT);
        }
        return count($records);
    }

    /**
     * Remove the assignments of the configured role in user contexts that a suspended line manager holds (US-E16-014
     * AK3): derived assignments always, manual assignments with the setting revokemanual. Runs independent of the
     * feature keys, because it only takes access away (decision D4).
     *
     * @param int $managerid Line manager.
     * @param bool|null $includemanual Also manual assignments, null for the setting revokemanual.
     * @return int Number of removed assignments.
     */
    public static function revoke_manager(int $managerid, ?bool $includemanual = null): int {
        return self::revoke(['managerid' => $managerid], $includemanual ?? self::revoke_manual());
    }

    /**
     * Remove the assignments of all suspended line managers (backstop of the scheduled task for suspensions without
     * event, for example by a direct write of a synchronisation).
     *
     * @return int Number of removed assignments.
     */
    public static function revoke_suspended(): int {
        return self::revoke(['suspended' => true], self::revoke_manual());
    }

    /**
     * Remove assignments of the configured role in user contexts.
     *
     * @param array $filter managerid (one holder, whatever the state) or suspended (all suspended holders).
     * @param bool $includemanual Also assignments without component.
     * @return int Number of removed assignments.
     */
    private static function revoke(array $filter, bool $includemanual): int {
        global $DB;
        $roleid = self::role_id();
        if ($roleid === 0) {
            return 0;
        }
        $components = $includemanual ? [self::COMPONENT, ''] : [self::COMPONENT];
        [$insql, $params] = $DB->get_in_or_equal($components, SQL_PARAMS_NAMED, 'comp');
        $params += ['level' => CONTEXT_USER, 'roleid' => $roleid];
        $where = '';
        if (isset($filter['managerid'])) {
            $where = 'AND ra.userid = :managerid';
            $params['managerid'] = (int) $filter['managerid'];
        } else if (!empty($filter['suspended'])) {
            $where = 'AND EXISTS (SELECT 1 FROM {user} u WHERE u.id = ra.userid AND u.suspended = 1)';
        }
        $records = $DB->get_records_sql(
            "SELECT ra.id, ra.roleid, ra.userid, ra.contextid, ra.component
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ra.roleid = :roleid AND ra.itemid = 0 AND ra.component {$insql} {$where}",
            $params
        );
        foreach ($records as $ra) {
            role_unassign((int) $ra->roleid, (int) $ra->userid, (int) $ra->contextid, (string) $ra->component);
        }
        return count($records);
    }

    /**
     * Number of assignments of the configured role in user contexts, derived or manual.
     *
     * @param bool $derived True for derived (component local_ltqteamview), false for manual (empty component).
     * @return int
     */
    public static function count_assignments(bool $derived): int {
        global $DB;
        $roleid = self::role_id();
        if ($roleid === 0) {
            return 0;
        }
        return $DB->count_records_sql(
            'SELECT COUNT(1)
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ra.roleid = :roleid AND ra.component = :component',
            ['level' => CONTEXT_USER, 'roleid' => $roleid, 'component' => $derived ? self::COMPONENT : '']
        );
    }
}
