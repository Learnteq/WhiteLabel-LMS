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

namespace local_ltqcompliance;

use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;

/**
 * Public interface for other plugins: validity of the evidence of a mandatory training.
 *
 * Prepared for US-E11-007 (certificate with valid-until date): local_ltqpdfua or a certificate element of
 * mod_customcert can read the date without depending on the tables of this plugin.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class api {
    /**
     * Validity of the latest completion of a person in a course of a mandatory training.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @return array|null Keys validuntil (0 without cycle), valid (bool), timecompleted, evidencecomponent and
     *     evidenceitemid; null if the person has no completed mandatory training in the course.
     */
    public static function get_validity(int $userid, int $courseid): ?array {
        global $DB;
        $records = $DB->get_records_select(
            assignment::TABLE,
            'userid = :userid AND courseid = :courseid AND timecompleted > 0',
            ['userid' => $userid, 'courseid' => $courseid],
            'timecompleted DESC, id DESC',
            '*',
            0,
            1
        );
        if (!$records) {
            return null;
        }
        $asg = reset($records);
        $expires = (int) $asg->timeexpires;
        return [
            'validuntil' => $expires,
            'valid' => $asg->status === assignment::COMPLETED && ($expires === 0 || $expires > compat::now()),
            'timecompleted' => (int) $asg->timecompleted,
            'evidencecomponent' => (string) $asg->evidencecomponent,
            'evidenceitemid' => (int) $asg->evidenceitemid,
        ];
    }
}
