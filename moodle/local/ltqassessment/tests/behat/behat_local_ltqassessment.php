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
 * Steps of local_ltqassessment.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqassessment: grade items, feature flags, the grade scheme assistant, checks of presets after saving
 * and the colour mode of theme_ltq.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqassessment extends behat_base {
    /**
     * Switch a part of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq assessment feature "(?P<part>presets|gradescheme)" is switched (?P<state>on|off)$/
     * @param string $part Part of the plugin.
     * @param string $state On or off.
     */
    public function the_ltq_assessment_feature_is_switched(string $part, string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqassessment:' . $part, \context_system::instance(), $state === 'on');
    }

    /**
     * Open the grade scheme assistant of a course.
     *
     * @Given /^I open the ltq grade scheme assistant of course "(?P<shortname>[^"]*)"$/
     * @param string $shortname Short name of the course.
     */
    public function i_open_the_ltq_grade_scheme_assistant(string $shortname): void {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $this->execute('behat_general::i_visit', [new moodle_url('/local/ltqassessment/gradescheme.php', ['id' => $courseid])]);
    }

    /**
     * Check that an assignment uses a rubric with the given name.
     *
     * @Then /^the ltq assessment assignment "(?P<name>[^"]*)" uses the rubric "(?P<rubric>[^"]*)"$/
     * @param string $name Name of the assignment.
     * @param string $rubric Name of the rubric.
     */
    public function the_ltq_assessment_assignment_uses_the_rubric(string $name, string $rubric): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $instance = $DB->get_record('assign', ['name' => $name], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('assign', $instance->id, 0, false, MUST_EXIST);
        $manager = get_grading_manager(\context_module::instance($cm->id), 'mod_assign', 'submissions');
        $definition = $manager->get_active_method() === 'rubric' ? $manager->get_controller('rubric')->get_definition() : null;
        if (!$definition || $definition->name !== $rubric) {
            throw new ExpectationException(
                'The assignment "' . $name . '" does not use the rubric "' . $rubric . '".',
                $this->getSession()
            );
        }
    }

    /**
     * Check the weight of a quiz in the gradebook.
     *
     * @Then /^the ltq assessment quiz "(?P<name>[^"]*)" has the weight 0 in the gradebook$/
     * @param string $name Name of the quiz.
     */
    public function the_ltq_assessment_quiz_has_weight_zero(string $name): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');
        $instance = $DB->get_record('quiz', ['name' => $name], '*', MUST_EXIST);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $instance->id,
            'itemnumber' => 0]);
        if (!$item || (int) $item->weightoverride !== 1 || (float) $item->aggregationcoef2 !== 0.0) {
            throw new ExpectationException('The quiz "' . $name . '" does not have the weight 0.', $this->getSession());
        }
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq assessment site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "([^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_assessment_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }
}
