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

namespace local_ltqa11y\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqa11y\local\report;
use local_ltqa11y\local\statement;

/**
 * Privacy provider of local_ltqa11y (pattern P2; 05, section 9.3; 07, section 5).
 *
 * Reports of barriers store the reporting account (userid, 0 for an anonymous report), optional contact details
 * (name, e-mail address) and the description; both tables store the person who changed a record last. All records
 * belong to the system context. Reports of a person are found by the account and, for reports without account, by
 * the e-mail address of a confirmed account in the contact details. A deletion request deletes completed own reports
 * and removes account link, contact details and description of open own reports; they stay as anonymous reports with
 * page and status for the improvement of the accessibility (07, section 5). A scheduled task deletes completed
 * reports two years after the completion and reports that were never completed two years after the receipt.
 *
 * @package    local_ltqa11y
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
        $collection->add_database_table('local_ltqa11y_report', [
            'reference' => 'privacy:metadata:report:reference',
            'url' => 'privacy:metadata:report:url',
            'pagetype' => 'privacy:metadata:report:pagetype',
            'description' => 'privacy:metadata:report:description',
            'contactname' => 'privacy:metadata:report:contactname',
            'contactemail' => 'privacy:metadata:report:contactemail',
            'lang' => 'privacy:metadata:report:lang',
            'userid' => 'privacy:metadata:report:userid',
            'status' => 'privacy:metadata:report:status',
            'resolution' => 'privacy:metadata:report:resolution',
            'usermodified' => 'privacy:metadata:report:usermodified',
            'timecreated' => 'privacy:metadata:report:timecreated',
            'timemodified' => 'privacy:metadata:report:timemodified',
            'timeresolved' => 'privacy:metadata:report:timeresolved',
        ], 'privacy:metadata:report');
        $collection->add_database_table('local_ltqa11y_statement', [
            'usermodified' => 'privacy:metadata:statement:usermodified',
            'timemodified' => 'privacy:metadata:statement:timemodified',
        ], 'privacy:metadata:statement');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * SQL condition for the reports of a person: own account, or a report without account with the e-mail address of
     * the account, when the account is confirmed (QA-Y0.1.0-008).
     *
     * @param int $userid Person.
     * @return array SQL and parameters.
     */
    private static function own_reports(int $userid): array {
        global $DB;
        $user = $DB->get_record('user', ['id' => $userid], 'id, email, confirmed, deleted');
        if (!$user || (string) $user->email === '' || empty($user->confirmed) || !empty($user->deleted)) {
            return ['userid = :userid', ['userid' => $userid]];
        }
        return ['(userid = :userid OR (userid = 0 AND ' . $DB->sql_equal('contactemail', ':email', false) . '))',
            ['userid' => $userid, 'email' => $user->email]];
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
        [$where, $params] = self::own_reports($userid);
        if (
            $DB->record_exists_select(report::TABLE, $where, $params)
                || $DB->record_exists(report::TABLE, ['usermodified' => $userid])
                || $DB->record_exists(statement::TABLE, ['usermodified' => $userid])
        ) {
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
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ltqa11y_report} WHERE userid > 0', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_ltqa11y_report} WHERE usermodified > 0', []);
        $userlist->add_from_sql(
            'usermodified',
            'SELECT usermodified FROM {local_ltqa11y_statement} WHERE usermodified > 0',
            []
        );
        $userlist->add_from_sql(
            'id',
            'SELECT u.id
               FROM {user} u
               JOIN {local_ltqa11y_report} r ON ' . self::email_join(),
            []
        );
    }

    /**
     * Join condition of reports and accounts by e-mail address, independent of the case.
     *
     * @return string
     */
    private static function email_join(): string {
        global $DB;
        return 'r.userid = 0 AND r.contactemail IS NOT NULL AND u.deleted = 0 AND u.confirmed = 1 AND u.email <> \'\' AND '
            . $DB->sql_equal('r.contactemail', 'u.email', false);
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
            [$where, $params] = self::own_reports($userid);
            $reports = [];
            foreach ($DB->get_records_select(report::TABLE, $where, $params, 'id') as $item) {
                $reports[] = [
                    'reference' => $item->reference,
                    'page' => (string) $item->url,
                    'pagetype' => (string) $item->pagetype,
                    'description' => report::description_text($item),
                    'lang' => (string) $item->lang,
                    'contactname' => (string) $item->contactname,
                    'contactemail' => (string) $item->contactemail,
                    'status' => get_string('status:' . $item->status, 'local_ltqa11y'),
                    'resolution' => (string) $item->resolution,
                    'timecreated' => transform::datetime($item->timecreated),
                    'timeresolved' => $item->timeresolved ? transform::datetime($item->timeresolved) : '',
                ];
            }
            $handled = [];
            foreach ($DB->get_records(report::TABLE, ['usermodified' => $userid], 'id') as $item) {
                $handled[] = [
                    'reference' => $item->reference,
                    'status' => get_string('status:' . $item->status, 'local_ltqa11y'),
                    'timemodified' => transform::datetime($item->timemodified),
                ];
            }
            $statements = [];
            foreach ($DB->get_records(statement::TABLE, ['usermodified' => $userid], 'id') as $version) {
                $statements[] = [
                    'lang' => $version->lang,
                    'version' => (int) $version->version,
                    'status' => get_string('statementstatus:' . $version->status, 'local_ltqa11y'),
                    'timemodified' => transform::datetime($version->timemodified),
                ];
            }
            if ($reports || $handled || $statements) {
                writer::with_context($context)->export_data([get_string('pluginname', 'local_ltqa11y')], (object) [
                    'reports' => $reports,
                    'reportshandled' => $handled,
                    'statementschanged' => $statements,
                ]);
            }
        }
    }

    /**
     * Remove a person: completed own reports are deleted, open own reports lose account link, contact details and
     * description; editor fields of both tables are set to 0.
     *
     * @param int $userid Person.
     * @return void
     */
    private static function delete_user(int $userid): void {
        global $DB;
        [$where, $params] = self::own_reports($userid);
        report::remove_own_reports($where, $params);
        report::anonymise_user($userid);
        $DB->set_field(statement::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
    }

    /**
     * Remove the data of all persons in a context: all reports become anonymous without contact details.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $DB->execute('UPDATE {local_ltqa11y_report} SET contactname = NULL, contactemail = NULL, userid = 0, usermodified = 0');
        $DB->set_field_select(statement::TABLE, 'usermodified', 0, 'usermodified > 0');
    }

    /**
     * Remove the data of one person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::delete_user((int) $contextlist->get_user()->id);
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
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            self::delete_user((int) $userid);
        }
    }
}
