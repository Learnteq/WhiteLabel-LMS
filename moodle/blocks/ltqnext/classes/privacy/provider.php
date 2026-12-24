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

namespace block_ltqnext\privacy;

use block_ltqnext\local\goals;
use block_ltqnext\local\preferences;
use block_ltqnext\local\store;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of block_ltqnext (pattern P1, 05 section 9.3).
 *
 * The block keeps no tables. It stores user preferences (list collapsed, number of entries, per course the own
 * target date and the highest milestone reported) and keeps the computed entries of a person in the cache of the
 * application; they are derived from completion, calendar and log data of the core and expire. Preferences are
 * exported and deleted in the user context.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the stored data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(preferences::COLLAPSED, 'privacy:metadata:preference:collapsed');
        $collection->add_user_preference(preferences::COUNT, 'privacy:metadata:preference:count');
        $collection->add_user_preference(goals::TARGET, 'privacy:metadata:preference:target');
        $collection->add_user_preference(goals::MILESTONE, 'privacy:metadata:preference:milestone');
        $collection->add_subsystem_link('core_completion', [], 'privacy:metadata:core_completion');
        $collection->add_subsystem_link('core_calendar', [], 'privacy:metadata:core_calendar');
        $collection->add_subsystem_link('core_cache', [], 'privacy:metadata:core_cache');
        return $collection;
    }

    /**
     * Export the preferences of the block.
     *
     * @param int $userid The user id.
     * @return void
     */
    public static function export_user_preferences(int $userid) {
        $stored = preferences::get_stored($userid);
        if (isset($stored[preferences::COLLAPSED])) {
            $collapsed = (int) $stored[preferences::COLLAPSED] === 1;
            writer::export_user_preference(
                'block_ltqnext',
                preferences::COLLAPSED,
                transform::yesno($collapsed),
                get_string('privacy:preference:collapsed', 'block_ltqnext')
            );
        }
        if (isset($stored[preferences::COUNT])) {
            writer::export_user_preference(
                'block_ltqnext',
                preferences::COUNT,
                (int) $stored[preferences::COUNT],
                get_string('privacy:preference:count', 'block_ltqnext')
            );
        }
        foreach ($stored as $name => $value) {
            if (str_starts_with($name, goals::TARGET)) {
                $courseid = (int) substr($name, strlen(goals::TARGET));
                writer::export_user_preference(
                    'block_ltqnext',
                    $name,
                    transform::date((int) explode(':', $value)[0]),
                    get_string('privacy:preference:target', 'block_ltqnext', $courseid)
                );
            } else if (str_starts_with($name, goals::MILESTONE)) {
                $courseid = (int) substr($name, strlen(goals::MILESTONE));
                writer::export_user_preference(
                    'block_ltqnext',
                    $name,
                    (int) $value,
                    get_string('privacy:preference:milestone', 'block_ltqnext', $courseid)
                );
            }
        }
    }

    /**
     * The user context of a person with stored preferences.
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (preferences::get_stored($userid)) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * The person of a user context if the person has stored preferences.
     *
     * @param userlist $userlist The list to add to.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user && preferences::get_stored((int) $context->instanceid)) {
            $userlist->add_user((int) $context->instanceid);
        }
    }

    /**
     * Nothing to export in contexts; the preferences are exported by export_user_preferences().
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    /**
     * Delete the preferences of the person of a user context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_user) {
            self::delete_user((int) $context->instanceid);
        }
    }

    /**
     * Delete the preferences of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
                self::delete_user($userid);
            }
        }
    }

    /**
     * Delete the preferences of the approved persons of a user context.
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
            self::delete_user((int) $context->instanceid);
        }
    }

    /**
     * Delete preferences and cached entries of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    private static function delete_user(int $userid): void {
        preferences::delete_for_user($userid);
        store::invalidate($userid);
    }
}
