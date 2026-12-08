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
 * Steps of tool_ltqexport.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of tool_ltqexport: pages, the newest job, the feature flag and theme_ltq.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tool_ltqexport extends behat_base {
    /**
     * Pages without an instance: Export (start page in the site administration), Settings.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'export':
                return new moodle_url('/admin/tool/ltqexport/index.php');
            case 'settings':
                return new moodle_url('/admin/settings.php', ['section' => 'tool_ltqexport_settings']);
        }
        throw new Exception('Unrecognised tool_ltqexport page "' . $page . '".');
    }

    /**
     * Pages with an instance: Category export (ID number of the category), Job (newest job of the user name).
     *
     * @param string $type Page type.
     * @param string $identifier Identifier.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        switch (strtolower($type)) {
            case 'category export':
                $id = $DB->get_field('course_categories', 'id', ['idnumber' => $identifier], MUST_EXIST);
                return new moodle_url('/admin/tool/ltqexport/index.php', ['categoryid' => $id]);
            case 'job':
                return new moodle_url('/admin/tool/ltqexport/job.php', ['id' => $this->newest_job_id($identifier)]);
        }
        throw new Exception('Unrecognised tool_ltqexport page type "' . $type . '".');
    }

    /**
     * Id of the newest job of a person.
     *
     * @param string $username User name.
     * @return int
     */
    protected function newest_job_id(string $username): int {
        global $DB;
        $user = \core_user::get_user_by_username($username, 'id', null, MUST_EXIST);
        $jobs = $DB->get_records_sql(
            'SELECT id FROM {tool_ltqexport_job} WHERE userid = ? ORDER BY id DESC',
            [$user->id],
            0,
            1
        );
        if (!$jobs) {
            throw new ExpectationException("The user '{$username}' has no export.", $this->getSession());
        }
        return (int) reset($jobs)->id;
    }

    /**
     * Switch the feature on or off.
     *
     * @Given /^the ltq export feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_export_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('tool_ltqexport', \context_system::instance(), $state === 'on');
    }

    /**
     * Delete a course, as happens when somebody deletes it while an export waits.
     *
     * @Given /^the ltq export test course "(?P<shortname_string>[^"]*)" is deleted$/
     * @param string $shortname Short name of the course.
     */
    public function the_ltq_export_test_course_is_deleted(string $shortname): void {
        global $DB;
        $course = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
        delete_course($course, false);
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq export site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_export_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check the stored status of the newest job of a person.
     *
     * @Then /^the newest ltq export of "(?P<username_string>[^"]*)" has the status "(?P<status_string>[^"]*)"$/
     * @param string $username User name.
     * @param string $status Status key.
     */
    public function the_newest_ltq_export_has_the_status(string $username, string $status): void {
        global $DB;
        $actual = $DB->get_field('tool_ltqexport_job', 'status', ['id' => $this->newest_job_id($username)]);
        if ($actual !== $status) {
            throw new ExpectationException(
                "The newest export has the status '{$actual}', not '{$status}'.",
                $this->getSession()
            );
        }
    }

    /**
     * Open the status page of the newest job of a person and check that it is refused with the message of an
     * exception. Only the main region of the page (or the error box) is searched. The step leaves the error page
     * afterwards, so that the check for exceptions after the step does not report the expected message.
     *
     * @Then /^opening the newest ltq export of "(?P<username_string>[^"]*)" should show "(?P<text_string>[^"]*)"$/
     * @param string $username User name of the owner of the job.
     * @param string $text Expected text.
     */
    public function opening_the_newest_ltq_export_should_show(string $username, string $text): void {
        $url = new moodle_url('/admin/tool/ltqexport/job.php', ['id' => $this->newest_job_id($username)]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $region = null;
        foreach (['#region-main', '.errorbox'] as $selector) {
            $region = $this->getSession()->getPage()->find('css', $selector);
            if ($region) {
                break;
            }
        }
        $page = $region ? $region->getText() : '';
        $this->getSession()->visit($this->locate_path('/'));
        if (strpos($page, $text) === false) {
            throw new ExpectationException("The status page does not show '{$text}'.", $this->getSession());
        }
    }
}
