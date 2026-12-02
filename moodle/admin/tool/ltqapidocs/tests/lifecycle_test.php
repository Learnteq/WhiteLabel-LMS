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

namespace tool_ltqapidocs;

use tool_ltqapidocs\local\compat;

/**
 * Tests of installation, uninstallation, feature flag, admin page and language files.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\compat::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_tool_ltqapidocs_uninstall')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * Reset the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * The installation created the capability, the external function and the feature key; the admin page is under
     * Server > Web services.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'tool/ltqapidocs:view',
            'contextlevel' => CONTEXT_SYSTEM]));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'tool_ltqapidocs_get_openapi',
            'component' => 'tool_ltqapidocs']));
        $this->assertTrue(\local_ltqconsole\api\features::is_declared(compat::FEATURE));
        $this->assertTrue(compat::feature_enabled());
        $declaration = \local_ltqconsole\api\features::get_declaration(compat::FEATURE);
        $this->assertSame([CONTEXT_SYSTEM], $declaration->levels);
        $this->assertSame('tool_ltqapidocs', $declaration->component);

        $this->setAdminUser();
        $page = \admin_get_root(true, false)->locate('tool_ltqapidocs', true);
        $this->assertInstanceOf(\admin_externalpage::class, $page);
        $this->assertContains('webservicesettings', $page->path);
        $this->assertSame(['tool/ltqapidocs:view'], $page->req_capability);
    }

    /**
     * The feature key switches page, download and web service off; the console state is read through compat.
     */
    public function test_feature_flag(): void {
        $this->resetAfterTest();
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::feature_enabled());
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), null);
        $this->assertTrue(compat::feature_enabled());
        compat::override_for_testing(['feature' => false]);
        $this->assertFalse(compat::feature_enabled());
    }

    /**
     * The uninstallation removes the flags of the control console; the core removes capability and function.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
        require_once($CFG->dirroot . '/admin/tool/ltqapidocs/db/uninstall.php');
        $this->assertTrue(xmldb_tool_ltqapidocs_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
    }

    /**
     * The release of a missing plugin is empty, the release of this plugin is set, and without the forced setting of
     * the platform the suite version is empty.
     */
    public function test_compat_release(): void {
        $this->resetAfterTest();
        $this->assertSame('', compat::plugin_release('tool_doesnotexist'));
        $this->assertNotSame('', compat::plugin_release('tool_ltqapidocs'));
        $this->assertSame('', compat::suite_version());
    }

    /**
     * Language files have the same keys in alphabetical order.
     */
    public function test_language_files(): void {
        global $CFG;
        $keys = [];
        foreach (['en', 'de'] as $lang) {
            $string = [];
            include($CFG->dirroot . '/admin/tool/ltqapidocs/lang/' . $lang . '/tool_ltqapidocs.php');
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $keys[$lang], $lang);
        }
        $this->assertSame($keys['en'], $keys['de']);
    }
}
