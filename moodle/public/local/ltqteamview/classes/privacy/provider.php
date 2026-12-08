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

namespace local_ltqteamview\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy provider of local_ltqteamview (pattern P3 with links, request interfaces without own data; 05 section 9.3).
 *
 * The plugin keeps no tables and no preferences. The assignment of line managers is a role assignment of the core
 * (component local_ltqteamview), exported and deleted by core_role; the input is a custom profile field, whose values
 * the profile field plugins (profilefield_*) export and delete; the value names the user name, ID number or e-mail
 * address of the account of the line manager (core_user); notices go through core_message. The request interfaces are
 * implemented without own data, so that the privacy registry of the core counts the plugin as compliant
 * (component_is_compliant() requires a request provider next to links); the provider stays active with the feature
 * keys off. The setting retiredvalues holds values of the matching column of deleted line managers until no profile
 * field names them any longer (QA-TV0.1.0-001); it is configuration, not data of a person who still has an account.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the used subsystems.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_role', [], 'privacy:metadata:core_role');
        $collection->add_subsystem_link('core_user', [], 'privacy:metadata:core_user');
        $collection->add_plugintype_link('profilefield', [], 'privacy:metadata:profilefield');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * No own data: no contexts.
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No own data: no persons.
     *
     * @param userlist $userlist The list to add to.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
    }

    /**
     * No own data to export; role assignments are exported by core_role.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    /**
     * No own data to delete; role assignments are deleted by core_role.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
    }

    /**
     * No own data to delete.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
    }

    /**
     * No own data to delete.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
    }
}
