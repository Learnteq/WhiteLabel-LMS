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

namespace block_ltqgrading\local\source;

/**
 * Open grading of quizzes (mod_quiz): finished attempts with questions that must be graded by hand.
 *
 * The quiz leaves the total of an attempt empty (quiz_attempts.sumgrades null) while a question of the finished
 * attempt still needs grading; each such attempt counts once. Previews of teachers are not counted.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz extends source {
    /** @var string State of a finished attempt (quiz_attempt::FINISHED). */
    private const STATE_FINISHED = 'finished';

    /**
     * Name of the activity module.
     *
     * @return string
     */
    public function get_modname(): string {
        return 'quiz';
    }

    /**
     * Capability that allows grading.
     *
     * @return string
     */
    public function get_capability(): string {
        return 'mod/quiz:grade';
    }

    /**
     * Unit of the count.
     *
     * @return string
     */
    public function get_unit(): string {
        return self::UNIT_ATTEMPTS;
    }

    /**
     * Attempts of quizzes that need grading, in one query.
     *
     * @param int[] $cmids Course modules the grader may grade and see.
     * @param int[] $restrictedcmids Course modules among them in which the grader sees only own groups.
     * @param int $userid Grader.
     * @return array Course module id to name, count, oldest and timedue.
     */
    public function count_open(array $cmids, array $restrictedcmids, int $userid): array {
        global $DB;
        if (!$cmids) {
            return [];
        }
        [$where, $params] = $this->open_sql($cmids, $restrictedcmids, $userid);
        $sql = "SELECT cm.id AS cmid, q.name, COUNT(1) AS opencount, MIN(qa.timefinish) AS oldest, MAX(q.timeclose) AS timedue
                  FROM {course_modules} cm
                  JOIN {quiz} q ON q.id = cm.instance
                  JOIN {quiz_attempts} qa ON qa.quiz = q.id
                 WHERE {$where}
              GROUP BY cm.id, q.name";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $result[(int) $row->cmid] = [
                'name' => (string) $row->name,
                'count' => (int) $row->opencount,
                'oldest' => (int) $row->oldest,
                'timedue' => (int) $row->timedue,
            ];
        }
        return $result;
    }

    /**
     * Manual grading report of the quiz with the question of the oldest open attempt that needs grading, oldest
     * attempts first; the overview of the report if nothing is open.
     *
     * @param \cm_info $cm Course module.
     * @param bool $restricted Whether the grader sees only own groups.
     * @param int $userid Grader.
     * @return \moodle_url
     */
    public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url {
        global $CFG, $DB;
        $overview = new \moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'grading']);
        [$where, $params] = $this->open_sql([$cm->id], $restricted ? [$cm->id] : [], $userid);
        $sql = "SELECT qa.id, qa.uniqueid
                  FROM {course_modules} cm
                  JOIN {quiz} q ON q.id = cm.instance
                  JOIN {quiz_attempts} qa ON qa.quiz = q.id
                 WHERE {$where}
              ORDER BY qa.timefinish ASC, qa.id ASC";
        $first = $DB->get_records_sql($sql, $params, 0, 1);
        if (!$first) {
            return $overview;
        }
        $first = reset($first);
        require_once($CFG->dirroot . '/question/engine/lib.php');
        $quba = \question_engine::load_questions_usage_by_activity((int) $first->uniqueid);
        foreach ($quba->get_slots() as $slot) {
            if ($quba->get_question_state($slot) === \question_state::$needsgrading) {
                return new \moodle_url('/mod/quiz/report.php', [
                    'id' => $cm->id,
                    'mode' => 'grading',
                    'slot' => $slot,
                    'qid' => $quba->get_question($slot, false)->id,
                    'grade' => 'needsgrading',
                    'order' => 'date',
                ]);
            }
        }
        return $overview;
    }

    /**
     * Conditions of an attempt that needs grading.
     *
     * @param int[] $cmids Course modules.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array SQL and parameters.
     */
    private function open_sql(array $cmids, array $restrictedcmids, int $userid): array {
        [$cmsql, $params] = $this->cm_sql($cmids);
        [$enrolled, $eparams] = $this->enrolled_sql('qa.userid', 'q.course');
        [$notgrader, $nparams] = $this->not_grader_sql('qa.userid', 'q.course');
        [$groups, $gparams] = $this->group_sql('qa.userid', 'q.course', $restrictedcmids, $userid);
        $where = "{$cmsql}
                  AND qa.state = :finished
                  AND qa.preview = 0
                  AND qa.sumgrades IS NULL
                  AND {$enrolled} AND {$notgrader} AND {$groups}";
        $params += $eparams + $nparams + $gparams + ['finished' => self::STATE_FINISHED];
        return [$where, $params];
    }
}
