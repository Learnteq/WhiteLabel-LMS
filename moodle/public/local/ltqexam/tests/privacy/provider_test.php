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

namespace local_ltqexam\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqexam\local\compat;
use local_ltqexam\local\log;
use local_ltqexam\local\quiz_settings;
use local_ltqexam\tests\exam_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/exam_testcase.php');

/**
 * Tests of the privacy provider: log of the session protection and the person who changed the settings.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends exam_testcase {
    /** @var \stdClass Quiz of the first course. */
    private \stdClass $quiz1;

    /** @var \stdClass Quiz of the second course. */
    private \stdClass $quiz2;

    /** @var \stdClass First learner. */
    private \stdClass $student1;

    /** @var \stdClass Second learner. */
    private \stdClass $student2;

    /** @var \stdClass Teacher who changed the settings of quiz 1. */
    private \stdClass $teacher;

    /**
     * Two quizzes; student 1 has entries in both, student 2 only in quiz 1.
     */
    protected function setUp(): void {
        parent::setUp();
        $course1 = $this->getDataGenerator()->create_course();
        $course2 = $this->getDataGenerator()->create_course();
        $this->quiz1 = $this->create_quiz($course1, ['timelimit' => self::TIMELIMIT]);
        $this->quiz2 = $this->create_quiz($course2, ['timelimit' => self::TIMELIMIT]);
        $this->student1 = $this->getDataGenerator()->create_and_enrol($course1, 'student');
        $this->getDataGenerator()->enrol_user($this->student1->id, $course2->id, 'student');
        $this->student2 = $this->getDataGenerator()->create_and_enrol($course1, 'student');
        $this->teacher = $this->getDataGenerator()->create_and_enrol($course1, 'editingteacher');
        $this->setUser($this->teacher);
        quiz_settings::save((int) $this->quiz1->cmid, true, 30, 10);
        $this->setAdminUser();

        $a1 = $this->start_attempt($this->quiz1, $this->student1);
        $a2 = $this->start_attempt($this->quiz2, $this->student1);
        $a3 = $this->start_attempt($this->quiz1, $this->student2);
        log::add($a1->get_attemptid(), (int) $this->student1->id, log::WARNED);
        log::add($a1->get_attemptid(), (int) $this->student1->id, log::EXTENDED);
        log::add($a2->get_attemptid(), (int) $this->student1->id, log::EXTENDED);
        log::add($a3->get_attemptid(), (int) $this->student2->id, log::EXTENDED);
    }

    /**
     * Module context of a quiz.
     *
     * @param \stdClass $quiz Quiz.
     * @return \context_module
     */
    private function ctx(\stdClass $quiz): \context_module {
        return \context_module::instance($quiz->cmid);
    }

    /**
     * Metadata names both tables with all fields that refer to a person; there is nothing else.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqexam'));
        $items = $collection->get_collection();
        $this->assertSame(['local_ltqexam_log', 'local_ltqexam_quiz'], array_map(fn($item) => $item->get_name(), $items));
        $this->assertArrayHasKey('userid', $items[0]->get_privacy_fields());
        $this->assertArrayHasKey('usermodified', $items[1]->get_privacy_fields());
    }

    /**
     * Contexts and persons.
     */
    public function test_contexts_and_users(): void {
        $contexts = provider::get_contexts_for_userid((int) $this->student1->id)->get_contextids();
        sort($contexts);
        $expected = [$this->ctx($this->quiz1)->id, $this->ctx($this->quiz2)->id];
        sort($expected);
        $this->assertEquals($expected, $contexts);
        $this->assertEquals(
            [$this->ctx($this->quiz1)->id],
            provider::get_contexts_for_userid((int) $this->teacher->id)->get_contextids()
        );
        $userlist = new userlist($this->ctx($this->quiz1), 'local_ltqexam');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $expected = [(int) $this->student1->id, (int) $this->student2->id, (int) $this->teacher->id];
        sort($expected);
        $this->assertEquals($expected, $ids);
        $userlist = new userlist(\context_system::instance(), 'local_ltqexam');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());
    }

    /**
     * Export: the log entries of the person per quiz and the settings changed by the person.
     */
    public function test_export(): void {
        $context = $this->ctx($this->quiz1);
        provider::export_user_data(new approved_contextlist($this->student1, 'local_ltqexam', [$context->id]));
        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data([get_string('pluginname', 'local_ltqexam')]);
        $this->assertCount(2, $data->sessionlog);
        $kinds = array_column($data->sessionlog, 'kind');
        $this->assertContains(get_string('logkind_warned', 'local_ltqexam'), $kinds);

        writer::reset();
        provider::export_user_data(new approved_contextlist($this->teacher, 'local_ltqexam', [$context->id]));
        $settings = writer::with_context($context)->get_related_data([get_string('pluginname', 'local_ltqexam')], 'settings');
        $this->assertSame(30, $settings->saveinterval);
    }

    /**
     * Deletion for one person removes the entries of that person in the approved quiz only.
     */
    public function test_delete_for_user(): void {
        global $DB;
        provider::delete_data_for_user(new approved_contextlist(
            $this->student1,
            'local_ltqexam',
            [$this->ctx($this->quiz1)->id]
        ));
        $this->assertSame(1, $DB->count_records(log::TABLE, ['userid' => $this->student1->id]));
        $this->assertSame(1, $DB->count_records(log::TABLE, ['userid' => $this->student2->id]));
        provider::delete_data_for_user(new approved_contextlist(
            $this->teacher,
            'local_ltqexam',
            [$this->ctx($this->quiz1)->id]
        ));
        $this->assertSame(0, (int) quiz_settings::get((int) $this->quiz1->cmid)->usermodified);
        $this->assertSame(1, (int) quiz_settings::get((int) $this->quiz1->cmid)->enabled);
    }

    /**
     * Deletion for several persons and for all persons of a context.
     */
    public function test_delete_for_users_and_context(): void {
        global $DB;
        $context = $this->ctx($this->quiz1);
        provider::delete_data_for_users(new approved_userlist($context, 'local_ltqexam', [(int) $this->student2->id]));
        $this->assertSame(0, $DB->count_records(log::TABLE, ['userid' => $this->student2->id]));
        $this->assertSame(3, $DB->count_records(log::TABLE));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(1, $DB->count_records(log::TABLE));
        $this->assertSame(0, (int) quiz_settings::get((int) $this->quiz1->cmid)->usermodified);
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(1, $DB->count_records(log::TABLE));
    }

    /**
     * AK4: the plugin stores no behaviour data. The log only knows warnings and extensions and has no further
     * columns.
     */
    public function test_no_behaviour_data(): void {
        global $DB;
        $columns = array_keys($DB->get_columns(log::TABLE));
        sort($columns);
        $this->assertSame(['attemptid', 'id', 'kind', 'timecreated', 'userid'], $columns);
        $this->assertSame([log::WARNED, log::EXTENDED], log::KINDS);
        $kinds = $DB->get_fieldset_sql('SELECT DISTINCT kind FROM {' . log::TABLE . '} ORDER BY kind');
        $this->assertSame(['extended', 'warned'], $kinds);
        $this->assertSame(0, compat::get_touches_for_testing());
    }
}
