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
 * Steps of local_ltqtemplates.
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqtemplates: pages of the plugin, starter templates, published templates, feature flag, theme and
 * accessibility of the activities of a course.
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqtemplates extends behat_base {
    /**
     * Pages without an instance: Library.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'library':
                return new moodle_url('/local/ltqtemplates/index.php');
        }
        throw new Exception('Unrecognised local_ltqtemplates page "' . $page . '".');
    }

    /**
     * Pages with an instance: Create (category), New course (category), Publish (course), Edit (template name).
     *
     * @param string $type Page type.
     * @param string $identifier Category id number or name, course short name or full name, template name.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        switch (strtolower($type)) {
            case 'create':
                return new moodle_url('/local/ltqtemplates/create.php', ['category' => $this->get_category_id($identifier)]);
            case 'new course':
                return new moodle_url('/course/edit.php', ['category' => $this->get_category_id($identifier)]);
            case 'publish':
                $courseid = $DB->get_field_select(
                    'course',
                    'id',
                    'shortname = :s OR fullname = :f',
                    ['s' => $identifier, 'f' => $identifier],
                    MUST_EXIST
                );
                return new moodle_url('/local/ltqtemplates/publish.php', ['id' => $courseid]);
            case 'edit':
                $id = $DB->get_field('local_ltqtemplates_tpl', 'id', ['name' => $identifier], MUST_EXIST);
                return new moodle_url('/local/ltqtemplates/edit.php', ['id' => $id]);
        }
        throw new Exception('Unrecognised local_ltqtemplates page type "' . $type . '".');
    }

    /**
     * Create the five starter templates, as the ad-hoc task of the installation does.
     *
     * @Given /^the ltq templates starter templates are installed$/
     */
    public function the_ltq_templates_starter_templates_are_installed(): void {
        \local_ltqtemplates\local\starter\installer::install('en');
    }

    /**
     * Publish a course as a released template for a category ("all" for all categories), as administrator.
     *
     * @Given /^the course "(?P<course>[^"]*)" is published as ltq template "(?P<name>[^"]*)" for category "(?P<category>[^"]*)"$/
     * @param string $course Short name of the course.
     * @param string $name Name of the template.
     * @param string $category Category id number or name, or all.
     */
    public function the_course_is_published_as_ltq_template(string $course, string $name, string $category): void {
        global $DB;
        $record = $DB->get_record('course', ['shortname' => $course], '*', MUST_EXIST);
        $categoryid = $category === 'all' ? 0 : $this->get_category_id($category);
        \local_ltqtemplates\local\publisher::store($record, (object) [
            'name' => $name,
            'description' => 'Template for ' . $name,
            'categoryids' => [$categoryid],
            'includesub' => 1,
            'status' => 'published',
            'previewdecorative' => 1,
        ], (int) get_admin()->id, null);
    }

    /**
     * Create a course from a template as administrator.
     *
     * @Given /^a course "(?P<fullname>[^"]*)" is created from ltq template "(?P<name>[^"]*)" in category "(?P<category>[^"]*)"$/
     * @param string $fullname Full name of the new course.
     * @param string $name Name of the template.
     * @param string $category Category id number or name.
     */
    public function a_course_is_created_from_ltq_template(string $fullname, string $name, string $category): void {
        global $DB;
        $template = $DB->get_record('local_ltqtemplates_tpl', ['name' => $name], '*', MUST_EXIST);
        \local_ltqtemplates\local\creator::create_unchecked(
            $template,
            $fullname,
            '',
            $this->get_category_id($category),
            (int) get_admin()->id
        );
    }

    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq templates feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_templates_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqtemplates', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq templates site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "([^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_templates_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check the number of versions of a template.
     *
     * @Then /^the ltq template "(?P<name>[^"]*)" should have "(?P<count>\d+)" versions$/
     * @param string $name Name of the template.
     * @param int $count Expected number.
     */
    public function the_ltq_template_should_have_versions(string $name, int $count): void {
        global $DB;
        $id = $DB->get_field('local_ltqtemplates_tpl', 'id', ['name' => $name], MUST_EXIST);
        $actual = $DB->count_records('local_ltqtemplates_ver', ['tplid' => $id]);
        if ($actual !== $count) {
            throw new ExpectationException("The template has {$actual} versions, not {$count}.", $this->getSession());
        }
    }

    /**
     * Open a page of the plugin directly by its URL and check that the core refuses it with its permission message
     * (US-E05-002 AK4). The step leaves the error page afterwards, so that the check for exceptions after the step
     * does not report the expected message.
     *
     * @Then /^opening the "(?P<identifier>[^"]*)" "local_ltqtemplates > (?P<type>[^"]*)" page should show a permission message$/
     * @param string $identifier Identifier of the page instance.
     * @param string $type Page type.
     */
    public function opening_the_page_should_show_a_permission_message(string $identifier, string $type): void {
        $url = $this->resolve_page_instance_url($type, $identifier);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $expected = get_string('nopermissions', 'error', '');
        $expected = trim(preg_replace('/\\(.*$/', '', $expected));
        $text = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/my/'));
        if (strpos($text, $expected) === false) {
            throw new ExpectationException(
                "The page does not show the permission message '{$expected}'.",
                $this->getSession()
            );
        }
    }

    /**
     * Enrol a person as student, log in as this person and run axe on the course page and on every activity the
     * person can open. Hidden activities, for example the starter quizzes without questions, are not part of the
     * check because learners do not see them.
     *
     * @Then /^the ltq course "(?P<fullname>[^"]*)" and its activities meet accessibility standards for "(?P<username>[^"]*)"$/
     * @param string $fullname Full name of the course.
     * @param string $username User name of the learner.
     */
    public function the_ltq_course_and_all_its_activities_should_meet_accessibility_standards_for(
        string $fullname,
        string $username
    ): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/enrollib.php');
        $course = $DB->get_record('course', ['fullname' => $fullname], '*', MUST_EXIST);
        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        if (!enrol_try_internal_enrol($course->id, $user->id, $studentrole)) {
            throw new ExpectationException("The person {$username} could not be enrolled.", $this->getSession());
        }
        $this->execute('behat_auth::i_log_in_as', [$username]);
        $urls = [new moodle_url('/course/view.php', ['id' => $course->id])];
        foreach (get_fast_modinfo($course, $user->id)->get_cms() as $cm) {
            if ($cm->uservisible && $cm->url) {
                $urls[] = $cm->url;
            }
        }
        foreach ($urls as $url) {
            $this->execute('behat_general::i_visit', [$url]);
            $this->execute('behat_accessibility::run_axe_validation_for_tags', ['', '']);
        }
    }

    /**
     * Id of a category by id number or name.
     *
     * @param string $identifier Id number or name.
     * @return int
     */
    protected function get_category_id(string $identifier): int {
        global $DB;
        return (int) $DB->get_field_select(
            'course_categories',
            'id',
            'idnumber = :idnumber OR name = :name',
            ['idnumber' => $identifier, 'name' => $identifier],
            MUST_EXIST
        );
    }
}
