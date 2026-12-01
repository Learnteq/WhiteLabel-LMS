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

namespace local_ltqplatform\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqplatform\local\banner;
use local_ltqplatform\local\notices;
use local_ltqplatform\local\reservations;

/**
 * Tests of the privacy provider.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass Teacher with a registration. */
    private \stdClass $teacher;

    /** @var \stdClass Other teacher. */
    private \stdClass $other;

    /** @var \context_module Context of the first quiz. */
    private \context_module $context;

    /** @var \context_module Context of the second quiz. */
    private \context_module $othercontext;

    /**
     * Two quizzes with registrations of two teachers.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $quiz2 = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $this->context = \context_module::instance($quiz->cmid);
        $this->othercontext = \context_module::instance($quiz2->cmid);
        foreach ([[$quiz->cmid, $this->teacher], [$quiz2->cmid, $this->other]] as [$cmid, $user]) {
            $DB->insert_record(reservations::TABLE, (object) ['uuid' => \core\uuid::generate(), 'cmid' => $cmid,
                'timestart' => 1803456000, 'duration' => 90, 'participants' => 450, 'status' => 'confirmed',
                'remoteid' => 'r-' . $cmid, 'userid' => $user->id, 'timecreated' => 1800000000, 'timemodified' => 1800000000]);
        }
    }

    /**
     * Table, external location and preferences are declared with existing strings.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqplatform'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertSame([reservations::TABLE, 'capacityplanner', banner::PREFERENCE, notices::PREFERENCE], $names);
        foreach ($collection->get_collection() as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'local_ltqplatform'));
            foreach ($item->get_privacy_fields() ?? [] as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'local_ltqplatform'), $string);
            }
        }
    }

    /**
     * Contexts and persons are found.
     */
    public function test_contexts_and_users(): void {
        $this->assertSame(
            [(int) $this->context->id],
            array_map('intval', provider::get_contexts_for_userid($this->teacher->id)->get_contextids())
        );
        $userlist = new userlist($this->context, 'local_ltqplatform');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $this->teacher->id], array_map('intval', $userlist->get_userids()));
        $userlist = new userlist(\context_system::instance(), 'local_ltqplatform');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());
    }

    /**
     * The registration and the preferences are exported.
     */
    public function test_export(): void {
        set_user_preference(notices::PREFERENCE, 'one,two', $this->teacher->id);
        set_user_preference(banner::PREFERENCE, '{"users":"80:1"}', $this->teacher->id);
        $this->export_context_data_for_user($this->teacher->id, $this->context, 'local_ltqplatform');
        $data = writer::with_context($this->context)->get_data([get_string('privacy:path:examres', 'local_ltqplatform')]);
        $this->assertSame(450, $data->participants);
        $this->assertSame(90, $data->duration);
        provider::export_user_preferences($this->teacher->id);
        $prefs = writer::with_context(\context_system::instance())->get_user_preferences('local_ltqplatform');
        $this->assertSame('one,two', $prefs->{notices::PREFERENCE}->value);
        $this->assertSame('{"users":"80:1"}', $prefs->{banner::PREFERENCE}->value);
    }

    /**
     * Deletion sets the reference to the person to 0 and keeps the registration.
     */
    public function test_delete_for_user(): void {
        global $DB;
        provider::delete_data_for_user(new approved_contextlist(
            $this->teacher,
            'local_ltqplatform',
            [$this->context->id, $this->othercontext->id]
        ));
        $this->assertSame(0, (int) $DB->get_field(reservations::TABLE, 'userid', ['cmid' => $this->context->instanceid]));
        $this->assertEquals($this->other->id, $DB->get_field(
            reservations::TABLE,
            'userid',
            ['cmid' => $this->othercontext->instanceid]
        ));
        $this->assertSame(2, $DB->count_records(reservations::TABLE));
    }

    /**
     * Deletion for all persons of a context and for a list of persons.
     */
    public function test_delete_for_context_and_users(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertSame(0, (int) $DB->get_field(reservations::TABLE, 'userid', ['cmid' => $this->context->instanceid]));
        provider::delete_data_for_users(new approved_userlist(
            $this->othercontext,
            'local_ltqplatform',
            [(int) $this->teacher->id]
        ));
        $this->assertEquals($this->other->id, $DB->get_field(
            reservations::TABLE,
            'userid',
            ['cmid' => $this->othercontext->instanceid]
        ));
        provider::delete_data_for_users(new approved_userlist(
            $this->othercontext,
            'local_ltqplatform',
            [(int) $this->other->id]
        ));
        $this->assertSame(0, (int) $DB->get_field(reservations::TABLE, 'userid', ['cmid' => $this->othercontext->instanceid]));
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(2, $DB->count_records(reservations::TABLE));
    }
}
