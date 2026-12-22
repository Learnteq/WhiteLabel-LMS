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


namespace local_ltqreports;

use local_ltqreports\local\access;
use local_ltqreports\local\compat;
use local_ltqreports\local\creator;
use local_ltqreports\local\hook_callbacks;
use local_ltqreports\local\templates;

/**
 * Tests of installation, uninstallation, the feature declaration and the link on the page of the core.
 *
 * @package    local_ltqreports
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqreports\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqreports_uninstall')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * Reset the database and the overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        templates::reset();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * The installation created the table and registered the hook callbacks. The plugin has no capability.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->get_manager()->table_exists(creator::TABLE));
        $this->assertFalse($DB->record_exists('capabilities', ['component' => 'local_ltqreports']));
        $manager = \core\di::get(\core\hook\manager::class);
        foreach ([\local_ltqconsole\hook\feature_registration::class, \core\hook\output\before_http_headers::class] as $hook) {
            $this->assertContains('local_ltqreports', array_column($manager->get_callbacks_for_hook($hook), 'component'), $hook);
        }
        $this->assertSame('privacy:metadata', \local_ltqreports\privacy\provider::get_reason());
        foreach (access::CAPABILITIES as $capability) {
            $this->assertNotNull(get_capability_info($capability), $capability);
        }
    }

    /**
     * The control console knows the feature key, on by default, on the instance level only.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], array_values($features::get_declaration(hook_callbacks::FEATURE)->levels));
    }

    /**
     * Header actions of a fresh page with the given address after the hook has run.
     *
     * @param string $path Address of the page.
     * @return string HTML of all header actions.
     */
    private function header_actions(string $path): string {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url($path);
        hook_callbacks::add_templates_link(new \core\hook\output\before_http_headers($PAGE->get_renderer('core')));
        return implode('', $PAGE->get_header_actions());
    }

    /**
     * The page "Custom reports" of the core gets a link to the templates for persons who may create reports, and
     * only this page (AK1). With the feature switched off there is no link (AK3).
     */
    public function test_link_on_the_page_of_the_core(): void {
        $this->setAdminUser();
        $actions = $this->header_actions('/reportbuilder/index.php');
        $this->assertStringContainsString('local-ltqreports-link', $actions);
        $this->assertStringContainsString('/local/ltqreports/index.php', $actions);
        $this->assertSame('', $this->header_actions('/reportbuilder/edit.php'));
        $this->assertSame('', $this->header_actions('/my/index.php'));

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('', $this->header_actions('/reportbuilder/index.php'));

        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame('', $this->header_actions('/reportbuilder/index.php'));
    }

    /**
     * The uninstallation removes the flags of the control console. Reports from templates are reports of the core
     * and stay.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        $reportid = creator::create('inactive30');
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));

        require_once($CFG->dirroot . '/local/ltqreports/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqreports_uninstall());

        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $this->assertTrue($DB->record_exists('reportbuilder_report', ['id' => $reportid]));
    }
}
