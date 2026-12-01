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
 * Behat steps of local_ltqbuilder.
 *
 * @package    local_ltqbuilder
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\PyStringNode;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Behat steps of local_ltqbuilder.
 *
 * @package    local_ltqbuilder
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqbuilder extends behat_base {
    /**
     * Switch the page builder on, through the control console if it is installed.
     *
     * @Given /^the ltq page builder is enabled$/
     */
    public function the_ltq_page_builder_is_enabled(): void {
        \core\session\manager::set_user(get_admin());
        \local_ltqbuilder\local\feature::set_enabled(true);
        \core\session\manager::set_user(guest_user());
    }

    /**
     * Create the front page in the system context with the given document.
     *
     * @Given /^the ltq builder front page exists with the document:$/
     * @param PyStringNode $document JSON document.
     */
    public function the_ltq_builder_front_page_exists_with_the_document(PyStringNode $document): void {
        \core\session\manager::set_user(get_admin());
        \local_ltqbuilder\local\page_manager::create_page(
            \context_system::instance(),
            'frontpage',
            '',
            \local_ltqbuilder\local\document\document::decode($document->getRaw()),
            (int) get_admin()->id
        );
        \core\session\manager::set_user(guest_user());
    }

    /**
     * Publish the front page.
     *
     * @Given /^the ltq builder front page is published$/
     */
    public function the_ltq_builder_front_page_is_published(): void {
        \core\session\manager::set_user(get_admin());
        \local_ltqbuilder\local\page_manager::publish($this->get_frontpage(), (int) get_admin()->id);
        \core\session\manager::set_user(guest_user());
    }

    /**
     * Open the overview of the front page in the page builder.
     *
     * @Given /^I am on the ltq builder front page overview$/
     */
    public function i_am_on_the_ltq_builder_front_page_overview(): void {
        $url = new moodle_url('/local/ltqbuilder/view.php', ['id' => $this->get_frontpage()->get('id')]);
        $this->execute('behat_general::i_visit', [$url->out_as_local_url(false)]);
    }

    /**
     * Use theme_ltq for the site and show the site home. The scenario is skipped without theme_ltq.
     *
     * @Given /^the site uses the ltq theme with the site home$/
     */
    public function the_site_uses_the_ltq_theme_with_the_site_home(): void {
        if (!class_exists('\theme_ltq\hook\slot_content')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        set_config('defaulthomepage', HOMEPAGE_SITE);
        set_config('enablemyhome', 1);
        theme_reset_all_caches();
    }

    /**
     * Set the colour mode of a user with theme_ltq. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq builder colour mode of "(?P<username_string>(?:[^"]|\\")*)" is "(?P<mode_string>light|dark)"$/
     * @param string $username User name.
     * @param string $mode Colour mode.
     */
    public function the_ltq_builder_colour_mode_of_is(string $username, string $mode): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * The front page in the system context.
     *
     * @return \local_ltqbuilder\persistent\page
     */
    private function get_frontpage(): \local_ltqbuilder\persistent\page {
        $page = \local_ltqbuilder\local\page_manager::find_page(\context_system::instance(), 'frontpage', '');
        if ($page === null) {
            throw new \Behat\Mink\Exception\ExpectationException('There is no builder front page.', $this->getSession());
        }
        return $page;
    }
}
