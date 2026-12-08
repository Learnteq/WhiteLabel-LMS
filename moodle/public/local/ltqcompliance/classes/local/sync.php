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
 * Automatic assignment and withdrawal (US-E11-001 AK1 and AK2).
 *
 * The recalculation is idempotent: it compares the matching persons of a rule with the latest cycle of every person
 * and only creates, reactivates or withdraws the differences. Persons with an open assignment are enrolled in the
 * course with the manual enrolment method of the core (enrol_manual), so that the course and its completion work as
 * usual. A full run needs a fixed number of queries per rule when nothing changed.
 *
 * The scheduled run, the recalculation of one person and the renewals of the deadlines share a lock per rule, so that
 * they never create the same cycle at the same time. A completed assignment without validity of a person who no
 * longer matches gets the end of its applicability in timewithdrawn, which starts its retention period.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sync {
    /** @var bool Whether a recalculation is running, so that own enrolments do not queue a further one. */
    private static bool $running = false;

    /**
     * Whether a recalculation is running in this request.
     *
     * @return bool
     */
    public static function is_running(): bool {
        return self::$running;
    }

    /**
     * Recalculate all enabled rules.
     *
     * @param int $timelimit Seconds after which no further rule is started, 0 for no limit.
     * @return array Counts created, reactivated, withdrawn, enrolled, skipped (locked) and the number of processed rules.
     */
    public static function sync_all(int $timelimit = 0): array {
        $totals = ['rules' => 0, 'created' => 0, 'reactivated' => 0, 'withdrawn' => 0, 'enrolled' => 0, 'skipped' => 0];
        if (!compat::feature_enabled()) {
            return $totals;
        }
        $start = time();
        foreach (rule::get_all(true) as $rule) {
            if ($timelimit > 0 && time() - $start >= $timelimit) {
                break;
            }
            $stats = self::sync_rule($rule);
            foreach ($stats as $key => $value) {
                $totals[$key] += $value;
            }
            $totals['rules']++;
        }
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        return $totals;
    }

    /**
     * Latest cycle of every person in a rule.
     *
     * @param int $ruleid Rule.
     * @param int|null $userid Limit to one person.
     * @return \stdClass[] Indexed by person.
     */
    public static function latest_cycles(int $ruleid, ?int $userid = null): array {
        global $DB;
        $params = ['ruleid1' => $ruleid, 'ruleid2' => $ruleid];
        $userwhere = '';
        if ($userid !== null) {
            $userwhere = ' AND userid = :userid';
            $params['userid'] = $userid;
        }
        $records = $DB->get_records_sql(
            "SELECT a.*
               FROM {" . assignment::TABLE . "} a
               JOIN (SELECT userid, MAX(cycle) AS maxcycle
                       FROM {" . assignment::TABLE . "}
                      WHERE ruleid = :ruleid1{$userwhere}
                   GROUP BY userid) m ON m.userid = a.userid AND m.maxcycle = a.cycle
              WHERE a.ruleid = :ruleid2",
            $params
        );
        $latest = [];
        foreach ($records as $record) {
            $latest[(int) $record->userid] = $record;
        }
        return $latest;
    }

    /**
     * Recalculate one rule, optionally for one person.
     *
     * @param \stdClass $rule Enabled rule with conditions.
     * @param int|null $userid Limit to one person.
     * @return array Counts created, reactivated, withdrawn, enrolled and skipped (1 if the rule was locked).
     */
    public static function sync_rule(\stdClass $rule, ?int $userid = null): array {
        global $DB;
        $stats = ['created' => 0, 'reactivated' => 0, 'withdrawn' => 0, 'enrolled' => 0, 'skipped' => 0];
        if (empty($rule->enabled) || !$DB->record_exists('course', ['id' => $rule->courseid])) {
            return $stats;
        }
        $lock = compat::get_lock(self::lock_name((int) $rule->id), 10);
        if ($lock === null) {
            $stats['skipped'] = 1;
            return $stats;
        }
        $wasrunning = self::$running;
        self::$running = true;
        try {
            if ($userid === null) {
                $matched = array_flip(evaluator::matching_userids($rule));
            } else {
                $matched = evaluator::matches($rule, $userid) ? [$userid => 0] : [];
            }
            $latest = self::latest_cycles((int) $rule->id, $userid);

            $new = [];
            foreach (array_keys($matched) as $id) {
                $current = $latest[$id] ?? null;
                if ($current === null || in_array($current->status, [assignment::WITHDRAWN, assignment::EXPIRED], true)) {
                    $new[$id] = $current;
                } else if ($current->status === assignment::COMPLETED && (int) $current->timewithdrawn > 0) {
                    // The rule applies again: the completed evidence is current again.
                    $DB->set_field(assignment::TABLE, 'timewithdrawn', 0, ['id' => $current->id]);
                    $current->timewithdrawn = 0;
                }
            }
            if ($new) {
                $ids = array_keys($new);
                $hiredates = assignment::hire_dates($rule, $ids);
                $completions = assignment::course_completions((int) $rule->courseid, $ids);
                foreach ($new as $id => $current) {
                    $completed = $completions[$id] ?? 0;
                    if ($current !== null) {
                        $completed = deadlines::prepare_new_cycle($rule, $id, $completed);
                    }
                    $asg = assignment::create(
                        $rule,
                        $id,
                        $current,
                        $current ? 'recert' : 'rule',
                        $hiredates[$id] ?? 0,
                        $completed
                    );
                    $latest[$id] = $asg;
                    $stats[$current ? 'reactivated' : 'created']++;
                }
            }

            $now = compat::now();
            $hasprofile = self::has_profile_condition($rule);
            foreach ($latest as $id => $asg) {
                if (isset($matched[$id])) {
                    continue;
                }
                if (in_array($asg->status, assignment::OPEN, true)) {
                    // A withdrawal of an active person after a change of a field is marked for the overview.
                    $cause = $hasprofile && self::is_active($id) ? 'profile' : 'withdraw';
                    assignment::withdraw($asg, $rule, 0, $cause);
                    $stats['withdrawn']++;
                } else if (
                    $asg->status === assignment::COMPLETED && (int) $asg->timeexpires === 0
                        && (int) $asg->timewithdrawn === 0
                ) {
                    // End of applicability of evidence without validity: starts the retention period.
                    $DB->set_field(assignment::TABLE, 'timewithdrawn', $now, ['id' => $asg->id]);
                }
            }

            $toenrol = [];
            foreach ($latest as $id => $asg) {
                if (isset($matched[$id]) && in_array($asg->status, assignment::OPEN, true)) {
                    $toenrol[] = $id;
                }
            }
            $stats['enrolled'] = self::enrol((int) $rule->courseid, $toenrol);
        } finally {
            self::$running = $wasrunning;
            $lock->release();
        }
        return $stats;
    }

    /**
     * Name of the lock of a rule, shared with the deadlines.
     *
     * @param int $ruleid Rule.
     * @return string
     */
    public static function lock_name(int $ruleid): string {
        return 'rule-' . $ruleid;
    }

    /**
     * Whether a rule has a condition on a field of the account or the profile.
     *
     * @param \stdClass $rule Rule with conditions.
     * @return bool
     */
    private static function has_profile_condition(\stdClass $rule): bool {
        foreach ($rule->conditions ?? [] as $cond) {
            if (($cond->source ?? '') === 'profile') {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether an account is active (not deleted, not suspended).
     *
     * @param int $userid Person.
     * @return bool
     */
    private static function is_active(int $userid): bool {
        global $DB;
        return $DB->record_exists('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
    }

    /**
     * Recalculate all enabled rules for one person, for example after a change of the profile.
     *
     * @param int $userid Person.
     * @return array Counts created, reactivated, withdrawn, enrolled and skipped (locked rules).
     */
    public static function sync_user(int $userid): array {
        $totals = ['created' => 0, 'reactivated' => 0, 'withdrawn' => 0, 'enrolled' => 0, 'skipped' => 0];
        if (!compat::feature_enabled()) {
            return $totals;
        }
        foreach (rule::get_all(true) as $rule) {
            foreach (self::sync_rule($rule, $userid) as $key => $value) {
                $totals[$key] += $value;
            }
        }
        \cache::make('local_ltqcompliance', 'navigation')->delete($userid);
        return $totals;
    }

    /**
     * Queue a recalculation of one person as adhoc task, once per person.
     *
     * @param int $userid Person.
     * @param int $delay Seconds until the task may run, 0 for at once.
     * @return void
     */
    public static function queue_user(int $userid, int $delay = 0): void {
        if ($userid <= 0 || self::$running || !compat::feature_enabled()) {
            return;
        }
        $task = new \local_ltqcompliance\task\sync_user();
        $task->set_custom_data(['userid' => $userid]);
        $task->set_component('local_ltqcompliance');
        if ($delay > 0) {
            // A retry after a locked rule; the running task must not count as the queued one.
            $task->set_next_run_time(time() + $delay);
            \core\task\manager::queue_adhoc_task($task);
            return;
        }
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Enrolment method used for assignments: the manual enrolment of the course, created when missing.
     *
     * @param int $courseid Course.
     * @return \stdClass|null Instance or null if manual enrolment is not available.
     */
    public static function enrol_instance(int $courseid): ?\stdClass {
        global $DB;
        if (!enrol_is_enabled('manual')) {
            return null;
        }
        $plugin = enrol_get_plugin('manual');
        $instances = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], 'id');
        foreach ($instances as $instance) {
            if ((int) $instance->status === ENROL_INSTANCE_ENABLED) {
                return $instance;
            }
        }
        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course || $instances) {
            // A disabled manual enrolment is a decision of the course; it is not switched on again.
            return null;
        }
        $id = $plugin->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        return $id ? $DB->get_record('enrol', ['id' => $id]) : null;
    }

    /**
     * Enrol persons that are not actively enrolled in the course.
     *
     * @param int $courseid Course.
     * @param int[] $userids Persons with an open assignment.
     * @return int Number of new or reactivated enrolments.
     */
    public static function enrol(int $courseid, array $userids): int {
        global $DB;
        if (!$userids) {
            return 0;
        }
        $active = $DB->get_fieldset_sql(
            'SELECT DISTINCT ue.userid
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :courseid AND e.status = :estatus AND ue.status = :uestatus',
            ['courseid' => $courseid, 'estatus' => ENROL_INSTANCE_ENABLED, 'uestatus' => ENROL_USER_ACTIVE]
        );
        $missing = array_diff($userids, array_map('intval', $active));
        if (!$missing) {
            return 0;
        }
        $instance = self::enrol_instance($courseid);
        if (!$instance) {
            debugging('local_ltqcompliance: manual enrolment is not available in course ' . $courseid, DEBUG_DEVELOPER);
            return 0;
        }
        $plugin = enrol_get_plugin('manual');
        $roleid = (int) $instance->roleid ?: (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        foreach ($missing as $userid) {
            $plugin->enrol_user($instance, (int) $userid, $roleid, 0, 0, ENROL_USER_ACTIVE);
        }
        return count($missing);
    }
}
