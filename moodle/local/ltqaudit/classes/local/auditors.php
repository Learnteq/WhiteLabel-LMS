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

namespace local_ltqaudit\local;

/**
 * Auditors of the security log (US-E25-001): a read-only role that is granted to a person until a date. The role
 * "Auditor" (short name ltqauditor) holds only local/ltqaudit:viewsecuritylog in the system context. Every grant is a
 * row in local_ltqaudit_grant and a role assignment of the core with this component and the id of the grant, so
 * that nobody removes or keeps it by hand. An expired grant ends at the next access of the person and by the
 * scheduled task, whichever comes first (AK2).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class auditors {
    /** @var string Table of the grants. */
    public const TABLE = 'local_ltqaudit_grant';

    /** @var string Short name of the role. */
    public const ROLE = 'ltqauditor';

    /** @var string Component of the role assignments. */
    public const COMPONENT = 'local_ltqaudit';

    /** @var string Capability to grant and revoke access. */
    public const CAPABILITY = 'local/ltqaudit:manageauditors';

    /** @var string Capability the role holds. */
    public const VIEW = 'local/ltqaudit:viewsecuritylog';

    /** @var int Longest duration of a grant in days. */
    public const MAX_DAYS = 365;

    /** @var int Duration the form proposes in days. */
    public const DEFAULT_DAYS = 14;

    /** @var string The date of the grant was reached. */
    public const REASON_EXPIRED = 'expired';

    /** @var string A person with the capability ended the grant. */
    public const REASON_REVOKED = 'revoked';

    /** @var string A new grant for the same person replaced it. */
    public const REASON_REPLACED = 'replaced';

    /** @var string The role assignment no longer exists, for example after the deletion of the account. */
    public const REASON_REMOVED = 'removed';

    /**
     * Create the role if it does not exist, allow it only in the system context and give it only the capability to
     * read the security log.
     *
     * @return int Id of the role.
     */
    public static function install_role(): int {
        global $DB;
        update_capabilities(self::COMPONENT);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => self::ROLE]);
        if ($roleid === 0) {
            $roleid = (int) create_role(
                get_string('role:name', 'local_ltqaudit'),
                self::ROLE,
                get_string('role:description', 'local_ltqaudit'),
                ''
            );
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
        }
        assign_capability(self::VIEW, CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        return $roleid;
    }

    /**
     * Write the current description to the existing role: create_role() stores it only once, so a changed text needs
     * an upgrade step.
     *
     * @return void
     */
    public static function update_role_description(): void {
        global $DB;
        $DB->set_field('role', 'description', get_string('role:description', 'local_ltqaudit'), ['shortname' => self::ROLE]);
    }

    /**
     * Id of the role, 0 if it does not exist.
     *
     * @return int
     */
    public static function role_id(): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => self::ROLE]);
    }

    /**
     * Id of the active local account with a user name, 0 if none.
     *
     * @param string $username User name.
     * @return int
     */
    public static function find_user(string $username): int {
        global $CFG, $DB;
        $username = \core_text::strtolower(trim($username));
        if ($username === '') {
            return 0;
        }
        return (int) $DB->get_field('user', 'id', [
            'username' => $username,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
            'suspended' => 0,
        ]);
    }

    /**
     * Check a grant before it is stored.
     *
     * @param int $userid Person.
     * @param int $timeexpires End of the access.
     * @return array|null Language key in local_ltqaudit and its parameter, null if the grant is fine.
     */
    public static function problem(int $userid, int $timeexpires): ?array {
        global $DB;
        $user = $userid > 0 ? $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0], 'id') : false;
        if (!$user || isguestuser($userid)) {
            return ['auditor:error:usernotfound', null];
        }
        $now = compat::now();
        if ($timeexpires <= $now) {
            return ['auditor:error:expirypast', null];
        }
        if ($timeexpires > $now + self::MAX_DAYS * DAYSECS) {
            return ['auditor:error:expirytoolate', self::MAX_DAYS];
        }
        return null;
    }

    /**
     * Grant a person read access to the security log until a date. An active grant of the same person is replaced.
     *
     * @param int $userid Person.
     * @param int $timeexpires End of the access.
     * @return \stdClass The stored grant.
     * @throws \moodle_exception For an unknown account or a date in the past or too far away.
     */
    public static function grant(int $userid, int $timeexpires): \stdClass {
        global $DB, $USER;
        if ($problem = self::problem($userid, $timeexpires)) {
            throw new \moodle_exception($problem[0], 'local_ltqaudit', '', $problem[1]);
        }
        $roleid = self::role_id() ?: self::install_role();
        $actorid = (int) ($USER->id ?? 0);
        $transaction = $DB->start_delegated_transaction();
        $replaced = $DB->get_records(self::TABLE, ['userid' => $userid, 'timeended' => 0], 'id ASC');
        foreach ($replaced as $old) {
            self::end($old, self::REASON_REPLACED, $actorid, false);
        }
        $grant = (object) [
            'userid' => $userid,
            'timeexpires' => $timeexpires,
            'grantedby' => $actorid,
            'timecreated' => compat::now(),
            'timeended' => 0,
            'endreason' => null,
            'endedby' => 0,
        ];
        $grant->id = (int) $DB->insert_record(self::TABLE, $grant);
        role_assign($roleid, $userid, \context_system::instance()->id, self::COMPONENT, $grant->id);
        $transaction->allow_commit();
        // Log entries are forwarded at once, so they are written only after the commit.
        foreach ($replaced as $old) {
            self::record(catalogue::AUDITOR_ENDED, 'u', $old, $actorid, ['reason' => self::REASON_REPLACED]);
        }
        self::record(catalogue::AUDITOR_GRANTED, 'c', $grant, $actorid, ['expires' => $timeexpires]);
        return $grant;
    }

    /**
     * End a grant: remove the role assignment and keep the row as evidence.
     *
     * @param \stdClass $grant Active grant.
     * @param string $reason One of the REASON constants.
     * @param int $endedby Person who ended it, 0 for the system.
     * @param bool $log Whether the end is written to the security log here; callers inside a transaction do it later.
     * @return void
     */
    private static function end(\stdClass $grant, string $reason, int $endedby = 0, bool $log = true): void {
        global $DB;
        $roleid = self::role_id();
        if ($roleid && (int) $grant->userid > 0) {
            role_unassign($roleid, (int) $grant->userid, \context_system::instance()->id, self::COMPONENT, (int) $grant->id);
        }
        $DB->update_record(self::TABLE, (object) [
            'id' => $grant->id,
            'timeended' => compat::now(),
            'endreason' => $reason,
            'endedby' => $endedby,
        ]);
        if ($log) {
            self::record(catalogue::AUDITOR_ENDED, 'u', $grant, $endedby, ['reason' => $reason]);
        }
    }

    /**
     * Write a grant or its end to the security log, category roles. Nothing is written while the feature is off.
     *
     * @param string $eventname Name of the own record.
     * @param string $crud c or u.
     * @param \stdClass $grant Grant.
     * @param int $actorid Person who acted.
     * @param array $other Safe values.
     * @return void
     */
    private static function record(string $eventname, string $crud, \stdClass $grant, int $actorid, array $other): void {
        if (!compat::feature_enabled()) {
            return;
        }
        seclog::add($eventname, catalogue::ROLE, $actorid, (int) $grant->userid, (int) \context_system::instance()->id, [
            'crud' => $crud,
            'objecttable' => self::TABLE,
            'objectid' => (int) $grant->id,
            'courseid' => 0,
            'other' => $other,
        ]);
    }

    /**
     * Revoke an active grant.
     *
     * @param int $grantid Id of the grant.
     * @return bool False if the grant does not exist or has ended already.
     */
    public static function revoke(int $grantid): bool {
        global $DB, $USER;
        $grant = $DB->get_record(self::TABLE, ['id' => $grantid, 'timeended' => 0]);
        if (!$grant) {
            return false;
        }
        self::end($grant, self::REASON_REVOKED, (int) ($USER->id ?? 0));
        return true;
    }

    /**
     * End the grants whose date is reached and the grants whose role assignment no longer exists.
     *
     * @param int|null $userid Only the grants of this person, null for all.
     * @return int Number of ended grants.
     */
    public static function expire(?int $userid = null): int {
        global $DB;
        $params = ['now' => compat::now(), 'component' => self::COMPONENT];
        $userwhere = '';
        if ($userid !== null) {
            $userwhere = ' AND g.userid = :userid';
            $params['userid'] = $userid;
        }
        $sql = "SELECT g.*,
                       (SELECT COUNT(1)
                          FROM {role_assignments} ra
                         WHERE ra.component = :component AND ra.itemid = g.id) AS assignments
                  FROM {" . self::TABLE . "} g
                 WHERE g.timeended = 0 $userwhere
              ORDER BY g.id ASC";
        $ended = 0;
        foreach ($DB->get_records_sql($sql, $params) as $grant) {
            $assigned = (int) $grant->assignments > 0;
            unset($grant->assignments);
            if ((int) $grant->timeexpires <= $params['now']) {
                self::end($grant, self::REASON_EXPIRED);
                $ended++;
            } else if (!$assigned) {
                self::end($grant, self::REASON_REMOVED);
                $ended++;
            }
        }
        return $ended;
    }

    /**
     * Whether a person has an active grant.
     *
     * @param int $userid Person.
     * @return bool
     */
    public static function has_active(int $userid): bool {
        global $DB;
        return $userid > 0 && $DB->record_exists(self::TABLE, ['userid' => $userid, 'timeended' => 0]);
    }

    /**
     * Active grants, the one that ends first on top.
     *
     * @return \stdClass[]
     */
    public static function active(): array {
        global $DB;
        return array_values($DB->get_records(self::TABLE, ['timeended' => 0], 'timeexpires ASC, id ASC'));
    }

    /**
     * Ended grants, newest first.
     *
     * @param int $limit Number of grants.
     * @return \stdClass[]
     */
    public static function ended(int $limit = 20): array {
        global $DB;
        return array_values($DB->get_records_select(self::TABLE, 'timeended > 0', [], 'timeended DESC, id DESC', '*', 0, $limit));
    }
}
