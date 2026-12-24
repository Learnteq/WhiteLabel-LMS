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

namespace tool_ltqexport\external;

use core_external\external_api;
use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Tests of the web services tool_ltqexport_start_job and tool_ltqexport_get_jobs (07, section 6.2).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(start_job::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_jobs::class)]
final class external_test extends export_testcase {
    /**
     * Call start_job and clean the result as the web service layer does.
     *
     * @param array $args Arguments.
     * @return array
     */
    private function start(array $args): array {
        $result = start_job::execute(...$args);
        return external_api::clean_returnvalue(start_job::execute_returns(), $result);
    }

    /**
     * Call get_jobs and clean the result.
     *
     * @param array $args Arguments.
     * @return array
     */
    private function jobs(array $args = []): array {
        $result = get_jobs::execute(...$args);
        return external_api::clean_returnvalue(get_jobs::execute_returns(), $result);
    }

    /**
     * A category manager starts an export of the category and of a list of its courses, follows it and gets the
     * address of the package; other categories, user data without right and other kinds are refused.
     */
    public function test_start_and_follow_with_rights(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $foreign = $this->getDataGenerator()->create_course(['category' => $other->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability(
            'tool/ltqexport:exportuserdata',
            CAP_PROHIBIT,
            $roleid,
            \context_coursecat::instance($category->id)
        );
        $this->setUser($manager);

        $started = $this->start(['coursebackup', (int) $category->id]);
        $this->assertSame('queued', $started['status']);
        $this->assertSame(1, $started['itemcount']);
        $this->run_export_tasks();
        $result = $this->jobs([$started['id'], true]);
        $this->assertSame(1, $result['total']);
        $job = $result['items'][0];
        $this->assertSame('done', $job['status']);
        $this->assertSame(100, $job['progress']);
        $this->assertSame(1, $job['done']);
        $this->assertStringContainsString('/pluginfile.php/' . \context_system::instance()->id . '/tool_ltqexport/export/'
            . $started['id'] . '/', $job['fileurl']);
        $this->assertSame((int) $course->id, $job['courses'][0]['courseid']);
        $this->assertSame(64, strlen($job['courses'][0]['sha256']));
        $this->assertSame(64, strlen($job['packagesha256']));

        $list = $this->start(['coursebackup', 0, true, [(int) $course->id]]);
        $this->assertSame(1, $list['itemcount']);
        $this->assertSame(2, $this->jobs()['total']);
        $this->assertCount(1, $this->jobs([0, false, 1, 1])['items']);

        foreach (
            [
            ['coursebackup', (int) $other->id],
            ['coursebackup', 0],
            ] as $args
        ) {
            try {
                $this->start($args);
                $this->fail('Exception expected.');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
        try {
            $this->start(['coursebackup', (int) $category->id, true, [], true]);
            $this->fail('Exception expected.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqexport:exportuserdata', 'tool_ltqexport'), $e->getMessage());
        }
        foreach ([['coursebackup', 0, true, [(int) $foreign->id]], ['users', (int) $category->id]] as $args) {
            try {
                $this->start($args);
                $this->fail('Exception expected.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame('invalidparameter', $e->errorcode);
            }
        }
    }

    /**
     * Without the right in any category the services are refused; jobs of other people are invisible.
     */
    public function test_no_rights_and_foreign_jobs(): void {
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        try {
            $this->start(['coursebackup', 0, true, [(int) $course->id]]);
            $this->fail('Exception expected.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        try {
            $this->jobs();
            $this->fail('Exception expected.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        try {
            $this->jobs([(int) $job->id]);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_nojob', $e->errorcode);
        }
    }

    /**
     * The services check the login and the context (validate_context), and refuse when the feature is off.
     */
    public function test_validate_context_and_feature(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser(null);
        try {
            $this->jobs();
            $this->fail('Exception expected.');
        } catch (\require_login_exception $e) {
            $this->assertSame('requireloginerror', $e->errorcode);
        }
        $this->setAdminUser();
        compat::override_for_testing(['feature' => false]);
        foreach ([fn() => $this->start(['coursebackup', 0, true, [(int) $course->id]]), fn() => $this->jobs()] as $call) {
            try {
                $call();
                $this->fail('Exception expected.');
            } catch (\moodle_exception $e) {
                $this->assertSame('featuredisabled', $e->errorcode);
            }
        }
        $this->assertSame(0, \core\di::get(\moodle_database::class)->count_records(job::TABLE));
    }

    /**
     * With the feature off an unknown category gives featuredisabled, not an error about the missing record.
     */
    public function test_feature_disabled_before_category_is_loaded(): void {
        $this->setAdminUser();
        compat::override_for_testing(['feature' => false]);
        try {
            $this->start(['coursebackup', 999999]);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
    }

    /**
     * The services are declared with type, capability and AJAX use.
     */
    public function test_definitions(): void {
        $start = external_api::external_function_info('tool_ltqexport_start_job');
        $this->assertSame('write', $start->type);
        $this->assertSame('tool/ltqexport:export', $start->capabilities);
        $this->assertTrue((bool) $start->allowed_from_ajax);
        $get = external_api::external_function_info('tool_ltqexport_get_jobs');
        $this->assertSame('read', $get->type);
        $this->assertTrue((bool) $get->loginrequired);
    }
}
