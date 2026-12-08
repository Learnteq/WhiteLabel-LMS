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
 * Steps of local_ltqfeedback.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqfeedback: grading of assignments with feedback, times, feature flag, last visit and colour mode.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqfeedback extends behat_base {
    /**
     * Grade a participant in an assignment with a feedback comment, as a grader does in the grading form.
     *
     * @Given /^the ltq feedback assignment "([^"]*)" is graded "([\d.]+)" for "([^"]*)" with feedback "([^"]*)"$/
     * @param string $name Name of the assignment.
     * @param string $grade Grade.
     * @param string $username User name of the participant.
     * @param string $feedback Feedback comment.
     */
    public function the_ltq_feedback_assignment_is_graded(string $name, string $grade, string $username, string $feedback): void {
        $this->grade_assignment($name, $username, (float) $grade, $feedback, null);
    }

    /**
     * Grade a participant in an assignment with marking workflow and set the workflow state.
     *
     * @Given /^the ltq feedback assignment "([^"]*)" is graded "([\d.]+)" for "([^"]*)" with feedback "([^"]*)" in state "(\w+)"$/
     * @param string $name Name of the assignment.
     * @param string $grade Grade.
     * @param string $username User name of the participant.
     * @param string $feedback Feedback comment.
     * @param string $state Workflow state of mod_assign, for example inmarking or released.
     */
    public function the_ltq_feedback_assignment_is_graded_in_state(
        string $name,
        string $grade,
        string $username,
        string $feedback,
        string $state
    ): void {
        $this->grade_assignment($name, $username, (float) $grade, $feedback, $state);
    }

    /**
     * Set the time of the gradebook entry of a participant in a grade item, found by its name.
     *
     * @Given /^the ltq feedback of "(?P<user>[^"]*)" in "(?P<name>[^"]*)" was given "(?P<hours>\d+)" hours ago$/
     * @param string $username User name of the participant.
     * @param string $name Name of the grade item or activity.
     * @param int $hours Hours.
     */
    public function the_ltq_feedback_was_given_hours_ago(string $username, string $name, int $hours): void {
        global $DB;
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $itemid = $DB->get_field('grade_items', 'id', ['itemname' => $name], MUST_EXIST);
        $DB->set_field('grade_grades', 'timemodified', time() - $hours * HOURSECS, ['itemid' => $itemid, 'userid' => $user->id]);
    }

    /**
     * Set the time of the last visit of "My feedback" of a person.
     *
     * @Given /^"(?P<user>[^"]*)" visited ltq feedback "(?P<hours>\d+)" hours ago$/
     * @param string $username User name.
     * @param int $hours Hours.
     */
    public function visited_ltq_feedback_hours_ago(string $username, int $hours): void {
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \local_ltqfeedback\local\seen::set((int) $user->id, time() - $hours * HOURSECS);
    }

    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq feedback feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_feedback_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq feedback site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "([^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_feedback_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check the order of the entries in the list of "My feedback".
     *
     * @Then /^the ltq feedback list shows "(?P<names>[^"]*)" in this order$/
     * @param string $names Names of the entries, separated by commas.
     */
    public function the_ltq_feedback_list_shows_in_this_order(string $names): void {
        $expected = array_map('trim', explode(',', $names));
        $headings = $this->find_all('css', '#local-ltqfeedback-results .local-ltqfeedback-name a');
        $actual = array_map(fn($heading) => trim($heading->getText()), $headings);
        if ($actual !== $expected) {
            throw new ExpectationException(
                'The list shows "' . implode(', ', $actual) . '" instead of "' . implode(', ', $expected) . '".',
                $this->getSession()
            );
        }
    }

    /**
     * Grade a participant in an assignment.
     *
     * @param string $name Name of the assignment.
     * @param string $username User name of the participant.
     * @param float $grade Grade.
     * @param string $feedback Feedback comment.
     * @param string|null $state Workflow state.
     * @return void
     */
    protected function grade_assignment(string $name, string $username, float $grade, string $feedback, ?string $state): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $instance = $DB->get_record('assign', ['name' => $name], '*', MUST_EXIST);
        [$course, $cm] = get_course_and_cm_from_instance($instance->id, 'assign');
        $current = $USER;
        \core\session\manager::set_user(get_admin());
        $assign = new \assign(\context_module::instance($cm->id), $cm, $course);
        $data = (object) [
            'grade' => $grade,
            'attemptnumber' => -1,
            'assignfeedbackcomments_editor' => [
                'text' => $feedback,
                'format' => FORMAT_HTML,
                'itemid' => file_get_unused_draft_itemid(),
            ],
        ];
        if ($state !== null) {
            $data->workflowstate = $state;
        }
        $assign->save_grade($user->id, $data);
        \core\session\manager::set_user($current);
    }
}
