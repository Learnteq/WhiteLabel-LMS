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

namespace local_ltqcompliance\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqcompliance\local\rule;

/**
 * Form of a rule of a mandatory training (US-E11-001 to US-E11-005).
 *
 * The button "Preview" counts the matching persons without saving (US-E11-001 AK3). Courses, cohorts and roles are
 * normal selections, so that the form works without JavaScript and without the autocomplete field of the core.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_form extends \moodleform {
    /** @var int Number of empty conditions of a new rule. */
    public const DEFAULT_CONDITIONS = 2;

    /**
     * Elements of the form.
     *
     * @return void
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;
        $system = \context_system::instance();
        $strategy = 'local_ltqcompliance';

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'general', get_string('rulegeneral', $strategy));
        $mform->addElement('text', 'name', get_string('rulename', $strategy), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'idnumber', get_string('idnumber'), ['size' => 30, 'maxlength' => 100]);
        $mform->setType('idnumber', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('idnumber', 'ruleidnumber', $strategy);
        $mform->addElement('textarea', 'description', get_string('description'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);

        $courses = [0 => get_string('choosedots')];
        $records = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname', 'id, fullname');
        foreach ($records as $course) {
            $courses[$course->id] = format_string($course->fullname, true, ['context' => $system]);
        }
        $mform->addElement('select', 'courseid', get_string('course'), $courses);
        $mform->addRule('courseid', null, 'required', null, 'client');
        if (!empty($this->_customdata['courselocked'])) {
            // Assignments keep their course; a new course needs a new rule.
            $mform->hardFreeze('courseid');
            $mform->addElement('static', 'courselockednote', '', get_string('courselocked', $strategy));
        }
        $mform->addElement('advcheckbox', 'enabled', get_string('ruleenabled', $strategy));
        $mform->addHelpButton('enabled', 'ruleenabled', $strategy);
        $mform->addElement('text', 'priority', get_string('priority', $strategy), ['size' => 5]);
        $mform->setType('priority', PARAM_INT);
        $mform->setDefault('priority', 0);

        $mform->addElement('header', 'targetgroup', get_string('targetgroup', $strategy));
        $mform->setExpanded('targetgroup');
        $mform->addElement('select', 'matchmode', get_string('matchmode', $strategy), [
            'all' => get_string('matchmode:all', $strategy),
            'any' => get_string('matchmode:any', $strategy),
        ]);
        $mform->addHelpButton('matchmode', 'matchmode', $strategy);
        if (!\local_ltqcompliance\local\fieldlock::unlocked_allowed()) {
            $mform->addElement('static', 'lockedfieldsnote', '', get_string('lockedfieldsnote', $strategy));
        }

        $groups = array_combine(range(1, rule::MAX_GROUPS), range(1, rule::MAX_GROUPS));
        $sources = [
            '' => get_string('condition:none', $strategy),
            'profile' => get_string('source:profile', $strategy),
            'cohort' => get_string('source:cohort', $strategy),
            'role' => get_string('source:role', $strategy),
        ];
        $operators = [];
        foreach (rule::OPERATORS as $operator) {
            $operators[$operator] = get_string('operator:' . $operator, $strategy);
        }
        $cohorts = [0 => get_string('choosedots')];
        foreach ($DB->get_records('cohort', null, 'name', 'id, name, contextid') as $cohort) {
            $cohorts[$cohort->id] = format_string($cohort->name, true, ['context' => $cohort->contextid]);
        }
        $roles = [0 => get_string('choosedots')] + role_fix_names(get_all_roles(), $system, ROLENAME_ORIGINAL, true);

        $elements = [
            $mform->createElement('select', 'cond_source', get_string('condition:source', $strategy), $sources),
            $mform->createElement('select', 'cond_groupno', get_string('condition:group', $strategy), $groups),
            $mform->createElement('select', 'cond_field', get_string('condition:field', $strategy), rule::field_options()),
            $mform->createElement('select', 'cond_operator', get_string('condition:operator', $strategy), $operators),
            $mform->createElement('text', 'cond_value', get_string('condition:value', $strategy), ['size' => 40]),
            $mform->createElement('select', 'cond_cohortid', get_string('condition:cohort', $strategy), $cohorts),
            $mform->createElement('select', 'cond_roleid', get_string('condition:role', $strategy), $roles),
        ];
        $options = [
            'cond_value' => ['type' => PARAM_TEXT, 'hideif' => ['cond_source', 'neq', 'profile']],
            'cond_field' => ['hideif' => ['cond_source', 'neq', 'profile']],
            'cond_cohortid' => ['hideif' => ['cond_source', 'neq', 'cohort']],
            'cond_roleid' => ['hideif' => ['cond_source', 'neq', 'role']],
            'cond_groupno' => ['hideif' => ['cond_source', 'eq', '']],
            'cond_operator' => ['hideif' => ['cond_source', 'eq', '']],
        ];
        $repeats = max(self::DEFAULT_CONDITIONS, (int) ($this->_customdata['conditions'] ?? 0));
        $this->repeat_elements(
            $elements,
            $repeats,
            $options,
            'cond_repeats',
            'cond_add',
            1,
            get_string('condition:add', $strategy),
            true
        );
        $mform->addElement('static', 'conditions', '', '');

        $mform->addElement('header', 'deadline', get_string('deadline', $strategy));
        $mform->setExpanded('deadline');
        $mform->addElement('select', 'duemode', get_string('duemode', $strategy), [
            'afterassign' => get_string('duemode:afterassign', $strategy),
            'afterhire' => get_string('duemode:afterhire', $strategy),
            'fixed' => get_string('duemode:fixed', $strategy),
        ]);
        $mform->addElement('text', 'dueoffsetdays', get_string('dueoffsetdays', $strategy), ['size' => 5]);
        $mform->setType('dueoffsetdays', PARAM_INT);
        $mform->setDefault('dueoffsetdays', 30);
        $mform->hideIf('dueoffsetdays', 'duemode', 'eq', 'fixed');
        $hirefields = ['' => get_string('choosedots')] + rule::profile_fields('datetime');
        $mform->addElement('select', 'hirefield', get_string('hirefield', $strategy), $hirefields);
        $mform->hideIf('hirefield', 'duemode', 'neq', 'afterhire');
        $mform->addElement('date_selector', 'duedate', get_string('duedate', $strategy));
        $mform->hideIf('duedate', 'duemode', 'neq', 'fixed');

        $mform->addElement('header', 'cycle', get_string('cycle', $strategy));
        $mform->addElement('text', 'recurmonths', get_string('recurmonths', $strategy), ['size' => 5]);
        $mform->setType('recurmonths', PARAM_INT);
        $mform->setDefault('recurmonths', 0);
        $mform->addHelpButton('recurmonths', 'recurmonths', $strategy);
        $mform->addElement('select', 'recurbase', get_string('recurbase', $strategy), [
            'completion' => get_string('recurbase:completion', $strategy),
            'duedate' => get_string('recurbase:duedate', $strategy),
        ]);
        $mform->hideIf('recurbase', 'recurmonths', 'eq', '0');
        $mform->addElement('text', 'recurwindowdays', get_string('recurwindowdays', $strategy), ['size' => 5]);
        $mform->setType('recurwindowdays', PARAM_INT);
        $mform->setDefault('recurwindowdays', 0);
        $mform->addHelpButton('recurwindowdays', 'recurwindowdays', $strategy);
        $mform->hideIf('recurwindowdays', 'recurmonths', 'eq', '0');

        $mform->addElement('header', 'notifications', get_string('notifications', $strategy));
        $mform->addElement('text', 'reminderdays', get_string('reminderdays', $strategy), ['size' => 20]);
        $mform->setType('reminderdays', PARAM_TEXT);
        $mform->setDefault('reminderdays', '14,7,1');
        $mform->addHelpButton('reminderdays', 'reminderdays', $strategy);
        $mform->addElement('text', 'escalation1days', get_string('escalation1days', $strategy), ['size' => 5]);
        $mform->setType('escalation1days', PARAM_INT);
        $mform->setDefault('escalation1days', 0);
        $mform->addElement('text', 'escalation2days', get_string('escalation2days', $strategy), ['size' => 5]);
        $mform->setType('escalation2days', PARAM_INT);
        $mform->setDefault('escalation2days', 0);
        $mform->addElement('static', 'escalationnote', '', get_string('escalationnote', $strategy));

        $buttons = [
            $mform->createElement('submit', 'previewbutton', get_string('preview', $strategy)),
            $mform->createElement('submit', 'submitbutton', get_string('savechanges')),
            $mform->createElement('cancel'),
        ];
        $mform->registerNoSubmitButton('previewbutton');
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Fill the form with a stored rule.
     *
     * @param array $rule Rule as exported by rule::export().
     * @return void
     */
    public function set_rule(array $rule): void {
        $data = $rule;
        foreach (array_values($rule['conditions']) as $index => $cond) {
            foreach (['groupno', 'source', 'field', 'operator', 'value', 'cohortid', 'roleid'] as $field) {
                $data['cond_' . $field][$index] = $cond[$field];
            }
        }
        unset($data['conditions']);
        if (empty($data['duedate'])) {
            unset($data['duedate']);
        }
        $this->set_data($data);
    }

    /**
     * Turn the submitted values into the data object of rule::save(): conditions without source are left out.
     *
     * @param \stdClass $data Submitted values.
     * @return \stdClass
     */
    public static function to_rule(\stdClass $data): \stdClass {
        $rule = clone($data);
        $rule->conditions = [];
        foreach ((array) ($data->cond_source ?? []) as $index => $source) {
            if ((string) $source === '') {
                continue;
            }
            $rule->conditions[] = (object) [
                'groupno' => (int) ($data->cond_groupno[$index] ?? 1),
                'source' => (string) $source,
                'field' => (string) ($data->cond_field[$index] ?? ''),
                'operator' => (string) ($data->cond_operator[$index] ?? 'eq'),
                'value' => (string) ($data->cond_value[$index] ?? ''),
                'cohortid' => (int) ($data->cond_cohortid[$index] ?? 0),
                'roleid' => (int) ($data->cond_roleid[$index] ?? 0),
            ];
        }
        foreach (array_keys((array) $rule) as $key) {
            if (str_starts_with($key, 'cond_')) {
                unset($rule->$key);
            }
        }
        return $rule;
    }

    /**
     * Check the rule with the same checks as the web service.
     *
     * @param array $data Submitted values.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $ruleerrors = rule::validate(self::to_rule((object) $data));
        $formfields = ['name', 'idnumber', 'courseid', 'matchmode', 'duemode', 'duedate', 'hirefield', 'dueoffsetdays',
            'recurmonths', 'recurbase', 'recurwindowdays', 'reminderdays', 'escalation1days', 'escalation2days', 'conditions'];
        foreach ($ruleerrors as $field => $message) {
            if (in_array($field, $formfields, true)) {
                $errors[$field] = $message;
            }
        }
        return $errors;
    }
}
