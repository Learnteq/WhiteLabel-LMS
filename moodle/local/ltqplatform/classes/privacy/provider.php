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

namespace local_ltqplatform\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqplatform\local\banner;
use local_ltqplatform\local\notices;
use local_ltqplatform\local\reservations;

/**
 * Privacy provider of local_ltqplatform.
 *
 * Personal data: who registered the exam date of a quiz (local_ltqplatform_examres.userid) and two preferences
 * (closed warning levels, read notices). On a deletion request the reference to the person is set to 0 and the
 * registration stays for the operation of the exam (07, section 5). The capacity planner receives reference,
 * start, duration and number only, without any personal data; it is declared as a hint. Warning levels of the
 * package limits contain no personal data.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the stored personal data.
     *
     * @param collection $collection Collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(reservations::TABLE, [
            'cmid' => 'privacy:metadata:examres:cmid',
            'timestart' => 'privacy:metadata:examres:timestart',
            'duration' => 'privacy:metadata:examres:duration',
            'participants' => 'privacy:metadata:examres:participants',
            'status' => 'privacy:metadata:examres:status',
            'userid' => 'privacy:metadata:examres:userid',
            'timecreated' => 'privacy:metadata:examres:timecreated',
            'timemodified' => 'privacy:metadata:examres:timemodified',
        ], 'privacy:metadata:examres');
        $collection->add_external_location_link('capacityplanner', [
            'reference' => 'privacy:metadata:capacityplanner:reference',
            'start' => 'privacy:metadata:capacityplanner:start',
            'durationMinutes' => 'privacy:metadata:capacityplanner:duration',
            'participants' => 'privacy:metadata:capacityplanner:participants',
        ], 'privacy:metadata:capacityplanner');
        $collection->add_user_preference(banner::PREFERENCE, 'privacy:metadata:preference:dismissed');
        $collection->add_user_preference(notices::PREFERENCE, 'privacy:metadata:preference:noticesread');
        return $collection;
    }

    /**
     * Module contexts of quizzes whose exam date the person registered.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = 'SELECT ctx.id
                  FROM {' . reservations::TABLE . '} r
                  JOIN {context} ctx ON ctx.instanceid = r.cmid AND ctx.contextlevel = :modulelevel
                 WHERE r.userid = :userid';
        $contextlist->add_from_sql($sql, ['modulelevel' => CONTEXT_MODULE, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Persons who registered the exam date in a module context.
     *
     * @param userlist $userlist List to fill.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = 'SELECT userid FROM {' . reservations::TABLE . '} WHERE cmid = :cmid AND userid <> 0';
        $userlist->add_from_sql('userid', $sql, ['cmid' => $context->instanceid]);
    }

    /**
     * Export the registrations of the person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $record = $DB->get_record(reservations::TABLE, ['cmid' => $context->instanceid, 'userid' => $userid]);
            if (!$record) {
                continue;
            }
            writer::with_context($context)->export_data(
                [get_string('privacy:path:examres', 'local_ltqplatform')],
                (object) [
                    'timestart' => transform::datetime((int) $record->timestart),
                    'duration' => (int) $record->duration,
                    'participants' => (int) $record->participants,
                    'status' => reservations::status_name((string) $record->status),
                    'timecreated' => transform::datetime((int) $record->timecreated),
                    'timemodified' => transform::datetime((int) $record->timemodified),
                ]
            );
        }
    }

    /**
     * Export the preferences of the person.
     *
     * @param int $userid User id.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $dismissed = get_user_preferences(banner::PREFERENCE, null, $userid);
        if ($dismissed !== null) {
            writer::export_user_preference(
                'local_ltqplatform',
                banner::PREFERENCE,
                $dismissed,
                get_string('privacy:metadata:preference:dismissed', 'local_ltqplatform')
            );
        }
        $read = get_user_preferences(notices::PREFERENCE, null, $userid);
        if ($read !== null) {
            writer::export_user_preference(
                'local_ltqplatform',
                notices::PREFERENCE,
                $read,
                get_string('privacy:metadata:preference:noticesread', 'local_ltqplatform')
            );
        }
    }

    /**
     * Remove the reference to all persons in a module context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $DB->set_field(reservations::TABLE, 'userid', 0, ['cmid' => $context->instanceid]);
    }

    /**
     * Remove the reference to the person in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                $DB->set_field(reservations::TABLE, 'userid', 0, ['cmid' => $context->instanceid, 'userid' => $userid]);
            }
        }
    }

    /**
     * Remove the reference to the persons of a list in a module context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (!$context instanceof \context_module || $userids === []) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['cmid'] = $context->instanceid;
        $DB->set_field_select(reservations::TABLE, 'userid', 0, "cmid = :cmid AND userid {$insql}", $params);
    }
}
