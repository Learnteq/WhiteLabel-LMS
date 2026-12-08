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

namespace block_ltqgrading\external;

use block_ltqgrading\local\compat;
use block_ltqgrading\tests\grading_testcase;
use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/grading_testcase.php');

/**
 * Tests of the web service block_ltqgrading_get_items.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_items::class)]
final class get_items_test extends grading_testcase {
    /** @var \stdClass Teacher of both courses. */
    private \stdClass $teacher;

    /** @var \stdClass Teacher of the second course only. */
    private \stdClass $other;

    /**
     * Two courses with three assignments with open submissions.
     */
    protected function setUp(): void {
        parent::setUp();
        $first = $this->create_course(['fullname' => 'First']);
        $second = $this->create_course(['fullname' => 'Second']);
        $this->teacher = $this->create_user_in([$first, $second], 'editingteacher');
        $this->other = $this->create_user_in([$second], 'editingteacher');
        $student = $this->create_user_in([$first, $second]);
        $this->submit($this->create_assign($first, 'One'), $student, self::NOW - 3 * HOURSECS);
        $this->submit($this->create_assign($first, 'Two'), $student, self::NOW - 2 * HOURSECS);
        $this->submit($this->create_assign($second, 'Three'), $student, self::NOW - HOURSECS);
    }

    /**
     * Call the web service as the AJAX layer does.
     *
     * @param array $args Arguments.
     * @return array
     */
    private function call(array $args = []): array {
        $result = get_items::execute(...$args);
        return external_api::clean_returnvalue(get_items::execute_returns(), $result);
    }

    /**
     * The calling person gets the own open grading, paginated, without names of participants.
     */
    public function test_own_items_paginated(): void {
        $this->setUser($this->teacher);
        $result = $this->call();
        $this->assertSame('items', $result['state']);
        $this->assertSame(3, $result['total']);
        $this->assertSame(3, $result['activities']);
        $this->assertSame(['One', 'Two', 'Three'], array_column($result['items'], 'name'));
        $this->assertStringContainsString('/blocks/ltqgrading/open.php?cmid=', $result['items'][0]['url']);
        $this->assertSame('First', $result['items'][0]['coursename']);

        $page = $this->call([1, 2]);
        $this->assertSame(['Three'], array_column($page['items'], 'name'));
        $this->assertSame(3, $page['activities']);
        $this->assertSame([], $this->call([5, 2])['items']);

        // Another teacher sees only the own course.
        $this->setUser($this->other);
        $this->assertSame(['Three'], array_column($this->call()['items'], 'name'));
    }

    /**
     * A person without grading capability gets the state notgrader and no entries.
     */
    public function test_not_grader(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $result = $this->call();
        $this->assertSame('notgrader', $result['state']);
        $this->assertSame([], $result['items']);
    }

    /**
     * Invalid page and page size are rejected.
     */
    public function test_invalid_parameters(): void {
        $this->setUser($this->teacher);
        // Page size after 07, section 6.3: default 50, at most 500.
        $this->assertSame(50, get_items::PERPAGE_DEFAULT);
        $this->assertSame(500, get_items::MAX_PERPAGE);
        $this->assertCount(3, $this->call([0, 500])['items']);
        foreach ([[-1, 10], [0, 0], [0, 501]] as $args) {
            try {
                $this->call($args);
                $this->fail('Invalid parameters were accepted.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertInstanceOf(\invalid_parameter_exception::class, $e);
            }
        }
    }

    /**
     * Switched off feature: featuredisabled. Guests get no data.
     */
    public function test_feature_off_and_guest(): void {
        $this->setUser($this->teacher);
        compat::override_for_testing(['feature:block_ltqgrading' => false]);
        try {
            $this->call();
            $this->fail('The switched off feature returned data.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        compat::override_for_testing(null);
        $this->setGuestUser();
        $this->expectException(\moodle_exception::class);
        $this->call();
    }

    /**
     * The function is declared as AJAX function that reads.
     */
    public function test_declaration(): void {
        global $DB;
        $function = $DB->get_record('external_functions', ['name' => 'block_ltqgrading_get_items'], '*', MUST_EXIST);
        $this->assertSame('block_ltqgrading', $function->component);
        $info = external_api::external_function_info('block_ltqgrading_get_items');
        $this->assertTrue($info->allowed_from_ajax);
        $this->assertSame('read', $info->type);
    }
}
