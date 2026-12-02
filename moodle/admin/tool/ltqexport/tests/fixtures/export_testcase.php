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

namespace tool_ltqexport\tests;

use tool_ltqexport\local\access;
use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;

/**
 * Common set-up of the tests of tool_ltqexport: courses with content, persons with rights in categories, jobs and
 * the run of the ad-hoc tasks.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class export_testcase extends \advanced_testcase {
    /**
     * Reset the database and act as administrator.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        $this->setAdminUser();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Create a course with a page, a forum with a discussion, a file resource and an enrolled student.
     *
     * @param array $record Fields of the course.
     * @return \stdClass Course.
     */
    protected function create_course_with_content(array $record = []): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course($record + ['numsections' => 2]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Welcome page',
            'content' => '<p>Hello</p>']);
        $forum = $generator->create_module('forum', ['course' => $course->id, 'name' => 'Questions']);
        $generator->create_module('resource', ['course' => $course->id, 'name' => 'Handout',
            'defaultfilename' => 'handout.txt']);
        $student = $generator->create_and_enrol($course, 'student');
        $generator->get_plugin_generator('mod_forum')->create_discussion(['course' => $course->id,
            'forum' => $forum->id, 'userid' => $student->id, 'message' => 'A question of a student']);
        return $course;
    }

    /**
     * Create a person with the role manager in a category.
     *
     * @param int $categoryid Category id.
     * @return \stdClass Person.
     */
    protected function create_category_manager(int $categoryid): \stdClass {
        global $DB;
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $generator->role_assign($roleid, $user->id, \context_coursecat::instance($categoryid)->id);
        return $user;
    }

    /**
     * Start an export of courses of a list as the current person.
     *
     * @param int[] $courseids Courses.
     * @param bool $userdata With user data.
     * @return \stdClass Job.
     */
    protected function start_list(array $courseids, bool $userdata = false): \stdClass {
        global $USER;
        return access::start((object) ['scope' => access::SCOPE_LIST, 'courseids' => $courseids,
            'userdata' => $userdata], (int) $USER->id);
    }

    /**
     * Run the ad-hoc tasks of the plugin as cron does, without output.
     *
     * @return void
     */
    protected function run_export_tasks(): void {
        global $USER;
        $user = clone($USER);
        ob_start();
        $this->runAdhocTasks(\tool_ltqexport\task\export_course::class);
        $this->runAdhocTasks(\tool_ltqexport\task\finalise_job::class);
        ob_end_clean();
        $this->setUser($user->id ? $user : null);
    }

    /**
     * Unpack the package of a job into a temporary directory.
     *
     * @param \stdClass $job Job.
     * @return string Directory.
     */
    protected function unpack_package(\stdClass $job): string {
        $file = job::package($job);
        $this->assertNotNull($file);
        $dir = make_request_directory();
        $this->assertNotFalse(get_file_packer('application/zip')->extract_to_pathname($file, $dir));
        return $dir;
    }

    /**
     * Read the file moodle_backup.xml of a course backup.
     *
     * @param string $mbz Path of the course backup.
     * @return string
     */
    protected function backup_info(string $mbz): string {
        $dir = make_request_directory();
        get_file_packer('application/vnd.moodle.backup')->extract_to_pathname($mbz, $dir);
        return (string) file_get_contents($dir . '/moodle_backup.xml');
    }
}
