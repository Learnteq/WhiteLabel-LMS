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

namespace local_ltqcompliance\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\notifier;
use local_ltqcompliance\local\privacy_helper;
use local_ltqcompliance\local\rule;

/**
 * Privacy provider of local_ltqcompliance (patterns P2 and P5; 05, section 9.3; 07, section 5).
 *
 * Assignments, their history and the notifications are evidence of mandatory trainings (for example occupational
 * safety). They belong to the system context. The export contains all own assignments with history and reminders,
 * the escalations a person received (without data of other persons) and the rules and history records the person
 * changed. A deletion request removes the assignments with history and notifications and sets the editor fields to 0.
 * Evidence duties of the customer are handled before the approval of the request in the data registry of the core
 * (retention period and approval by the data protection officer); without a request, ended evidence is deleted after
 * the retention period (setting retention, default three years after the end). The setting retiredvalues (from
 * 0.1.1 on) holds the value of the matching column (user name, ID number or e-mail address) of deleted line managers
 * with the time of deletion, only to keep an account created later from inheriting the team; the scheduled task
 * sync_assignments removes a value as soon as no profile field names it any longer, the uninstallation removes the
 * setting (QA-K0.1.1-007). It is configuration, not data of a person who still has an account.
 *
 * @package    local_ltqcompliance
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
        $collection->add_database_table('local_ltqcompliance_rule', [
            'usermodified' => 'privacy:metadata:rule:usermodified',
            'timemodified' => 'privacy:metadata:rule:timemodified',
        ], 'privacy:metadata:rule');
        $collection->add_database_table('local_ltqcompliance_asg', [
            'userid' => 'privacy:metadata:asg:userid',
            'courseid' => 'privacy:metadata:asg:courseid',
            'cycle' => 'privacy:metadata:asg:cycle',
            'status' => 'privacy:metadata:asg:status',
            'timeassigned' => 'privacy:metadata:asg:timeassigned',
            'timedue' => 'privacy:metadata:asg:timedue',
            'timecompleted' => 'privacy:metadata:asg:timecompleted',
            'timeexpires' => 'privacy:metadata:asg:timeexpires',
            'timewithdrawn' => 'privacy:metadata:asg:timewithdrawn',
            'completionsource' => 'privacy:metadata:asg:completionsource',
            'evidencecomponent' => 'privacy:metadata:asg:evidencecomponent',
            'evidenceitemid' => 'privacy:metadata:asg:evidenceitemid',
        ], 'privacy:metadata:asg');
        $collection->add_database_table('local_ltqcompliance_hist', [
            'userid' => 'privacy:metadata:hist:userid',
            'status' => 'privacy:metadata:hist:status',
            'timedue' => 'privacy:metadata:hist:timedue',
            'timeexpires' => 'privacy:metadata:hist:timeexpires',
            'validfrom' => 'privacy:metadata:hist:validfrom',
            'validto' => 'privacy:metadata:hist:validto',
            'cause' => 'privacy:metadata:hist:cause',
            'note' => 'privacy:metadata:hist:note',
            'usermodified' => 'privacy:metadata:hist:usermodified',
        ], 'privacy:metadata:hist');
        $collection->add_database_table('local_ltqcompliance_notice', [
            'kind' => 'privacy:metadata:notice:kind',
            'offsetdays' => 'privacy:metadata:notice:offsetdays',
            'recipientid' => 'privacy:metadata:notice:recipientid',
            'timesent' => 'privacy:metadata:notice:timesent',
        ], 'privacy:metadata:notice');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        $collection->add_subsystem_link('core_enrol', [], 'privacy:metadata:core_enrol');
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
        if (
            $DB->record_exists(assignment::TABLE, ['userid' => $userid])
                || $DB->record_exists(assignment::NOTICE_TABLE, ['recipientid' => $userid])
                || $DB->record_exists(assignment::HIST_TABLE, ['usermodified' => $userid])
                || $DB->record_exists(rule::TABLE, ['usermodified' => $userid])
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
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ltqcompliance_asg}', []);
        $userlist->add_from_sql('recipientid', 'SELECT recipientid FROM {local_ltqcompliance_notice} WHERE recipientid > 0', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_ltqcompliance_hist} WHERE usermodified > 0', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_ltqcompliance_rule} WHERE usermodified > 0', []);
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
            $assignments = [];
            $records = $DB->get_records_sql(
                'SELECT a.*, r.name AS rulename, c.fullname AS coursename
                   FROM {local_ltqcompliance_asg} a
              LEFT JOIN {local_ltqcompliance_rule} r ON r.id = a.ruleid
              LEFT JOIN {course} c ON c.id = a.courseid
                  WHERE a.userid = :userid
               ORDER BY a.id',
                ['userid' => $userid]
            );
            foreach ($records as $asg) {
                $history = [];
                foreach ($DB->get_records(assignment::HIST_TABLE, ['asgid' => $asg->id], 'validfrom, id') as $hist) {
                    $history[] = [
                        'status' => $hist->status,
                        'timedue' => $hist->timedue ? transform::datetime($hist->timedue) : '',
                        'timeexpires' => $hist->timeexpires ? transform::datetime($hist->timeexpires) : '',
                        'validfrom' => transform::datetime($hist->validfrom),
                        'validto' => $hist->validto ? transform::datetime($hist->validto) : '',
                        'cause' => $hist->cause,
                        'note' => (string) $hist->note,
                    ];
                }
                $notices = [];
                $escalations = [];
                $all = $DB->get_records(assignment::NOTICE_TABLE, ['asgid' => $asg->id], 'id');
                foreach ($all as $notice) {
                    if ((int) $notice->recipientid === $userid) {
                        $notices[] = [
                            'kind' => $notice->kind,
                            'offsetdays' => (int) $notice->offsetdays,
                            'timesent' => transform::datetime($notice->timesent),
                        ];
                        continue;
                    }
                    if (!in_array($notice->kind, [notifier::KIND_ESCALATION1, notifier::KIND_ESCALATION2], true)) {
                        continue;
                    }
                    // Escalations about the person: kind of recipient, never the recipient (Art. 15 (1) c GDPR).
                    $escalations[] = [
                        'kind' => $notice->kind,
                        'level' => $notice->kind === notifier::KIND_ESCALATION1 ? 1 : 2,
                        'offsetdays' => (int) $notice->offsetdays,
                        'recipient' => self::recipient_category($notice, $all),
                        'timesent' => transform::datetime($notice->timesent),
                    ];
                }
                $assignments[] = [
                    'training' => (string) $asg->rulename,
                    'course' => (string) $asg->coursename,
                    'cycle' => (int) $asg->cycle,
                    'status' => $asg->status,
                    'timeassigned' => transform::datetime($asg->timeassigned),
                    'timedue' => $asg->timedue ? transform::datetime($asg->timedue) : '',
                    'timecompleted' => $asg->timecompleted ? transform::datetime($asg->timecompleted) : '',
                    'timeexpires' => $asg->timeexpires ? transform::datetime($asg->timeexpires) : '',
                    'timewithdrawn' => $asg->timewithdrawn ? transform::datetime($asg->timewithdrawn) : '',
                    'completionsource' => (string) $asg->completionsource,
                    'evidencecomponent' => (string) $asg->evidencecomponent,
                    'evidenceitemid' => (int) $asg->evidenceitemid,
                    'history' => $history,
                    'notifications' => $notices,
                    'escalations' => $escalations,
                ];
            }
            $received = [];
            $sql = 'SELECT n.* FROM {local_ltqcompliance_notice} n
                      JOIN {local_ltqcompliance_asg} a ON a.id = n.asgid
                     WHERE n.recipientid = :userid AND a.userid <> :self ORDER BY n.id';
            foreach ($DB->get_records_sql($sql, ['userid' => $userid, 'self' => $userid]) as $notice) {
                $received[] = [
                    'kind' => $notice->kind,
                    'offsetdays' => (int) $notice->offsetdays,
                    'timesent' => transform::datetime($notice->timesent),
                ];
            }
            $changed = [];
            foreach ($DB->get_records(assignment::HIST_TABLE, ['usermodified' => $userid], 'id') as $hist) {
                $changed[] = [
                    'status' => $hist->status,
                    'cause' => $hist->cause,
                    'note' => (string) $hist->note,
                    'validfrom' => transform::datetime($hist->validfrom),
                ];
            }
            $rules = [];
            foreach ($DB->get_records(rule::TABLE, ['usermodified' => $userid], 'id') as $item) {
                $rules[] = [
                    'name' => $item->name,
                    'idnumber' => $item->idnumber,
                    'timemodified' => transform::datetime($item->timemodified),
                ];
            }
            if ($assignments || $received || $changed || $rules) {
                writer::with_context($context)->export_data([get_string('pluginname', 'local_ltqcompliance')], (object) [
                    'assignments' => $assignments,
                    'escalationsreceived' => $received,
                    'changesmade' => $changed,
                    'ruleschanged' => $rules,
                ]);
            }
        }
    }

    /**
     * Kind of recipient of an escalation about a person, without naming the recipient.
     *
     * @param \stdClass $notice Notification.
     * @param \stdClass[] $all All notifications of the assignment.
     * @return string
     */
    private static function recipient_category(\stdClass $notice, array $all): string {
        if ((int) $notice->recipientid === 0) {
            return get_string('privacy:recipient:none', 'local_ltqcompliance');
        }
        if ($notice->kind === notifier::KIND_ESCALATION2) {
            return get_string('privacy:recipient:escalationrole', 'local_ltqcompliance');
        }
        foreach ($all as $other) {
            if (
                (int) $other->recipientid === 0 && $other->kind === $notice->kind
                    && (int) $other->offsetdays === (int) $notice->offsetdays
            ) {
                return get_string('privacy:recipient:fallbackrole', 'local_ltqcompliance');
            }
        }
        return get_string('privacy:recipient:manager', 'local_ltqcompliance');
    }

    /**
     * Remove the data of all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            privacy_helper::delete_all();
        }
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
                privacy_helper::delete_user((int) $contextlist->get_user()->id);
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
            privacy_helper::delete_user((int) $userid);
        }
    }
}
