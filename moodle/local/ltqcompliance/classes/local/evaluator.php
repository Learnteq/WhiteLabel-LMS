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
 * Evaluation of the conditions of a rule as one SQL query (US-E11-001).
 *
 * Every condition becomes a condition on the table user, so that one query per rule finds all matching persons,
 * independent of their number. Comparisons of text ignore the case. Only active, confirmed and not deleted accounts
 * match; guests never match. A rule without conditions matches nobody.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class evaluator {
    /**
     * SQL that selects the ids of the matching persons.
     *
     * @param \stdClass $rule Rule with conditions (stored or not yet stored).
     * @param int|null $userid Limit to one person.
     * @return array SQL and parameters; the SQL selects the column id.
     */
    public static function user_sql(\stdClass $rule, ?int $userid = null): array {
        global $CFG;
        $params = ['ltqcdeleted' => 0, 'ltqcsuspended' => 0, 'ltqcconfirmed' => 1, 'ltqcguest' => (int) $CFG->siteguest];
        $where = 'u.deleted = :ltqcdeleted AND u.suspended = :ltqcsuspended AND u.confirmed = :ltqcconfirmed '
            . 'AND u.id <> :ltqcguest';
        if ($userid !== null) {
            $where .= ' AND u.id = :ltqcuserid';
            $params['ltqcuserid'] = $userid;
        }
        $groups = [];
        foreach (array_values($rule->conditions ?? []) as $index => $cond) {
            $cond = (object) $cond;
            [$sql, $condparams] = self::condition_sql($cond, 'ltqcc' . $index . '_');
            $groups[(int) ($cond->groupno ?? 1)][] = $sql;
            $params += $condparams;
        }
        if (!$groups) {
            $where .= ' AND 1 = 0';
        } else {
            ksort($groups);
            $parts = array_map(fn(array $conditions) => '(' . implode(' AND ', $conditions) . ')', $groups);
            $glue = ($rule->matchmode ?? 'all') === 'any' ? ' OR ' : ' AND ';
            $where .= ' AND (' . implode($glue, $parts) . ')';
        }
        return ["SELECT u.id FROM {user} u WHERE {$where}", $params];
    }

    /**
     * SQL condition of one condition.
     *
     * @param \stdClass $cond Condition.
     * @param string $prefix Prefix of the parameter names.
     * @return array SQL and parameters.
     */
    public static function condition_sql(\stdClass $cond, string $prefix): array {
        global $DB;
        $negate = $cond->operator === 'neq';
        switch ($cond->source) {
            case 'cohort':
                $sql = "EXISTS (SELECT 1 FROM {cohort_members} cm WHERE cm.userid = u.id AND cm.cohortid = :{$prefix}c)";
                return [($negate ? 'NOT ' : '') . $sql, [$prefix . 'c' => (int) $cond->cohortid]];
            case 'role':
                $sql = "EXISTS (SELECT 1 FROM {role_assignments} ra WHERE ra.userid = u.id AND ra.roleid = :{$prefix}r "
                    . "AND ra.contextid = :{$prefix}ctx)";
                return [($negate ? 'NOT ' : '') . $sql,
                    [$prefix . 'r' => (int) $cond->roleid, $prefix . 'ctx' => \context_system::instance()->id]];
            case 'profile':
                $field = (string) $cond->field;
                if (str_starts_with($field, rule::PROFILE_PREFIX)) {
                    $column = $DB->sql_compare_text('d.data', 255);
                    [$compare, $params] = self::compare_sql($column, $cond, $prefix);
                    $params[$prefix . 'sn'] = substr($field, strlen(rule::PROFILE_PREFIX));
                    $sql = "EXISTS (SELECT 1 FROM {user_info_data} d JOIN {user_info_field} f ON f.id = d.fieldid "
                        . "WHERE d.userid = u.id AND f.shortname = :{$prefix}sn AND {$compare})";
                    return [($negate ? 'NOT ' : '') . $sql, $params];
                }
                if (!in_array($field, rule::USER_FIELDS, true)) {
                    return ['1 = 0', []];
                }
                [$compare, $params] = self::compare_sql('u.' . $field, $cond, $prefix);
                return [($negate ? 'NOT ' : '') . '(' . $compare . ')', $params];
        }
        return ['1 = 0', []];
    }

    /**
     * Comparison of a column with the value of a condition, without negation.
     *
     * @param string $column Column expression.
     * @param \stdClass $cond Condition.
     * @param string $prefix Prefix of the parameter names.
     * @return array SQL and parameters.
     */
    private static function compare_sql(string $column, \stdClass $cond, string $prefix): array {
        global $DB;
        $value = trim((string) $cond->value);
        if ($cond->operator === 'contains') {
            return [$DB->sql_like($column, ':' . $prefix . 'v', false, false),
                [$prefix . 'v' => '%' . $DB->sql_like_escape($value) . '%']];
        }
        if ($cond->operator === 'in') {
            $values = array_values(array_unique(array_filter(array_map('trim', explode(',', $value)), 'strlen')));
            if (!$values) {
                return ['1 = 0', []];
            }
            $parts = [];
            $params = [];
            foreach ($values as $index => $item) {
                $parts[] = $DB->sql_equal($column, ':' . $prefix . 'v' . $index, false);
                $params[$prefix . 'v' . $index] = $item;
            }
            return ['(' . implode(' OR ', $parts) . ')', $params];
        }
        return [$DB->sql_equal($column, ':' . $prefix . 'v', false), [$prefix . 'v' => $value]];
    }

    /**
     * Ids of all matching persons.
     *
     * @param \stdClass $rule Rule with conditions.
     * @return int[]
     */
    public static function matching_userids(\stdClass $rule): array {
        global $DB;
        [$sql, $params] = self::user_sql($rule);
        return array_map('intval', $DB->get_fieldset_sql($sql, $params));
    }

    /**
     * Number of matching persons, for the preview before saving (US-E11-001 AK3).
     *
     * @param \stdClass $rule Rule with conditions.
     * @return int
     */
    public static function count(\stdClass $rule): int {
        global $DB;
        [$sql, $params] = self::user_sql($rule);
        return (int) $DB->count_records_sql('SELECT COUNT(1) FROM (' . $sql . ') matched', $params);
    }

    /**
     * Whether one person matches the rule.
     *
     * @param \stdClass $rule Rule with conditions.
     * @param int $userid Person.
     * @return bool
     */
    public static function matches(\stdClass $rule, int $userid): bool {
        global $DB;
        [$sql, $params] = self::user_sql($rule, $userid);
        return $DB->record_exists_sql($sql, $params);
    }
}
