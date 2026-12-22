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
 * Steps of local_ltqpaths.
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps of local_ltqpaths: feature flag and direct visit of the assistant.
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqpaths extends behat_base {
    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq learning path assistant feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_learning_path_assistant_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqpaths', \context_system::instance(), $state === 'on');
    }

    /**
     * Open the assistant of a course by its address, also for persons who have no link to it.
     *
     * @When /^I visit the ltq learning path assistant of "(?P<shortname_string>(?:[^"]|\\")*)"$/
     * @param string $shortname Short name of the course.
     */
    public function i_visit_the_ltq_learning_path_assistant_of(string $shortname): void {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/ltqpaths/index.php?id=' . $courseid]);
    }
}
