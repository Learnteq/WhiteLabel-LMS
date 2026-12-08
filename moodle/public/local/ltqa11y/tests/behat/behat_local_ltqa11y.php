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
 * Steps of local_ltqa11y.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqa11y: pages, a published statement, reports, the feature flag and theme_ltq.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqa11y extends behat_base {
    /**
     * Pages without an instance: Statement, Report form, Reports, Editor.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'statement':
                return new moodle_url('/local/ltqa11y/statement.php');
            case 'report form':
                return new moodle_url('/local/ltqa11y/report.php');
            case 'reports':
                return new moodle_url('/local/ltqa11y/reports.php', ['status' => 'all']);
            case 'editor':
                return new moodle_url('/local/ltqa11y/edit.php');
        }
        throw new Exception('Unrecognised local_ltqa11y page "' . $page . '".');
    }

    /**
     * Pages with an instance: Report form for page (address relative to the site), Report (reference number).
     *
     * @param string $type Page type.
     * @param string $identifier Identifier.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        switch (strtolower($type)) {
            case 'report form for page':
                return new moodle_url('/local/ltqa11y/report.php', ['page' => $identifier]);
            case 'report':
                $id = $DB->get_field('local_ltqa11y_report', 'id', ['reference' => $identifier], MUST_EXIST);
                return new moodle_url('/local/ltqa11y/manage.php', ['id' => $id]);
        }
        throw new Exception('Unrecognised local_ltqa11y page type "' . $type . '".');
    }

    /**
     * Publish a complete statement in English with one known limitation, as the editor does.
     *
     * @Given /^the ltq a11y statement is published$/
     */
    public function the_ltq_a11y_statement_is_published(): void {
        $doc = \local_ltqa11y\local\statement::new_document('en');
        $doc['entity'] = 'Behat Academy';
        $doc['prepared']['date'] = '2026-12-01';
        $doc['feedback']['email'] = 'accessibility@example.com';
        $doc['limitations'] = [[
            'component' => 'mod_example',
            'title' => 'Drag and drop task',
            'description' => 'The task needs a pointing device.',
            'reason' => 'noncompliance',
            'alternative' => 'Ask for the written version.',
        ]];
        $admin = get_admin();
        \local_ltqa11y\local\statement::save_draft('en', $doc, (int) $admin->id);
        \local_ltqa11y\local\statement::publish('en', (int) $admin->id);
    }

    /**
     * Store a report without account, with an optional e-mail address, and a fixed reference number.
     *
     * @Given /^the ltq a11y report "(?P<reference_string>[^"]*)" with the description "(?P<description_string>[^"]*)" exists$/
     * @param string $reference Reference number.
     * @param string $description Description.
     */
    public function the_ltq_a11y_report_exists(string $reference, string $description): void {
        global $CFG, $DB;
        $report = \local_ltqa11y\local\report::create((object) [
            'url' => $CFG->wwwroot . '/my/',
            'pagetype' => 'my-index',
            'description' => $description,
            'contactemail' => 'reporter@example.com',
            'lang' => 'en',
        ], 0);
        $DB->set_field('local_ltqa11y_report', 'reference', $reference, ['id' => $report->id]);
    }

    /**
     * Switch the feature on or off.
     *
     * @Given /^the ltq a11y feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_a11y_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqa11y', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq a11y site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_a11y_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check that the confirmation shows a reference number of the form A11Y-XXXX-XXXX.
     *
     * @Then /^the ltq a11y confirmation should show a reference number$/
     */
    public function the_ltq_a11y_confirmation_should_show_a_reference_number(): void {
        $element = $this->find('css_element', '#local-ltqa11y-receipt .local-ltqa11y-reference');
        if (!preg_match('/^A11Y-[2-9A-Z]{4}-[2-9A-Z]{4}$/', trim($element->getText()))) {
            throw new ExpectationException('The confirmation shows no reference number.', $this->getSession());
        }
    }

    /**
     * Check the stored status of the only report with a description.
     *
     * @Then /^the ltq a11y report with the description "(?P<description_string>[^"]*)" has the status "(?P<status_string>[^"]*)"$/
     * @param string $description Description.
     * @param string $status Status key.
     */
    public function the_ltq_a11y_report_should_have_the_status(string $description, string $status): void {
        global $DB;
        $select = $DB->sql_compare_text('description') . ' = ' . $DB->sql_compare_text(':description');
        $records = $DB->get_records_select('local_ltqa11y_report', $select, ['description' => $description]);
        if (count($records) !== 1 || reset($records)->status !== $status) {
            throw new ExpectationException("No single report with the status '{$status}'.", $this->getSession());
        }
    }

    /**
     * Open a page directly and check that the core refuses it with the message of an exception. The step leaves
     * the error page afterwards, so that the check for exceptions after the step does not report the expected message.
     *
     * @Then /^opening the ltq a11y page "(?P<path_string>[^"]*)" should show "(?P<text_string>[^"]*)"$/
     * @param string $path Path relative to the site.
     * @param string $text Expected text.
     */
    public function opening_the_ltq_a11y_page_should_show(string $path, string $text): void {
        $this->getSession()->visit($this->locate_path($path));
        $page = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/'));
        if (strpos($page, $text) === false) {
            throw new ExpectationException("The page '{$path}' does not show '{$text}'.", $this->getSession());
        }
    }
}
