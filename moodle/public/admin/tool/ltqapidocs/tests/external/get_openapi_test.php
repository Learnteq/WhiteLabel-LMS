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

namespace tool_ltqapidocs\external;

use core_external\external_api;
use tool_ltqapidocs\local\compat;

/**
 * Tests of the web service tool_ltqapidocs_get_openapi: rights, context, feature flag (AK4) and component filter.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_openapi::class)]
final class get_openapi_test extends \advanced_testcase {
    /**
     * Reset the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * A manager gets the document through the core call path, with checksum and figures; the filter by component
     * limits the paths.
     */
    public function test_manager_gets_document(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $user->id);
        $this->setUser($user);
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('tool_ltqapidocs_get_openapi', ['component' => 'tool_ltqapidocs']);
        $this->assertFalse($response['error']);
        $data = $response['data'];
        $document = json_decode($data['openapi'], true);
        $this->assertSame('3.1.0', $document['openapi']);
        $this->assertSame(1, $data['functions']);
        $this->assertSame(0, $data['undocumented']);
        $this->assertSame(hash('sha256', $data['openapi']), $data['sha256']);
        $this->assertSame(['/webservice/rest/server.php#tool_ltqapidocs_get_openapi'], array_keys($document['paths']));

        $all = get_openapi::execute();
        $this->assertGreaterThanOrEqual(1, $all['functions']);
        $this->assertCount($all['functions'], json_decode($all['openapi'], true)['paths']);
    }

    /**
     * Without the capability the core error required_capability_exception, without login the error of the context
     * check, for a component outside the suite invalid_parameter_exception.
     */
    public function test_rights_and_parameters(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('tool_ltqapidocs_get_openapi', []);
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);

        $this->setAdminUser();
        $this->expectException(\invalid_parameter_exception::class);
        get_openapi::execute('mod_forum');
    }

    /**
     * Not logged in: the context check of the core refuses the call.
     */
    public function test_requires_login(): void {
        $this->resetAfterTest();
        $this->setUser(null);
        $this->expectException(\require_login_exception::class);
        get_openapi::execute();
    }

    /**
     * With the feature key switched off, the defined error featuredisabled instead of a server error (AK4).
     */
    public function test_feature_disabled(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('tool_ltqapidocs_get_openapi', []);
        $this->assertTrue($response['error']);
        $this->assertSame('featuredisabled', $response['exception']->errorcode);
        $this->assertSame(get_string('featuredisabled', 'tool_ltqapidocs'), $response['exception']->message);
    }
}
