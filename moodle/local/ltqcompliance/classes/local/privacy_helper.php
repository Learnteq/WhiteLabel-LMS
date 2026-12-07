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

/**
 * Removal of personal data, shared by the privacy provider and the hook before_user_deleted.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class privacy_helper {
    /**
     * Delete the assignments of a person with history and notifications, remove the person as editor of rules and
     * history records and as recipient of escalations.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function delete_user(int $userid): void {
        global $DB;
        $asgids = $DB->get_fieldset_select(assignment::TABLE, 'id', 'userid = :userid', ['userid' => $userid]);
        foreach (array_chunk($asgids, 500) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $DB->delete_records_select(assignment::NOTICE_TABLE, "asgid {$in}", $params);
            $DB->delete_records_select(assignment::HIST_TABLE, "asgid {$in}", $params);
        }
        $DB->delete_records(assignment::TABLE, ['userid' => $userid]);
        $DB->delete_records(assignment::NOTICE_TABLE, ['recipientid' => $userid]);
        $DB->set_field(assignment::HIST_TABLE, 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field(rule::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
    }

    /**
     * Delete all assignments, history and notifications (deletion of the system context).
     *
     * @return void
     */
    public static function delete_all(): void {
        global $DB;
        $DB->delete_records(assignment::NOTICE_TABLE);
        $DB->delete_records(assignment::HIST_TABLE);
        $DB->delete_records(assignment::TABLE);
        $DB->set_field_select(rule::TABLE, 'usermodified', 0, 'usermodified > 0');
    }
}
