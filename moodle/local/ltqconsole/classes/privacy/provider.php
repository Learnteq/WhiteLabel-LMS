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

namespace local_ltqconsole\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqconsole\local\settings_areas;

/**
 * Privacy provider of local_ltqconsole.
 *
 * Flags and approvals are configuration and evidence. On a deletion request the
 * reference to the person (usermodified) is set to 0, the records themselves stay.
 * The field responsible of an approval holds the function of the responsible body,
 * not a person, and is kept as evidence (ADR-0007). Approvals follow pattern P5
 * (docs/phase-5/05-open-source-security-privacy.md section 9.1): they also stay after
 * the uninstallation of the plugin that declared the feature (lifecycle::purge(),
 * OP-7.Z18) and are exported and pseudonymised like all others. Retention (05,
 * section 9.3): until the revocation plus three years; then the scheduled task
 * pseudonymise_approvals sets usermodified to 0 (QA-C0.1.1-002). Purpose:
 * accountability for the approval (Art. 5 (2) GDPR); period and legal basis are to
 * be confirmed by data protection (OP-7.N20-01).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string[] Tables with a usermodified field. */
    private const TABLES = ['local_ltqconsole_flag', 'local_ltqconsole_approval'];

    /**
     * Describe the stored personal data.
     *
     * @param collection $collection Collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ltqconsole_flag', [
            'feature' => 'privacy:metadata:flag:feature',
            'contextid' => 'privacy:metadata:flag:contextid',
            'state' => 'privacy:metadata:flag:state',
            'reason' => 'privacy:metadata:flag:reason',
            'usermodified' => 'privacy:metadata:flag:usermodified',
            'timemodified' => 'privacy:metadata:flag:timemodified',
        ], 'privacy:metadata:flag');
        $collection->add_database_table('local_ltqconsole_approval', [
            'feature' => 'privacy:metadata:approval:feature',
            'contextid' => 'privacy:metadata:approval:contextid',
            'legalbasis' => 'privacy:metadata:approval:legalbasis',
            'responsible' => 'privacy:metadata:approval:responsible',
            'documentref' => 'privacy:metadata:approval:documentref',
            'approvedat' => 'privacy:metadata:approval:approvedat',
            'revokedat' => 'privacy:metadata:approval:revokedat',
            'scope' => 'privacy:metadata:approval:scope',
            'usermodified' => 'privacy:metadata:approval:usermodified',
            'timemodified' => 'privacy:metadata:approval:timemodified',
        ], 'privacy:metadata:approval');
        $collection->add_user_preference(settings_areas::PREFERENCE, 'privacy:metadata:preference:settingstier');
        return $collection;
    }

    /**
     * Export the preferences of a user: the level of detail of the settings by task.
     *
     * @param int $userid User id.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $tier = get_user_preferences(settings_areas::PREFERENCE, null, $userid);
        if ($tier !== null && in_array($tier, settings_areas::TIERS, true)) {
            writer::export_user_preference(
                'local_ltqconsole',
                settings_areas::PREFERENCE,
                $tier,
                get_string('privacy:preference:settingstier', 'local_ltqconsole', get_string('tier_' . $tier, 'local_ltqconsole'))
            );
        }
    }

    /**
     * Contexts in which the user changed flags or approvals.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (self::TABLES as $table) {
            $sql = "SELECT DISTINCT contextid FROM {{$table}} WHERE usermodified = :userid";
            $contextlist->add_from_sql($sql, ['userid' => $userid]);
        }
        return $contextlist;
    }

    /**
     * Users who changed flags or approvals in a context.
     *
     * @param userlist $userlist User list to fill.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        foreach (self::TABLES as $table) {
            $sql = "SELECT usermodified FROM {{$table}} WHERE contextid = :contextid AND usermodified > 0";
            $userlist->add_from_sql('usermodified', $sql, ['contextid' => $context->id]);
        }
    }

    /**
     * Export the switching operations and approvals of the user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $params = ['contextid' => $context->id, 'usermodified' => $userid];
            $flags = $DB->get_records('local_ltqconsole_flag', $params, 'feature');
            $approvals = $DB->get_records('local_ltqconsole_approval', $params, 'feature, id');
            if (!$flags && !$approvals) {
                continue;
            }
            $data = (object) [
                'flags' => array_values(array_map(fn($flag) => (object) [
                    'feature' => $flag->feature,
                    'state' => get_string($flag->state ? 'stateon' : 'stateoff', 'local_ltqconsole'),
                    'reason' => (string) $flag->reason,
                    'timemodified' => transform::datetime($flag->timemodified),
                ], $flags)),
                'approvals' => array_values(array_map(fn($approval) => (object) [
                    'feature' => $approval->feature,
                    'legalbasis' => $approval->legalbasis,
                    'responsible' => $approval->responsible,
                    'documentref' => (string) $approval->documentref,
                    'approvedat' => transform::datetime($approval->approvedat),
                    'revokedat' => $approval->revokedat ? transform::datetime($approval->revokedat) : '',
                    'scope' => (string) $approval->scope,
                    'timemodified' => transform::datetime($approval->timemodified),
                ], $approvals)),
            ];
            writer::with_context($context)->export_data([get_string('privacy:path', 'local_ltqconsole')], $data);
        }
    }

    /**
     * Remove the reference to all users in a context. Flags and approvals stay.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        foreach (self::TABLES as $table) {
            $DB->set_field($table, 'usermodified', 0, ['contextid' => $context->id]);
        }
    }

    /**
     * Remove the reference to the user in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contextids() as $contextid) {
            foreach (self::TABLES as $table) {
                $DB->set_field($table, 'usermodified', 0, ['contextid' => $contextid, 'usermodified' => $userid]);
            }
        }
    }

    /**
     * Remove the reference to the approved users in a context.
     *
     * @param approved_userlist $userlist Approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        foreach (self::TABLES as $table) {
            $DB->set_field_select($table, 'usermodified', 0, "contextid = :contextid AND usermodified {$insql}", $params);
        }
    }
}
