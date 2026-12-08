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

namespace local_ltqtemplates\tests;

use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

/**
 * Common set-up of the tests of local_ltqtemplates: source courses with user data, published templates, categories
 * and persons with the roles of the core.
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class templates_testcase extends \advanced_testcase {
    /**
     * Reset the database, switch completion on and act as administrator.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/course/lib.php');
        set_config('enablecompletion', 1);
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
     * Source course with two sections, three activities with completion rules, a course image and user data (a
     * student with a forum post and an assignment submission).
     *
     * @param array $record Further fields of the course.
     * @return \stdClass Course.
     */
    protected function create_source_course(array $record = []): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course($record + [
            'fullname' => 'Source course',
            'numsections' => 2,
            'enablecompletion' => 1,
        ]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Welcome page',
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1]);
        $assign = $generator->create_module('assign', ['course' => $course->id, 'section' => 2, 'name' => 'First task',
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1,
            'assignsubmission_onlinetext_enabled' => 1]);
        $forum = $generator->create_module('forum', ['course' => $course->id, 'section' => 2, 'name' => 'Questions']);

        $student = $generator->create_and_enrol($course, 'student');
        $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id,
            'forum' => $forum->id,
            'userid' => $student->id,
            'name' => 'Private question of the student',
        ]);
        $generator->get_plugin_generator('mod_assign')->create_submission([
            'userid' => $student->id,
            'cmid' => $assign->cmid,
            'onlinetext' => 'Answer of the student',
        ]);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'image.png',
        ], base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        return get_course($course->id);
    }

    /**
     * Publish a course as a template as administrator.
     *
     * @param \stdClass $course Source course.
     * @param array $categoryids Target categories, 0 for all.
     * @param array $data Further data of the template.
     * @return \stdClass Template.
     */
    protected function publish(\stdClass $course, array $categoryids = [0], array $data = []): \stdClass {
        global $USER;
        $template = repository::get_by_course((int) $course->id);
        return publisher::store($course, (object) ($data + [
            'name' => $course->fullname . ' template',
            'description' => 'Description of the template',
            'categoryids' => $categoryids,
            'includesub' => 1,
            'status' => repository::PUBLISHED,
            'previewdecorative' => 1,
        ]), (int) $USER->id, $template);
    }

    /**
     * Person with the role course creator in a category.
     *
     * @param \core_course_category $category Category.
     * @return \stdClass Person.
     */
    protected function create_course_creator(\core_course_category $category): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'coursecreator'], MUST_EXIST);
        role_assign($roleid, $user->id, \context_coursecat::instance($category->id));
        return $user;
    }

    /**
     * Course module names of a course, in the order of the course page.
     *
     * @param int $courseid Course id.
     * @return array
     */
    protected function module_names(int $courseid): array {
        $names = [];
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            $names[] = $cm->modname . ':' . $cm->name;
        }
        return $names;
    }
}
