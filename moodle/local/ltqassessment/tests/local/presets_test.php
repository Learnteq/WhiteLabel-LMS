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

namespace local_ltqassessment\local;

use local_ltqassessment\local\presets\form_integration;
use local_ltqassessment\local\presets\repository;
use local_ltqassessment\local\presets\rubric_templates;
use local_ltqassessment\tests\assessment_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/assessment_testcase.php');

/**
 * Tests of the assessment presets (US-E06-003, US-E06-005, US-E06-008): storage, rubric templates, the section in
 * the settings form and the steps after saving.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rubric_templates::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(form_integration::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class presets_test extends assessment_testcase {
    /**
     * Preset by its name.
     *
     * @param string $identifier Language string of the name.
     * @return \stdClass
     */
    private function preset(string $identifier): \stdClass {
        $name = get_string($identifier, 'local_ltqassessment');
        foreach (repository::get_all() as $preset) {
            if ($preset->name === $name) {
                return $preset;
            }
        }
        $this->fail("Preset {$name} is missing.");
    }

    /**
     * Settings form of a new activity, optionally submitted with values.
     *
     * @param \stdClass $course Course.
     * @param string $modname Activity type.
     * @param array|null $submit Submitted values or null.
     * @return \moodleform_mod
     */
    private function modform(\stdClass $course, string $modname, ?array $submit = null): \moodleform_mod {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/' . $modname . '/mod_form.php');
        [, , , , $data] = prepare_new_moduleinfo_data($course, $modname, 0);
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $PAGE->set_url(new \moodle_url('/course/modedit.php', ['add' => $modname, 'course' => $course->id]));
        $class = 'mod_' . $modname . '_mod_form';
        if ($submit !== null) {
            $class::mock_submit($submit + (array) $data);
        }
        $form = new $class($data, 0, null, $course);
        $form->set_data($data);
        return $form;
    }

    /**
     * The installation created three shared rubric templates and five presets (US-E06-003 AK3).
     */
    public function test_defaults(): void {
        global $DB;
        $templates = rubric_templates::get_options();
        $this->assertCount(3, $templates);
        $this->assertContains(get_string('rubric_essay', 'local_ltqassessment'), $templates);
        $this->assertContains(get_string('rubric_presentation', 'local_ltqassessment'), $templates);
        $this->assertContains(get_string('rubric_project', 'local_ltqassessment'), $templates);
        foreach (array_keys($templates) as $definitionid) {
            $this->assertSame(4, $DB->count_records('gradingform_rubric_criteria', ['definitionid' => $definitionid]));
        }
        $this->assertCount(5, repository::get_all());
        $this->assertCount(4, repository::get_all('assign'));
        $this->assertCount(1, repository::get_all('quiz'));
        $essay = $this->preset('preset_essay');
        $this->assertSame('rubric', $essay->settings['gradingmethod']);
        $this->assertArrayHasKey($essay->settings['rubrictemplate'], $templates);
        $exam = $this->preset('preset_exam');
        $this->assertSame(1, $exam->settings['blindmarking']);
        $this->assertSame(1, $exam->settings['markingallocation']);
        $selftest = $this->preset('preset_selftest');
        $this->assertSame('immediatefeedback', $selftest->settings['preferredbehaviour']);
        $this->assertSame(0, $selftest->settings['attempts']);
        $this->assertSame(1, $selftest->settings['weightzero']);
        // A second call does not add the defaults again.
        repository::install_defaults([]);
        $this->assertCount(5, repository::get_all());
    }

    /**
     * Create, update, check and delete presets; settings are normalised.
     */
    public function test_save_and_delete(): void {
        $preset = repository::save((object) [
            'name' => '  Lab report  ',
            'description' => 'Short',
            'modname' => 'assign',
            'settings' => ['gradetype' => 'point', 'maxgrade' => 40, 'markingallocation' => 1, 'unknown' => 5,
                'gradingmethod' => 'guide', 'rubrictemplate' => 3],
        ]);
        $this->assertSame('Lab report', $preset->name);
        $this->assertSame(40, $preset->settings['maxgrade']);
        $this->assertSame(0, $preset->settings['markingallocation']);
        $this->assertSame(0, $preset->settings['rubrictemplate']);
        $this->assertArrayNotHasKey('unknown', $preset->settings);
        $this->assertSame(6, $preset->id);

        $preset->name = 'Lab report 2';
        $updated = repository::save($preset);
        $this->assertSame(6, $updated->id);
        $this->assertSame('Lab report 2', repository::get(6)->name);

        $this->assertArrayHasKey('name', repository::validate((object) ['name' => ' ', 'modname' => 'quiz']));
        $this->assertArrayHasKey('modname', repository::validate((object) ['name' => 'X', 'modname' => 'forum']));
        $this->assertArrayHasKey('maxgrade', repository::validate((object) ['name' => 'X', 'modname' => 'assign',
            'settings' => ['gradetype' => 'point', 'maxgrade' => 0]]));
        $this->assertArrayHasKey('scaleid', repository::validate((object) ['name' => 'X', 'modname' => 'assign',
            'settings' => ['gradetype' => 'scale', 'scaleid' => 0]]));
        $quiz = repository::normalise_settings('quiz', ['preferredbehaviour' => 'nonsense', 'attempts' => 99]);
        $this->assertSame('deferredfeedback', $quiz['preferredbehaviour']);
        $this->assertSame(repository::ATTEMPTS_MAX, $quiz['attempts']);

        $this->expectException(\invalid_parameter_exception::class);
        try {
            repository::save((object) ['name' => '', 'modname' => 'assign']);
        } finally {
            $this->assertTrue(repository::delete(6));
            $this->assertFalse(repository::delete(6));
            $this->assertNull(repository::get(6));
        }
    }

    /**
     * Values of the form elements of the presets.
     */
    public function test_form_values(): void {
        $exam = form_integration::form_values($this->preset('preset_exam'));
        $this->assertSame(['modgrade_type' => 'point', 'modgrade_point' => '100'], $exam['grade']);
        $this->assertSame(1, $exam['blindmarking']);
        $this->assertSame(1, $exam['markingworkflow']);
        $this->assertSame('', $exam['advancedgradingmethod_submissions']);
        $essay = form_integration::form_values($this->preset('preset_essay'));
        $this->assertSame('rubric', $essay['advancedgradingmethod_submissions']);
        $selftest = form_integration::form_values($this->preset('preset_selftest'));
        $this->assertSame('immediatefeedback', $selftest['preferredbehaviour']);
        $this->assertSame(0, $selftest['attempts']);
        $this->assertSame(1, $selftest['specificfeedbackduring']);
    }

    /**
     * The section stands in the settings form of an assignment for a teacher; "Apply preset" fills in the settings of
     * the anonymous exam (US-E06-008) without saving.
     */
    public function test_form_section_and_apply(): void {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->create_user_in($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertTrue(access::can_use_presets(\context_course::instance($course->id)));
        $form = $this->modform($course, 'assign');
        $this->assertStringContainsString(form_integration::ELEMENT_SELECT, $this->render($form));

        $exam = $this->preset('preset_exam');
        $form = $this->modform($course, 'assign', [
            'name' => 'Exam',
            form_integration::ELEMENT_SELECT => $exam->id,
            form_integration::ELEMENT_APPLY => 'Apply preset',
            'blindmarking' => 0,
            'markingworkflow' => 0,
        ]);
        $this->assertNull($form->get_data());
        $data = $form->get_submitted_data();
        $this->assertEquals(1, $data->blindmarking);
        $this->assertEquals(1, $data->hidegrader);
        $this->assertEquals(1, $data->markingworkflow);
        $this->assertEquals($exam->id, $data->{form_integration::ELEMENT_APPLIED});
        $this->assertSame('Exam', $data->name);
        $this->assertStringContainsString(
            s(get_string('presetapplied', 'local_ltqassessment', $exam->name)),
            $this->render($form)
        );

        $quizform = $this->modform($course, 'quiz');
        $this->assertStringContainsString(get_string('preset_selftest', 'local_ltqassessment'), $this->render($quizform));
    }

    /**
     * Without the capability, with the feature switched off and for other activity types the section is missing.
     */
    public function test_form_section_missing(): void {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->create_user_in($course, 'teacher');
        $this->setUser($teacher);
        $this->assertFalse(access::can_use_presets(\context_course::instance($course->id)));
        $this->setAdminUser();
        $this->assertStringNotContainsString(form_integration::ELEMENT_SELECT, $this->render($this->modform($course, 'forum')));
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE_PRESETS, \context_course::instance($course->id), false);
        $this->assertFalse(access::can_use_presets(\context_course::instance($course->id)));
        $this->assertStringNotContainsString(form_integration::ELEMENT_SELECT, $this->render($this->modform($course, 'assign')));
        $other = $this->getDataGenerator()->create_course();
        $this->assertTrue(access::can_use_presets(\context_course::instance($other->id)));
    }

    /**
     * After saving, the rubric template is copied into the assignment once; an existing rubric is kept.
     */
    public function test_post_actions_copy_rubric(): void {
        global $CFG;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $essay = $this->preset('preset_essay');
        $moduleinfo = (object) [
            'coursemodule' => $assign->cmid,
            'instance' => $assign->id,
            'modulename' => 'assign',
            form_integration::ELEMENT_APPLIED => $essay->id,
        ];
        $sink = $this->redirectEvents();
        form_integration::post_actions($moduleinfo, $course);
        $events = array_filter($sink->get_events(), fn($e) => $e instanceof \local_ltqassessment\event\preset_applied);
        $sink->close();
        $this->assertCount(1, $events);

        $context = \context_module::instance($assign->cmid);
        $manager = get_grading_manager($context, 'mod_assign', 'submissions');
        $this->assertSame('rubric', $manager->get_active_method());
        $controller = $manager->get_controller('rubric');
        $this->assertTrue($controller->is_form_defined());
        $definition = $controller->get_definition();
        $this->assertSame(get_string('rubric_essay', 'local_ltqassessment'), $definition->name);
        $this->assertCount(4, $definition->rubric_criteria);
        $this->assertFalse(rubric_templates::copy_to(
            (int) $essay->settings['rubrictemplate'],
            $context,
            'mod_assign',
            'submissions'
        ));

        // A preset of another type or an unknown preset changes nothing.
        $moduleinfo->{form_integration::ELEMENT_APPLIED} = $this->preset('preset_selftest')->id;
        $this->assertSame($moduleinfo, form_integration::post_actions($moduleinfo, $course));
        $this->assertFalse(rubric_templates::copy_to(999999, $context, 'mod_assign', 'submissions'));
    }

    /**
     * A self-test gets the weight 0 in the gradebook (US-E06-005 AK1), in Natural and in weighted mean.
     */
    public function test_selftest_weight_zero(): void {
        $course = $this->getDataGenerator()->create_course();
        $other = $this->create_item($course, 'Exam', 100);
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id, 'grade' => 10]);
        $selftest = $this->preset('preset_selftest');
        form_integration::post_actions((object) [
            'coursemodule' => $quiz->cmid,
            'instance' => $quiz->id,
            'modulename' => 'quiz',
            form_integration::ELEMENT_APPLIED => $selftest->id,
        ], $course);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id]);
        $this->assertEquals(1, $item->weightoverride);
        $this->assertEquals(0, $item->aggregationcoef2);
        $user = $this->create_user_in($course);
        $this->grade($item, $user, 10);
        $this->grade($other, $user, 50);
        $this->assertEqualsWithDelta(50, $this->course_final($course, $user), 0.00001);

        $top = \grade_category::fetch_course_category($course->id);
        $top->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
        $top->update();
        $this->assertTrue(form_integration::set_weight_zero((int) $course->id, 'quiz', (int) $quiz->id));
        $this->assertEquals(0, \grade_item::fetch(['id' => $item->id])->aggregationcoef);
        $top->aggregation = GRADE_AGGREGATE_MEAN;
        $top->update();
        $this->assertFalse(form_integration::set_weight_zero((int) $course->id, 'quiz', (int) $quiz->id));
        $this->assertFalse(form_integration::set_weight_zero((int) $course->id, 'quiz', 999999));
    }

    /**
     * Without the capabilities of the core a preset neither sets the grading method with the rubric template
     * (moodle/grade:managegradingforms) nor the weight 0 in the gradebook (moodle/grade:manage).
     */
    public function test_post_actions_need_core_capabilities(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->create_user_in($course, 'editingteacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $coursecontext = \context_course::instance($course->id);
        assign_capability(form_integration::CAP_GRADINGFORMS, CAP_PROHIBIT, $roleid, $coursecontext->id);
        assign_capability(form_integration::CAP_GRADEBOOK, CAP_PROHIBIT, $roleid, $coursecontext->id);
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $this->create_item($course, 'Exam', 100);
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id, 'grade' => 10]);
        $this->setUser($teacher);

        form_integration::post_actions((object) [
            'coursemodule' => $assign->cmid,
            'instance' => $assign->id,
            'modulename' => 'assign',
            form_integration::ELEMENT_APPLIED => $this->preset('preset_essay')->id,
        ], $course);
        $manager = get_grading_manager(\context_module::instance($assign->cmid), 'mod_assign', 'submissions');
        $this->assertNotSame('rubric', $manager->get_active_method());

        form_integration::post_actions((object) [
            'coursemodule' => $quiz->cmid,
            'instance' => $quiz->id,
            'modulename' => 'quiz',
            form_integration::ELEMENT_APPLIED => $this->preset('preset_selftest')->id,
        ], $course);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id]);
        $this->assertEquals(0, $item->weightoverride);

        // The form says which parts are not applied.
        $form = $this->modform($course, 'quiz', [
            form_integration::ELEMENT_SELECT => $this->preset('preset_selftest')->id,
            form_integration::ELEMENT_APPLY => 'x',
        ]);
        $this->assertSame(['weightzero'], form_integration::missing_capabilities($this->preset('preset_selftest'), $form));
        $form = $this->modform($course, 'assign');
        $this->assertSame(['rubric'], form_integration::missing_capabilities($this->preset('preset_essay'), $form));
    }

    /**
     * Rendered HTML of a form.
     *
     * @param \moodleform $form Form.
     * @return string
     */
    private function render(\moodleform $form): string {
        return $form->render();
    }
}
