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
 * Behat steps of local_ltqplatform.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Exception\ExpectationException;

/**
 * Steps for the connection to the platform, the banner, the exam registration and the notices.
 *
 * The test site has no platform. The capacity planner is simulated by the plugin on the Behat site; its answer is
 * chosen with the step "the ltq platform planner answers ...".
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqplatform extends behat_base {
    /**
     * Pages of the plugin for the step "I am on the "local_ltqplatform > ..." page".
     *
     * Recognised names: Package usage, Notices.
     *
     * @param string $page Name of the page.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        return match (strtolower($page)) {
            'package usage' => new moodle_url('/local/ltqplatform/limits.php'),
            'notices' => new moodle_url('/local/ltqplatform/notices.php'),
            default => throw new Exception("Unknown page '{$page}' of local_ltqplatform."),
        };
    }

    /**
     * Configure the connection to the capacity planner as the platform would, with a token file in the data
     * directory of the test site. The simulated planner confirms until told otherwise.
     *
     * @Given /^the ltq platform is connected$/
     */
    public function the_ltq_platform_is_connected(): void {
        global $CFG;
        $path = $CFG->dataroot . '/local_ltqplatform_token';
        file_put_contents($path, "behat-instance-token-0123456789\n");
        set_config('instanceid', '0f8fad5b-d9cb-469f-a165-70867728950e', 'local_ltqplatform');
        set_config('capacityapiurl', 'https://planner.example.org', 'local_ltqplatform');
        set_config('tokenfile', $path, 'local_ltqplatform');
        set_config('behatplanneranswer', 'confirm', 'local_ltqplatform');
    }

    /**
     * Choose the answer of the simulated capacity planner.
     *
     * @Given /^the ltq platform planner answers "(?P<answer_string>confirm|reject|unreachable)"$/
     * @param string $answer Answer.
     */
    public function the_ltq_platform_planner_answers(string $answer): void {
        set_config('behatplanneranswer', $answer, 'local_ltqplatform');
    }

    /**
     * Set a limit of accounts relative to the accounts of the test site and calculate the usage, so that the given
     * warning level is reached.
     *
     * @Given /^the ltq platform account limit is at the warning level "(?P<level_string>80|100)"$/
     * @param string $level Warning level in percent.
     */
    public function the_ltq_platform_account_limit_is_at_the_warning_level(string $level): void {
        global $CFG, $DB;
        $count = $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND id <> ?', [$CFG->siteguest]);
        // A limit between count and count / 0.8 lies in the 80 percent level, the count itself in the 100 percent level.
        $max = $level === '100' ? $count : $count / 0.8;
        set_config('limits', json_encode(['schemaVersion' => '1.0.0', 'limits' => [
            'users' => ['max' => $max, 'warnAt' => [80, 100]],
        ]]), 'local_ltqplatform');
        \local_ltqplatform\local\limits::refresh();
    }

    /**
     * Deliver notices as the platform would.
     *
     * @Given /^the ltq platform delivers the following notices:$/
     * @param TableNode $table Columns id, title and body.
     */
    public function the_ltq_platform_delivers_the_following_notices(TableNode $table): void {
        $notices = [];
        foreach ($table->getHash() as $row) {
            $notices[] = ['id' => $row['id'], 'title' => $row['title'], 'body' => $row['body'] ?? ''];
        }
        set_config('notices', json_encode(['schemaVersion' => '1.0.0', 'notices' => $notices]), 'local_ltqplatform');
    }

    /**
     * Check that the banner of the platform is shown or not.
     *
     * @Then /^I should (?P<not_string>not )?see the ltq platform banner$/
     * @param string $not Empty or "not ".
     */
    public function i_should_see_the_ltq_platform_banner(string $not = ''): void {
        $found = $this->getSession()->getPage()->find('css', '[data-region="local_ltqplatform-banners"]') !== null;
        if ($found === ($not !== '')) {
            throw new ExpectationException(
                'The banner of the platform is ' . ($found ? '' : 'not ') . 'shown.',
                $this->getSession()
            );
        }
    }

    /**
     * Wait until the banner is placed and no CSS transition runs, and move the pointer away, so that accessibility
     * checks do not measure an intermediate state.
     *
     * @Given /^the ltq platform page is at rest$/
     */
    public function the_ltq_platform_page_is_at_rest(): void {
        if (!$this->running_javascript()) {
            return;
        }
        $this->find('css', 'h1, h2')->mouseOver();
        $script = 'return document.getAnimations().filter((a) => a instanceof CSSTransition && a.playState === "running").length'
            . ' + document.querySelectorAll("[data-region=\'local_ltqplatform-banners\']:not(.local-ltqplatform-placed)").length;';
        $this->spin(function () use ($script): bool {
            return (int) $this->evaluate_script($script) === 0;
        }, [], behat_base::get_reduced_timeout(), new ExpectationException(
            'The page of the platform is not at rest.',
            $this->getSession()
        ));
    }

    /**
     * Check that the page fits into the width of the viewport (WCAG 1.4.10 Reflow).
     *
     * @Then /^the ltq platform page should not scroll horizontally$/
     */
    public function the_ltq_platform_page_should_not_scroll_horizontally(): void {
        if (!$this->running_javascript()) {
            throw new \Moodle\BehatExtension\Exception\SkippedException('The width of the page needs JavaScript.');
        }
        $overflow = (int) $this->evaluate_script(
            'return document.documentElement.scrollWidth - document.documentElement.clientWidth;'
        );
        if ($overflow > 0) {
            throw new ExpectationException("The page is {$overflow} pixels wider than the viewport.", $this->getSession());
        }
    }
}
