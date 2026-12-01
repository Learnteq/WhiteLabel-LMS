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

namespace local_ltqcontent\api;

use local_ltqcontent\local\compat;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/content_testcase.php');

/**
 * Tests of the metadata interface: set, read, validate, clear and delete (EP-08, US-E28-005).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(metadata::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\event\metadata_updated::class)]
final class metadata_test extends content_testcase {
    /**
     * Set and read metadata of an activity, with event.
     */
    public function test_set_and_get_module(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $sink = $this->redirectEvents();
        $record = metadata::set($context, [
            'objective' => "First objective\r\nSecond <b>objective</b>",
            'level' => 'intermediate',
            'durationmin' => '25',
            'lang' => 'de',
            'license' => 'cc-4.0',
            'provenance' => provenance::MACHINE_EDITED,
            'provenancemethod' => '  Text   generation ',
            'reviewerrole' => 'editingteacher',
            'timereviewed' => compat::now() - DAYSECS,
        ]);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame("First objective\nSecond objective", $record->objective);
        $this->assertSame('intermediate', $record->level);
        $this->assertEquals(25, $record->durationmin);
        $this->assertSame('Text generation', $record->provenancemethod);
        $this->assertSame('module', $record->itemtype);
        $this->assertEquals($page->cmid, $record->itemid);
        $this->assertEquals($context->id, $record->contextid);
        $this->assertEquals(get_admin()->id, $record->usermodified);
        $this->assertEquals($record, metadata::get($context));
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\local_ltqcontent\event\metadata_updated::class, $events[0]);
        $this->assertSame('machine_edited', $events[0]->other['provenance']);
        $this->assertEquals($course->id, $events[0]->courseid);
        $this->assertEquals([$page->cmid => $record], metadata::get_for_cms([$page->cmid, 0]));
    }

    /**
     * Fields missing in the input keep their value; empty values clear; an unchanged call triggers no event.
     */
    public function test_partial_update_clear_and_unchanged(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        metadata::set($context, ['objective' => 'Goal', 'level' => 'advanced']);
        $record = metadata::set($context, ['durationmin' => 90]);
        $this->assertSame('Goal', $record->objective);
        $this->assertSame('advanced', $record->level);
        $this->assertEquals(90, $record->durationmin);

        $sink = $this->redirectEvents();
        metadata::set($context, ['level' => 'advanced']);
        $this->assertCount(0, $sink->get_events());

        $record = metadata::set($context, ['level' => '', 'durationmin' => 0]);
        $this->assertNull($record->level);
        $this->assertNull($record->durationmin);
        $this->assertCount(1, $sink->get_events());

        $this->assertNull(metadata::set($context, ['objective' => '']));
        $this->assertNull(metadata::get($context));
        $this->assertCount(2, $sink->get_events());
        $this->assertSame('', $sink->get_events()[1]->other['provenance']);
        $sink->close();
    }

    /**
     * The event keeps the origin before and after a change, also when the origin is removed (QA-C0.1.0-009).
     */
    public function test_event_keeps_previous_origin(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $sink = $this->redirectEvents();
        metadata::set_provenance($context, provenance::MACHINE, 'Method', 'editingteacher', time() - DAYSECS);
        metadata::set($context, ['objective' => 'Goal', 'provenance' => provenance::MANUAL]);
        metadata::set($context, ['provenance' => '']);
        metadata::set($context, ['objective' => '']);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(4, $events);
        $this->assertSame(['', provenance::MACHINE], [$events[0]->other['previousprovenance'], $events[0]->other['provenance']]);
        $this->assertSame([provenance::MACHINE, provenance::MANUAL], [$events[1]->other['previousprovenance'],
            $events[1]->other['provenance']]);
        $this->assertSame([provenance::MANUAL, ''], [$events[2]->other['previousprovenance'], $events[2]->other['provenance']]);
        $this->assertSame(['', ''], [$events[3]->other['previousprovenance'], $events[3]->other['provenance']]);
        $this->assertStringContainsString("from 'machine' to 'manual'", $events[1]->get_description());
    }

    /**
     * Without an origin, method, role and review date are not kept.
     */
    public function test_method_needs_origin(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        metadata::set_provenance($context, provenance::IMPORTED, 'From a package');
        $record = metadata::set($context, ['provenance' => '']);
        $this->assertNull($record);
        $record = metadata::set($context, ['objective' => 'Goal', 'provenancemethod' => 'Method']);
        $this->assertNull($record->provenancemethod);
    }

    /**
     * Data for the validation test.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'level' => [['level' => 'expert'], 'level'],
            'duration negative' => [['durationmin' => -5], 'durationmin'],
            'duration too long' => [['durationmin' => metadata::MAX_DURATION + 1], 'durationmin'],
            'language' => [['lang' => 'xx_unknown'], 'lang'],
            'licence' => [['license' => 'no-such-licence'], 'license'],
            'origin' => [['provenance' => 'unregistered'], 'provenance'],
            'role' => [['provenance' => 'imported', 'reviewerrole' => 'nosuchrole'], 'reviewerrole'],
            'machine without role' => [['provenance' => 'machine', 'timereviewed' => 1000], 'reviewerrole'],
            'machine without date' => [['provenance' => 'machine', 'reviewerrole' => 'editingteacher'], 'timereviewed'],
            'date in future' => [['provenance' => 'imported', 'timereviewed' => 4102444800], 'timereviewed'],
            'objective too long' => [['objective' => str_repeat('a', metadata::MAX_OBJECTIVE + 1)], 'objective'],
            'method too long' => [['provenance' => 'imported', 'provenancemethod' => str_repeat('m', 256)],
                'provenancemethod'],
        ];
    }

    /**
     * Invalid values are refused with a message per field and nothing is stored.
     *
     * @param array $data Input.
     * @param string $field Expected field with an error.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_validation(array $data, string $field): void {
        $this->setAdminUser();
        $normalised = metadata::normalise($data) + array_fill_keys(metadata::FIELDS, null);
        $this->assertArrayHasKey($field, metadata::validate($normalised));
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        try {
            metadata::set($context, $data);
            $this->fail('An exception was expected.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString($field, $e->getMessage());
        }
        $this->assertNull(metadata::get($context));
    }

    /**
     * Metadata exist for courses and course modules only.
     */
    public function test_unsupported_context(): void {
        $this->assertFalse(metadata::is_supported_context(\context_system::instance()));
        $this->assertFalse(metadata::is_supported_context(\context_course::instance(SITEID)));
        $this->expectException(\coding_exception::class);
        metadata::get(\context_system::instance());
    }

    /**
     * Deleting a course module deletes its metadata; other activities keep theirs.
     */
    public function test_delete_with_module(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_module::instance($page1->cmid), ['level' => 'advanced']);
        metadata::set(\context_module::instance($page2->cmid), ['level' => 'advanced']);
        $this->delete_module((int) $page1->cmid);
        $this->assertCount(1, metadata::get_for_cms([$page1->cmid, $page2->cmid]));
        $this->assertArrayHasKey($page2->cmid, metadata::get_for_cms([$page2->cmid]));
    }

    /**
     * Deleting a course deletes the metadata of the course and its activities, not those of other courses.
     */
    public function test_delete_with_course(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_course::instance($course->id), ['level' => 'advanced']);
        metadata::set(\context_module::instance($page->cmid), ['level' => 'advanced']);
        metadata::set(\context_course::instance($other->id), ['level' => 'advanced']);
        delete_course($course, false);
        $this->assertSame(1, $DB->count_records(metadata::TABLE));
        $this->assertNotNull(metadata::get(\context_course::instance($other->id)));
    }

    /**
     * The deletion of an account removes the reference to the person.
     */
    public function test_user_deleted(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $course = $this->getDataGenerator()->create_course();
        $record = metadata::set(\context_course::instance($course->id), ['level' => 'advanced']);
        $this->assertEquals($user->id, $record->usermodified);
        $this->setAdminUser();
        delete_user($user);
        $this->assertEquals(0, $DB->get_field(metadata::TABLE, 'usermodified', ['id' => $record->id]));
    }

    /**
     * Options of the form contain the stored keys.
     */
    public function test_options(): void {
        $this->assertArrayHasKey('cc-4.0', metadata::license_options());
        $this->assertArrayHasKey('de', metadata::language_options());
        $this->assertArrayHasKey('editingteacher', metadata::role_options());
        $this->assertSame('nosuchrole', metadata::role_name('nosuchrole'));
        $this->assertSame(['', 'introductory', 'intermediate', 'advanced'], array_keys(metadata::level_options()));
    }
}
