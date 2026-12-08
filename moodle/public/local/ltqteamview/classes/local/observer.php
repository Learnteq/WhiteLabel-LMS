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
 * Event observers of local_ltqteamview.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /** @var string[] Keys of the console whose change changes what line managers see. */
    public const WATCHED_FEATURES = [
        compat::FEATURE,
        compat::COMPLIANCE,
        compat::COMPLIANCE . ':team',
        compat::COMPLIANCE . ':escalation',
    ];

    /**
     * A new, changed or logged-in account. A suspended account loses its assignments as line manager at once
     * (US-E16-014 AK3; also with the feature keys off, decision D4, because it only takes access away). The cached
     * "has a team" of the line managers of the person is deleted, because suspension and reactivation change the team
     * (QA-TV0.1.0-015). With the key relations on, an adhoc task derives the line manager of the person: auth_oauth2
     * triggers user_updated before it saves the profile fields (public/auth/oauth2/classes/auth.php, update_user()),
     * so the derivation must not run inside the observer.
     *
     * @param \core\event\base $event Event user_created, user_updated or user_loggedin.
     * @return void
     */
    public static function user_changed(\core\event\base $event): void {
        global $DB;
        $userid = (int) ($event->relateduserid ?: $event->objectid ?: $event->userid);
        if ($userid <= 0) {
            return;
        }
        if ($DB->record_exists('user', ['id' => $userid, 'suspended' => 1, 'deleted' => 0])) {
            relations::revoke_manager($userid);
        }
        if (!$event instanceof \core\event\user_loggedin) {
            self::forget_teams_of($userid);
        }
        if (!compat::relations_enabled()) {
            return;
        }
        $task = new \local_ltqteamview\task\derive_user();
        $task->set_custom_data(['userid' => $userid]);
        $task->set_component('local_ltqteamview');
        self::queue_once($task);
    }

    /**
     * A deleted account. The core removes its role assignments (role_unassign_all() in delete_user()). If a profile
     * field names its value of the matching column, the value is remembered, so that a later account with the same
     * user name, e-mail address or ID number does not inherit the team (QA-TV0.1.0-001). Runs with the feature keys
     * off too (decision D4).
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        $other = (array) $event->other;
        relations::retire_account([
            'username' => (string) ($other['username'] ?? ''),
            'email' => (string) ($other['email'] ?? ''),
            'idnumber' => (string) ($other['idnumber'] ?? ''),
        ], (int) $event->timecreated);
        // The core removes the assignments in the user context of the deleted person with the context, without the
        // role hooks; the line managers are no longer known here, so the whole cache is emptied (deletions are rare).
        \cache::make('local_ltqteamview', 'hasteam')->purge();
    }

    /**
     * Delete the cached "has a team" of the line managers of a person, whatever the state of the person.
     *
     * @param int $userid Person.
     * @return void
     */
    private static function forget_teams_of(int $userid): void {
        global $DB;
        $roleid = relations::role_id();
        if ($roleid === 0) {
            return;
        }
        $managers = $DB->get_fieldset_sql(
            'SELECT DISTINCT ra.userid
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND ra.roleid = :roleid',
            ['level' => CONTEXT_USER, 'userid' => $userid, 'roleid' => $roleid]
        );
        if ($managers) {
            \cache::make('local_ltqteamview', 'hasteam')->delete_many(array_map('intval', $managers));
        }
    }

    /**
     * Queue an adhoc task unless the same task waits and has neither started nor failed (QA-TV0.1.0-012). The merging
     * of the core also finds a running or failed task (public/lib/classes/task/manager.php,
     * get_queued_adhoc_task_record()); a change during such a run would then wait for the hourly synchronisation.
     *
     * @param \core\task\adhoc_task $task Task.
     * @return void
     */
    public static function queue_once(\core\task\adhoc_task $task): void {
        $record = \core\task\manager::get_queued_adhoc_task_record($task);
        if ($record && empty($record->timestarted) && empty($record->faildelay)) {
            return;
        }
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * An approval was recorded or revoked or a feature key changed in the control console. Switching the key relations
     * off removes the derived assignments (QA-TV0.1.0-002). If the change alters what line managers see, a notice is
     * queued for the persons with a line manager (US-E10-013 AK2).
     *
     * @param \core\event\base $event Event of local_ltqconsole.
     * @return void
     */
    public static function console_changed(\core\event\base $event): void {
        $feature = (string) ($event->other['feature'] ?? '');
        if ($feature === compat::FEATURE_RELATIONS && !compat::relations_enabled()) {
            relations::remove_derived();
        }
        if (!in_array($feature, self::WATCHED_FEATURES, true)) {
            return;
        }
        self::queue_notice();
    }

    /**
     * A setting that changes what line managers see was saved (dutyenrolmethods, managerroleid): notice to the persons
     * with a line manager (US-E10-013 AK2, QA-TV0.1.0-016). Callback of admin_setting::set_updatedcallback().
     *
     * @param string $name Full name of the setting.
     * @return void
     */
    public static function settings_changed(string $name = ''): void {
        if (during_initial_install()) {
            return;
        }
        \cache::make('local_ltqteamview', 'hasteam')->purge();
        self::queue_notice();
    }

    /**
     * Queue the notice about changes of the team view, once, with the key transparency on.
     *
     * @return void
     */
    private static function queue_notice(): void {
        if (!compat::transparency_enabled()) {
            return;
        }
        $task = new \local_ltqteamview\task\notify_visibility_change();
        $task->set_component('local_ltqteamview');
        self::queue_once($task);
    }
}
