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

namespace local_ltqexam;

use local_ltqexam\local\compat;
use local_ltqexam\local\hook_callbacks;
use local_ltqexam\local\log;
use local_ltqexam\local\quiz_settings;
use local_ltqexam\tests\exam_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/exam_testcase.php');

/**
 * Tests of installation, uninstallation, feature declaration, retention task, consistency and backup.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqexam\task\cleanup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(log::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(quiz_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_local_ltqexam_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_local_ltqexam_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqexam_uninstall')]
final class lifecycle_test extends exam_testcase {
    /**
     * The installation created both tables and registered capability, external function, task and hook callbacks.
     */
    public function test_installation(): void {
        global $DB;
        $manager = $DB->get_manager();
        $this->assertTrue($manager->table_exists(quiz_settings::TABLE));
        $this->assertTrue($manager->table_exists(log::TABLE));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqexam:configure']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqexam_extend_session']));
        $this->assertNotNull(\core\task\manager::get_scheduled_task(\local_ltqexam\task\cleanup::class));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqexam', array_column($callbacks, 'component'));
        $this->assertSame(log::DEFAULT_RETENTION_DAYS, (int) get_config('local_ltqexam', 'retentiondays'));
    }

    /**
     * The control console knows the feature key, on by default and switchable down to a course, and counts the
     * quizzes in exam mode.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $declaration = $features::get_declaration(hook_callbacks::FEATURE);
        $this->assertContains(CONTEXT_COURSE, $declaration->levels);
        $this->assertContains(CONTEXT_COURSECAT, $declaration->levels);

        $course = $this->getDataGenerator()->create_course();
        $this->create_quiz($course);
        $this->create_quiz($course, [], false);
        $other = $this->getDataGenerator()->create_course();
        $this->create_quiz($other);
        $this->assertSame(2, $features::count_data(hook_callbacks::FEATURE, \context_system::instance()));
        $this->assertSame(1, $features::count_data(hook_callbacks::FEATURE, \context_course::instance($course->id)));
    }

    /**
     * The task deletes log entries after the retention period and settings of quizzes that no longer exist.
     */
    public function test_cleanup_task(): void {
        global $DB;
        [$course, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        log::add($attemptobj->get_attemptid(), (int) $student->id, log::EXTENDED);
        $this->set_time(200 * DAYSECS);
        log::add($attemptobj->get_attemptid(), (int) $student->id, log::WARNED);
        $this->set_time(366 * DAYSECS);

        // Settings of a quiz whose course module is gone without the event, as after the deletion of a course.
        $DB->insert_record(quiz_settings::TABLE, (object) ['cmid' => $quiz->cmid + 1000, 'enabled' => 1,
            'saveinterval' => 60, 'extensionmin' => 10, 'usermodified' => 0, 'timecreated' => 0, 'timemodified' => 0]);

        $task = new \local_ltqexam\task\cleanup();
        $this->assertNotEmpty($task->get_name());
        $this->expectOutputRegex('/1 log entries and 1 quiz settings deleted/');
        $task->execute();
        $this->assertSame(1, $DB->count_records(log::TABLE));
        $this->assertSame(1, $DB->count_records(quiz_settings::TABLE));

        set_config('retentiondays', 100, 'local_ltqexam');
        $this->assertSame(1, log::purge_expired());
        $this->assertSame(0, $DB->count_records(log::TABLE));
        $this->assertNotNull(quiz_settings::get((int) $quiz->cmid));
        $this->assertTrue($DB->record_exists('course', ['id' => $course->id]));
    }

    /**
     * Deleting an attempt in the core removes its log entries (hook attempt_state_changed); deleting the quiz removes
     * its settings (observer).
     */
    public function test_attempt_and_quiz_deletion(): void {
        global $DB;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $other = $this->start_attempt($quiz, $this->getDataGenerator()->create_user());
        log::add($attemptobj->get_attemptid(), (int) $student->id, log::EXTENDED);
        log::add($other->get_attemptid(), (int) $other->get_userid(), log::EXTENDED);
        quiz_delete_attempt($attemptobj->get_attempt(), $quiz);
        $this->assertSame(0, $DB->count_records(log::TABLE, ['attemptid' => $attemptobj->get_attemptid()]));
        $this->assertSame(1, $DB->count_records(log::TABLE));

        compat::delete_module((int) $quiz->cmid);
        $this->assertSame(0, $DB->count_records(quiz_settings::TABLE));
        $this->assertSame(0, $DB->count_records(log::TABLE));
    }

    /**
     * Duplicating a quiz with the Backup API of the core copies the exam settings; the log is not copied.
     */
    public function test_duplicate_copies_settings(): void {
        global $DB;
        [, $quiz, $student] = $this->create_setup();
        quiz_settings::save((int) $quiz->cmid, true, 120, 5);
        $attemptobj = $this->start_attempt($quiz, $student);
        log::add($attemptobj->get_attemptid(), (int) $student->id, log::EXTENDED);
        $settings = quiz_settings::get(compat::duplicate_module((int) $quiz->cmid));
        $this->assertNotNull($settings);
        $this->assertSame(1, (int) $settings->enabled);
        $this->assertSame(120, (int) $settings->saveinterval);
        $this->assertSame(5, (int) $settings->extensionmin);
        $this->assertSame(1, $DB->count_records(log::TABLE));
    }

    /**
     * The uninstallation removes the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($course->id), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        require_once($CFG->dirroot . '/local/ltqexam/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqexam_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
    }
}
