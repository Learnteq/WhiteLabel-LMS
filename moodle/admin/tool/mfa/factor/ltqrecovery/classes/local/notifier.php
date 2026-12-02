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

namespace factor_ltqrecovery\local;

/**
 * Security messages to the person over the Messaging API. Messages never contain a code.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notifier {
    /**
     * Tell the person that a code was used to sign in.
     *
     * @param \stdClass $user Person.
     * @param int $remaining Number of remaining codes.
     * @return bool Whether the message was handed to the Messaging API.
     */
    public static function code_used(\stdClass $user, int $remaining): bool {
        $a = self::placeholders($user);
        $a->remaining = $remaining;
        return self::send($user, 'codeused', 'message:codeused:subject', 'message:codeused:body', $a);
    }

    /**
     * Tell the person that a new set of codes was generated.
     *
     * @param \stdClass $user Person.
     * @param int $count Number of codes in the set.
     * @return bool Whether the message was handed to the Messaging API.
     */
    public static function codes_generated(\stdClass $user, int $count): bool {
        $a = self::placeholders($user);
        $a->count = $count;
        return self::send($user, 'codesgenerated', 'message:codesgenerated:subject', 'message:codesgenerated:body', $a);
    }

    /**
     * Common placeholders: site, time, address and link to the page of the codes.
     *
     * @param \stdClass $user Person.
     * @return \stdClass
     */
    private static function placeholders(\stdClass $user): \stdClass {
        global $SITE;
        return (object) [
            'site' => format_string($SITE->fullname, true, ['context' => \context_system::instance()]),
            'time' => userdate(time(), get_string('strftimedatetime', 'langconfig'), \core_date::get_user_timezone($user)),
            'ip' => getremoteaddr(),
            'url' => (new \moodle_url('/admin/tool/mfa/factor/ltqrecovery/codes.php'))->out(false),
        ];
    }

    /**
     * Send a message in the language of the person.
     *
     * @param \stdClass $user Person.
     * @param string $name Name of the message provider.
     * @param string $subjectkey String key of the subject.
     * @param string $bodykey String key of the text.
     * @param \stdClass $a Placeholders.
     * @return bool
     */
    private static function send(\stdClass $user, string $name, string $subjectkey, string $bodykey, \stdClass $a): bool {
        $recipient = \core_user::get_user($user->id);
        if (!$recipient || !empty($recipient->deleted)) {
            return false;
        }
        $lang = !empty($recipient->lang) ? $recipient->lang : null;
        $body = get_string_manager()->get_string($bodykey, 'factor_ltqrecovery', $a, $lang);

        $message = new \core\message\message();
        $message->component = 'factor_ltqrecovery';
        $message->name = $name;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $recipient;
        $message->subject = get_string_manager()->get_string($subjectkey, 'factor_ltqrecovery', $a, $lang);
        $message->fullmessage = $body;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html(s($body), false, false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $a->url;
        $message->contexturlname = get_string_manager()->get_string('codespage', 'factor_ltqrecovery', null, $lang);
        try {
            return (bool) message_send($message);
        } catch (\Throwable $e) {
            debugging('factor_ltqrecovery: message could not be sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }
}
