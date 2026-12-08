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

namespace local_ltqtemplates\external;

use core_external\external_api;
use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\repository;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of the web services of local_ltqtemplates: rights, foreign categories and courses, invalid input, context
 * validation and the feature flag (07, section 6.2).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_templates::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(create_course::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(publish_template::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_job_status::class)]
final class external_test extends templates_testcase {
    /** @var \core_course_category Category A. */
    private \core_course_category $a;

    /** @var \core_course_category Category B. */
    private \core_course_category $b;

    /** @var \stdClass Template released for A. */
    private \stdClass $template;

    /** @var \stdClass Course creator in A. */
    private \stdClass $creator;

    /**
     * Two categories, a template for A and a course creator in A.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->a = $this->getDataGenerator()->create_category(['name' => 'A']);
        $this->b = $this->getDataGenerator()->create_category(['name' => 'B']);
        $this->template = $this->publish($this->create_source_course(), [(int) $this->a->id]);
        $this->creator = $this->create_course_creator($this->a);
    }

    /**
     * Call an external function and clean its result as the web service layer does.
     *
     * @param string $class Class of the function.
     * @param array $args Arguments.
     * @return array
     */
    private function call(string $class, array $args): array {
        $result = $class::execute(...$args);
        return external_api::clean_returnvalue($class::execute_returns(), $result);
    }

    /**
     * get_templates: the course creator of A gets the template for A and for all categories, nothing for B; persons
     * without rights in a category get the permission message.
     */
    public function test_get_templates(): void {
        $this->setUser($this->creator);
        $result = $this->call(get_templates::class, [(int) $this->a->id]);
        $this->assertCount(1, $result['templates']);
        $item = $result['templates'][0];
        $this->assertSame((int) $this->template->id, $item['id']);
        $this->assertSame($this->template->uuid, $item['uuid']);
        $this->assertSame([(int) $this->a->id], $item['categoryids']);
        $this->assertSame(3, $item['activities']);
        $this->assertSame('', $item['previewurl']);
        $this->assertCount(1, $this->call(get_templates::class, [0])['templates']);

        try {
            get_templates::execute((int) $this->b->id);
            $this->fail('No rights in B.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->expectException(\invalid_parameter_exception::class);
        get_templates::execute(-1);
    }

    /**
     * create_course: creates the course in A, refuses B, unknown templates and invalid names.
     */
    public function test_create_course(): void {
        global $DB;
        $this->setUser($this->creator);
        $result = $this->call(create_course::class, [(int) $this->template->id, (int) $this->a->id, 'API course', 'API-1']);
        $this->assertSame('done', $result['status']);
        $this->assertSame('API-1', $result['shortname']);
        $this->assertSame(2, $result['sections']);
        $this->assertSame(3, $result['activities']);
        $this->assertSame((int) $this->a->id, (int) $DB->get_field('course', 'category', ['id' => $result['courseid']]));

        $status = $this->call(get_job_status::class, [$result['courseid']]);
        $this->assertSame('done', $status['status']);
        $this->assertSame($this->template->uuid, $status['tpluuid']);
        $this->assertSame(1, $status['version']);

        $invalid = [
            [(int) $this->template->id, (int) $this->b->id, 'In B', ''],
            [(int) $this->template->id + 100, (int) $this->a->id, 'Unknown', ''],
            [(int) $this->template->id, (int) $this->a->id, '   ', ''],
            [0, (int) $this->a->id, 'Zero', ''],
            [(int) $this->template->id, (int) $this->a->id, 'Taken', 'API-1'],
            [(int) $this->template->id, (int) $this->a->id, str_repeat('x', 255), ''],
        ];
        foreach ($invalid as $args) {
            try {
                create_course::execute(...$args);
                $this->fail('Must be refused: ' . json_encode($args));
            } catch (\moodle_exception $e) {
                $this->assertNotEmpty($e->errorcode);
            }
        }
        $this->assertSame(1, $DB->count_records(repository::USE));
    }

    /**
     * publish_template: managers of the course publish drafts and versions; releasing needs the right in the target
     * categories (QA-T0.1.0-001); teachers and persons of other courses are refused; unknown and inaccessible courses
     * give the same answer (QA-T0.1.0-011); invalid status and categories are refused.
     */
    public function test_publish_template(): void {
        global $DB;
        $course = $this->create_source_course(['shortname' => 'apisource', 'category' => $this->a->id]);
        $manager = $this->getDataGenerator()->create_and_enrol($course, 'manager');
        $this->setUser($manager);
        $result = $this->call(publish_template::class, [(int) $course->id, 'API template', 'Description', [], true,
            'draft', 'First']);
        $this->assertSame(1, $result['version']);
        $this->assertSame('draft', $result['status']);
        foreach ([[[0], 'draft'], [[(int) $this->a->id], 'published'], [[(int) $this->b->id], 'draft']] as [$ids, $status]) {
            try {
                publish_template::execute((int) $course->id, 'API template', '', $ids, true, $status);
                $this->fail('A manager of the course only must not release: ' . json_encode($ids));
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \context_coursecat::instance($this->a->id));
        $again = $this->call(publish_template::class, [(int) $course->id, 'API template', '', [(int) $this->a->id]]);
        $this->assertSame($result['templateid'], $again['templateid']);
        $this->assertSame(2, $again['version']);
        $this->assertSame('published', $again['status']);

        foreach (
            [['status' => 'retired'], ['categoryids' => [-1]], ['categoryids' => [999999]], ['categoryids' => []],
                ['name' => '']] as $change
        ) {
            $args = array_merge(
                ['courseid' => (int) $course->id, 'name' => 'X', 'description' => '',
                'categoryids' => [(int) $this->a->id], 'includesub' => true, 'status' => 'published', 'changelog' => ''],
                $change
            );
            try {
                publish_template::execute(...array_values($args));
                $this->fail('Must be refused: ' . json_encode($change));
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame('invalidparameter', $e->errorcode);
            }
        }

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        try {
            publish_template::execute((int) $course->id, 'X', '', [0]);
            $this->fail('Teachers must not publish.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $other = $this->getDataGenerator()->create_course();
        $this->setUser($manager);
        $messages = [];
        foreach ([(int) $other->id, (int) $other->id + 1000] as $courseid) {
            try {
                publish_template::execute($courseid, 'X', '', [0]);
                $this->fail('A foreign or unknown course must be refused.');
            } catch (\require_login_exception $e) {
                $messages[] = $e->errorcode;
            }
        }
        $this->assertSame(['requireloginerror', 'requireloginerror'], $messages);
    }

    /**
     * get_job_status: courses without origin give none; persons without access to the course are refused.
     */
    public function test_get_job_status(): void {
        $course = $this->getDataGenerator()->create_course(['category' => $this->a->id]);
        $this->assertSame('none', $this->call(get_job_status::class, [(int) $course->id])['status']);
        $this->setUser($this->getDataGenerator()->create_user());
        try {
            get_job_status::execute((int) $course->id + 1000);
            $this->fail('An unknown course must be refused.');
        } catch (\require_login_exception $e) {
            $this->assertSame('requireloginerror', $e->errorcode);
        }
        $this->expectException(\require_login_exception::class);
        get_job_status::execute((int) $course->id);
    }

    /**
     * All functions answer featuredisabled when the feature is off.
     */
    public function test_feature_off(): void {
        compat::override_for_testing(['feature:' . access::FEATURE => false]);
        $calls = [
            fn() => get_templates::execute(0),
            fn() => create_course::execute((int) $this->template->id, (int) $this->a->id, 'Off', ''),
            fn() => publish_template::execute((int) $this->template->sourcecourseid, 'Off', '', [0]),
            fn() => get_job_status::execute((int) $this->template->sourcecourseid),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('The feature is off.');
            } catch (\moodle_exception $e) {
                $this->assertSame('featuredisabled', $e->errorcode);
            }
        }
    }
}
