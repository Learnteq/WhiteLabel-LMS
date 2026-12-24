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

namespace local_ltqconsole;

use local_ltqconsole\api\features;
use local_ltqconsole\local\setup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of the setup wizard (US-E14-001).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setup::class)]
final class setup_test extends \advanced_testcase {
    use fixture_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->drop_fixture_table();
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * At most seven steps in the order of the story (AK1).
     */
    public function test_steps(): void {
        $this->assertSame(
            ['organisation', 'branding', 'language', 'login', 'modules', 'starter', 'summary'],
            setup::STEPS
        );
    }

    /**
     * The wizard continues with the first unfinished step and keeps stored values (AK3).
     */
    public function test_resume(): void {
        $this->assertSame(0, setup::current_step());
        setup::save(0, (object) ['orgtype' => 'school']);
        $this->assertSame(1, setup::current_step());
        $this->assertSame(1, setup::step_to_show(-1));
        $this->assertSame(1, setup::step_to_show(5));
        $this->assertSame(0, setup::step_to_show(0));
        $this->assertSame('school', setup::values('organisation')['orgtype']);
        $this->assertSame('', setup::values('starter')['starter']);

        // Saving an earlier step again does not go back.
        setup::save(1, (object) ['fullname' => 'Academy', 'shortname' => 'AC', 'brandcolour' => '']);
        setup::save(0, (object) ['orgtype' => 'corporate']);
        $this->assertSame(2, setup::current_step());
        $this->assertSame('Academy', get_site()->fullname);
    }

    /**
     * Language and self registration are stored as core settings.
     */
    public function test_core_settings(): void {
        global $CFG;
        setup::save(2, (object) ['lang' => 'en']);
        $this->assertSame('en', $CFG->lang);

        setup::save(3, (object) ['selfregistration' => 1]);
        $this->assertSame('email', $CFG->registerauth);
        $this->assertTrue(is_enabled_auth('email'));
        setup::save(3, (object) ['selfregistration' => 0]);
        $this->assertSame('', $CFG->registerauth);
    }

    /**
     * Modules are switched through the feature flags, keys with an approval are not offered.
     */
    public function test_modules(): void {
        $this->use_fixture_hooks();
        $context = \context_system::instance();
        $this->assertArrayNotHasKey('local_ltqfixture:teamview', setup::modules());

        $data = (object) setup::values('modules');
        $element = setup::module_element('local_ltqfixture:reports');
        $data->{$element} = 0;
        setup::save(4, $data);
        $this->assertFalse(features::enabled('local_ltqfixture:reports', $context));
        $this->assertNull(features::get_own_state('local_ltqfixture:dashboard', $context));
    }

    /**
     * Administrators are sent to the wizard after the installation until it was opened (AK1).
     */
    public function test_redirect_after_login(): void {
        global $SESSION;
        set_config('setuppending', 1, 'local_ltqconsole');
        $hook = new \core_user\hook\after_login_completed();

        $this->setUser($this->getDataGenerator()->create_user());
        unset($SESSION->wantsurl);
        setup::after_login_completed($hook);
        $this->assertTrue(empty($SESSION->wantsurl));

        $this->setAdminUser();
        setup::after_login_completed($hook);
        $this->assertStringEndsWith('/local/ltqconsole/setup.php', $SESSION->wantsurl);

        // A login whose method ignores the target (OAuth 2) does not use up the redirect.
        unset($SESSION->wantsurl);
        setup::after_login_completed($hook);
        $this->assertStringEndsWith('/local/ltqconsole/setup.php', $SESSION->wantsurl);

        setup::opened();
        unset($SESSION->wantsurl);
        setup::after_login_completed($hook);
        $this->assertTrue(empty($SESSION->wantsurl));
    }

    /**
     * Only an installation that is part of the installation of the site marks the wizard as pending.
     */
    public function test_install_marks_new_site_only(): void {
        global $CFG;
        require_once(__DIR__ . '/../db/install.php');

        xmldb_local_ltqconsole_install();
        $this->assertFalse(get_config('local_ltqconsole', 'setuppending'));

        $CFG->rolesactive = 0;
        xmldb_local_ltqconsole_install();
        $this->assertEquals(1, get_config('local_ltqconsole', 'setuppending'));
    }

    /**
     * The design is only preselected when it is active already.
     */
    public function test_theme_default_mirrors_current_theme(): void {
        if (!setup::has_theme()) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        set_config('theme', 'boost');
        $this->assertSame(0, setup::values('branding')['usetheme']);
        set_config('theme', 'ltq');
        $this->assertSame(1, setup::values('branding')['usetheme']);
    }

    /**
     * Installing a starter site keeps the chosen brand colour, the summary shows colour and starter site.
     */
    public function test_starter_keeps_chosen_colour(): void {
        if (!setup::has_theme() || !setup::has_builder()) {
            $this->markTestSkipped('theme_ltq and local_ltqbuilder are needed.');
        }
        // The builder is off by default.
        \local_ltqbuilder\local\feature::set_enabled(true);
        setup::save(1, (object) ['fullname' => 'Academy', 'shortname' => 'AC', 'brandcolour' => '#0b5cad']);
        $colour = get_config('theme_ltq', 'brandcolour');
        $this->assertNotEmpty($colour);
        $this->assertSame(get_string('setupnostarter', 'local_ltqconsole'), setup::summary()['starter']['value']);

        setup::save(5, (object) ['starter' => 'ss02_school']);
        $this->assertNotNull(\local_ltqbuilder\local\starter\installer::installed());
        $this->assertSame($colour, get_config('theme_ltq', 'brandcolour'));
        $this->assertSame($colour, setup::summary()['brandcolour']['value']);
        $this->assertNotSame(get_string('setupnostarter', 'local_ltqconsole'), setup::summary()['starter']['value']);
    }

    /**
     * Settings forced in config.php do not keep a step unfinished.
     */
    public function test_forced_settings(): void {
        global $CFG;
        $CFG->config_php_settings['lang'] = $CFG->lang = 'en';
        $CFG->config_php_settings['registerauth'] = $CFG->registerauth = '';

        setup::save(2, (object) ['lang' => 'de']);
        setup::save(3, (object) ['selfregistration' => 1]);
        $this->assertSame('en', get_config('core', 'lang'));
        $this->assertSame('', get_config('core', 'registerauth'));
        $this->assertSame(4, setup::current_step());
    }

    /**
     * A forced theme and brand colour are left alone.
     */
    public function test_forced_branding(): void {
        global $CFG, $DB;
        if (!setup::has_theme()) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        set_config('theme', 'boost');
        set_config('brandcolour', '#0b7a75', 'theme_ltq');
        $CFG->config_php_settings['theme'] = $CFG->theme = 'boost';
        $CFG->forced_plugin_settings['theme_ltq']['brandcolour'] = '#1d4ed8';

        // Neither $CFG nor get_config() show what was written for forced settings, so the stored rows are read.
        setup::save(1, (object) ['fullname' => 'Academy', 'shortname' => 'AC', 'brandcolour' => '', 'usetheme' => 1]);
        $this->assertSame('boost', $DB->get_field('config', 'value', ['name' => 'theme']));
        $this->assertSame('#0b7a75', $DB->get_field('config_plugins', 'value', ['plugin' => 'theme_ltq', 'name' => 'brandcolour']));
        $this->assertSame('Academy', get_site()->fullname);
    }
}
