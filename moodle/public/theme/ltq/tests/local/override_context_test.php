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

namespace theme_ltq\local;

/**
 * The context keys that the overrides use beyond their core template are provided by the exporters of the core on
 * the running branch (QA-TH0.2.0-006).
 *
 * The contract test only checks that these keys are listed as additions; this test checks that the core still
 * delivers them: the completion of an activity (core_courseformat\output\local\content\cm\completion with
 * core_course\output\activity_completion), the availability of an activity (cm\availability) and the course data of
 * the course overview (core_course\external\course_summary_exporter).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(template_contract::class)]
final class override_context_test extends \advanced_testcase {
    /**
     * Additions of an override from the fixture.
     *
     * @param string $template Overridden template.
     * @return string[]
     */
    private static function additions(string $template): array {
        $fixture = json_decode(file_get_contents(template_contract::fixture_file()), true);
        return $fixture['additions'][$template] ?? [];
    }

    /**
     * Export of an output class of the course format for an activity.
     *
     * @param \stdClass $course Course.
     * @param int $cmid Course module id.
     * @param string $class Output class below core_courseformat\output\local\content, for example cm\completion.
     * @return \stdClass|null
     */
    private function export(\stdClass $course, int $cmid, string $class): ?\stdClass {
        global $PAGE;
        $format = course_get_format($course->id);
        $modinfo = get_fast_modinfo($course->id);
        $cm = $modinfo->get_cm($cmid);
        $section = $modinfo->get_section_info($cm->sectionnum);
        $classname = $format->get_output_classname('content\\' . $class);
        $output = $PAGE->get_renderer('core');
        $data = (new $classname($format, $section, $cm))->export_for_template($output);
        return $data === null ? null : (object) (array) $data;
    }

    /**
     * Completion: tracked learners with automatic conditions get completiondetails with a status key and a description
     * per condition, accessibledescription when a teacher has overridden the state.
     */
    public function test_completion_keys(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1, 'showcompletionconditions' => 1]);
        $page = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionview' => 1]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $data = $this->export($course, (int) $page->cmid, 'cm\\completion');
        $this->assertNotNull($data);
        $this->assertTrue((bool) $data->isautomatic);
        $this->assertTrue((bool) $data->istrackeduser);
        $this->assertNotEmpty($data->completiondetails);
        $this->assertArrayHasKey(0, $data->completiondetails, 'completiondetails.0 needs a list.');
        $detail = (array) $data->completiondetails[0];
        foreach (['description', 'statuscomplete', 'statuscompletefail', 'statusincomplete'] as $key) {
            $this->assertArrayHasKey($key, $detail, $key);
            $this->assertContains($key, self::additions('core_courseformat/local/content/cm/completion'), $key);
        }
        $this->assertTrue((bool) $detail['statusincomplete']);

        // A state set by a teacher carries an accessible description.
        $this->setUser($teacher);
        $cm = get_fast_modinfo($course)->get_cm($page->cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $student->id, true);
        $this->setUser($student);
        $data = $this->export($course, (int) $page->cmid, 'cm\\completion');
        $detail = (array) $data->completiondetails[0];
        $this->assertTrue((bool) $detail['statuscomplete']);
        $this->assertArrayHasKey('accessibledescription', $detail);
    }

    /**
     * Availability: the full information for teachers carries isfullinfo, the information for learners does not.
     */
    public function test_availability_keys(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->enableavailability = 1;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $availability = json_encode(['op' => '&', 'showc' => [true],
            'c' => [['type' => 'date', 'd' => '>=', 't' => 4102444800]]]);
        $page = $generator->create_module('page', ['course' => $course->id, 'availability' => $availability]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->assertSame(['isfullinfo'], self::additions('core_courseformat/local/content/cm/availability'));

        $this->setUser($teacher);
        $data = $this->export($course, (int) $page->cmid, 'cm\\availability');
        $info = (array) $data->info[0];
        $this->assertSame(1, (int) $info['isfullinfo']);
        $this->assertNotEmpty($info['text']);

        $this->setUser($student);
        $data = $this->export($course, (int) $page->cmid, 'cm\\availability');
        $info = (array) $data->info[0];
        $this->assertArrayNotHasKey('isfullinfo', $info);
        $this->assertNotEmpty($info['text']);
    }

    /**
     * Course overview: the course data of the cards carry progress (the key used by the bar of the override).
     */
    public function test_course_card_keys(): void {
        $properties = \core_course\external\course_summary_exporter::read_properties_definition();
        foreach (self::additions('block_myoverview/view-cards') as $key) {
            $this->assertArrayHasKey($key, $properties, $key);
        }
        $this->assertArrayHasKey('hasprogress', $properties);
    }
}
