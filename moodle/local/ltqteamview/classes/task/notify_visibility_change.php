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

namespace local_ltqteamview\task;

use local_ltqteamview\api\relations;
use local_ltqteamview\local\compat;

/**
 * Adhoc task: notice in the notification centre to every active person with a line manager that what line managers see
 * has changed (US-E10-013 AK2). Queued by the observers of the console; duplicates of one request are merged.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notify_visibility_change extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:notify', 'local_ltqteamview');
    }

    /**
     * Send the notices; does nothing with the key transparency off.
     *
     * @return void
     */
    public function execute() {
        global $DB;
        if (!compat::transparency_enabled()) {
            return;
        }
        $roleid = relations::role_id();
        if ($roleid === 0) {
            return;
        }
        $recipients = $DB->get_recordset_sql(
            'SELECT DISTINCT ctx.instanceid AS id
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
               JOIN {user} u ON u.id = ctx.instanceid
               JOIN {user} m ON m.id = ra.userid
              WHERE ctx.contextlevel = :level AND ra.roleid = :roleid AND u.deleted = 0 AND u.suspended = 0
                AND m.deleted = 0 AND m.suspended = 0 AND m.id <> u.id',
            ['level' => CONTEXT_USER, 'roleid' => $roleid]
        );
        $sent = 0;
        foreach ($recipients as $record) {
            if (self::send((int) $record->id)) {
                $sent++;
            }
        }
        $recipients->close();
        mtrace("local_ltqteamview: visibility notices sent: {$sent}");
    }

    /**
     * Send the notice to one person in the language of the person.
     *
     * @param int $userid Person.
     * @return bool
     */
    public static function send(int $userid): bool {
        $user = \core_user::get_user($userid);
        if (!$user || !empty($user->deleted) || !empty($user->suspended)) {
            return false;
        }
        $previous = force_current_language($user->lang);
        try {
            $url = new \moodle_url('/local/ltqteamview/visibility.php');
            $subject = get_string('message:visibilitychanged:subject', 'local_ltqteamview');
            $text = get_string('message:visibilitychanged:body', 'local_ltqteamview', $url->out(false));
            $message = new \core\message\message();
            $message->component = 'local_ltqteamview';
            $message->name = 'visibilitychanged';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $text;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html(s($text), false, false, true);
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('whoseesmydata', 'local_ltqteamview');
            $message->courseid = SITEID;
            return (bool) message_send($message);
        } finally {
            force_current_language($previous);
        }
    }
}
