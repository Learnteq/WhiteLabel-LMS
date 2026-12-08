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

namespace local_ltqexam\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of local_ltqexam (pattern P2; 05, section 9.3; 07, section 5).
 *
 * The plugin stores two things with a reference to a person: the log of the session protection (a warning was shown,
 * a session was extended; with attempt, person and time) and the person who last changed the exam settings of a quiz.
 * It stores no answers, no saving operations and no data about behaviour such as tab changes, focus, camera,
 * microphone or keystrokes (ADR-0007); answers and their saved state are data of the quiz attempt of the core and are
 * covered by the privacy provider of mod_quiz. A deletion request removes the log entries of the person and removes
 * the person from the settings (userid 0). Log entries are deleted after one year by a scheduled task.
 *
 * @package    local_ltqexam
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
        $collection->add_database_table('local_ltqexam_log', [
            'attemptid' => 'privacy:metadata:log:attemptid',
            'userid' => 'privacy:metadata:log:userid',
            'kind' => 'privacy:metadata:log:kind',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');
        $collection->add_database_table('local_ltqexam_quiz', [
            'cmid' => 'privacy:metadata:quiz:cmid',
            'usermodified' => 'privacy:metadata:quiz:usermodified',
            'timemodified' => 'privacy:metadata:quiz:timemodified',
        ], 'privacy:metadata:quiz');
        return $collection;
    }

    /**
     * SQL that joins the log with the module context of the quiz.
     *
     * @return string
     */
    private static function log_join(): string {
        return 'FROM {local_ltqexam_log} l
                JOIN {quiz_attempts} qa ON qa.id = l.attemptid
                JOIN {modules} m ON m.name = :modname
                JOIN {course_modules} cm ON cm.instance = qa.quiz AND cm.module = m.id
                JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modulelevel';
    }

    /**
     * Contexts with data of a person: the module contexts of the quizzes.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT ctx.id ' . self::log_join() . ' WHERE l.userid = :userid',
            ['modname' => 'quiz', 'modulelevel' => CONTEXT_MODULE, 'userid' => $userid]
        );
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {local_ltqexam_quiz} q
               JOIN {context} ctx ON ctx.instanceid = q.cmid AND ctx.contextlevel = :modulelevel
              WHERE q.usermodified = :userid',
            ['modulelevel' => CONTEXT_MODULE, 'userid' => $userid]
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
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            'SELECT l.userid ' . self::log_join() . ' WHERE ctx.id = :contextid',
            ['modname' => 'quiz', 'modulelevel' => CONTEXT_MODULE, 'contextid' => $context->id]
        );
        $userlist->add_from_sql(
            'usermodified',
            'SELECT usermodified FROM {local_ltqexam_quiz} WHERE cmid = :cmid AND usermodified > 0',
            ['cmid' => $context->instanceid]
        );
    }

    /**
     * Ids of the attempts of a quiz module.
     *
     * @param int $cmid Course module id.
     * @return array SQL fragment with IN and its parameters, for the column attemptid.
     */
    private static function attempts_of_module(int $cmid): array {
        $sql = 'attemptid IN (SELECT qa.id
                                FROM {quiz_attempts} qa
                                JOIN {course_modules} cm ON cm.instance = qa.quiz
                                JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                               WHERE cm.id = :cmid)';
        return [$sql, ['modname' => 'quiz', 'cmid' => $cmid]];
    }

    /**
     * Export the log entries and the changed settings of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }
            [$attemptsql, $params] = self::attempts_of_module((int) $context->instanceid);
            $params['userid'] = $userid;
            $entries = [];
            $records = $DB->get_records_select(
                'local_ltqexam_log',
                "userid = :userid AND {$attemptsql}",
                $params,
                'timecreated, id'
            );
            foreach ($records as $entry) {
                $entries[] = [
                    'attemptid' => (int) $entry->attemptid,
                    'kind' => get_string('logkind_' . $entry->kind, 'local_ltqexam'),
                    'timecreated' => transform::datetime($entry->timecreated),
                ];
            }
            $subcontext = [get_string('pluginname', 'local_ltqexam')];
            if ($entries) {
                writer::with_context($context)->export_data($subcontext, (object) ['sessionlog' => $entries]);
            }
            $settings = $DB->get_record('local_ltqexam_quiz', ['cmid' => $context->instanceid, 'usermodified' => $userid]);
            if ($settings) {
                writer::with_context($context)->export_related_data($subcontext, 'settings', (object) [
                    'enabled' => transform::yesno($settings->enabled),
                    'saveinterval' => (int) $settings->saveinterval,
                    'extensionmin' => (int) $settings->extensionmin,
                    'timemodified' => transform::datetime($settings->timemodified),
                ]);
            }
        }
    }

    /**
     * Remove the data of all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }
        [$attemptsql, $params] = self::attempts_of_module((int) $context->instanceid);
        $DB->delete_records_select('local_ltqexam_log', $attemptsql, $params);
        $DB->set_field('local_ltqexam_quiz', 'usermodified', 0, ['cmid' => $context->instanceid]);
    }

    /**
     * Remove the data of one person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }
            [$attemptsql, $params] = self::attempts_of_module((int) $context->instanceid);
            $params['userid'] = $userid;
            $DB->delete_records_select('local_ltqexam_log', "userid = :userid AND {$attemptsql}", $params);
            $DB->set_field('local_ltqexam_quiz', 'usermodified', 0, [
                'cmid' => $context->instanceid,
                'usermodified' => $userid,
            ]);
        }
    }

    /**
     * Remove the data of several persons in a context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_MODULE || !$userlist->get_userids()) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        [$attemptsql, $params] = self::attempts_of_module((int) $context->instanceid);
        $DB->delete_records_select('local_ltqexam_log', "userid {$insql} AND {$attemptsql}", $params + $inparams);
        $DB->set_field_select(
            'local_ltqexam_quiz',
            'usermodified',
            0,
            "cmid = :cmid AND usermodified {$insql}",
            ['cmid' => $context->instanceid] + $inparams
        );
    }
}
