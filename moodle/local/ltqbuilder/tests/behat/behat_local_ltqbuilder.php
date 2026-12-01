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
     * Open the visual editor of the front page and wait until it has loaded.
     *
     * @Given /^I open the ltq builder editor for the front page$/
     */
    public function i_open_the_ltq_builder_editor_for_the_front_page(): void {
        $url = new moodle_url('/local/ltqbuilder/editor.php', ['id' => $this->get_frontpage()->get('id')]);
        $this->execute('behat_general::i_visit', [$url->out_as_local_url(false)]);
        if ($this->running_javascript()) {
            $this->ensure_element_exists('#ltq-editor:not([aria-busy])', 'css_element');
        }
    }

    /**
     * Check the latest revision of the front page.
     *
     * @Then /^the ltq builder front page draft should contain "(?P<text_string>(?:[^"]|\\")*)"$/
     * @param string $text Text in the document.
     */
    public function the_ltq_builder_front_page_draft_should_contain(string $text): void {
        $draft = \local_ltqbuilder\local\page_manager::get_draft($this->get_frontpage());
        if (!$draft || strpos($draft->get('document'), $text) === false) {
            throw new \Behat\Mink\Exception\ExpectationException("The draft does not contain \"{$text}\".", $this->getSession());
        }
    }

    /**
     * Check the published revision of the front page.
     *
     * @Then /^the ltq builder published front page should contain "(?P<text_string>(?:[^"]|\\")*)"$/
     * @param string $text Text in the document.
     */
    public function the_ltq_builder_published_front_page_should_contain(string $text): void {
        $published = \local_ltqbuilder\local\page_manager::get_published($this->get_frontpage());
        if (!$published || strpos($published->get('document'), $text) === false) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "The published page does not contain \"{$text}\".",
                $this->getSession()
            );
        }
    }

    /**
     * Create the login page in the system context from its template, with the mandatory login block.
     *
     * @Given /^the ltq builder login page exists$/
     */
    public function the_ltq_builder_login_page_exists(): void {
        \core\session\manager::set_user(get_admin());
        \local_ltqbuilder\local\page_manager::create_page(
            \context_system::instance(),
            'login',
            '',
            \local_ltqbuilder\local\document\document::empty_loginpage('Welcome to the academy', 'en'),
            (int) get_admin()->id
        );
        \core\session\manager::set_user(guest_user());
    }

    /**
     * Open the visual editor of the login page and wait until it has loaded.
     *
     * @Given /^I open the ltq builder editor for the login page$/
     */
    public function i_open_the_ltq_builder_editor_for_the_login_page(): void {
        $page = \local_ltqbuilder\local\page_manager::find_page(\context_system::instance(), 'login', '');
        if ($page === null) {
            throw new \Behat\Mink\Exception\ExpectationException('There is no builder login page.', $this->getSession());
        }
        $url = new moodle_url('/local/ltqbuilder/editor.php', ['id' => $page->get('id')]);
        $this->execute('behat_general::i_visit', [$url->out_as_local_url(false)]);
        if ($this->running_javascript()) {
            $this->ensure_element_exists('#ltq-editor:not([aria-busy])', 'css_element');
        }
    }

    /**
     * Install a starter site package as administrator.
     *
     * @Given /^the ltq starter site "(?P<key_string>[a-z0-9_]+)" is installed$/
     * @param string $key Key of the package.
     */
    public function the_ltq_starter_site_is_installed(string $key): void {
        \core\session\manager::set_user(get_admin());
        \local_ltqbuilder\local\starter\installer::install(
            \local_ltqbuilder\local\starter\package::get($key),
            (int) get_admin()->id
        );
        \core\session\manager::set_user(guest_user());
    }

    /**
     * Check the published login page.
     *
     * @Then /^the ltq builder published login page should contain "(?P<text_string>(?:[^"]|\\")*)"$/
     * @param string $text Text in the document.
     */
    public function the_ltq_builder_published_login_page_should_contain(string $text): void {
        $page = \local_ltqbuilder\local\page_manager::find_page(\context_system::instance(), 'login', '', true);
        $revision = $page ? \local_ltqbuilder\local\page_manager::get_published($page) : null;
        if ($revision === null || !str_contains($revision->get('document'), $text)) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "The published login page does not contain '{$text}'.",
                $this->getSession()
            );
        }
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
     * Check that no script from the page content ran in the browser: the scenarios use payloads that set
     * window.__ltqxss when they run.
     *
     * @Then /^no script from the ltq builder page content should have run$/
     */
    public function no_script_from_the_ltq_builder_page_content_should_have_run(): void {
        if (!$this->running_javascript()) {
            throw new \Behat\Mink\Exception\DriverException('This step needs JavaScript.');
        }
        if ($this->evaluate_script('return typeof window.__ltqxss === "undefined";') !== true) {
            throw new \Behat\Mink\Exception\ExpectationException('A script from the page content ran.', $this->getSession());
        }
    }

    /**
     * Rest the pointer on the structure heading and wait until no CSS transition runs, so that an accessibility
     * check measures the final colours and not an intermediate frame of a hover transition.
     *
     * @Given /^the ltq builder editor is at rest$/
     */
    public function the_ltq_builder_editor_is_at_rest(): void {
        $heading = $this->find('css', '#ltq-editor-structure-heading');
        $heading->mouseOver();
        $script = 'return document.getAnimations().filter((a) => a instanceof CSSTransition && a.playState === "running").length;';
        $this->spin(function () use ($script): bool {
            return (int) $this->evaluate_script($script) === 0;
        }, [], behat_base::get_reduced_timeout(), new \Behat\Mink\Exception\ExpectationException(
            'A CSS transition of the editor is still running.',
            $this->getSession()
        ));
    }

    /**
     * Check the announcement in the live region of the editor.
     *
     * @Then /^the ltq builder editor should announce "(?P<text_string>(?:[^"]|\\")*)"$/
     * @param string $text Expected text.
     */
    public function the_ltq_builder_editor_should_announce(string $text): void {
        $script = 'return (document.querySelector("#ltq-editor [data-region=\'live\']") || {}).textContent || "";';
        $this->spin(function () use ($script, $text): bool {
            return trim((string) $this->evaluate_script($script)) === $text;
        }, [], behat_base::get_reduced_timeout(), new \Behat\Mink\Exception\ExpectationException(
            'The editor did not announce "' . $text . '".',
            $this->getSession()
        ));
    }

    /**
     * Put a copy of unsaved changes of the front page into the browser, as the editor of the given person would
     * keep it, together with a copy in the format of version 0.2.0 before QA-B0.2.0-006 (no person in the key).
     *
     * @Given /^the browser keeps an ltq builder copy of "(?P<username_string>(?:[^"]|\\")*)" for the front page$/
     * @param string $username Person.
     */
    public function the_browser_keeps_an_ltq_builder_copy_of(string $username): void {
        if (!$this->running_javascript()) {
            throw new \Behat\Mink\Exception\DriverException('This step needs JavaScript.');
        }
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $page = $this->get_frontpage();
        $draft = \local_ltqbuilder\local\page_manager::get_draft($page);
        $doc = \local_ltqbuilder\local\page_manager::load_document($draft);
        $doc->meta->title = 'Copy in the browser';
        $entry = ['userid' => (int) $user->id, 'revisionid' => (int) $draft->get('id'), 'json' => json_encode($doc)];
        $legacy = ['revisionid' => (int) $draft->get('id'), 'json' => json_encode($doc)];
        $this->execute_script('(function() {'
            . 'var entry = ' . json_encode($entry) . '; entry.time = Date.now();'
            . 'var legacy = ' . json_encode($legacy) . '; legacy.time = Date.now();'
            . 'window.localStorage.setItem(' . json_encode('local_ltqbuilder_backup_' . $user->id . '_' . $page->get('id'))
            . ', JSON.stringify(entry));'
            . 'window.localStorage.setItem(' . json_encode('local_ltqbuilder_backup_' . $page->get('id'))
            . ', JSON.stringify(legacy));'
            . '})();');
    }

    /**
     * Check whether the browser keeps copies of unsaved editor documents, and of whom.
     *
     * @Then /^the browser should keep (?P<count_number>\d+) ltq builder cop(?:y|ies)(?: of "(?P<username_string>(?:[^"]|\\")*)")?$/
     * @param int $count Expected number of copies.
     * @param string $username Owner of all copies, empty to check only the number.
     */
    public function the_browser_should_keep_ltq_builder_copies(int $count, string $username = ''): void {
        $script = 'return Object.keys(window.localStorage).filter((key) => key.startsWith("local_ltqbuilder_backup_"));';
        $prefix = '';
        if ($username !== '') {
            $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
            $prefix = 'local_ltqbuilder_backup_' . $user->id . '_';
        }
        $this->spin(function () use ($script, $count, $prefix): bool {
            $keys = (array) $this->evaluate_script($script);
            $own = array_filter($keys, fn($key) => $prefix === '' || str_starts_with($key, $prefix));
            return count($keys) === $count && count($own) === $count;
        }, [], behat_base::get_reduced_timeout(), new \Behat\Mink\Exception\ExpectationException(
            'The browser does not keep ' . $count . ' copies' . ($prefix ? ' of ' . $username : '') . '.',
            $this->getSession()
        ));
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
