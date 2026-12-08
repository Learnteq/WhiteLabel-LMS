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

namespace local_ltqtemplates\local;

use local_ltqtemplates\local\starter\installer;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of creating courses from templates and of the category releases (US-E05-001 AK1, AK2; US-E05-002 AK2, AK4).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(creator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class creator_test extends templates_testcase {
    /**
     * A course created from the seminar template (8 sections, 12 activities) has all sections, activities,
     * completion settings and the course image, and no user data (US-E05-001 AK2).
     */
    public function test_create_from_template_with_8_sections_and_12_activities(): void {
        global $DB;
        $template = installer::install('en', ['seminar'])['seminar'];
        $source = get_course((int) $template->sourcecourseid);
        $student = $this->getDataGenerator()->create_and_enrol($source, 'student');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->create_course_creator($category);
        $this->setUser($creator);

        $sink = $this->redirectEvents();
        $result = creator::create((int) $template->id, 'Seminar winter term', '', (int) $category->id);
        $events = $sink->get_events();
        $sink->close();
        $course = $result['course'];

        $this->assertSame(8, $result['sections']);
        $this->assertSame(12, $result['activities']);
        $this->assertSame('Seminar winter term', $course->fullname);
        $this->assertSame('Seminar winter term', $course->shortname);
        $this->assertSame((int) $category->id, (int) $course->category);
        $this->assertSame(1, (int) $course->enablecompletion);
        $this->assertSame('topics', $course->format);
        $this->assertSame(usergetmidnight(compat::now()), (int) $course->startdate);

        // Same sections and activities with the same completion rules as the source.
        $sourcesections = $DB->get_records_menu('course_sections', ['course' => $source->id], 'section', 'section, name');
        $newsections = $DB->get_records_menu('course_sections', ['course' => $course->id], 'section', 'section, name');
        $this->assertSame($sourcesections, $newsections);
        $describe = function (int $courseid): array {
            $result = [];
            foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
                $result[] = [$cm->sectionnum, $cm->modname, $cm->name, (int) $cm->completion, (int) $cm->completionview];
            }
            return $result;
        };
        $this->assertSame($describe((int) $source->id), $describe((int) $course->id));

        // Course image copied.
        $images = get_file_storage()->get_area_files(
            \context_course::instance($course->id)->id,
            'course',
            'overviewfiles',
            false,
            'id',
            false
        );
        $this->assertCount(1, $images);

        // No user data: only the creator is enrolled, the student of the source is not.
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $creator));
        $this->assertFalse(is_enrolled($context, $student));
        $this->assertSame(1, count_enrolled_users($context));
        $this->assertTrue(has_capability('moodle/course:update', $context, $creator));

        // Origin and event.
        $use = $DB->get_record(repository::USE, ['courseid' => $course->id], '*', MUST_EXIST);
        $this->assertSame((int) $template->id, (int) $use->tplid);
        $this->assertSame((int) $creator->id, (int) $use->userid);
        $created = array_values(array_filter(
            $events,
            fn($e) => $e instanceof \local_ltqtemplates\event\course_created_from_template
        ));
        $this->assertCount(1, $created);
        $this->assertSame(['tpluuid' => $template->uuid, 'version' => 1], $created[0]->other);
        $this->assertSame((int) $course->id, (int) $created[0]->courseid);
    }

    /**
     * Forum posts and submissions of the source course are not copied; the new version does not change courses
     * created from the earlier version (US-E05-002 AK2).
     */
    public function test_no_user_data_and_versions_isolated(): void {
        global $DB;
        $source = $this->create_source_course();
        $template = $this->publish($source);
        $category = $this->getDataGenerator()->create_category();
        $first = creator::create_unchecked($template, 'From version 1', '', (int) $category->id, 2)['course'];

        $this->assertSame(0, $DB->count_records_sql(
            'SELECT COUNT(1) FROM {forum_discussions} WHERE course = ?',
            [$first->id]
        ));
        $this->assertSame(0, $DB->count_records_sql('SELECT COUNT(1)
                                                       FROM {assign_submission} s
                                                       JOIN {assign} a ON a.id = s.assignment
                                                      WHERE a.course = ?', [$first->id]));
        $before = $this->module_names((int) $first->id);

        $this->getDataGenerator()->create_module('page', ['course' => $source->id, 'section' => 1, 'name' => 'New in v2']);
        $template = $this->publish($source);
        $second = creator::create_unchecked($template, 'From version 2', '', (int) $category->id, 2)['course'];

        $this->assertSame($before, $this->module_names((int) $first->id));
        $this->assertNotContains('page:New in v2', $this->module_names((int) $first->id));
        $this->assertContains('page:New in v2', $this->module_names((int) $second->id));
        $uses = $DB->get_records_menu(repository::USE, ['tplid' => $template->id], 'courseid', 'courseid, verid');
        $this->assertCount(2, array_unique($uses));
    }

    /**
     * Visibility per category: released for category A, a course creator in A sees and uses the template, a course
     * creator in B does not; subcategories follow the setting; retired templates disappear (US-E05-002 AK4).
     */
    public function test_category_releases(): void {
        $a = $this->getDataGenerator()->create_category(['name' => 'A']);
        $asub = $this->getDataGenerator()->create_category(['name' => 'A sub', 'parent' => $a->id]);
        $b = $this->getDataGenerator()->create_category(['name' => 'B']);
        $template = $this->publish($this->create_source_course(), [(int) $a->id], ['includesub' => 0]);

        $creatora = $this->create_course_creator($a);
        $this->setUser($creatora);
        $this->assertArrayHasKey((int) $template->id, access::available_templates((int) $a->id));
        $this->assertArrayNotHasKey((int) $template->id, access::available_templates((int) $asub->id));
        $this->assertSame([(int) $a->id], access::available_templates()[$template->id]->targets);

        $this->setAdminUser();
        repository::set_categories((int) $template->id, [(int) $a->id], true);
        $this->setUser($creatora);
        $this->assertArrayHasKey((int) $template->id, access::available_templates((int) $asub->id));

        $creatorb = $this->create_course_creator($b);
        $this->setUser($creatorb);
        $this->assertSame([], access::available_templates());
        try {
            creator::create((int) $template->id, 'Course in B', '', (int) $b->id);
            $this->fail('The template is not released for B.');
        } catch (\moodle_exception $e) {
            $this->assertSame('templatenotavailable', $e->errorcode);
        }
        // A person without course:create in A gets the permission message of the core.
        try {
            creator::create((int) $template->id, 'Course in A', '', (int) $a->id);
            $this->fail('Course creators of B must not create courses in A.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqtemplates:use', 'local_ltqtemplates'), $e->getMessage());
        }

        $this->setAdminUser();
        repository::set_status(repository::get((int) $template->id), repository::RETIRED);
        $this->setUser($creatora);
        $this->assertSame([], access::available_templates());
    }

    /**
     * A teacher who is no course creator in the category sees no template; the feature off in a category hides all
     * templates there.
     */
    public function test_teacher_without_course_create_and_feature_off(): void {
        $category = $this->getDataGenerator()->create_category();
        $template = $this->publish($this->create_source_course());
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertSame([], access::target_categories());
        $this->assertSame([], access::available_templates());

        $creator = $this->create_course_creator($category);
        $this->setUser($creator);
        $this->assertArrayHasKey((int) $template->id, access::available_templates());
        \local_ltqconsole\api\features::set_state(access::FEATURE, \context_coursecat::instance($category->id), false);
        $this->assertSame([], access::available_templates());
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqtemplates'));
        creator::create((int) $template->id, 'Course', '', (int) $category->id);
    }

    /**
     * Short names: derived from the full name and made unique, a taken short name is refused.
     */
    public function test_shortnames(): void {
        $template = $this->publish($this->create_source_course());
        $category = $this->getDataGenerator()->create_category();
        $this->getDataGenerator()->create_course(['shortname' => 'Biology']);
        $this->assertSame('Biology (2)', creator::shortname('Biology', ''));
        $this->assertSame('BIO-1', creator::shortname('Biology', ' BIO-1 '));
        $result = creator::create_unchecked($template, 'Biology', '', (int) $category->id, 2);
        $this->assertSame('Biology (2)', $result['course']->shortname);
        $this->expectException(\moodle_exception::class);
        creator::create_unchecked($template, 'Biology again', 'Biology', (int) $category->id, 2);
    }

    /**
     * A template without a version file cannot be used, and no course is left behind.
     */
    public function test_missing_version(): void {
        global $DB;
        $template = $this->publish($this->create_source_course());
        get_file_storage()->delete_area_files(
            \context_system::instance()->id,
            repository::COMPONENT,
            repository::AREA_VERSION
        );
        $category = $this->getDataGenerator()->create_category();
        $courses = $DB->count_records('course');
        try {
            creator::create_unchecked($template, 'Course', '', (int) $category->id, 2);
            $this->fail('A template without file must not be used.');
        } catch (\moodle_exception $e) {
            $this->assertSame('noversion', $e->errorcode);
        }
        $this->assertSame($courses, $DB->count_records('course'));
    }

    /**
     * Role overrides and enrolment methods of the source course never reach a created course, also when the site
     * defaults of the restore would bring them (QA-T0.1.0-007).
     */
    public function test_restore_without_overrides_and_enrolments(): void {
        global $DB;
        set_config('restore_general_enrolments', \backup::ENROL_ALWAYS, 'restore');
        set_config('restore_general_permissions', 1, 'restore');
        set_config('restore_general_role_assignments', 1, 'restore');
        $source = $this->create_source_course();
        $context = \context_course::instance($source->id);
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('mod/forum:replypost', CAP_PROHIBIT, $studentrole, $context->id);
        $selfplugin = enrol_get_plugin('self');
        $selfplugin->add_instance($source, ['password' => 'secret-key', 'status' => ENROL_INSTANCE_ENABLED,
            'name' => 'Self enrolment of the source']);
        $metaplugin = enrol_get_plugin('meta');
        if ($metaplugin && enrol_is_enabled('meta')) {
            $metaplugin->add_instance($source, ['customint1' => SITEID]);
        }
        $template = $this->publish($source);
        $category = $this->getDataGenerator()->create_category();
        $course = creator::create_unchecked($template, 'Without overrides', '', (int) $category->id, 2)['course'];
        $newcontext = \context_course::instance($course->id);
        $this->assertFalse($DB->record_exists('role_capabilities', ['contextid' => $newcontext->id]));
        $this->assertFalse($DB->record_exists('enrol', ['courseid' => $course->id, 'password' => 'secret-key']));
        $this->assertFalse($DB->record_exists('enrol', ['courseid' => $course->id, 'name' => 'Self enrolment of the source']));
        $this->assertFalse($DB->record_exists('enrol', ['courseid' => $course->id, 'enrol' => 'meta']));
        $this->assertSame(0, $DB->count_records_select(
            'role_assignments',
            'contextid = :contextid AND userid <> :userid',
            ['contextid' => $newcontext->id, 'userid' => 2]
        ));
    }
}
