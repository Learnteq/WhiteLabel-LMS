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

namespace local_ltqcompliance\local;

use local_ltqcompliance\event\escalation_sent;
use local_ltqcompliance\event\reminder_sent;
use local_ltqcompliance\event\team_access_denied;
use local_ltqcompliance\event\team_reminder_sent;

/**
 * Reminders and escalations through the Messaging API (US-E11-004, US-E11-005, US-E11-006 AK2).
 *
 * Every notification is first claimed by a record in local_ltqcompliance_notice; the unique index on assignment,
 * kind, day and recipient rejects a second claim, so that parallel runs never send twice. A claim whose message was
 * not accepted by the Messaging API is released again, so that the next run tries again and the record only lists
 * sent notifications. When a run missed several points in time, only the nearest one is sent. Escalations are
 * collected per recipient into one message that names only the number of overdue trainings and links to the pages
 * behind the login; names of employees never leave the site by e-mail.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notifier {
    /** @var string Reminder before the deadline. */
    public const KIND_REMINDER = 'reminder';

    /** @var string First escalation level (line manager). */
    public const KIND_ESCALATION1 = 'escalation1';

    /** @var string Second escalation level (configured role). */
    public const KIND_ESCALATION2 = 'escalation2';

    /** @var string Reminder triggered by the line manager in the team view. */
    public const KIND_TEAM = 'team';

    /**
     * Claim a notification. Returns false if it was claimed before, also by a parallel run.
     *
     * @param int $asgid Assignment.
     * @param string $kind Kind.
     * @param int $offsetdays Day value.
     * @param int $recipientid Recipient, 0 for an escalation without recipient.
     * @param int $now Current time.
     * @return bool
     */
    public static function claim(int $asgid, string $kind, int $offsetdays, int $recipientid, int $now): bool {
        global $DB;
        $key = ['asgid' => $asgid, 'kind' => $kind, 'offsetdays' => $offsetdays, 'recipientid' => $recipientid];
        if ($DB->record_exists(assignment::NOTICE_TABLE, $key)) {
            return false;
        }
        try {
            $DB->insert_record(assignment::NOTICE_TABLE, (object) ($key + ['timesent' => $now]));
        } catch (\dml_write_exception $e) {
            return false;
        }
        return true;
    }

    /**
     * Release a claim after a failed delivery, so that the next run tries again.
     *
     * @param int $asgid Assignment.
     * @param string $kind Kind.
     * @param int $offsetdays Day value.
     * @param int $recipientid Recipient.
     * @return void
     */
    public static function release(int $asgid, string $kind, int $offsetdays, int $recipientid): void {
        global $DB;
        $DB->delete_records(assignment::NOTICE_TABLE, ['asgid' => $asgid, 'kind' => $kind, 'offsetdays' => $offsetdays,
            'recipientid' => $recipientid]);
    }

    /**
     * Send the due reminders to learners (US-E11-004 AK1 and AK2).
     *
     * @param int $now Current time.
     * @return int Number of sent reminders.
     */
    public static function send_reminders(int $now): int {
        global $DB;
        if (!compat::feature_enabled()) {
            return 0;
        }
        $count = 0;
        foreach (rule::get_all(true) as $rule) {
            $offsets = rule::reminder_offsets($rule);
            if (!$offsets) {
                continue;
            }
            $records = $DB->get_records_select(
                assignment::TABLE,
                'ruleid = :ruleid AND status IN (:assigned, :inprogress) AND timedue > :now AND timedue <= :limit',
                ['ruleid' => $rule->id, 'assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS,
                    'now' => $now, 'limit' => $now + (max($offsets) + 1) * DAYSECS],
                'id'
            );
            foreach ($records as $asg) {
                $offset = null;
                foreach ($offsets as $days) {
                    // The deadline is the end of its day; a reminder N days before is due from the start of the day
                    // N days before the day of the deadline.
                    if ((int) $asg->timedue - ($days + 1) * DAYSECS + 1 <= $now) {
                        $offset = $days;
                        break;
                    }
                }
                if ($offset === null || !self::claim((int) $asg->id, self::KIND_REMINDER, $offset, (int) $asg->userid, $now)) {
                    continue;
                }
                if (!self::send_reminder($asg, $rule, 'reminder')) {
                    self::release((int) $asg->id, self::KIND_REMINDER, $offset, (int) $asg->userid);
                    continue;
                }
                $count++;
                reminder_sent::create(assignment::event_data($asg, $rule, ['offsetdays' => $offset]))->trigger();
            }
        }
        return $count;
    }

    /**
     * Send one reminder to the learner of an assignment.
     *
     * @param \stdClass $asg Assignment.
     * @param \stdClass $rule Rule.
     * @param string $variant reminder or team.
     * @return bool True if the message was accepted by the Messaging API.
     */
    public static function send_reminder(\stdClass $asg, \stdClass $rule, string $variant): bool {
        global $DB;
        $user = \core_user::get_user((int) $asg->userid);
        $course = $DB->get_record('course', ['id' => $asg->courseid], 'id, fullname');
        if (!$user || !$course || !empty($user->deleted) || !empty($user->suspended)) {
            return false;
        }
        $previouslang = force_current_language($user->lang);
        try {
            $context = \context_course::instance($course->id);
            $url = new \moodle_url('/course/view.php', ['id' => $course->id]);
            $a = (object) [
                'course' => format_string($course->fullname, true, ['context' => $context]),
                'due' => userdate(
                    (int) $asg->timedue,
                    get_string('strftimedate', 'langconfig'),
                    \core_date::get_user_timezone($user)
                ),
                'url' => $url->out(false),
                'myurl' => (new \moodle_url('/local/ltqcompliance/my.php'))->out(false),
            ];
            $subject = get_string('message:' . $variant . ':subject', 'local_ltqcompliance', $a);
            $text = get_string('message:' . $variant . ':body', 'local_ltqcompliance', $a);
            $html = text_to_html(s($text), false, false, true);
            $html = str_replace(s($a->url), \html_writer::link($a->url, s($a->url)), $html);
            return self::send($user, 'reminder', $subject, $text, $html, $url, $a->course, (int) $course->id);
        } finally {
            force_current_language($previouslang);
        }
    }

    /**
     * Send a message through the Messaging API.
     *
     * @param \stdClass $user Recipient.
     * @param string $provider Message provider.
     * @param string $subject Subject.
     * @param string $text Text.
     * @param string $html HTML.
     * @param \moodle_url $url Direct link.
     * @param string $urlname Name of the link.
     * @param int $courseid Course of the message, SITEID for none.
     * @return bool
     */
    private static function send(
        \stdClass $user,
        string $provider,
        string $subject,
        string $text,
        string $html,
        \moodle_url $url,
        string $urlname,
        int $courseid
    ): bool {
        $message = new \core\message\message();
        $message->component = 'local_ltqcompliance';
        $message->name = $provider;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $text;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $html;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $urlname;
        $message->courseid = $courseid;
        return (bool) message_send($message);
    }

    /**
     * Persons with a role in the system context.
     *
     * @param int $roleid Role.
     * @return int[]
     */
    public static function role_users(int $roleid): array {
        global $DB;
        if ($roleid <= 0) {
            return [];
        }
        $ids = $DB->get_fieldset_sql(
            'SELECT DISTINCT ra.userid
               FROM {role_assignments} ra
               JOIN {user} u ON u.id = ra.userid
              WHERE ra.roleid = :roleid AND ra.contextid = :contextid AND u.deleted = 0 AND u.suspended = 0',
            ['roleid' => $roleid, 'contextid' => \context_system::instance()->id]
        );
        return array_map('intval', $ids);
    }

    /**
     * Send the due escalations, collected per recipient (US-E11-005). Needs the feature key of the escalation with a
     * valid approval (ADR-0007).
     *
     * @param int $now Current time.
     * @return int Number of sent messages.
     */
    public static function send_escalations(int $now): int {
        global $DB;
        if (!compat::escalation_enabled()) {
            return 0;
        }
        $fallback = self::role_users((int) get_config('local_ltqcompliance', 'escalationfallbackroleid'));
        $level2 = self::role_users((int) get_config('local_ltqcompliance', 'escalationroleid'));
        $buckets = [];
        foreach (rule::get_all(true) as $rule) {
            foreach (rule::escalation_levels($rule) as $level => $days) {
                // Assignments of a deleted course are withdrawn; until then they are never escalated.
                $records = $DB->get_records_select(
                    assignment::TABLE,
                    'ruleid = :ruleid AND status IN (:assigned, :inprogress, :overdue) AND timedue > 0 AND timedue <= :limit
                     AND EXISTS (SELECT 1 FROM {course} c WHERE c.id = courseid)',
                    ['ruleid' => $rule->id, 'assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS,
                        'overdue' => assignment::OVERDUE, 'limit' => $now - $days * DAYSECS],
                    'id'
                );
                $kind = $level === 1 ? self::KIND_ESCALATION1 : self::KIND_ESCALATION2;
                foreach ($records as $asg) {
                    if ($level === 1) {
                        $recipients = team::managers_of((int) $asg->userid);
                        if (!$recipients) {
                            // Marker for the report "Escalation without recipient" (US-E11-005 AK3).
                            self::claim((int) $asg->id, $kind, $days, 0, $now);
                            $recipients = $fallback;
                        }
                    } else {
                        $recipients = $level2;
                    }
                    $claimed = 0;
                    foreach ($recipients as $recipientid) {
                        if (
                            $recipientid !== (int) $asg->userid
                                && self::claim((int) $asg->id, $kind, $days, $recipientid, $now)
                        ) {
                            $buckets[$recipientid][$level][] = [$asg, $days];
                            $claimed++;
                        }
                    }
                    if ($claimed > 0) {
                        escalation_sent::create(assignment::event_data($asg, $rule, [
                            'level' => $level,
                            'recipientcount' => $claimed,
                        ]))->trigger();
                    }
                }
            }
        }
        $sent = 0;
        foreach ($buckets as $recipientid => $levels) {
            foreach ($levels as $level => $items) {
                if (self::send_escalation((int) $recipientid, (int) $level, count($items))) {
                    $sent++;
                    continue;
                }
                // Not delivered: release the claims of the bundle, so that the next run tries again.
                $kind = (int) $level === 1 ? self::KIND_ESCALATION1 : self::KIND_ESCALATION2;
                foreach ($items as [$asg, $days]) {
                    self::release((int) $asg->id, $kind, (int) $days, (int) $recipientid);
                }
            }
        }
        return $sent;
    }

    /**
     * Send one collected escalation. The message names only the number of overdue trainings and links to the team
     * view (level 1) or the overview of overdue assignments (level 2); names are shown only there after login
     * (data minimisation, QA-K0.1.0-012).
     *
     * @param int $recipientid Recipient.
     * @param int $level Escalation level.
     * @param int $count Number of overdue assignments.
     * @return bool
     */
    private static function send_escalation(int $recipientid, int $level, int $count): bool {
        $user = \core_user::get_user($recipientid);
        if (!$user || !empty($user->deleted)) {
            return false;
        }
        $previouslang = force_current_language($user->lang);
        try {
            if ($level === 1) {
                $url = new \moodle_url('/local/ltqcompliance/team.php');
                $urlname = get_string('teamview', 'local_ltqcompliance');
            } else {
                $url = new \moodle_url('/local/ltqcompliance/assignments.php', ['status' => assignment::OVERDUE]);
                $urlname = get_string('assignments', 'local_ltqcompliance');
            }
            $a = (object) ['count' => $count, 'level' => $level, 'url' => $url->out(false)];
            $subject = get_string('message:escalation:subject', 'local_ltqcompliance', $a);
            $text = get_string('message:escalation:body', 'local_ltqcompliance', $a);
            $html = text_to_html(s($text), false, false, true);
            $html = str_replace(s($a->url), \html_writer::link($a->url, s($a->url)), $html);
            return self::send($user, 'escalation', $subject, $text, $html, $url, $urlname, SITEID);
        } finally {
            force_current_language($previouslang);
        }
    }

    /**
     * Remind the overdue and soon due members of the team of a line manager (US-E11-006 AK2 and AK5).
     *
     * @param int $managerid Line manager.
     * @param int|null $userid Only this member, null for all.
     * @param int $now Current time.
     * @return int Number of sent reminders.
     * @throws \moodle_exception notinteam if the person does not belong to the team; the attempt is logged.
     */
    public static function remind_team(int $managerid, ?int $userid, int $now): int {
        global $DB;
        $members = team::members_of($managerid);
        if ($userid !== null && !in_array($userid, $members, true)) {
            team_access_denied::create([
                'context' => \context_system::instance(),
                'relateduserid' => $userid,
                'other' => ['action' => 'remind'],
            ])->trigger();
            throw new \moodle_exception('error:notinteam', 'local_ltqcompliance');
        }
        $targets = $userid !== null ? [$userid] : $members;
        if (!$targets) {
            return 0;
        }
        $days = max(0, (int) (get_config('local_ltqcompliance', 'teamreminddays') ?: 14));
        [$in, $params] = $DB->get_in_or_equal($targets, SQL_PARAMS_NAMED);
        $params += ['assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS,
            'overdue' => assignment::OVERDUE, 'overdue2' => assignment::OVERDUE, 'limit' => $now + $days * DAYSECS];
        $records = $DB->get_records_select(
            assignment::TABLE,
            "userid {$in} AND status IN (:assigned, :inprogress, :overdue)
                 AND (status = :overdue2 OR (timedue > 0 AND timedue <= :limit))",
            $params,
            'id'
        );
        $rules = rule::get_all(true);
        $day = intdiv($now, DAYSECS);
        $count = 0;
        foreach ($records as $asg) {
            $rule = $rules[$asg->ruleid] ?? null;
            if (!$rule || !self::claim((int) $asg->id, self::KIND_TEAM, $day, (int) $asg->userid, $now)) {
                continue;
            }
            if (!self::send_reminder($asg, $rule, 'team')) {
                self::release((int) $asg->id, self::KIND_TEAM, $day, (int) $asg->userid);
                continue;
            }
            $count++;
            team_reminder_sent::create(assignment::event_data($asg, $rule, []))->trigger();
        }
        return $count;
    }
}
