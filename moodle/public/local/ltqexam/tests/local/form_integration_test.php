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

namespace local_ltqexam\local;

use local_ltqexam\tests\exam_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/exam_testcase.php');

/**
 * Tests of the section "Exam mode" in the settings form of quizzes and of the stored settings.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(form_integration::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(quiz_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqexam_coursemodule_standard_elements')]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqexam_coursemodule_edit_post_actions')]
final class form_integration_test extends exam_testcase {
    /**
     * HTML of the settings form of an activity.
     *
     * @param \stdClass $course Course.
     * @param string $modname Activity type.
     * @param int $cmid Course module, 0 for a new activity.
     * @return string
     */
    private function render_form(\stdClass $course, string $modname, int $cmid = 0): string {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/' . $modname . '/mod_form.php');
        $course = get_course($course->id);
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $PAGE->set_url(new \moodle_url('/course/modedit.php'));
        if ($cmid) {
            [$cm, , , $data, $cw] = get_moduleinfo_data(get_coursemodule_from_id($modname, $cmid), $course);
        } else {
            [, , $cw, $cm, $data] = prepare_new_moduleinfo_data($course, $modname, 0);
        }
        $class = 'mod_' . $modname . '_mod_form';
        $form = new $class($data, $cw->section, $cm, $course);
        return $form->render();
    }

    /**
     * Teachers see the section in quiz forms with the stored values; it is missing in other activities, for students
     * and with the feature off.
     */
    public function test_definition(): void {
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->create_quiz($course, ['timelimit' => self::TIMELIMIT]);
        quiz_settings::save((int) $quiz->cmid, true, 30, 5);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);

        $html = $this->render_form($course, 'quiz', (int) $quiz->cmid);
        $this->assertStringContainsString(get_string('formheader', 'local_ltqexam'), $html);
        $this->assertMatchesRegularExpression('/name="local_ltqexam_enabled"[^>]*value="1"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/<option value="30"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="5"\s+selected/', $html);

        $new = $this->render_form($course, 'quiz');
        $this->assertStringContainsString('local_ltqexam_enabled', $new);
        $this->assertStringNotContainsString('local_ltqexam_enabled', $this->render_form($course, 'page'));

        compat::override_for_testing(['autosaveperiod' => 0]);
        $this->assertStringContainsString(s(get_string('formnoautosave', 'local_ltqexam')), $this->render_form($course, 'quiz'));
        compat::override_for_testing(null);

        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($course->id), false);
        $this->assertStringNotContainsString('local_ltqexam_enabled', $this->render_form($course, 'quiz', (int) $quiz->cmid));
    }

    /**
     * Saving the quiz form stores the settings through the callback of the core; without the capability nothing
     * changes.
     */
    public function test_post_actions(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $quiz = $this->getDataGenerator()->create_module('quiz', [
            'course' => $course->id,
            'local_ltqexam_enabled' => 1,
            'local_ltqexam_saveinterval' => 30,
            'local_ltqexam_extensionmin' => 5,
        ]);
        $settings = quiz_settings::get((int) $quiz->cmid);
        $this->assertSame(1, (int) $settings->enabled);
        $this->assertSame(30, (int) $settings->saveinterval);
        $this->assertSame(5, (int) $settings->extensionmin);
        $this->assertSame((int) $teacher->id, (int) $settings->usermodified);
        $this->assertNotNull(quiz_settings::get_active(get_coursemodule_from_id('quiz', $quiz->cmid)));

        // Values that are not offered fall back to the defaults.
        $moduleinfo = (object) [
            'modulename' => 'quiz',
            'coursemodule' => $quiz->cmid,
            'local_ltqexam_enabled' => 0,
            'local_ltqexam_saveinterval' => 7,
            'local_ltqexam_extensionmin' => 999,
        ];
        local_ltqexam_coursemodule_edit_post_actions($moduleinfo, $course);
        $settings = quiz_settings::get((int) $quiz->cmid);
        $this->assertSame(0, (int) $settings->enabled);
        $this->assertSame(quiz_settings::DEFAULT_SAVEINTERVAL, (int) $settings->saveinterval);
        $this->assertSame(quiz_settings::DEFAULT_EXTENSIONMIN, (int) $settings->extensionmin);
        $this->assertNull(quiz_settings::get_active(get_coursemodule_from_id('quiz', $quiz->cmid)));

        // Without the capability, without the fields and for other activities nothing changes.
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('local/ltqexam:configure', CAP_PROHIBIT, $roleid, \context_course::instance($course->id)->id);
        $moduleinfo->local_ltqexam_enabled = 1;
        local_ltqexam_coursemodule_edit_post_actions($moduleinfo, $course);
        $this->assertSame(0, (int) quiz_settings::get((int) $quiz->cmid)->enabled);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'local_ltqexam_enabled' => 1]);
        $this->assertNull(quiz_settings::get((int) $page->cmid));
        $this->assertSame(1, $DB->count_records(quiz_settings::TABLE));
    }

    /**
     * Invalid values are refused by the repository; deleting a quiz removes its settings.
     */
    public function test_repository(): void {
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->create_quiz($course);
        try {
            quiz_settings::save((int) $quiz->cmid, true, 5, 10);
            $this->fail('An interval that is not offered must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        try {
            quiz_settings::save((int) $quiz->cmid, true, 60, 11);
            $this->fail('Minutes that are not offered must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $this->assertNotNull(quiz_settings::get((int) $quiz->cmid));
        compat::delete_module((int) $quiz->cmid);
        $this->assertNull(quiz_settings::get((int) $quiz->cmid));
    }
}
