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
        $this->assertSame('ss02_school', setup::values('starter')['starter']);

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
     * The first administrator who logs in after the installation is sent to the wizard, once (AK1).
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

        unset($SESSION->wantsurl);
        setup::after_login_completed($hook);
        $this->assertTrue(empty($SESSION->wantsurl));
    }
}
