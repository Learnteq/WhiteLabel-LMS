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

namespace local_ltqcalendar\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqcalendar\local\token;

/**
 * Privacy provider of local_ltqcalendar (pattern P2; 05, section 9.3; 07, section 5).
 *
 * The plugin stores one record per person with a subscription: the hash of the subscription key, the time of the
 * creation and the time of the last retrieval, exact to the hour. The key itself is not stored. An export contains the
 * two times and never the hash. A deletion request removes the record, so the subscription address stops working. The
 * events of the calendar are data of the core and are covered by the privacy provider of core_calendar.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored personal data.
     *
     * @param collection $collection Collection to extend.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(token::TABLE, [
            'userid' => 'privacy:metadata:token:userid',
            'tokenhash' => 'privacy:metadata:token:tokenhash',
            'timecreated' => 'privacy:metadata:token:timecreated',
            'timelastused' => 'privacy:metadata:token:timelastused',
        ], 'privacy:metadata:token');
        return $collection;
    }

    /**
     * Contexts with data of a person: the user context of the person.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {' . token::TABLE . '} t
               JOIN {context} ctx ON ctx.instanceid = t.userid AND ctx.contextlevel = :userlevel
              WHERE t.userid = :userid',
            ['userlevel' => CONTEXT_USER, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Persons with data in a context.
     *
     * @param userlist $userlist List to extend.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . token::TABLE . '} WHERE userid = :userid',
            ['userid' => $context->instanceid]
        );
    }

    /**
     * Export the subscription of a person, without the hash of the key.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_USER || (int) $context->instanceid !== $userid) {
                continue;
            }
            $record = token::get($userid);
            if (!$record) {
                continue;
            }
            writer::with_context($context)->export_data([get_string('pluginname', 'local_ltqcalendar')], (object) [
                'timecreated' => transform::datetime($record->timecreated),
                'timelastused' => (int) $record->timelastused > 0 ? transform::datetime($record->timelastused) : '',
            ]);
        }
    }

    /**
     * Remove the data of all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        token::delete((int) $context->instanceid);
    }

    /**
     * Remove the data of one person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && (int) $context->instanceid === $userid) {
                token::delete($userid);
            }
        }
    }

    /**
     * Remove the data of several persons in a context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        if (in_array((int) $context->instanceid, array_map('intval', $userlist->get_userids()), true)) {
            token::delete((int) $context->instanceid);
        }
    }
}
