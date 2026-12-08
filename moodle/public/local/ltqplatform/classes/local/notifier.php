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

namespace local_ltqplatform\local;

/**
 * Notifications to the administration of the instance through the message API (popup and e-mail by default).
 *
 * Recipients are the site administrators and everyone with the capability local/ltqplatform:viewlimits in the
 * system context. Messages contain numbers and links of the instance only.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notifier {
    /**
     * Notify about a reached warning level of a package limit (US-E22-002 AK1).
     *
     * @param string $key Limit key.
     * @param int $level Level in percent.
     * @param int $value Usage.
     * @param int $max Limit.
     * @return bool Whether at least one message was sent.
     */
    public static function limit_reached(string $key, int $level, int $value, int $max): bool {
        $build = fn(\stdClass $user): \stdClass => (object) [
            'limit' => limits::name($key),
            'level' => $level,
            'value' => format_float($value, 0),
            'max' => format_float($max, 0),
            'site' => format_string(get_site()->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
        ];
        $identifier = $level >= 100 ? 'message_limitfull' : 'message_limitwarning';
        return self::send(
            'limitwarning',
            $build,
            $identifier,
            new \moodle_url('/local/ltqplatform/limits.php'),
            'limitspage'
        );
    }

    /**
     * Notify that the capacity planner refused an exam date or could not be reached (US-E23-014 AK2).
     *
     * @param \stdClass $reservation Record of local_ltqplatform_examres.
     * @param object $cm Course module (cm_info or record).
     * @return bool Whether at least one message was sent.
     */
    public static function exam_problem(\stdClass $reservation, object $cm): bool {
        $context = \context_module::instance($cm->id);
        $build = fn(\stdClass $user): \stdClass => (object) [
            'name' => format_string($cm->name ?? '', true, ['context' => $context, 'escape' => false]),
            'start' => userdate(
                (int) $reservation->timestart,
                get_string('strftimedatetime', 'langconfig'),
                \core_date::get_user_timezone($user)
            ),
            'participants' => (int) $reservation->participants,
            'status' => reservations::status_text($reservation, \core_date::get_user_timezone($user)),
        ];
        $identifier = $reservation->status === reservations::STATUS_REJECTED ? 'message_examrejected' : 'message_examunconfirmed';
        return self::send(
            'examcapacity',
            $build,
            $identifier,
            new \moodle_url('/course/modedit.php', ['update' => $cm->id]),
            'message_examlink'
        );
    }

    /**
     * Recipients: site administrators and holders of the capability in the system context, active accounts only.
     *
     * @return \stdClass[]
     */
    public static function recipients(): array {
        $recipients = [];
        foreach (get_admins() as $admin) {
            $recipients[$admin->id] = $admin;
        }
        $users = get_users_by_capability(\context_system::instance(), 'local/ltqplatform:viewlimits', 'u.*');
        foreach ($users as $user) {
            $recipients[$user->id] = $user;
        }
        return array_filter($recipients, fn($user) => empty($user->deleted) && empty($user->suspended));
    }

    /**
     * Send one message to every recipient, in the language and time zone of the recipient.
     *
     * @param string $provider Message provider.
     * @param callable $build Function that returns the placeholders for a recipient.
     * @param string $identifier String identifier; the subject uses the identifier with the suffix _subject.
     * @param \moodle_url $url Link of the message.
     * @param string $urlidentifier String identifier of the text of the link.
     * @return bool Whether at least one message was sent.
     */
    private static function send(
        string $provider,
        callable $build,
        string $identifier,
        \moodle_url $url,
        string $urlidentifier
    ): bool {
        $sent = false;
        foreach (self::recipients() as $user) {
            $previous = force_current_language((string) ($user->lang ?? ''));
            try {
                $a = $build($user);
                $urlname = get_string($urlidentifier, 'local_ltqplatform');
                $text = get_string($identifier, 'local_ltqplatform', $a);
                $subject = get_string($identifier . '_subject', 'local_ltqplatform', $a);
            } finally {
                force_current_language($previous);
            }
            $message = new \core\message\message();
            $message->component = 'local_ltqplatform';
            $message->name = $provider;
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $text . "\n\n" . $url->out(false);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = \html_writer::tag('p', s($text))
                . \html_writer::tag('p', \html_writer::link($url, s($urlname)));
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = $urlname;
            if (message_send($message)) {
                $sent = true;
            }
        }
        return $sent;
    }
}
