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

namespace local_ltqconsole\local;

use core_external\external_api;
use local_ltqconsole\api\features;
use local_ltqconsole\external\search_settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/../fixtures/fixture_setup.php');

/**
 * Tests of the settings search (US-E14-002).
 *
 * @package    local_ltqconsole
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(settings_search::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(settings_index::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(search_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class settings_search_test extends \advanced_testcase {
    use \local_ltqconsole\fixture_setup;

    #[\Override]
    protected function setUp(): void {
        global $ADMIN;
        parent::setUp();
        $this->resetAfterTest();
        // PHPUnit keeps the administration tree from one test to the next; it was built for another person and state.
        $ADMIN = null;
        $this->use_fixture_hooks();
        settings_index::reset();
    }

    #[\Override]
    protected function tearDown(): void {
        global $ADMIN;
        // The administration tree belongs to the user who built it.
        $ADMIN = null;
        settings_index::reset();
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * Log in as a user and forget the administration tree of the user before.
     *
     * @param \stdClass|null $user User, null for the administrator.
     * @return void
     */
    private function become(?\stdClass $user): void {
        global $ADMIN;
        $ADMIN = null;
        if ($user === null) {
            $this->setAdminUser();
        } else {
            $this->setUser($user);
        }
    }

    /**
     * A user with the manager role on system level: may open the console, may not configure the site.
     *
     * @return \stdClass
     */
    private function manager(): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST), $user->id, SYSCONTEXTID);
        return $user;
    }

    /**
     * An entry for the pure ranking.
     *
     * @param string $key Key.
     * @param string $title Title.
     * @param string[] $terms Everyday terms.
     * @param string $desc Description.
     * @return array
     */
    private function entry(string $key, string $title, array $terms = [], string $desc = ''): array {
        return settings_index::entry([
            'key' => $key,
            'type' => settings_search::TYPE_SETTING,
            'section' => 'page',
            'name' => explode('|', $key)[1],
            'plugin' => '',
            'component' => '',
            'title' => $title,
            'desc' => $desc,
            'path' => 'Security',
            'url' => '',
            'caps' => [],
            'ctx' => 0,
            'hidden' => false,
        ], [$key => array_map([settings_search::class, 'fold'], $terms)]);
    }

    /**
     * Folding and the words of a query.
     */
    public function test_fold_and_tokens(): void {
        $this->assertSame('passwortlaenge aendern', settings_search::fold('  Passwortlänge   ÄNDERN! '));
        $this->assertSame('e mail groesse 2', settings_search::fold('E-Mail: Größe (2)'));
        $this->assertSame('', settings_search::fold(' !? '));
        $this->assertSame(['passwortregeln'], settings_search::tokens('Passwortregeln ändern'));
        $this->assertSame(['session', 'timeout'], settings_search::tokens('How do I change the session timeout?'));
        // Nothing but words that say what to do: they are searched after all.
        $this->assertSame(['aendern'], settings_search::tokens('ändern'));
        $this->assertSame([], settings_search::tokens('  '));
    }

    /**
     * Everyday terms weigh more than the title, the title more than the description, and an entry that fits every
     * word comes before one that fits some.
     */
    public function test_rank(): void {
        $entries = [
            $this->entry('core|a', 'Password policy', ['Passwortregeln', 'password rules']),
            $this->entry('core|b', 'Password length'),
            $this->entry('core|c', 'Something else', [], 'Mentions the password in its description.'),
            $this->entry('core|d', 'Rules for uploads'),
        ];
        $keys = static fn(string $query): array => array_column(settings_search::rank($entries, $query), 'key');

        $this->assertSame(['core|a'], $keys('Passwortregeln ändern'));
        $this->assertSame(['core|a', 'core|b', 'core|c'], $keys('password'));
        $this->assertSame('core|a', $keys('password rules')[0]);
        // No entry fits both words, so entries that fit one of them are hits.
        $this->assertEqualsCanonicalizing(['core|a', 'core|b', 'core|c', 'core|d'], $keys('password uploads'));
        $this->assertSame(['core|b'], $keys('PASSWORD LENGTH'));
        $this->assertSame([], $keys('zebra'));
        $this->assertSame([], $keys(''));
        $this->assertCount(2, settings_search::rank($entries, 'password', 2));
        // German compound: the word of the query starts with a word of the title.
        $german = [$this->entry('core|e', 'Kennwort und Passwort'), $this->entry('core|f', 'Farben')];
        $this->assertSame(['core|e'], array_column(settings_search::rank($german, 'Passwortregeln'), 'key'));
    }

    /**
     * The index holds settings and pages of the administration with title, path and description.
     */
    public function test_index(): void {
        $this->become(null);
        $entries = array_column(settings_index::get(), null, 'key');

        $this->assertArrayHasKey('core|forcelogin', $entries);
        $setting = $entries['core|forcelogin'];
        $this->assertSame(settings_search::TYPE_SETTING, $setting['type']);
        $this->assertSame('forcelogin', $setting['name']);
        $this->assertNotSame('', $setting['section']);
        $this->assertNotSame('', $setting['title']);
        $this->assertNotSame('', $setting['path']);
        $this->assertContains('moodle/site:config', $setting['caps']);
        $this->assertArrayHasKey('page|' . $setting['section'], $entries);

        $this->assertArrayHasKey('page|purgecaches', $entries);
        $this->assertSame(settings_search::TYPE_PAGE, $entries['page|purgecaches']['type']);
        $this->assertStringStartsWith('/', $entries['page|purgecaches']['url']);
        $this->assertArrayHasKey('page|local_ltqconsole_search', $entries);

        $this->assertGreaterThan(500, count($entries));
        foreach ($entries as $entry) {
            $this->assertLessThanOrEqual(settings_index::MAX_DESCRIPTION, \core_text::strlen($entry['desc']), $entry['key']);
        }
        // Everyday terms are attached to the entries they belong to.
        $this->assertContains('passwortregeln', $entries['core|passwordpolicy']['s']);
        // Built once, then read from the cache.
        $this->assertSame(array_column(settings_index::get(), 'key'), array_column(settings_index::get(), 'key'));
    }

    /**
     * Every key of the files with everyday terms belongs to a setting or page that exists on this site.
     */
    public function test_terms_belong_to_existing_entries(): void {
        $this->become(null);
        $entries = array_column(settings_index::get(), null, 'key');
        $terms = settings_index::terms();
        $this->assertNotEmpty($terms);
        $missing = array_values(array_diff(array_keys($terms), array_keys($entries)));
        // Up to five keys may differ between the supported versions of the core.
        $this->assertLessThanOrEqual(5, count($missing), implode(', ', $missing));
    }

    /**
     * The index never holds the value of a setting.
     */
    public function test_index_holds_no_values(): void {
        set_config('smtppass', 'topsecret-value-4711');
        set_config('supportemail', 'value-of-support-4711@example.com');
        set_config('noreplyaddress', 'value-of-noreply-4711@example.com');
        $this->become(null);

        $text = json_encode(settings_index::get());
        $this->assertStringNotContainsString('4711', $text);
        $this->assertStringNotContainsString('4711', json_encode(settings_search::search('support email')));
    }

    /**
     * A hit for a setting leads to its page with one click and names the setting to mark (AK2).
     */
    public function test_hit_links_to_the_setting(): void {
        $this->become(null);
        $hits = settings_search::search('Passwortregeln ändern');
        $this->assertNotEmpty($hits);
        $hit = $hits[0];
        $this->assertSame(settings_search::TYPE_SETTING, $hit['type']);
        $this->assertSame('passwordpolicy', $hit['shortname']);
        $this->assertStringContainsString('/admin/settings.php?section=', $hit['url']);
        $this->assertStringContainsString('ltqfocus=1', $hit['url']);
        $this->assertStringEndsWith('#admin-passwordpolicy', $hit['url']);
        $this->assertFalse($hit['moduleoff']);
        $this->assertSame('', $hit['flagurl']);
        $this->assertNotSame('', $hit['path']);
        $this->assertLessThanOrEqual(settings_search::LIMIT, count($hits));
        $this->assertSame([], settings_search::search('x'));
        $this->assertSame([], settings_search::search('qqzzxxqqzzxx'));
    }

    /**
     * The reference tasks: the setting or page meant is among the first three hits for at least 27 of 30, in
     * German and in English (AK1). The list is a proposal that product management has not approved yet.
     */
    public function test_reference_tasks(): void {
        $this->become(null);
        $entries = settings_index::get();
        $data = json_decode(file_get_contents(__DIR__ . '/../fixtures/reference_tasks.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(30, $data['tasks']);
        foreach (['de', 'en'] as $language) {
            $missed = [];
            foreach ($data['tasks'] as $task) {
                $keys = array_column(settings_search::rank($entries, $task[$language], 3), 'key');
                if (!array_intersect($keys, $task['expected'])) {
                    $missed[] = $task[$language] . ' => ' . implode(', ', $keys);
                }
            }
            $this->assertLessThanOrEqual(3, count($missed), $language . ': ' . implode('; ', $missed));
        }
    }

    /**
     * A person only finds what this person may open: a manager without the right to configure the site gets no
     * hit for a setting of the site, also when an administrator searched before.
     */
    public function test_only_what_the_user_may_open(): void {
        $this->become(null);
        $this->assertNotEmpty(settings_search::search('Passwortregeln'));
        $adminkeys = array_column(settings_index::get(), 'key');
        $this->assertContains('core|passwordpolicy', $adminkeys);

        $manager = $this->manager();
        $this->become($manager);
        $system = \context_system::instance();
        $this->assertTrue(has_capability('local/ltqconsole:view', $system));
        $this->assertFalse(has_capability('moodle/site:config', $system));
        $entries = settings_index::get();
        $this->assertNotContains('core|passwordpolicy', array_column($entries, 'key'));
        $this->assertContains('page|local_ltqconsole_search', array_column($entries, 'key'));
        foreach ($entries as $entry) {
            $context = \context::instance_by_id($entry['ctx']);
            $this->assertTrue(!$entry['caps'] || has_any_capability($entry['caps'], $context), $entry['key']);
        }
        foreach (settings_search::search('Passwortregeln') as $hit) {
            $this->assertNotSame('passwordpolicy', $hit['shortname']);
        }
        foreach (settings_search::search('forcelogin') as $hit) {
            $this->assertNotSame(settings_search::TYPE_SETTING, $hit['type']);
        }
    }

    /**
     * A right that was taken away after the index was built no longer gives hits.
     */
    public function test_right_taken_away(): void {
        $system = \context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, $system->id);
        assign_capability('local/ltqconsole:view', CAP_ALLOW, $roleid, $system->id);
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, $system->id);
        $this->become($user);
        $this->assertSame('passwordpolicy', settings_search::search('Passwortregeln')[0]['shortname']);

        role_unassign($roleid, $user->id, $system->id);
        // The cached index of this user still holds the setting.
        $this->assertContains('core|passwordpolicy', array_column(settings_index::get(), 'key'));
        foreach (settings_search::search('Passwortregeln') as $hit) {
            $this->assertNotSame('passwordpolicy', $hit['shortname']);
        }
    }

    /**
     * Feature keys are hits. A key that is switched off is marked "module off" and leads to its switch (AK4).
     */
    public function test_feature_keys(): void {
        $this->become(null);
        $hits = array_column(settings_search::search('ltqfixture'), null, 'title');
        $this->assertArrayHasKey('local_ltqfixture:reports', $hits);
        $this->assertArrayHasKey('local_ltqfixture:badges', $hits);
        $this->assertSame(settings_search::TYPE_FEATURE, $hits['local_ltqfixture:badges']['type']);
        $this->assertTrue($hits['local_ltqfixture:badges']['moduleoff']);
        $this->assertFalse($hits['local_ltqfixture:reports']['moduleoff']);
        $this->assertStringEndsWith(
            '/local/ltqconsole/index.php#ltq-feature-local-ltqfixture-badges',
            $hits['local_ltqfixture:badges']['url']
        );
        $this->assertSame('', $hits['local_ltqfixture:badges']['flagurl']);

        features::set_state('local_ltqfixture:reports', \context_system::instance(), false);
        $hits = array_column(settings_search::search('ltqfixture'), null, 'title');
        $this->assertTrue($hits['local_ltqfixture:reports']['moduleoff']);
    }

    /**
     * A page of a module that is switched off is a hit marked "module off" with a link to the feature key, also
     * when the module hides its page. While the module is on, a hidden page is no hit (AK4).
     */
    public function test_page_of_a_module_that_is_off(): void {
        $this->become(null);
        $root = admin_get_root(true, true);
        $url = new \moodle_url('/local/ltqconsole/index.php');
        $root->add('root', new \admin_externalpage('local_ltqfixture_visible', 'Zebra crossing visible', $url));
        $config = 'moodle/site:config';
        $root->add('root', new \admin_externalpage('local_ltqfixture_hidden', 'Zebra crossing hidden', $url, $config, true));
        $root->add('root', new \admin_externalpage('otherplugin_hidden', 'Zebra crossing elsewhere', $url, $config, true));

        $this->assertSame('local_ltqfixture', settings_index::component_of('local_ltqfixture_hidden', ['local_ltqfixture']));
        $this->assertSame('', settings_index::component_of('local_ltqfixtures', ['local_ltqfixture']));
        $this->assertSame('local_ab_c', settings_index::component_of('local_ab_c_page', ['local_ab', 'local_ab_c']));

        // Two of the four keys of the fixture are on: the module is on.
        $this->assertSame([], settings_search::switched_off());
        $hits = array_column(settings_search::search('zebra crossing'), null, 'title');
        $this->assertSame(['Zebra crossing visible'], array_keys($hits));
        $this->assertFalse($hits['Zebra crossing visible']['moduleoff']);

        $system = \context_system::instance();
        features::set_state('local_ltqfixture:reports', $system, false);
        features::set_state('local_ltqfixture:dashboard', $system, false);
        // The link leads to a key one switch brings back: badges needs another key, teamview an approval.
        $this->assertSame(['local_ltqfixture' => 'local_ltqfixture:dashboard'], settings_search::switched_off());
        $hits = array_column(settings_search::search('zebra crossing'), null, 'title');
        $this->assertEqualsCanonicalizing(['Zebra crossing visible', 'Zebra crossing hidden'], array_keys($hits));
        foreach ($hits as $hit) {
            $this->assertSame(settings_search::TYPE_PAGE, $hit['type']);
            $this->assertTrue($hit['moduleoff']);
            $this->assertStringEndsWith('/local/ltqconsole/index.php#ltq-feature-local-ltqfixture-dashboard', $hit['flagurl']);
        }
    }

    /**
     * An everyday term with a filler word wins as a whole, although the query loses the filler word.
     */
    public function test_phrase_with_filler_words(): void {
        $entries = [
            $this->entry('core|other', 'Sprache Website Auswahl'),
            $this->entry('core|lang', 'Default language', ['Sprache der Website']),
            $this->entry('core|mail', 'Outgoing mail', ['E-Mail Server']),
            $this->entry('core|server', 'Mail server list of everything'),
        ];
        $this->assertSame('core|lang', settings_search::rank($entries, 'Sprache der Website', 3)[0]['key']);
        $this->assertSame('core|mail', settings_search::rank($entries, 'E-Mail Server', 3)[0]['key']);
    }

    /**
     * A query with an angle bracket is searched, not refused.
     */
    public function test_query_with_angle_bracket(): void {
        $this->become(null);
        $params = external_api::validate_parameters(search_settings::execute_parameters(), ['query' => 'pass<word']);
        $this->assertSame('pass<word', $params['query']);
        $result = external_api::clean_returnvalue(search_settings::execute_returns(), search_settings::execute('qqzz<xxqq'));
        $this->assertSame('qqzz<xxqq', $result['query']);
        $this->assertStringContainsString('qqzz<xxqq', $result['status']);
        $this->assertSame([], $result['hits']);
    }

    /**
     * A text of the administration that names an element in angle brackets stays the same when the web service
     * cleans its result as plain text.
     */
    public function test_text_with_angle_brackets(): void {
        $this->assertSame('The ‹video› element & more', settings_index::plain('The &lt;video&gt; <b>element</b> &amp; more'));
        $this->assertSame('', settings_index::plain(null));
        $this->assertSame(10, \core_text::strlen(settings_index::plain(str_repeat('ä', 50), 10)));

        $this->become(null);
        $root = admin_get_root(true, true);
        $root->add('root', new \admin_externalpage(
            'zebra_markup',
            'Zebra &lt;video&gt; element',
            new \moodle_url('/local/ltqconsole/index.php')
        ));
        $result = external_api::clean_returnvalue(
            search_settings::execute_returns(),
            search_settings::execute('zebra video')
        );
        $this->assertSame('Zebra ‹video› element', $result['hits'][0]['title']);
        // The descriptions of the core with such texts come through as well.
        foreach (['video', 'multilang', 'orgunit', 'span'] as $query) {
            external_api::clean_returnvalue(search_settings::execute_returns(), search_settings::execute($query));
        }
    }

    /**
     * Switching a feature key starts the index anew: modules add and hide pages with their key.
     */
    public function test_index_starts_anew_when_a_key_is_switched(): void {
        $this->become(null);
        $this->assertSame([], settings_search::search('zebra latecomer'));
        $root = admin_get_root(false, true);
        $url = new \moodle_url('/local/ltqconsole/index.php');
        $root->add('root', new \admin_externalpage('zebra_late', 'Zebra latecomer', $url));
        // The cached index does not know the page yet.
        $this->assertSame([], settings_search::search('zebra latecomer'));

        features::set_state('local_ltqfixture:dashboard', \context_system::instance(), false);
        $this->assertSame('Zebra latecomer', settings_search::search('zebra latecomer')[0]['title']);
    }

    /**
     * The web service returns hits and a status line, and needs the right to see the console.
     */
    public function test_web_service(): void {
        $this->become(null);
        $result = external_api::clean_returnvalue(
            search_settings::execute_returns(),
            search_settings::execute('Passwortregeln')
        );
        $this->assertTrue($result['hashits']);
        $this->assertSame('Passwortregeln', $result['query']);
        $this->assertSame('passwordpolicy', $result['hits'][0]['shortname']);
        $this->assertSame(get_string('searchhits', 'local_ltqconsole', count($result['hits'])), $result['status']);

        $result = external_api::clean_returnvalue(search_settings::execute_returns(), search_settings::execute('p'));
        $this->assertFalse($result['hashits']);
        $this->assertSame(get_string('searchhint', 'local_ltqconsole'), $result['status']);

        $result = external_api::clean_returnvalue(
            search_settings::execute_returns(),
            search_settings::execute('qqzzxxqqzzxx')
        );
        $this->assertSame([], $result['hits']);
        $this->assertStringContainsString('qqzzxxqqzzxx', $result['status']);

        $this->become($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        search_settings::execute('Passwortregeln');
    }

    /**
     * The web service and the hook callback are registered.
     */
    public function test_registration(): void {
        global $DB;
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqconsole_search_settings']));
        $this->assertIsObject(\cache::make('local_ltqconsole', settings_index::CACHE));
        $callbacks = [];
        include(__DIR__ . '/../../db/hooks.php');
        $this->assertSame(\core\hook\output\before_footer_html_generation::class, $callbacks[0]['hook']);
        $this->assertTrue(is_callable($callbacks[0]['callback']));
    }

    /**
     * The mark on a settings page is only requested on a settings page that was opened from a hit.
     */
    public function test_focus_only_after_a_hit(): void {
        global $PAGE, $OUTPUT;
        $this->become(null);
        $hook = new \core\hook\output\before_footer_html_generation($PAGE->get_renderer('core'));
        $PAGE->set_url('/admin/settings.php', ['section' => 'sitepolicies']);
        $PAGE->set_pagetype('admin-setting-sitepolicies');
        $property = new \ReflectionProperty($PAGE->requires, 'amdjscode');
        $requested = static fn(): bool => str_contains(implode("\n", $property->getValue($PAGE->requires)), 'focussetting');

        // Without the parameter of a hit nothing happens.
        hook_callbacks::focus_found_setting($hook);
        $this->assertFalse($requested());

        // Not on a page that is no settings page.
        $_GET['ltqfocus'] = '1';
        $PAGE->set_pagetype('my-index');
        hook_callbacks::focus_found_setting($hook);
        $this->assertFalse($requested());

        $PAGE->set_pagetype('admin-setting-sitepolicies');
        hook_callbacks::focus_found_setting($hook);
        unset($_GET['ltqfocus']);
        $this->assertTrue($requested());
    }
}
