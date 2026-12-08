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
 * Evaluations: own trainings, team matrix, compliance matrix on a key date and the overview of assignments.
 *
 * The state on a key date S is read from the history: validfrom <= S and (validto is empty or validto > S). Views for
 * other persons show only states, deadlines and validity, never grades, attempts or access times (US-E10-003 AK3).
 * Aggregated values of groups below the minimum group size are suppressed (US-E10-004, US-E11-008 AK2). The team
 * matrix shows only the fields of the approval of the team view (US-E19-015 AK4).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report {
    /**
     * Format a date for the current person, empty for 0.
     *
     * @param int $time Time.
     * @return string
     */
    public static function date(int $time): string {
        return $time > 0 ? userdate($time, get_string('strftimedate', 'langconfig')) : '';
    }

    /**
     * Neutralise a text cell of a CSV export: a value that starts with =, +, -, @, a tab or a carriage return gets a
     * leading apostrophe, so that spreadsheet programs do not run it as a formula (QA-K0.1.0-013).
     *
     * @param string $value Value.
     * @return string
     */
    public static function csv_safe(string $value): string {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Mandatory trainings of a person: the current cycle per rule with deadline, state and validity, and earlier
     * completions as evidence. Rules that no longer apply are left out.
     *
     * @param int $userid Person.
     * @param int $now Current time.
     * @return array List of items.
     */
    public static function my_assignments(int $userid, int $now): array {
        global $DB;
        $records = $DB->get_records_sql(
            'SELECT a.*, r.name AS rulename, r.idnumber AS ruleidnumber, r.priority, c.fullname AS coursename
               FROM {' . assignment::TABLE . '} a
               JOIN {' . rule::TABLE . '} r ON r.id = a.ruleid
               JOIN {course} c ON c.id = a.courseid
              WHERE a.userid = :userid
           ORDER BY r.priority, r.name, a.ruleid, a.cycle DESC',
            ['userid' => $userid]
        );
        $byrule = [];
        foreach ($records as $record) {
            $byrule[(int) $record->ruleid][] = $record;
        }
        $items = [];
        foreach ($byrule as $cycles) {
            $current = $cycles[0];
            if ($current->status === assignment::WITHDRAWN) {
                continue;
            }
            $status = assignment::effective_status($current, $now);
            $validuntil = 0;
            $evidence = [];
            foreach ($cycles as $cycle) {
                if ((int) $cycle->timecompleted > 0) {
                    if (!$validuntil && $cycle->status === assignment::COMPLETED) {
                        $validuntil = (int) $cycle->timeexpires;
                    }
                    $a = (object) [
                        'cycle' => (int) $cycle->cycle,
                        'completed' => self::date((int) $cycle->timecompleted),
                        'validuntil' => self::date((int) $cycle->timeexpires),
                    ];
                    $evidence[] = [
                        'cycle' => (int) $cycle->cycle,
                        'text' => get_string(
                            (int) $cycle->timeexpires > 0 ? 'evidenceline' : 'evidencelinenoexpiry',
                            'local_ltqcompliance',
                            $a
                        ),
                    ];
                }
            }
            $context = \context_course::instance((int) $current->courseid);
            $items[] = [
                'id' => (int) $current->id,
                'ruleid' => (int) $current->ruleid,
                'ruleidnumber' => (string) $current->ruleidnumber,
                'training' => format_string($current->rulename, true, ['context' => \context_system::instance()]),
                'course' => format_string($current->coursename, true, ['context' => $context]),
                'courseid' => (int) $current->courseid,
                'courseurl' => (new \moodle_url('/course/view.php', ['id' => $current->courseid]))->out(false),
                'cycle' => (int) $current->cycle,
                'status' => $status,
                'statuslabel' => assignment::status_label($status, (int) $current->cycle),
                'icon' => assignment::status_icon($status),
                'timedue' => (int) $current->timedue,
                'due' => self::date((int) $current->timedue),
                'timecompleted' => (int) $current->timecompleted,
                'timeexpires' => $validuntil,
                'validuntil' => self::date($validuntil),
                'isoverdue' => $status === assignment::OVERDUE,
                'iscompleted' => $status === assignment::COMPLETED,
                'evidence' => $evidence,
                'hasevidence' => !empty($evidence),
            ];
        }
        return $items;
    }

    /**
     * Current cycle per rule of several persons, without withdrawn assignments.
     *
     * @param int[] $userids Persons.
     * @return \stdClass[] Records with rule name.
     */
    private static function current_cycles(array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        [$in2, $params2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'm');
        $records = $DB->get_records_sql(
            "SELECT a.*, r.name AS rulename, r.priority
               FROM {" . assignment::TABLE . "} a
               JOIN {" . rule::TABLE . "} r ON r.id = a.ruleid
               JOIN (SELECT ruleid, userid, MAX(cycle) AS maxcycle
                       FROM {" . assignment::TABLE . "}
                      WHERE userid {$in2}
                   GROUP BY ruleid, userid) m ON m.ruleid = a.ruleid AND m.userid = a.userid AND m.maxcycle = a.cycle
              WHERE a.userid {$in} AND a.status <> :withdrawn
           ORDER BY r.priority, r.name, a.ruleid",
            $params + $params2 + ['withdrawn' => assignment::WITHDRAWN]
        );
        return array_values($records);
    }

    /**
     * Team matrix of a line manager: persons by trainings with state and deadline (US-E11-006 AK1 and AK4). The
     * quota of the team is shown only from the minimum group size on. Only the fields of the approval of the team
     * view are shown (US-E19-015 AK4, compat::team_fields()): without completionstate the matrix lists the persons
     * only, without states, quota or reminders; without duedate the deadlines are missing.
     *
     * @param int $managerid Line manager.
     * @param int $now Current time.
     * @return array Context of the template local_ltqcompliance/team.
     */
    public static function team_matrix(int $managerid, int $now): array {
        global $DB;
        $fields = compat::team_fields();
        $showstate = in_array(compat::FIELD_STATE, $fields, true);
        $showdue = in_array(compat::FIELD_DUE, $fields, true);
        $members = team::members_of($managerid);
        $users = [];
        if ($members) {
            [$in, $params] = $DB->get_in_or_equal($members, SQL_PARAMS_NAMED);
            $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $users = $DB->get_records_sql("SELECT u.id, {$namefields} FROM {user} u WHERE u.id {$in}", $params);
            uasort($users, fn($a, $b) => strcmp(fullname($a), fullname($b)));
        }
        $columns = [];
        $cells = [];
        foreach ($showstate ? self::current_cycles(array_keys($users)) : [] as $asg) {
            $columns[(int) $asg->ruleid] = format_string($asg->rulename, true, ['context' => \context_system::instance()]);
            $cells[(int) $asg->userid][(int) $asg->ruleid] = $asg;
        }
        $total = 0;
        $valid = 0;
        $rows = [];
        foreach ($users as $user) {
            $name = fullname($user);
            $row = ['userid' => (int) $user->id, 'name' => $name, 'cells' => [], 'canremind' => false];
            foreach ($columns as $ruleid => $training) {
                $asg = $cells[(int) $user->id][$ruleid] ?? null;
                if ($asg === null) {
                    $row['cells'][] = ['assigned' => false, 'person' => $name, 'training' => $training];
                    continue;
                }
                $status = assignment::effective_status($asg, $now);
                $total++;
                if ($status === assignment::COMPLETED) {
                    $valid++;
                }
                if (in_array($status, assignment::OPEN, true)) {
                    $row['canremind'] = true;
                }
                $row['cells'][] = [
                    'assigned' => true,
                    'person' => $name,
                    'training' => $training,
                    'status' => $status,
                    'statuslabel' => assignment::status_label($status, (int) $asg->cycle),
                    'icon' => assignment::status_icon($status),
                    'due' => $showdue ? self::date((int) $asg->timedue) : '',
                    'isoverdue' => $status === assignment::OVERDUE,
                ];
            }
            $rows[] = $row;
        }
        $min = team::min_group_size();
        $showquota = $showstate && count($users) >= $min && $total > 0;
        return [
            'hasmembers' => !empty($users),
            'showstate' => $showstate,
            'showdue' => $showdue,
            'nostate' => !$showstate,
            'columns' => array_map(fn($name) => ['name' => $name], array_values($columns)),
            'hascolumns' => !empty($columns),
            'rows' => $rows,
            'size' => count($users),
            'showquota' => $showquota,
            'quota' => $showquota ? (int) round(100 * $valid / $total) : 0,
            'mingroupsize' => $min,
        ];
    }

    /**
     * Values of the organisational unit of persons (setting orgunitfield: a field of the account or a custom
     * profile field with the prefix profile_field_).
     *
     * @param int[] $userids Persons.
     * @return array Person to value.
     */
    public static function org_units(array $userids): array {
        global $DB;
        $field = (string) (get_config('local_ltqcompliance', 'orgunitfield') ?: 'department');
        $units = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            if (str_starts_with($field, rule::PROFILE_PREFIX)) {
                $params['shortname'] = substr($field, strlen(rule::PROFILE_PREFIX));
                $records = $DB->get_records_sql_menu(
                    "SELECT d.userid, d.data
                       FROM {user_info_data} d
                       JOIN {user_info_field} f ON f.id = d.fieldid
                      WHERE f.shortname = :shortname AND d.userid {$in}",
                    $params
                );
            } else {
                if (!in_array($field, rule::USER_FIELDS, true)) {
                    $field = 'department';
                }
                $records = $DB->get_records_select_menu('user', "id {$in}", $params, '', 'id, ' . $field);
            }
            foreach ($records as $userid => $value) {
                $units[(int) $userid] = trim((string) $value);
            }
        }
        return $units;
    }

    /**
     * States of all persons per rule on a key date, from the history.
     *
     * @param int $asof Key date.
     * @return array Rule to person to array with valid and overdue.
     */
    public static function states_asof(int $asof): array {
        global $DB;
        $rs = $DB->get_recordset_sql(
            'SELECT h.id, h.status, h.timedue, h.timeexpires, a.ruleid, a.userid
               FROM {' . assignment::HIST_TABLE . '} h
               JOIN {' . assignment::TABLE . '} a ON a.id = h.asgid
              WHERE h.validfrom <= :asof1 AND (h.validto IS NULL OR h.validto > :asof2)
                AND h.status NOT IN (:withdrawn, :expired)',
            ['asof1' => $asof, 'asof2' => $asof, 'withdrawn' => assignment::WITHDRAWN, 'expired' => assignment::EXPIRED]
        );
        $states = [];
        foreach ($rs as $row) {
            $state = $states[(int) $row->ruleid][(int) $row->userid] ?? ['valid' => false, 'overdue' => false];
            if ($row->status === assignment::COMPLETED) {
                if ((int) $row->timeexpires === 0 || (int) $row->timeexpires > $asof) {
                    $state['valid'] = true;
                }
            } else if ((int) $row->timedue > 0 && (int) $row->timedue < $asof) {
                $state['overdue'] = true;
            }
            $states[(int) $row->ruleid][(int) $row->userid] = $state;
        }
        $rs->close();
        foreach ($states as $ruleid => $persons) {
            foreach ($persons as $userid => $state) {
                if ($state['valid']) {
                    $states[$ruleid][$userid]['overdue'] = false;
                }
            }
        }
        return $states;
    }

    /**
     * Compliance matrix: share of valid evidence in percent and number of overdue persons per training and
     * organisational unit on a key date (US-E11-008 AK1 and AK2).
     *
     * @param int $asof Key date.
     * @return array Context of the template local_ltqcompliance/matrix and the rows for the export.
     */
    public static function matrix(int $asof): array {
        global $DB;
        $states = self::states_asof($asof);
        $userids = [];
        foreach ($states as $persons) {
            $userids += array_flip(array_keys($persons));
        }
        $units = self::org_units(array_keys($userids));
        $rules = $states ? $DB->get_records_list(rule::TABLE, 'id', array_keys($states), 'priority, name', 'id, name') : [];
        $min = team::min_group_size();
        $data = [];
        foreach ($states as $ruleid => $persons) {
            foreach ($persons as $userid => $state) {
                $unit = $units[$userid] ?? '';
                $cell = $data[$unit][$ruleid] ?? ['persons' => 0, 'valid' => 0, 'overdue' => 0];
                $cell['persons']++;
                $cell['valid'] += $state['valid'] ? 1 : 0;
                $cell['overdue'] += $state['overdue'] ? 1 : 0;
                $data[$unit][$ruleid] = $cell;
            }
        }
        ksort($data, SORT_NATURAL | SORT_FLAG_CASE);
        $columns = [];
        foreach ($rules as $rule) {
            $columns[] = ['name' => format_string($rule->name, true, ['context' => \context_system::instance()])];
        }
        $rows = [];
        foreach ($data as $unit => $cells) {
            $unitname = $unit === '' ? get_string('nounit', 'local_ltqcompliance') : $unit;
            $row = ['unit' => $unitname, 'cells' => []];
            foreach ($rules as $rule) {
                $cell = $cells[$rule->id] ?? null;
                $training = format_string($rule->name, true, ['context' => \context_system::instance()]);
                if ($cell === null) {
                    $row['cells'][] = ['empty' => true, 'unit' => $unitname, 'training' => $training];
                } else if ($cell['persons'] < $min) {
                    $row['cells'][] = ['suppressed' => true, 'unit' => $unitname, 'training' => $training,
                        'text' => get_string('belowmin', 'local_ltqcompliance', $min)];
                } else {
                    $row['cells'][] = [
                        'unit' => $unitname,
                        'training' => $training,
                        'percent' => (int) round(100 * $cell['valid'] / $cell['persons']),
                        'overdue' => $cell['overdue'],
                        'persons' => $cell['persons'],
                    ];
                }
            }
            $rows[] = $row;
        }
        return [
            'columns' => $columns,
            'rows' => $rows,
            'hasrows' => !empty($rows),
            'asof' => self::date($asof),
            'mingroupsize' => $min,
        ];
    }

    /**
     * Filter by the state as shown (QA-K0.1.0-017): an open assignment with a passed deadline counts as overdue also
     * before the scheduled task marked it, and no longer as assigned or in progress.
     *
     * @param string $alias Alias of the table with the columns status and timedue.
     * @param string $status State.
     * @param int $time Current time or key date.
     * @return array SQL and parameters.
     */
    private static function status_filter(string $alias, string $status, int $time): array {
        $params = ['fstatus' => $status, 'ftime' => $time];
        if ($status === assignment::OVERDUE) {
            return ["({$alias}.status = :fstatus OR ({$alias}.status IN (:fassigned, :finprogress) "
                . "AND {$alias}.timedue > 0 AND {$alias}.timedue < :ftime))",
                $params + ['fassigned' => assignment::ASSIGNED, 'finprogress' => assignment::INPROGRESS]];
        }
        if ($status === assignment::ASSIGNED || $status === assignment::INPROGRESS) {
            return ["({$alias}.status = :fstatus AND ({$alias}.timedue = 0 OR {$alias}.timedue >= :ftime))", $params];
        }
        unset($params['ftime']);
        return ["{$alias}.status = :fstatus", $params];
    }

    /**
     * Assignments for the overview or the web service, current or on a key date.
     *
     * @param array $filters ruleid, userid, status, norecipient (escalation without recipient).
     * @param int|null $asof Key date or null for the current state.
     * @param int $limitfrom First record.
     * @param int $limitnum Number of records, 0 for all.
     * @return array Total count and records.
     */
    public static function assignments(array $filters, ?int $asof, int $limitfrom = 0, int $limitnum = 0): array {
        global $DB;
        $where = ['1 = 1'];
        $params = [];
        if (!empty($filters['ruleid'])) {
            $where[] = 'a.ruleid = :ruleid';
            $params['ruleid'] = (int) $filters['ruleid'];
        }
        if (!empty($filters['userid'])) {
            $where[] = 'a.userid = :userid';
            $params['userid'] = (int) $filters['userid'];
        }
        if (!empty($filters['norecipient'])) {
            $where[] = 'EXISTS (SELECT 1 FROM {' . assignment::NOTICE_TABLE . '} n WHERE n.asgid = a.id AND n.kind = :kind '
                . 'AND n.recipientid = 0)';
            $params['kind'] = notifier::KIND_ESCALATION1;
        }
        if ($asof === null) {
            $select = 'a.id, a.ruleid, a.userid, a.courseid, a.cycle, a.status, a.timeassigned, a.timedue, a.timecompleted, '
                . 'a.timeexpires';
            $from = '{' . assignment::TABLE . '} a';
            if (!empty($filters['status'])) {
                [$statussql, $statusparams] = self::status_filter('a', (string) $filters['status'], compat::now());
                $where[] = $statussql;
                $params += $statusparams;
            }
        } else {
            $select = 'a.id, a.ruleid, a.userid, a.courseid, a.cycle, h.status, a.timeassigned, h.timedue, '
                . 'CASE WHEN h.status = :completed THEN a.timecompleted ELSE 0 END AS timecompleted, h.timeexpires';
            $from = '{' . assignment::TABLE . '} a JOIN {' . assignment::HIST_TABLE . '} h ON h.asgid = a.id '
                . 'AND h.validfrom <= :asof1 AND (h.validto IS NULL OR h.validto > :asof2)';
            $params += ['completed' => assignment::COMPLETED, 'asof1' => $asof, 'asof2' => $asof];
            if (!empty($filters['status'])) {
                [$statussql, $statusparams] = self::status_filter('h', (string) $filters['status'], $asof);
                $where[] = $statussql;
                $params += $statusparams;
            }
        }
        $wheresql = implode(' AND ', $where);
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM {$from} WHERE {$wheresql}", $params);
        $records = $DB->get_records_sql(
            "SELECT {$select}, r.idnumber AS ruleidnumber, r.name AS rulename
               FROM {$from}
               JOIN {" . rule::TABLE . "} r ON r.id = a.ruleid
              WHERE {$wheresql}
           ORDER BY a.timedue, a.id",
            $params,
            $limitfrom,
            $limitnum
        );
        return [$total, array_values($records)];
    }
}
