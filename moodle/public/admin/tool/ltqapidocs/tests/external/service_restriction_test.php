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

use tool_ltqapidocs\tests\fixtures\testable_server;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/testable_server.php');

/**
 * Proof of US-E17-011 AK2 with the core: a token of a restricted service may call only the functions of its service.
 *
 * The check is behaviour of the core (webservice_base_server::load_function_info()), the plugin only documents it.
 * Rejected calls end with webservice_access_exception (error code accessexception) before the function runs; the
 * event webservice_function_called is only written for allowed calls, and invalid tokens write
 * webservice_login_failed. The REST server writes the rejection to the error log of the server (see the README).
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class service_restriction_test extends \advanced_testcase {
    /**
     * Create a restricted service with one function, a user with the right to use REST and a token.
     *
     * @return array Token and user.
     */
    private function create_token(): array {
        global $DB;
        set_config('enablewebservices', 1);
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('webservice/rest:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        assign_capability('tool/ltqapidocs:view', CAP_ALLOW, $roleid, \context_system::instance()->id);
        $this->getDataGenerator()->role_assign($roleid, $user->id);
        $serviceid = $DB->insert_record('external_services', (object) [
            'name' => 'Restricted test service',
            'shortname' => 'ltq_test_restricted',
            'enabled' => 1,
            'restrictedusers' => 1,
            'requiredcapability' => '',
            'timecreated' => time(),
            'downloadfiles' => 0,
            'uploadfiles' => 0,
        ]);
        $DB->insert_record('external_services_functions', (object) [
            'externalserviceid' => $serviceid,
            'functionname' => 'tool_ltqapidocs_get_openapi',
        ]);
        $DB->insert_record('external_services_users', (object) [
            'externalserviceid' => $serviceid,
            'userid' => $user->id,
            'timecreated' => time(),
        ]);
        $service = $DB->get_record('external_services', ['id' => $serviceid]);
        $token = \core_external\util::generate_token(
            EXTERNAL_TOKEN_PERMANENT,
            $service,
            (int) $user->id,
            \context_system::instance()
        );
        return [$token, $user];
    }

    /**
     * The function of the service is allowed and documented with that service; a function outside the service is
     * refused with an error code and without the event of a call.
     */
    public function test_function_outside_service_is_refused(): void {
        $this->resetAfterTest();
        [$token] = $this->create_token();

        $server = new testable_server(WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN);
        $info = $server->check_call($token, 'tool_ltqapidocs_get_openapi');
        $this->assertSame('tool_ltqapidocs_get_openapi', $info->name);
        // The service was created by the administration: the document to pass on does not name it, the page and the
        // command line with --include-custom-services do.
        $records = \tool_ltqapidocs\local\catalogue::records('tool_ltqapidocs');
        $this->assertSame([], \tool_ltqapidocs\local\catalogue::functions($records)[0]->services);
        $documented = \tool_ltqapidocs\local\catalogue::functions($records, true);
        $this->assertSame(['ltq_test_restricted'], $documented[0]->services);

        $sink = $this->redirectEvents();
        $server = new testable_server(WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN);
        try {
            $server->check_call($token, 'core_webservice_get_site_info');
            $this->fail('The call outside the service was not refused.');
        } catch (\webservice_access_exception $e) {
            $this->assertSame('accessexception', $e->errorcode);
            $this->assertStringContainsString('core_webservice_get_site_info', $e->debuginfo);
        }
        $events = array_map(fn($event) => get_class($event), $sink->get_events());
        $this->assertNotContains(\core\event\webservice_function_called::class, $events);
        $sink->close();
    }

    /**
     * An unknown token is refused and logged with the event webservice_login_failed.
     */
    public function test_invalid_token_is_logged(): void {
        $this->resetAfterTest();
        $this->create_token();
        $sink = $this->redirectEvents();
        $server = new testable_server(WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN);
        try {
            $server->check_call('0123456789abcdef0123456789abcdef', 'tool_ltqapidocs_get_openapi');
            $this->fail('The unknown token was not refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidtoken', $e->errorcode);
        }
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\core\event\webservice_login_failed::class, $events[0]);
        $this->assertSame('invalid_token', $events[0]->other['reason']);
        $sink->close();
    }
}
