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

namespace local_ltqfeedback\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqfeedback\local\seen;

/**
 * Privacy provider of local_ltqfeedback (pattern P1, 05 section 9.1).
 *
 * The plugin keeps no tables and copies no grades or feedback. It stores one user preference: the time of the last
 * visit of "My feedback", which marks newer entries as new (US-E06-007 AK2). It reads grades and feedback of the
 * gradebook and of mod_assign. The preference is exported and deleted in the user context.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the stored and read data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(seen::PREFERENCE, 'privacy:metadata:preference:lastseen');
        $collection->add_subsystem_link('core_grades', [], 'privacy:metadata:core_grades');
        $collection->add_plugintype_link('assignfeedback', [], 'privacy:metadata:assignfeedback');
        return $collection;
    }

    /**
     * Export the preference of the plugin.
     *
     * @param int $userid The user id.
     * @return void
     */
    public static function export_user_preferences(int $userid) {
        $lastseen = seen::get($userid);
        if ($lastseen !== null) {
            writer::export_user_preference(
                'local_ltqfeedback',
                seen::PREFERENCE,
                transform::datetime($lastseen),
                get_string('privacy:preference:lastseen', 'local_ltqfeedback')
            );
        }
    }

    /**
     * The user context of a person with a stored preference.
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (seen::get($userid) !== null) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * The person of a user context if the person has a stored preference.
     *
     * @param userlist $userlist The list to add to.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user && seen::get((int) $context->instanceid) !== null) {
            $userlist->add_user((int) $context->instanceid);
        }
    }

    /**
     * Nothing to export in contexts; the preference is exported by export_user_preferences().
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    /**
     * Delete the preference of the person of a user context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_user) {
            seen::delete((int) $context->instanceid);
        }
    }

    /**
     * Delete the preference of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
                seen::delete($userid);
            }
        }
    }

    /**
     * Delete the preference of the approved persons of a user context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        if (in_array((int) $context->instanceid, array_map('intval', $userlist->get_userids()), true)) {
            seen::delete((int) $context->instanceid);
        }
    }
}
