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

namespace local_ltqa11y\local;

/**
 * Notifications about reports of barriers.
 *
 * - Persons responsible (capability local/ltqa11y:managereports in the system context, else the main admin) get the
 *   message newreport over the Messaging API; the optional address of the setting notifyemail gets an e-mail. When
 *   the site limit of reports without login is passed, one bundled message replaces the single messages for the rest
 *   of the hour (spam_guard::notification_mode).
 * - The reporting person gets the confirmation of receipt with the reference number at once (US-E18-006 AK2) and,
 *   when the handling person chooses so, status and answer: to an e-mail address given in the form by e-mail of the
 *   core, else to the reporting account over the Messaging API. Anonymous reports without contact get the reference
 *   number only on the screen. An address without account gets at most one confirmation of receipt per day, and the
 *   name entered in the form is never used in the header of the e-mail (QA-Y0.1.0-002).
 *
 * Messages to the reporting person never contain the description; the contact details are never sent to anybody but
 * the reporting person.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notifier {
    /**
     * Persons responsible for reports.
     *
     * @return \stdClass[]
     */
    public static function recipients(): array {
        $users = get_users_by_capability(\context_system::instance(), 'local/ltqa11y:managereports', 'u.*', 'u.id ASC');
        $users = array_filter($users, fn(\stdClass $user): bool => empty($user->deleted) && empty($user->suspended));
        if (!$users) {
            $admin = get_admin();
            $users = $admin ? [$admin->id => $admin] : [];
        }
        return array_values($users);
    }

    /**
     * Notify the persons responsible and confirm the receipt to the reporting person.
     *
     * @param \stdClass $report Report.
     * @param string $mode Notification of the persons responsible: single, bundle or none.
     * @return int Number of messages and e-mails handed to the core.
     */
    public static function report_received(\stdClass $report, string $mode = 'single'): int {
        $sent = 0;
        if ($mode !== 'none') {
            $bundle = $mode === 'bundle';
            $subjectkey = $bundle ? 'message:many:subject' : 'message:newreport:subject';
            $bodykey = $bundle ? 'message:many:body' : 'message:newreport:body';
            $listurl = $bundle ? new \moodle_url('/local/ltqa11y/reports.php')
                : new \moodle_url('/local/ltqa11y/manage.php', ['id' => $report->id]);
            foreach (self::recipients() as $recipient) {
                $lang = !empty($recipient->lang) ? $recipient->lang : null;
                $a = self::placeholders($report, $lang);
                $a->url = $listurl->out(false);
                $sent += (int) self::message(
                    $recipient,
                    'newreport',
                    $subjectkey,
                    $bodykey,
                    $a,
                    $listurl,
                    'message:newreport:link'
                );
            }
            $notifyemail = trim((string) get_config('local_ltqa11y', 'notifyemail'));
            if ($notifyemail !== '' && validate_email($notifyemail)) {
                $a = self::placeholders($report, null);
                $a->url = $listurl->out(false);
                $sent += (int) self::email($notifyemail, null, $subjectkey, $bodykey, $a);
            }
        }
        // Above the site limit no confirmation is mailed either: the addresses are chosen by the sender of the form, and
        // rotating networks would otherwise turn the form into a mass mailer. The number is shown on the screen.
        if ($mode === 'single') {
            $sent += (int) self::to_reporter($report, 'reportreceived', 'message:received:subject', 'message:received:body');
        }
        return $sent;
    }

    /**
     * Send status and answer of a report to the reporting person.
     *
     * @param \stdClass $report Report.
     * @return bool Whether a message or e-mail was handed to the core.
     */
    public static function report_updated(\stdClass $report): bool {
        return self::to_reporter($report, 'reportupdated', 'message:updated:subject', 'message:updated:body');
    }

    /**
     * Message or e-mail to the reporting person.
     *
     * @param \stdClass $report Report.
     * @param string $provider Message provider.
     * @param string $subjectkey String key of the subject.
     * @param string $bodykey String key of the text.
     * @return bool
     */
    private static function to_reporter(\stdClass $report, string $provider, string $subjectkey, string $bodykey): bool {
        if (!empty($report->contactemail)) {
            if ($provider === 'reportreceived' && !spam_guard::allow_confirmation_mail((string) $report->contactemail)) {
                return false;
            }
            $lang = !empty($report->lang) ? $report->lang : null;
            return self::email(
                $report->contactemail,
                $lang,
                $subjectkey,
                $bodykey,
                self::placeholders($report, $lang)
            );
        }
        if (!empty($report->userid)) {
            $user = \core_user::get_user((int) $report->userid);
            if (!$user || !empty($user->deleted)) {
                return false;
            }
            $lang = !empty($user->lang) ? $user->lang : null;
            return self::message(
                $user,
                $provider,
                $subjectkey,
                $bodykey,
                self::placeholders($report, $lang),
                new \moodle_url('/local/ltqa11y/report.php'),
                'reportbarrier'
            );
        }
        return false;
    }

    /**
     * Placeholders of the texts.
     *
     * @param \stdClass $report Report.
     * @param string|null $lang Language of the recipient.
     * @return \stdClass
     */
    private static function placeholders(\stdClass $report, ?string $lang): \stdClass {
        global $SITE;
        $sm = get_string_manager();
        return (object) [
            'site' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            'reference' => $report->reference,
            'page' => $report->url ?: $sm->get_string('pageunknown', 'local_ltqa11y', null, $lang),
            'description' => report::description_text($report),
            'status' => $sm->get_string('status:' . $report->status, 'local_ltqa11y', null, $lang),
            'resolution' => $report->resolution !== null && $report->resolution !== ''
                ? $report->resolution : $sm->get_string('noanswer', 'local_ltqa11y', null, $lang),
            'contact' => $sm->get_string(
                !empty($report->contactemail) || !empty($report->userid) ? 'yes' : 'no',
                'core',
                null,
                $lang
            ),
            'url' => '',
        ];
    }

    /**
     * Send a message over the Messaging API.
     *
     * @param \stdClass $user Recipient.
     * @param string $provider Message provider.
     * @param string $subjectkey String key of the subject.
     * @param string $bodykey String key of the text.
     * @param \stdClass $a Placeholders.
     * @param \moodle_url $url Link of the message.
     * @param string $linkkey String key of the link name.
     * @return bool
     */
    private static function message(
        \stdClass $user,
        string $provider,
        string $subjectkey,
        string $bodykey,
        \stdClass $a,
        \moodle_url $url,
        string $linkkey
    ): bool {
        $sm = get_string_manager();
        $lang = !empty($user->lang) ? $user->lang : null;
        $body = $sm->get_string($bodykey, 'local_ltqa11y', $a, $lang);
        $message = new \core\message\message();
        $message->component = 'local_ltqa11y';
        $message->name = $provider;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $sm->get_string($subjectkey, 'local_ltqa11y', $a, $lang);
        $message->fullmessage = $body;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html(s($body), false, false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $sm->get_string($linkkey, 'local_ltqa11y', null, $lang);
        try {
            return (bool) message_send($message);
        } catch (\Throwable $e) {
            debugging('local_ltqa11y: message could not be sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Send an e-mail to an address without account with the mail function of the core. The header of the e-mail
     * carries no name of the recipient, so that text entered in the form never appears there.
     *
     * @param string $email Address.
     * @param string|null $lang Language of the text.
     * @param string $subjectkey String key of the subject.
     * @param string $bodykey String key of the text.
     * @param \stdClass $a Placeholders.
     * @return bool
     */
    private static function email(
        string $email,
        ?string $lang,
        string $subjectkey,
        string $bodykey,
        \stdClass $a
    ): bool {
        $sm = get_string_manager();
        $recipient = clone \core_user::get_noreply_user();
        $recipient->id = \core_user::NOREPLY_USER;
        $recipient->email = $email;
        $recipient->firstname = '';
        $recipient->lastname = '';
        $recipient->firstnamephonetic = '';
        $recipient->lastnamephonetic = '';
        $recipient->middlename = '';
        $recipient->alternatename = '';
        $recipient->mailformat = 1;
        $recipient->emailstop = 0;
        $recipient->auth = 'manual';
        $recipient->suspended = 0;
        $recipient->deleted = 0;
        $body = $sm->get_string($bodykey, 'local_ltqa11y', $a, $lang);
        try {
            return (bool) email_to_user(
                $recipient,
                \core_user::get_noreply_user(),
                $sm->get_string($subjectkey, 'local_ltqa11y', $a, $lang),
                $body,
                text_to_html(s($body), false, false, true)
            );
        } catch (\Throwable $e) {
            debugging('local_ltqa11y: e-mail could not be sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }
}
