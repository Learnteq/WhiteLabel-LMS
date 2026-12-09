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
 * Public interface for other plugins: validity of the evidence of a mandatory training and the current mandatory
 * trainings of persons with state and deadline.
 *
 * Prepared for US-E11-007 (certificate with valid-until date): local_ltqpdfua or a certificate element of
 * mod_customcert can read the date without depending on the tables of this plugin. local_ltqteamview reads the
 * mandatory trainings of a team through get_team_assignments() (OP-7.Z02, US-E10-003 AK1).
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

    /** @var string[] States that get_team_assignments() reports, overdue as shown (effective state). */
    public const TEAM_STATUSES = [assignment::ASSIGNED, assignment::INPROGRESS, assignment::COMPLETED, assignment::OVERDUE];

    /**
     * Current mandatory trainings of persons: the latest cycle per rule and person with state and deadline
     * (OP-7.Z02). Withdrawn assignments are left out; an open assignment with a passed deadline is reported as overdue
     * even before the scheduled task marked it. Expired evidence (state expired, or completed with a passed end of
     * validity before the scheduled task starts the next cycle) is reported as overdue with the end of validity as
     * deadline, so that the training never looks completed (QA-K0.1.1-005). Only the fields the team view needs are
     * returned (QA-K0.1.1-004, data minimisation): no completion or expiry dates, grades, attempts or access times.
     * The method checks no capability and no approval: the caller shows the data only to persons allowed to see them
     * and only the fields of its own approval, which must cover the mandatory trainings of this plugin. With the
     * plugin switched off in the control console the result is empty.
     *
     * @param int[] $userids Persons.
     * @param int $now Current time.
     * @return array List of arrays with userid, courseid, ruleid, status (assigned, inprogress, completed, overdue)
     *     and timedue (0 without deadline), ordered by person, course and rule. A course can appear once per rule.
     * @since local_ltqcompliance 0.1.1
     */
    public static function get_team_assignments(array $userids, int $now): array {
        global $DB;
        $userids = array_values(array_unique(array_filter(array_map('intval', $userids), fn(int $id) => $id > 0)));
        if (!$userids || !compat::feature_enabled()) {
            return [];
        }
        $result = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'u');
            [$in2, $params2] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'm');
            $records = $DB->get_recordset_sql(
                "SELECT a.id, a.userid, a.courseid, a.ruleid, a.cycle, a.status, a.timedue, a.timeexpires
                   FROM {" . assignment::TABLE . "} a
                   JOIN (SELECT ruleid, userid, MAX(cycle) AS maxcycle
                           FROM {" . assignment::TABLE . "}
                          WHERE userid {$in2}
                       GROUP BY ruleid, userid) m ON m.ruleid = a.ruleid AND m.userid = a.userid AND m.maxcycle = a.cycle
                  WHERE a.userid {$in}
               ORDER BY a.userid, a.courseid, a.ruleid",
                $params + $params2
            );
            foreach ($records as $asg) {
                $status = assignment::effective_status($asg, $now);
                $timedue = (int) $asg->timedue;
                $expires = (int) $asg->timeexpires;
                if ($status === assignment::EXPIRED || ($status === assignment::COMPLETED && $expires > 0 && $expires <= $now)) {
                    // Expired evidence: due again since the end of validity, until the next cycle replaces it.
                    $status = assignment::OVERDUE;
                    $timedue = $expires;
                }
                if (!in_array($status, self::TEAM_STATUSES, true)) {
                    continue;
                }
                $result[] = [
                    'userid' => (int) $asg->userid,
                    'courseid' => (int) $asg->courseid,
                    'ruleid' => (int) $asg->ruleid,
                    'status' => $status,
                    'timedue' => $timedue,
                ];
            }
            $records->close();
        }
        return $result;
    }
}
