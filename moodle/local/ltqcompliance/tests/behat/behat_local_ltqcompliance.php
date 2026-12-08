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

/**
 * Steps of local_ltqcompliance.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqcompliance: pages, rules with recalculation, line managers, completions, approvals and theme_ltq.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqcompliance extends behat_base {
    /**
     * Pages without an instance: Rules, Add rule, Assignments, Matrix, My trainings, Team.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'rules':
                return new moodle_url('/local/ltqcompliance/index.php');
            case 'add rule':
                return new moodle_url('/local/ltqcompliance/edit.php');
            case 'assignments':
                return new moodle_url('/local/ltqcompliance/assignments.php');
            case 'matrix':
                return new moodle_url('/local/ltqcompliance/matrix.php');
            case 'my trainings':
                return new moodle_url('/local/ltqcompliance/my.php');
            case 'team':
                return new moodle_url('/local/ltqcompliance/team.php');
        }
        throw new Exception('Unrecognised local_ltqcompliance page "' . $page . '".');
    }

    /**
     * Pages with an instance: Edit rule (name of the rule), Extend deadline (user name of the person with one open
     * assignment).
     *
     * @param string $type Page type.
     * @param string $identifier Identifier.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        switch (strtolower($type)) {
            case 'edit rule':
                $id = $DB->get_field('local_ltqcompliance_rule', 'id', ['name' => $identifier], MUST_EXIST);
                return new moodle_url('/local/ltqcompliance/edit.php', ['id' => $id]);
            case 'extend deadline':
                $userid = $DB->get_field('user', 'id', ['username' => $identifier], MUST_EXIST);
                $ids = $DB->get_fieldset_select(
                    'local_ltqcompliance_asg',
                    'id',
                    "userid = :userid AND status IN ('assigned', 'inprogress', 'overdue')",
                    ['userid' => $userid]
                );
                if (!$ids) {
                    throw new Exception('No open assignment of "' . $identifier . '".');
                }
                return new moodle_url('/local/ltqcompliance/extend.php', ['id' => reset($ids)]);
        }
        throw new Exception('Unrecognised local_ltqcompliance page type "' . $type . '".');
    }

    /**
     * Lock the fields of the account that rules and teams use for all enabled authentication methods, as the plugin
     * requires (only fields that persons cannot change themselves).
     *
     * @Given /^the ltq compliance user fields are locked$/
     * @return void
     */
    public function the_ltq_compliance_user_fields_are_locked(): void {
        foreach (get_enabled_auth_plugins() as $auth) {
            foreach (\local_ltqcompliance\local\rule::USER_FIELDS as $field) {
                set_config('field_lock_' . $field, 'locked', 'auth_' . $auth);
            }
        }
    }

    /**
     * Create rules with one condition on the department and recalculate them. Columns: name, course (short name),
     * department, and optional dueoffsetdays, duedate (Y-m-d, makes the deadline fixed), recurmonths, reminderdays.
     *
     * @Given /^the following ltq compliance rules exist:$/
     * @param TableNode $table Rules.
     * @return void
     */
    public function the_following_ltq_compliance_rules_exist(TableNode $table): void {
        global $DB;
        $this->the_ltq_compliance_user_fields_are_locked();
        foreach ($table->getHash() as $row) {
            $courseid = (int) $DB->get_field('course', 'id', ['shortname' => $row['course']], MUST_EXIST);
            $data = (object) [
                'id' => 0,
                'name' => $row['name'],
                'idnumber' => '',
                'courseid' => $courseid,
                'enabled' => 1,
                'matchmode' => 'all',
                'duemode' => empty($row['duedate']) ? 'afterassign' : 'fixed',
                'dueoffsetdays' => (int) ($row['dueoffsetdays'] ?? 30),
                'duedate' => empty($row['duedate']) ? 0 : strtotime($row['duedate'] . ' 12:00 UTC'),
                'recurmonths' => (int) ($row['recurmonths'] ?? 0),
                'recurbase' => 'completion',
                'recurwindowdays' => 0,
                'reminderdays' => $row['reminderdays'] ?? '14,7,1',
                'escalation1days' => 0,
                'escalation2days' => 0,
                'conditions' => [(object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department',
                    'operator' => 'eq', 'value' => $row['department']]],
            ];
            $rule = \local_ltqcompliance\local\rule::save($data, (int) get_admin()->id);
            \local_ltqcompliance\local\sync::sync_rule($rule);
        }
    }

    /**
     * Use the locked custom profile field ltqmanager (user name of the line manager) as source of the line managers
     * and set it for a person.
     *
     * @Given /^the ltq compliance line manager of "(?P<username_string>[^"]*)" is "(?P<manager_string>[^"]*)"$/
     * @param string $username Person.
     * @param string $manager User name of the line manager.
     * @return void
     */
    public function the_ltq_compliance_line_manager_is(string $username, string $manager): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        if (!$DB->record_exists('user_info_field', ['shortname' => 'ltqmanager'])) {
            $categoryid = (int) $DB->get_field_select('user_info_category', 'MIN(id)', '1 = 1');
            if (!$categoryid) {
                $categoryid = (int) $DB->insert_record('user_info_category', (object) ['name' => 'Other', 'sortorder' => 1]);
            }
            $DB->insert_record('user_info_field', (object) [
                'shortname' => 'ltqmanager', 'name' => 'Line manager', 'datatype' => 'text', 'categoryid' => $categoryid,
                'sortorder' => 99, 'visible' => PROFILE_VISIBLE_PRIVATE, 'locked' => 1, 'param1' => 30, 'param2' => 100,
                'description' => '', 'descriptionformat' => FORMAT_HTML,
            ]);
        }
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'ltqmanager', 'local_ltqcompliance');
        set_config('managermatch', 'username', 'local_ltqcompliance');
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        profile_save_custom_fields($userid, ['ltqmanager' => $manager]);
        \cache::make('local_ltqcompliance', 'navigation')->purge();
    }

    /**
     * Approve and switch on a sub-feature (team or escalation) in the control console, as the works council would. The
     * approval of the team view makes state and deadline visible (US-E19-015 AK4).
     *
     * @Given /^the ltq compliance feature "(?P<feature_string>team|escalation)" is approved and switched on$/
     * @param string $feature Sub-feature.
     * @return void
     */
    public function the_ltq_compliance_feature_is_approved(string $feature): void {
        $this->the_ltq_compliance_feature_is_approved_with_fields(
            $feature,
            $feature === 'team' ? 'completionstate, duedate' : ''
        );
    }

    /**
     * Approve and switch on a sub-feature with the given visible fields of the approval (US-E19-015 AK4).
     *
     * @Given /^the ltq compliance feature "(?P<f_string>\w+)" is approved with the fields "(?P<s_string>[^"]*)" and switched on$/
     * @param string $feature Sub-feature.
     * @param string $fields Comma separated field identifiers, empty for none.
     * @return void
     */
    public function the_ltq_compliance_feature_is_approved_with_fields(string $feature, string $fields): void {
        if (!in_array($feature, ['team', 'escalation'], true)) {
            throw new Exception('Unknown ltq compliance sub-feature "' . $feature . '".');
        }
        $key = 'local_ltqcompliance:' . $feature;
        $context = \context_system::instance();
        $scope = array_values(array_filter(array_map('trim', explode(',', $fields)), fn($field) => $field !== ''));
        \local_ltqconsole\api\features::record_approval(
            $key,
            $context,
            'Works agreement 2026/4',
            'Works council',
            '',
            0,
            $scope
        );
        \local_ltqconsole\api\features::set_state($key, $context, true);
        \cache::make('local_ltqcompliance', 'navigation')->purge();
    }

    /**
     * Complete the activity of a course for a person, as the button of the manual completion does.
     *
     * @Given /^"(?P<username_string>[^"]*)" has completed the activity "(?P<idnumber_string>[^"]*)"$/
     * @param string $username Person.
     * @param string $idnumber ID number of the course module.
     * @return void
     */
    public function has_completed_the_activity(string $username, string $idnumber): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $cm = $DB->get_record('course_modules', ['idnumber' => $idnumber], '*', MUST_EXIST);
        $course = get_course((int) $cm->course);
        $cminfo = get_fast_modinfo($course, $userid)->get_cm((int) $cm->id);
        (new \completion_info($course))->update_state($cminfo, COMPLETION_COMPLETE, $userid);
    }

    /**
     * Mark a course as completed for a person.
     *
     * @Given /^"(?P<username_string>[^"]*)" has completed the course "(?P<shortname_string>[^"]*)"$/
     * @param string $username Person.
     * @param string $shortname Short name of the course.
     * @return void
     */
    public function has_completed_the_course(string $username, string $shortname): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $courseid = (int) $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        (new \completion_completion(['userid' => $userid, 'course' => $courseid]))->mark_complete(time());
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq compliance site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username Person.
     * @return void
     */
    public function the_ltq_compliance_site_uses_the_ltq_theme(string $mode, string $username): void {
        global $DB;
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }
}
