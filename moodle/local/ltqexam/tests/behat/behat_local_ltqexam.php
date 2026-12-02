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
 * Steps of local_ltqexam.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqexam: exam mode of a quiz, feature flag, session timeout, response headers and colour mode.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqexam extends behat_base {
    /**
     * Switch the exam mode of a quiz on with a saving interval, as a teacher does in the settings form.
     *
     * @Given /^the ltq exam mode is on for quiz "(?P<name>[^"]*)" with saving every "(?P<seconds>\d+)" seconds$/
     * @param string $name Name of the quiz.
     * @param int $seconds Saving interval.
     */
    public function the_ltq_exam_mode_is_on_for_quiz(string $name, int $seconds): void {
        \local_ltqexam\local\quiz_settings::save($this->get_cmid($name), true, $seconds, 10);
    }

    /**
     * Switch the exam mode of a quiz off.
     *
     * @Given /^the ltq exam mode is off for quiz "(?P<name>[^"]*)"$/
     * @param string $name Name of the quiz.
     */
    public function the_ltq_exam_mode_is_off_for_quiz(string $name): void {
        \local_ltqexam\local\quiz_settings::save($this->get_cmid($name), false, 60, 10);
    }

    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq exam feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_exam_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqexam', \context_system::instance(), $state === 'on');
    }

    /**
     * Set the session timeout of the site, for example to show the session warning at once.
     *
     * @Given /^the ltq exam site has a session timeout of "(?P<seconds>\d+)" seconds$/
     * @param int $seconds Session timeout.
     */
    public function the_ltq_exam_site_has_a_session_timeout(int $seconds): void {
        set_config('sessiontimeout', $seconds);
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq exam site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "([^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_exam_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check a header of the last response. Only available without JavaScript, where the driver knows the headers.
     *
     * @Then /^the ltq exam response header "(?P<name>[^"]*)" should contain "(?P<value>[^"]*)"$/
     * @param string $name Header name.
     * @param string $value Expected part of the value.
     */
    public function the_ltq_exam_response_header_should_contain(string $name, string $value): void {
        if ($this->running_javascript()) {
            throw new SkippedException('Response headers are only available without JavaScript.');
        }
        $header = (string) $this->getSession()->getResponseHeader($name);
        if (stripos($header, $value) === false) {
            throw new ExpectationException("The header {$name} is '{$header}', not containing '{$value}'.", $this->getSession());
        }
    }

    /**
     * Check a header of the last response for a missing value.
     *
     * @Then /^the ltq exam response header "(?P<name>[^"]*)" should not contain "(?P<value>[^"]*)"$/
     * @param string $name Header name.
     * @param string $value Value that must be missing.
     */
    public function the_ltq_exam_response_header_should_not_contain(string $name, string $value): void {
        if ($this->running_javascript()) {
            throw new SkippedException('Response headers are only available without JavaScript.');
        }
        $header = (string) $this->getSession()->getResponseHeader($name);
        if (stripos($header, $value) !== false) {
            throw new ExpectationException("The header {$name} is '{$header}' and contains '{$value}'.", $this->getSession());
        }
    }

    /**
     * Check the number of entries of a kind in the session log of a person.
     *
     * @Then /^the ltq exam session log of "(?P<user>[^"]*)" should have "(?P<count>\d+)" "(?P<kind>warned|extended)" entries$/
     * @param string $username User name.
     * @param int $count Expected number.
     * @param string $kind warned or extended.
     */
    public function the_ltq_exam_session_log_should_have(string $username, int $count, string $kind): void {
        global $DB;
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $actual = $DB->count_records('local_ltqexam_log', ['userid' => $user->id, 'kind' => $kind]);
        if ($actual !== $count) {
            $message = "The session log has {$actual} entries of kind {$kind}, not {$count}.";
            throw new ExpectationException($message, $this->getSession());
        }
    }

    /**
     * Course module id of a quiz.
     *
     * @param string $name Name of the quiz.
     * @return int
     */
    protected function get_cmid(string $name): int {
        global $DB;
        $quiz = $DB->get_record('quiz', ['name' => $name], 'id, course', MUST_EXIST);
        return (int) get_coursemodule_from_instance('quiz', $quiz->id, $quiz->course, false, MUST_EXIST)->id;
    }
}
