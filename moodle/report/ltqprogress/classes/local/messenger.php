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

namespace report_ltqprogress\local;

/**
 * Sends one message to several participants of the report with the messaging of the core (US-E10-002 AK2).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class messenger {
    /**
     * Whether the current person may message several participants of the course at once: messaging is on and the
     * capabilities of the core for messages and for bulk messages in the course are given.
     *
     * @param \context $context Context of the course.
     * @return bool
     */
    public static function can_message(\context $context): bool {
        global $CFG;
        return !empty($CFG->messaging)
            && has_capability('moodle/site:sendmessage', \context_system::instance())
            && has_capability('moodle/course:bulkmessaging', $context);
    }

    /**
     * Reduce a list of user ids to participants the current person sees in the report of the course.
     *
     * @param \stdClass $course Course.
     * @param int[] $userids Requested user ids.
     * @return \stdClass[] User records indexed by user id, in the order of the report.
     */
    public static function recipients(\stdClass $course, array $userids): array {
        return array_intersect_key(collector::participants($course), array_flip(array_map('intval', $userids)));
    }

    /**
     * Send a plain text message from the current person to every recipient. The core decides per recipient whether
     * the message is allowed (blocked contacts, privacy settings of the recipient).
     *
     * @param \stdClass $course Course.
     * @param int[] $userids Recipients; ids outside the report are ignored.
     * @param string $text Message.
     * @return array Number of sent messages (sent) and names of the recipients the core refused (refused).
     * @throws \required_capability_exception Without the capabilities for bulk messages.
     */
    public static function send(\stdClass $course, array $userids, string $text): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/message/lib.php');
        $context = \context_course::instance($course->id);
        if (empty($CFG->messaging)) {
            throw new \moodle_exception('disabled', 'message');
        }
        require_capability('moodle/site:sendmessage', \context_system::instance());
        require_capability('moodle/course:bulkmessaging', $context);

        $viewfullnames = has_capability('moodle/site:viewfullnames', $context);
        $sent = 0;
        $refused = [];
        foreach (self::recipients($course, $userids) as $userid => $participant) {
            $recipient = \core_user::get_user($userid);
            if (
                !$recipient || !\core_message\api::can_send_message($userid, $USER->id)
                || !message_post_message($USER, $recipient, $text, FORMAT_PLAIN)
            ) {
                $refused[] = fullname($participant, $viewfullnames);
                continue;
            }
            $sent++;
        }
        return ['sent' => $sent, 'refused' => $refused];
    }
}
