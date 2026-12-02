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
 * Steps of tool_ltqapidocs.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of tool_ltqapidocs: the documentation page, the feature flag and theme_ltq.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tool_ltqapidocs extends behat_base {
    /**
     * Pages without an instance: Documentation.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'documentation':
                return new moodle_url('/admin/tool/ltqapidocs/index.php');
        }
        throw new Exception('Unrecognised tool_ltqapidocs page "' . $page . '".');
    }

    /**
     * Switch the feature on or off.
     *
     * @Given /^the ltq API documentation feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_api_documentation_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('tool_ltqapidocs', \context_system::instance(), $state === 'on');
    }

    /**
     * Open the documentation page and check that it is refused with the message of an exception. Only the main region
     * of the page (or the error box) is searched. The step leaves the error page afterwards, so that the check for
     * exceptions after the step does not report the expected message.
     *
     * @Then /^opening the ltq API documentation should show "(?P<text_string>[^"]*)"$/
     * @param string $text Expected text.
     */
    public function opening_the_ltq_api_documentation_should_show(string $text): void {
        $url = new moodle_url('/admin/tool/ltqapidocs/index.php');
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
            throw new ExpectationException("The documentation page does not show '{$text}'.", $this->getSession());
        }
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq API docs use the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_api_docs_use_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }
}
