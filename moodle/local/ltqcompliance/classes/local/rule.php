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

use local_ltqcompliance\event\rule_created;
use local_ltqcompliance\event\rule_deleted;
use local_ltqcompliance\event\rule_updated;

/**
 * Rules of mandatory trainings (US-E11-001 to US-E11-005; 07, section 4.5).
 *
 * A rule names the course, the target group as conditions on fields of the account and the profile, cohorts and
 * roles in the system context, the deadline, the cycle, the reminders and the escalation levels. Conditions of one
 * group are combined with AND; the groups are combined with AND (match mode all) or OR (match mode any).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rule {
    /** @var string Table of the rules. */
    public const TABLE = 'local_ltqcompliance_rule';

    /** @var string Table of the conditions. */
    public const COND_TABLE = 'local_ltqcompliance_cond';

    /** @var string[] Match modes. */
    public const MATCHMODES = ['all', 'any'];

    /** @var string[] Modes of the deadline. */
    public const DUEMODES = ['afterassign', 'afterhire', 'fixed'];

    /** @var string[] Bases of the cycle. */
    public const RECURBASES = ['completion', 'duedate'];

    /** @var string[] Sources of conditions. */
    public const SOURCES = ['profile', 'cohort', 'role'];

    /** @var string[] Operators of conditions. */
    public const OPERATORS = ['eq', 'neq', 'in', 'contains'];

    /** @var string[] Fields of the account that conditions may use. */
    public const USER_FIELDS = ['department', 'institution', 'city', 'country', 'idnumber'];

    /** @var string Prefix of custom profile fields in conditions. */
    public const PROFILE_PREFIX = 'profile_field_';

    /** @var string Version of the JSON format ltq-compliance-escalation. */
    public const ESCALATION_VERSION = '1.0.0';

    /** @var int Highest number of a condition group. */
    public const MAX_GROUPS = 5;

    /** @var int Highest day value of reminders, deadlines and escalation levels. */
    public const MAX_DAYS = 3650;

    /**
     * Rule with its conditions or null.
     *
     * @param int $id Rule.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        $rule = $DB->get_record(self::TABLE, ['id' => $id]);
        if (!$rule) {
            return null;
        }
        $rule->conditions = array_values($DB->get_records(self::COND_TABLE, ['ruleid' => $id], 'groupno, id'));
        return $rule;
    }

    /**
     * All rules with their conditions, ordered by priority and name.
     *
     * @param bool $onlyenabled Only enabled rules.
     * @return \stdClass[] Indexed by id.
     */
    public static function get_all(bool $onlyenabled = false): array {
        global $DB;
        $rules = $DB->get_records(self::TABLE, $onlyenabled ? ['enabled' => 1] : [], 'priority, name, id');
        if (!$rules) {
            return [];
        }
        foreach ($rules as $rule) {
            $rule->conditions = [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_keys($rules), SQL_PARAMS_NAMED);
        foreach ($DB->get_records_select(self::COND_TABLE, "ruleid {$in}", $params, 'groupno, id') as $cond) {
            $rules[$cond->ruleid]->conditions[] = $cond;
        }
        return $rules;
    }

    /**
     * Custom profile fields of the site, short name to name.
     *
     * @param string|null $datatype Only fields of this data type, for example datetime.
     * @return array
     */
    public static function profile_fields(?string $datatype = null): array {
        global $DB;
        $conditions = $datatype === null ? [] : ['datatype' => $datatype];
        $fields = [];
        foreach ($DB->get_records('user_info_field', $conditions, 'sortorder, id', 'id, shortname, name') as $field) {
            $fields[$field->shortname] = format_string($field->name, true, ['context' => \context_system::instance()]);
        }
        return $fields;
    }

    /**
     * Fields that conditions of the source profile may use, key to name.
     *
     * @return array
     */
    public static function field_options(): array {
        $options = [];
        foreach (self::USER_FIELDS as $field) {
            $options[$field] = get_string($field);
        }
        foreach (self::profile_fields() as $shortname => $name) {
            $options[self::PROFILE_PREFIX . $shortname] = $name;
        }
        return $options;
    }

    /**
     * Normalise the list of reminder days: positive whole numbers, unique, in descending order.
     *
     * @param string|null $value Comma separated days, for example "14, 7, 1".
     * @return string|null Normalised list or null for none.
     * @throws \invalid_parameter_exception If the list contains anything else.
     */
    public static function normalise_reminderdays(?string $value): ?string {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $days = [];
        foreach (explode(',', $value) as $part) {
            $part = trim($part);
            if (!preg_match('/^\d{1,4}$/', $part) || (int) $part < 1 || (int) $part > self::MAX_DAYS) {
                throw new \invalid_parameter_exception('reminderdays');
            }
            $days[(int) $part] = (int) $part;
        }
        krsort($days);
        return implode(',', $days);
    }

    /**
     * Configured reminder days of a rule, in ascending order.
     *
     * @param \stdClass $rule Rule.
     * @return int[]
     */
    public static function reminder_offsets(\stdClass $rule): array {
        if (empty($rule->reminderdays)) {
            return [];
        }
        $days = array_map('intval', explode(',', (string) $rule->reminderdays));
        $days = array_values(array_unique(array_filter($days, fn(int $day) => $day > 0)));
        sort($days);
        return $days;
    }

    /**
     * Encode the escalation levels as JSON ltq-compliance-escalation 1.0.0.
     *
     * @param int $level1days Days after the deadline for the line manager, 0 for none.
     * @param int $level2days Days after the deadline for the configured role, 0 for none.
     * @return string|null
     */
    public static function encode_escalation(int $level1days, int $level2days): ?string {
        $levels = [];
        if ($level1days > 0) {
            $levels[] = ['level' => 1, 'days' => $level1days, 'target' => 'manager'];
        }
        if ($level2days > 0) {
            $levels[] = ['level' => 2, 'days' => $level2days, 'target' => 'role'];
        }
        if (!$levels) {
            return null;
        }
        return json_encode(['version' => self::ESCALATION_VERSION, 'levels' => $levels]);
    }

    /**
     * Escalation levels of a rule, level number to days after the deadline.
     *
     * @param \stdClass $rule Rule.
     * @return array
     */
    public static function escalation_levels(\stdClass $rule): array {
        if (empty($rule->escalation)) {
            return [];
        }
        $data = json_decode((string) $rule->escalation, true);
        if (!is_array($data) || !isset($data['version']) || strpos((string) $data['version'], '1.') !== 0) {
            return [];
        }
        $levels = [];
        foreach ($data['levels'] ?? [] as $level) {
            $number = (int) ($level['level'] ?? 0);
            $days = (int) ($level['days'] ?? 0);
            if (in_array($number, [1, 2], true) && $days > 0) {
                $levels[$number] = $days;
            }
        }
        ksort($levels);
        return $levels;
    }

    /**
     * Check the data of a rule.
     *
     * @param \stdClass $data Rule with conditions.
     * @return array Field name to error message, empty if valid.
     */
    public static function validate(\stdClass $data): array {
        global $DB;
        $errors = [];
        if (trim((string) ($data->name ?? '')) === '') {
            $errors['name'] = get_string('required');
        }
        $idnumber = trim((string) ($data->idnumber ?? ''));
        if ($idnumber !== '') {
            $params = ['idnumber' => $idnumber, 'id' => (int) ($data->id ?? 0)];
            if ($DB->record_exists_select(self::TABLE, 'idnumber = :idnumber AND id <> :id', $params)) {
                $errors['idnumber'] = get_string('error:idnumberused', 'local_ltqcompliance');
            }
        }
        $courseid = (int) ($data->courseid ?? 0);
        $id = (int) ($data->id ?? 0);
        if ($courseid <= SITEID || !$DB->record_exists('course', ['id' => $courseid])) {
            $errors['courseid'] = get_string('error:course', 'local_ltqcompliance');
        } else if ($id > 0 && self::count_assignments($id) > 0) {
            // Assignments keep their course; a new course needs a new rule (QA-K0.1.0-007).
            $storedcourse = (int) $DB->get_field(self::TABLE, 'courseid', ['id' => $id]);
            if ($storedcourse > 0 && $storedcourse !== $courseid) {
                $errors['courseid'] = get_string('error:courseinuse', 'local_ltqcompliance');
            }
        }
        if (!in_array($data->matchmode ?? '', self::MATCHMODES, true)) {
            $errors['matchmode'] = get_string('error:value', 'local_ltqcompliance');
        }
        if (!in_array($data->duemode ?? '', self::DUEMODES, true)) {
            $errors['duemode'] = get_string('error:value', 'local_ltqcompliance');
        } else if ($data->duemode === 'fixed' && (int) ($data->duedate ?? 0) <= 0) {
            $errors['duedate'] = get_string('required');
        } else if ($data->duemode === 'afterhire' && trim((string) ($data->hirefield ?? '')) === '') {
            $errors['hirefield'] = get_string('required');
        } else if (
            $data->duemode === 'afterhire' && !fieldlock::unlocked_allowed()
                && !fieldlock::profile_field_locked(trim((string) $data->hirefield))
        ) {
            $errors['hirefield'] = get_string('error:unlockedfield', 'local_ltqcompliance');
        }
        $offset = (int) ($data->dueoffsetdays ?? 0);
        if ($offset < 0 || $offset > self::MAX_DAYS) {
            $errors['dueoffsetdays'] = get_string('error:days', 'local_ltqcompliance', self::MAX_DAYS);
        }
        $recur = (int) ($data->recurmonths ?? 0);
        if ($recur < 0 || $recur > 120) {
            $errors['recurmonths'] = get_string('error:months', 'local_ltqcompliance');
        }
        if (!in_array($data->recurbase ?? '', self::RECURBASES, true)) {
            $errors['recurbase'] = get_string('error:value', 'local_ltqcompliance');
        }
        $window = (int) ($data->recurwindowdays ?? 0);
        if ($window < 0 || $window > self::MAX_DAYS) {
            $errors['recurwindowdays'] = get_string('error:days', 'local_ltqcompliance', self::MAX_DAYS);
        }
        try {
            self::normalise_reminderdays($data->reminderdays ?? null);
        } catch (\invalid_parameter_exception $e) {
            $errors['reminderdays'] = get_string('error:reminderdays', 'local_ltqcompliance');
        }
        foreach (['escalation1days', 'escalation2days'] as $field) {
            $days = (int) ($data->$field ?? 0);
            if ($days < 0 || $days > self::MAX_DAYS) {
                $errors[$field] = get_string('error:days', 'local_ltqcompliance', self::MAX_DAYS);
            }
        }
        $conditions = $data->conditions ?? [];
        if (!$conditions) {
            $errors['conditions'] = get_string('error:noconditions', 'local_ltqcompliance');
        }
        foreach ($conditions as $index => $cond) {
            $error = self::validate_condition((object) $cond);
            if ($error !== null) {
                $errors['conditions'] = get_string('error:condition', 'local_ltqcompliance', $index + 1) . ' ' . $error;
                break;
            }
        }
        return $errors;
    }

    /**
     * Check one condition.
     *
     * @param \stdClass $cond Condition.
     * @return string|null Error message or null.
     */
    public static function validate_condition(\stdClass $cond): ?string {
        global $DB;
        $groupno = (int) ($cond->groupno ?? 1);
        if ($groupno < 1 || $groupno > self::MAX_GROUPS) {
            return get_string('error:value', 'local_ltqcompliance');
        }
        if (!in_array($cond->operator ?? '', self::OPERATORS, true)) {
            return get_string('error:value', 'local_ltqcompliance');
        }
        switch ($cond->source ?? '') {
            case 'profile':
                if (!array_key_exists((string) ($cond->field ?? ''), self::field_options())) {
                    return get_string('error:field', 'local_ltqcompliance');
                }
                if (trim((string) ($cond->value ?? '')) === '') {
                    return get_string('error:condvalue', 'local_ltqcompliance');
                }
                if (!fieldlock::unlocked_allowed() && !fieldlock::condition_field_locked((string) $cond->field)) {
                    // Persons could leave the target group by changing the field themselves (QA-K0.1.0-002).
                    return get_string('error:unlockedfield', 'local_ltqcompliance');
                }
                return null;
            case 'cohort':
                if (!in_array($cond->operator, ['eq', 'neq'], true)) {
                    return get_string('error:operator', 'local_ltqcompliance');
                }
                return $DB->record_exists('cohort', ['id' => (int) ($cond->cohortid ?? 0)])
                    ? null : get_string('error:cohort', 'local_ltqcompliance');
            case 'role':
                if (!in_array($cond->operator, ['eq', 'neq'], true)) {
                    return get_string('error:operator', 'local_ltqcompliance');
                }
                return $DB->record_exists('role', ['id' => (int) ($cond->roleid ?? 0)])
                    ? null : get_string('error:role', 'local_ltqcompliance');
        }
        return get_string('error:value', 'local_ltqcompliance');
    }

    /**
     * Clean one condition for storage.
     *
     * @param \stdClass $cond Condition.
     * @return \stdClass
     */
    private static function clean_condition(\stdClass $cond): \stdClass {
        $source = (string) $cond->source;
        return (object) [
            'groupno' => max(1, (int) ($cond->groupno ?? 1)),
            'source' => $source,
            'field' => $source === 'profile' ? (string) $cond->field : null,
            'operator' => (string) $cond->operator,
            'value' => $source === 'profile' ? \core_text::substr(trim((string) $cond->value), 0, 255) : null,
            'cohortid' => $source === 'cohort' ? (int) $cond->cohortid : 0,
            'roleid' => $source === 'role' ? (int) $cond->roleid : 0,
        ];
    }

    /**
     * Create or change a rule with its conditions.
     *
     * @param \stdClass $data Rule with conditions; id 0 or missing for a new rule.
     * @param int $userid Person who saves.
     * @return \stdClass The stored rule.
     * @throws \invalid_parameter_exception If the data are invalid.
     */
    public static function save(\stdClass $data, int $userid): \stdClass {
        global $DB;
        $errors = self::validate($data);
        if ($errors) {
            throw new \invalid_parameter_exception(implode(' ', array_map(
                fn($field, $message) => $field . ': ' . $message,
                array_keys($errors),
                $errors
            )));
        }
        $now = compat::now();
        $id = (int) ($data->id ?? 0);
        $old = $id ? self::get($id) : null;
        if ($id && !$old) {
            throw new \invalid_parameter_exception('Unknown rule.');
        }
        $record = (object) [
            'name' => \core_text::substr(trim((string) $data->name), 0, 255),
            'description' => trim((string) ($data->description ?? '')) === '' ? null : trim((string) $data->description),
            'courseid' => (int) $data->courseid,
            'enabled' => empty($data->enabled) ? 0 : 1,
            'priority' => (int) ($data->priority ?? 0),
            'matchmode' => (string) $data->matchmode,
            'duemode' => (string) $data->duemode,
            'dueoffsetdays' => (int) ($data->dueoffsetdays ?? 0),
            'duedate' => $data->duemode === 'fixed' ? self::end_of_day_for((int) $data->duedate, $userid) : 0,
            'hirefield' => $data->duemode === 'afterhire' ? trim((string) $data->hirefield) : null,
            'recurmonths' => (int) ($data->recurmonths ?? 0),
            'recurbase' => (string) $data->recurbase,
            'recurwindowdays' => (int) ($data->recurwindowdays ?? 0),
            'reminderdays' => self::normalise_reminderdays($data->reminderdays ?? null),
            'escalation' => self::encode_escalation((int) ($data->escalation1days ?? 0), (int) ($data->escalation2days ?? 0)),
            'usermodified' => $userid,
            'timemodified' => $now,
        ];
        $conditions = array_map(fn($cond) => self::clean_condition((object) $cond), array_values($data->conditions));

        $transaction = $DB->start_delegated_transaction();
        if ($old) {
            $record->id = $id;
            $record->idnumber = trim((string) ($data->idnumber ?? '')) !== '' ? trim((string) $data->idnumber) : $old->idnumber;
            $DB->update_record(self::TABLE, $record);
        } else {
            $record->uuid = \core\uuid::generate();
            $record->idnumber = trim((string) ($data->idnumber ?? '')) !== '' ? trim((string) $data->idnumber) : $record->uuid;
            $record->timecreated = $now;
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        $DB->delete_records(self::COND_TABLE, ['ruleid' => $record->id]);
        foreach ($conditions as $cond) {
            $cond->ruleid = $record->id;
            $DB->insert_record(self::COND_TABLE, $cond);
        }
        $transaction->allow_commit();

        $saved = self::get((int) $record->id);
        if ($old) {
            $changed = self::changed_fields($old, $saved);
            rule_updated::create([
                'context' => \context_system::instance(),
                'objectid' => $saved->id,
                'other' => ['ruleidnumber' => $saved->idnumber, 'changedfields' => $changed],
            ])->trigger();
        } else {
            rule_created::create([
                'context' => \context_system::instance(),
                'objectid' => $saved->id,
                'other' => ['ruleidnumber' => $saved->idnumber],
            ])->trigger();
        }
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        return $saved;
    }

    /**
     * End of the day of a chosen date in the time zone of the person who chose it, so that a deadline is reached at
     * the end of the shown day and not at its start (QA-K0.1.0-006).
     *
     * @param int $time Time of the date, usually midnight as returned by the date selector.
     * @param int $userid Person who chose the date.
     * @return int
     */
    public static function end_of_day_for(int $time, int $userid): int {
        if ($time <= 0) {
            return 0;
        }
        $user = $userid > 0 ? \core_user::get_user($userid) : null;
        $timezone = $user ? \core_date::get_user_timezone($user) : \core_date::get_server_timezone();
        return assignment::end_of_day($time, new \DateTimeZone($timezone));
    }

    /**
     * Disable all rules of a course that is being deleted and withdraw their open assignments; completed evidence
     * stays (07, section 4.5: rules are disabled, not deleted, when their course is deleted).
     *
     * @param int $courseid Course.
     * @return int Number of disabled rules.
     */
    public static function disable_for_course(int $courseid): int {
        global $DB;
        $count = 0;
        foreach ($DB->get_records(self::TABLE, ['courseid' => $courseid], 'id') as $record) {
            $records = $DB->get_records_select(
                assignment::TABLE,
                'ruleid = :ruleid AND status IN (:assigned, :inprogress, :overdue)',
                ['ruleid' => $record->id, 'assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS,
                    'overdue' => assignment::OVERDUE],
                'id'
            );
            foreach ($records as $asg) {
                assignment::withdraw($asg, $record);
            }
            if ((int) $record->enabled === 1) {
                $DB->update_record(self::TABLE, (object) ['id' => $record->id, 'enabled' => 0,
                    'timemodified' => compat::now()]);
                rule_updated::create([
                    'context' => \context_system::instance(),
                    'objectid' => $record->id,
                    'other' => ['ruleidnumber' => $record->idnumber, 'changedfields' => ['enabled']],
                ])->trigger();
                $count++;
            }
        }
        if ($count > 0) {
            \cache::make('local_ltqcompliance', 'navigation')->purge();
        }
        return $count;
    }

    /**
     * Names of the changed fields, for the event rule_updated.
     *
     * @param \stdClass $old Rule before.
     * @param \stdClass $new Rule after.
     * @return string[]
     */
    private static function changed_fields(\stdClass $old, \stdClass $new): array {
        $changed = [];
        foreach (
            ['idnumber', 'name', 'description', 'courseid', 'enabled', 'priority', 'matchmode', 'duemode',
                'dueoffsetdays', 'duedate', 'hirefield', 'recurmonths', 'recurbase', 'recurwindowdays', 'reminderdays',
                'escalation'] as $field
        ) {
            if ((string) $old->$field !== (string) $new->$field) {
                $changed[] = $field;
            }
        }
        $strip = fn(array $conditions) => array_map(
            fn($cond) => [(int) $cond->groupno, $cond->source, (string) $cond->field, $cond->operator, (string) $cond->value,
                (int) $cond->cohortid, (int) $cond->roleid],
            $conditions
        );
        if ($strip($old->conditions) !== $strip($new->conditions)) {
            $changed[] = 'conditions';
        }
        return $changed;
    }

    /**
     * Number of assignments of a rule.
     *
     * @param int $id Rule.
     * @return int
     */
    public static function count_assignments(int $id): int {
        global $DB;
        return $DB->count_records(assignment::TABLE, ['ruleid' => $id]);
    }

    /**
     * Delete a rule without assignments. Rules with assignments are evidence; they can only be disabled.
     *
     * @param int $id Rule.
     * @return void
     * @throws \moodle_exception ruleinuse if assignments exist.
     */
    public static function delete(int $id): void {
        global $DB;
        $rule = self::get($id);
        if (!$rule) {
            throw new \invalid_parameter_exception('Unknown rule.');
        }
        if (self::count_assignments($id) > 0) {
            throw new \moodle_exception('error:ruleinuse', 'local_ltqcompliance');
        }
        $DB->delete_records(self::COND_TABLE, ['ruleid' => $id]);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        rule_deleted::create([
            'context' => \context_system::instance(),
            'objectid' => $id,
            'other' => ['ruleidnumber' => $rule->idnumber],
        ])->trigger();
    }

    /**
     * Data of a rule for the form and the web services: conditions as arrays and escalation days as fields.
     *
     * @param \stdClass $rule Rule.
     * @return array
     */
    public static function export(\stdClass $rule): array {
        $levels = self::escalation_levels($rule);
        return [
            'id' => (int) $rule->id,
            'uuid' => (string) $rule->uuid,
            'idnumber' => (string) $rule->idnumber,
            'name' => (string) $rule->name,
            'description' => (string) $rule->description,
            'courseid' => (int) $rule->courseid,
            'enabled' => (bool) $rule->enabled,
            'priority' => (int) $rule->priority,
            'matchmode' => (string) $rule->matchmode,
            'duemode' => (string) $rule->duemode,
            'dueoffsetdays' => (int) $rule->dueoffsetdays,
            'duedate' => (int) $rule->duedate,
            'hirefield' => (string) $rule->hirefield,
            'recurmonths' => (int) $rule->recurmonths,
            'recurbase' => (string) $rule->recurbase,
            'recurwindowdays' => (int) $rule->recurwindowdays,
            'reminderdays' => (string) $rule->reminderdays,
            'escalation1days' => (int) ($levels[1] ?? 0),
            'escalation2days' => (int) ($levels[2] ?? 0),
            'timemodified' => (int) $rule->timemodified,
            'conditions' => array_map(fn($cond) => [
                'groupno' => (int) $cond->groupno,
                'source' => (string) $cond->source,
                'field' => (string) $cond->field,
                'operator' => (string) $cond->operator,
                'value' => (string) $cond->value,
                'cohortid' => (int) $cond->cohortid,
                'roleid' => (int) $cond->roleid,
            ], array_values($rule->conditions)),
        ];
    }
}
