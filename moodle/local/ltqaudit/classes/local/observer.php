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
 * Observers of the security relevant events (db/events.php, 07 section 7.3).
 *
 * Each observed event becomes one entry within the request (US-E19-010 AK1: within one minute): one insert, no
 * further queries except the feature key, which the control console caches per request. The observers are not
 * internal, so events inside a transaction are only logged after the commit. An observer never throws.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /** @var array<int, int> Pending changes of the suspension, person to new state, from the hook before_user_updated. */
    private static array $pendingsuspension = [];

    /**
     * Record a security relevant event of the catalogue.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function record(\core\event\base $event): void {
        try {
            if (during_initial_install()) {
                return;
            }
            $eventname = '\\' . ltrim(get_class($event), '\\');
            $entry = catalogue::lookup($eventname);
            if ($entry === null || !self::should_log($event)) {
                return;
            }
            if ($eventname === '\core\event\config_log_created' && self::is_default_setting($event)) {
                return;
            }
            [$category, $keys] = $entry;
            if (
                $eventname === '\core\event\course_backup_created'
                    && !in_array((int) ($event->other['mode'] ?? 0), catalogue::BACKUP_MODES, true)
            ) {
                return;
            }
            $data = $event->get_data();
            $other = is_array($data['other'] ?? null) ? $data['other'] : [];
            $payload = [
                'crud' => (string) $data['crud'],
                'objecttable' => (string) ($data['objecttable'] ?? ''),
                'objectid' => isset($data['objectid']) ? (int) $data['objectid'] : null,
                'courseid' => (int) ($data['courseid'] ?? 0),
                'other' => self::other_values($eventname, $other, $keys),
            ];
            $actorid = (int) ($data['userid'] ?? 0);
            $relateduserid = (int) ($data['relateduserid'] ?? 0);
            if ($eventname === '\core\event\user_login_failed') {
                // The core sets userid to the account of the user name typed in (lib/moodlelib.php). That account
                // was attacked, it did not act: nobody is signed in during a failed attempt.
                $relateduserid = $actorid;
                $actorid = 0;
            } else if (
                in_array($eventname, ['\factor_email\event\unauth_email', '\tool_mfa\event\user_failed_mfa'], true)
                    && !$relateduserid
            ) {
                // These events carry the affected account only in other['userid'].
                $relateduserid = (int) ($other['userid'] ?? 0);
            }
            $realuserid = self::real_user_id();
            if ($realuserid) {
                // In a "log in as" session the real person acted; the account used is in the user_loggedinas entry.
                $actorid = $realuserid;
                $payload['loginas'] = true;
            }
            seclog::add(
                $eventname,
                $category,
                $actorid,
                $relateduserid,
                (int) ($data['contextid'] ?? 0),
                $payload,
                (int) ($data['timecreated'] ?? compat::now())
            );
        } catch (\Throwable $e) {
            forwarder::report_failure('observer failed: ' . $e->getMessage());
        }
    }

    /**
     * Values of "other" that enter the payload: the keys of the catalogue, with two exceptions. The localised failure
     * reason of multi-factor authentication becomes a code, and a change of a setting of this plugin keeps the old and
     * the new value (they are not secret, and the security log must show how its own retention or forwarding changed,
     * US-E19-010 AK2).
     *
     * @param string $eventname Event class.
     * @param array $other Data "other" of the event.
     * @param string[] $keys Keys of the catalogue.
     * @return array
     */
    private static function other_values(string $eventname, array $other, array $keys): array {
        $values = array_intersect_key($other, array_flip($keys));
        if ($eventname === '\tool_mfa\event\user_failed_mfa' && array_key_exists('failurereason', $other)) {
            $values['failurereason'] = catalogue::mfa_failure_code($other['failurereason']);
        }
        if (
            $eventname === '\core\event\config_log_created' && ($other['plugin'] ?? null) === 'local_ltqaudit'
                && in_array($other['name'] ?? null, catalogue::OWN_SETTINGS, true)
        ) {
            $values['oldvalue'] = $other['oldvalue'] ?? null;
            $values['value'] = $other['value'] ?? null;
        }
        return $values;
    }

    /**
     * Id of the real person in a "log in as" session of the current request, 0 otherwise. New events carry no real
     * user (the core adds it only when the log store writes them), so the observer asks the session.
     *
     * @return int
     */
    private static function real_user_id(): int {
        if (!\core\session\manager::is_loggedinas()) {
            return 0;
        }
        $realuser = \core\session\manager::get_realuser();
        return $realuser ? (int) $realuser->id : 0;
    }

    /**
     * Whether a configuration entry only writes a default: during an upgrade, or on the command line for a setting
     * that had no value before (admin_apply_default_settings() after the installation or an upgrade writes hundreds
     * of defaults). Such entries are no action of a person; the core keeps them in config_log. A setting without a
     * previous value that a person saves on the web page of new settings is logged.
     *
     * @param \core\event\base $event Event config_log_created.
     * @return bool
     */
    private static function is_default_setting(\core\event\base $event): bool {
        global $CFG;
        if (!empty($CFG->upgraderunning)) {
            return true;
        }
        return compat::origin() === 'cli' && array_key_exists('oldvalue', (array) $event->other)
            && $event->other['oldvalue'] === null;
    }

    /**
     * Whether the event is logged: the feature key must be on. Switching the key of the security log itself is
     * always logged, also when it is switched off.
     *
     * @param \core\event\base $event Event.
     * @return bool
     */
    private static function should_log(\core\event\base $event): bool {
        if (compat::feature_enabled()) {
            return true;
        }
        return $event instanceof \local_ltqconsole\event\feature_state_updated
            && ($event->other['feature'] ?? '') === compat::FEATURE;
    }

    /**
     * Remember a change of the suspension of an account before the core writes it (hook before_user_updated, which
     * carries the old and the new record in Moodle 5.1, 5.2 and 5.3). The entry is written by user_updated() once the
     * change is stored; the core has no event for a suspension.
     *
     * @param \core_user\hook\before_user_updated $hook Hook.
     * @return void
     */
    public static function before_user_updated(\core_user\hook\before_user_updated $hook): void {
        if (!isset($hook->user->suspended) || !isset($hook->currentuserdata->suspended) || during_initial_install()) {
            return;
        }
        $new = (int) $hook->user->suspended ? 1 : 0;
        if ($new !== ((int) $hook->currentuserdata->suspended ? 1 : 0)) {
            self::$pendingsuspension[(int) $hook->currentuserdata->id] = $new;
        }
    }

    /**
     * Write the entry for a suspension or its end after the account was updated. Without a pending change nothing
     * happens, so ordinary profile changes cost no query. With a pending change the stored state is read once: a
     * change that was announced to the hook but never stored (an error after the hook or a rolled back transaction,
     * for example in a long running synchronisation on the command line) is dropped instead of being logged with a
     * later update.
     *
     * @param \core\event\user_updated $event Event.
     * @return void
     */
    public static function user_updated(\core\event\user_updated $event): void {
        global $DB;
        $userid = (int) $event->relateduserid;
        if (!array_key_exists($userid, self::$pendingsuspension)) {
            return;
        }
        $suspended = self::$pendingsuspension[$userid];
        unset(self::$pendingsuspension[$userid]);
        try {
            if (!compat::feature_enabled()) {
                return;
            }
            $stored = $DB->get_field('user', 'suspended', ['id' => $userid]);
            if ($stored === false || ((int) $stored ? 1 : 0) !== $suspended) {
                return;
            }
            $realuserid = self::real_user_id();
            $actorid = $realuserid ?: (int) $event->userid;
            $payload = ['crud' => 'u', 'objecttable' => 'user', 'objectid' => $userid, 'courseid' => 0,
                'other' => ['suspended' => (bool) $suspended]];
            if ($realuserid) {
                $payload['loginas'] = true;
            }
            seclog::add(
                $suspended ? catalogue::USER_SUSPENDED : catalogue::USER_UNSUSPENDED,
                catalogue::AUTH,
                $actorid,
                $userid,
                (int) $event->contextid,
                $payload,
                (int) $event->timecreated
            );
        } catch (\Throwable $e) {
            forwarder::report_failure('observer failed: ' . $e->getMessage());
        }
    }

    /**
     * Forget pending changes (unit tests).
     *
     * @return void
     */
    public static function reset(): void {
        self::$pendingsuspension = [];
    }
}
