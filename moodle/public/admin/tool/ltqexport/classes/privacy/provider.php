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

namespace tool_ltqexport\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use tool_ltqexport\local\job;

/**
 * Privacy provider of tool_ltqexport (patterns P2 and P3; 05, section 9.3; 07, section 5).
 *
 * An export job stores the person who started it; its package (file area export) and the course backups of a running
 * job (file area course) belong to that person. All records belong to the system context. The export of the data of a
 * person lists the jobs with status, selection, times and checksums and the packages with name, size and checksum.
 * The content of a package is not part of it: it is a copy of courses, not data about the person, and a package with
 * user data holds personal data of other people. A deletion request deletes the jobs, items and files of the person.
 * Packages expire after at most 7 days, job records after one year (scheduled task cleanup_exports).
 *
 * @package    tool_ltqexport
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
        $collection->add_database_table(job::TABLE, [
            'uuid' => 'privacy:metadata:job:uuid',
            'kind' => 'privacy:metadata:job:kind',
            'params' => 'privacy:metadata:job:params',
            'status' => 'privacy:metadata:job:status',
            'userid' => 'privacy:metadata:job:userid',
            'timecreated' => 'privacy:metadata:job:timecreated',
            'timefinished' => 'privacy:metadata:job:timefinished',
            'timeexpires' => 'privacy:metadata:job:timeexpires',
            'timedownloaded' => 'privacy:metadata:job:timedownloaded',
        ], 'privacy:metadata:job');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Contexts with data of a person: the system context.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists(job::TABLE, ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Persons with data in a context.
     *
     * @param userlist $userlist List to extend.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {' . job::TABLE . '} WHERE userid > 0', []);
    }

    /**
     * Export the data of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_SYSTEM) {
                continue;
            }
            $jobs = $DB->get_records(job::TABLE, ['userid' => $userid], 'id ASC');
            $data = [];
            foreach ($jobs as $record) {
                $params = job::params($record);
                $package = job::package($record);
                $data[] = [
                    'uuid' => $record->uuid,
                    'kind' => $record->kind,
                    'status' => get_string('status_' . $record->status, 'tool_ltqexport'),
                    'scope' => (string) ($params['scope'] ?? ''),
                    'categoryid' => (int) ($params['categoryid'] ?? 0),
                    'userdata' => transform::yesno(!empty($params['userdata'])),
                    'courses' => (int) $record->itemcount,
                    'files' => (int) $record->filecount,
                    'manifestsha256' => (string) ($record->sha256 ?? ''),
                    'package' => $package ? [
                        'filename' => $package->get_filename(),
                        'size' => (int) $package->get_filesize(),
                        'sha256' => (string) ($params['package']['sha256'] ?? ''),
                    ] : null,
                    'timecreated' => transform::datetime((int) $record->timecreated),
                    'timefinished' => $record->timefinished ? transform::datetime((int) $record->timefinished) : '',
                    'timeexpires' => $record->timeexpires ? transform::datetime((int) $record->timeexpires) : '',
                    'timedownloaded' => $record->timedownloaded ? transform::datetime((int) $record->timedownloaded) : '',
                ];
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'tool_ltqexport')],
                    (object) ['jobs' => $data]
                );
            }
        }
    }

    /**
     * Delete the data of all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        foreach ($DB->get_fieldset_select(job::TABLE, 'id', 'userid > 0') as $id) {
            job::delete((int) $id);
        }
    }

    /**
     * Delete the data of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                job::delete_for_user((int) $contextlist->get_user()->id);
            }
        }
    }

    /**
     * Delete the data of several persons in a context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            job::delete_for_user((int) $userid);
        }
    }
}
