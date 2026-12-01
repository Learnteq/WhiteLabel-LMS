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

namespace local_ltqcontent\local;

use local_ltqcontent\api\metadata;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/content_testcase.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/course/edit_form.php');

/**
 * Tests of the section "Content metadata" in the course form and the activity form.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(form_section::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class form_section_test extends content_testcase {
    /**
     * A stand-in for moodleform_mod with the getters the callbacks use.
     *
     * @param \context $context Context.
     * @param \stdClass|null $cm Course module.
     * @return object
     */
    private function wrapper(\context $context, ?\stdClass $cm = null): object {
        return new class ($context, $cm) {
            /**
             * Create the stand-in.
             *
             * @param \context $context Context.
             * @param \stdClass|null $cm Course module.
             */
            public function __construct(
                /** @var \context Context. */
                private \context $context,
                /** @var \stdClass|null Course module. */
                private ?\stdClass $cm,
            ) {
            }

            /**
             * Context of the form.
             *
             * @return \context
             */
            public function get_context() {
                return $this->context;
            }

            /**
             * Course module of the form.
             *
             * @return \stdClass|null
             */
            public function get_coursemodule() {
                return $this->cm;
            }
        };
    }

    /**
     * The course form of the core for a course.
     *
     * @param \stdClass $course Course.
     * @return \course_edit_form
     */
    private function course_form(\stdClass $course): \course_edit_form {
        global $PAGE;
        $PAGE->set_url('/course/edit.php', ['id' => $course->id]);
        $category = \core_course_category::get((int) $course->category);
        $editoroptions = ['maxfiles' => EDITOR_UNLIMITED_FILES, 'maxbytes' => 0, 'trusttext' => false, 'noclean' => true,
            'context' => \context_course::instance($course->id)];
        $course = file_prepare_standard_editor(
            $course,
            'summary',
            $editoroptions,
            $editoroptions['context'],
            'course',
            'summary',
            0
        );
        return new \course_edit_form(null, ['course' => $course, 'category' => $category, 'editoroptions' => $editoroptions,
            'returnto' => 0, 'returnurl' => new \moodle_url('/course/view.php', ['id' => $course->id])]);
    }

    /**
     * Elements of a moodleform.
     *
     * @param \moodleform $form Form.
     * @return \MoodleQuickForm
     */
    private function mform(\moodleform $form): \MoodleQuickForm {
        return (fn() => $this->_form)->call($form);
    }

    /**
     * The course form shows the section with the stored values to holders of the capability.
     */
    public function test_course_form_definition(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        metadata::set(\context_course::instance($course->id), ['level' => 'advanced', 'durationmin' => 120]);
        $mform = $this->mform($this->course_form($course));
        $this->assertTrue($mform->elementExists(form_section::HEADER));
        $this->assertSame(['advanced'], $mform->getElement('ltqcontent_level')->getValue());
        $this->assertEquals(120, $mform->getElement('ltqcontent_durationmin')->getValue());
        $this->assertTrue($mform->elementExists('ltqcontent_provenance'));
        $this->assertTrue($mform->elementExists('ltqcontent_timereviewed'));
    }

    /**
     * Without the capability or with the feature off the course form has no section.
     */
    public function test_course_form_hidden(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        compat::override_for_testing(['feature:' . form_section::FEATURE => false]);
        $this->assertFalse($this->mform($this->course_form($course))->elementExists(form_section::HEADER));
        compat::override_for_testing(null);

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('local/ltqcontent:editmetadata', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($teacher);
        $this->assertFalse($this->mform($this->course_form($course))->elementExists(form_section::HEADER));
    }

    /**
     * The validation of the course form reports errors of the section.
     */
    public function test_course_form_validation(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $form = $this->course_form($course);
        $data = (array) $course;
        $data['ltqcontent_provenance'] = 'machine';
        $data['ltqcontent_durationmin'] = 'abc';
        $errors = $form->validation($data, []);
        $this->assertArrayHasKey('ltqcontent_durationmin', $errors);
        $this->assertArrayHasKey('ltqcontent_reviewerrole', $errors);
        $this->assertArrayHasKey('ltqcontent_timereviewed', $errors);

        $data['ltqcontent_provenance'] = 'imported';
        $data['ltqcontent_durationmin'] = '30';
        $this->assertSame([], array_intersect_key($form->validation($data, []), array_flip([
            'ltqcontent_durationmin', 'ltqcontent_reviewerrole', 'ltqcontent_timereviewed'])));
    }

    /**
     * Creating and updating a course with the fields stores the metadata through the hook.
     */
    public function test_course_submission(): void {
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $course = create_course((object) ['fullname' => 'New', 'shortname' => 'new', 'category' => $category->id,
            'ltqcontent_objective' => 'Goal', 'ltqcontent_level' => 'introductory', 'ltqcontent_durationmin' => '45',
            'ltqcontent_lang' => '', 'ltqcontent_license' => '', 'ltqcontent_provenance' => 'template',
            'ltqcontent_provenancemethod' => '', 'ltqcontent_reviewerrole' => '', 'ltqcontent_timereviewed' => 0]);
        $record = metadata::get(\context_course::instance($course->id));
        $this->assertSame('Goal', $record->objective);
        $this->assertSame('template', $record->provenance);
        $this->assertEquals(45, $record->durationmin);

        update_course((object) ['id' => $course->id, 'fullname' => 'New', 'ltqcontent_objective' => 'Changed',
            'ltqcontent_level' => '', 'ltqcontent_durationmin' => '', 'ltqcontent_lang' => 'en',
            'ltqcontent_license' => '', 'ltqcontent_provenance' => 'template', 'ltqcontent_provenancemethod' => '',
            'ltqcontent_reviewerrole' => '', 'ltqcontent_timereviewed' => 0]);
        $record = metadata::get(\context_course::instance($course->id));
        $this->assertSame('Changed', $record->objective);
        $this->assertNull($record->level);
        $this->assertSame('en', $record->lang);

        // An update without the section (for example from another form) keeps the metadata.
        update_course((object) ['id' => $course->id, 'fullname' => 'Renamed']);
        $this->assertSame('Changed', metadata::get(\context_course::instance($course->id))->objective);
    }

    /**
     * The activity form shows the section with the stored values; without capability it has none.
     */
    public function test_module_form_definition(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_coursemodule_from_id('page', $page->cmid);
        $context = \context_module::instance($page->cmid);
        metadata::set_provenance($context, 'imported', 'From a package');

        $mform = new \MoodleQuickForm('test', 'post', '');
        \local_ltqcontent_coursemodule_standard_elements($this->wrapper($context, $cm), $mform);
        $this->assertTrue($mform->elementExists(form_section::HEADER));
        $this->assertSame(['imported'], $mform->getElement('ltqcontent_provenance')->getValue());
        $this->assertSame('From a package', $mform->getElement('ltqcontent_provenancemethod')->getValue());

        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $mform = new \MoodleQuickForm('test2', 'post', '');
        \local_ltqcontent_coursemodule_standard_elements($this->wrapper($context, $cm), $mform);
        $this->assertFalse($mform->elementExists(form_section::HEADER));
        $this->assertSame(0, $DB->count_records('local_ltqcontent_meta', ['usermodified' => $student->id]));
    }

    /**
     * The validation callback of the activity form reports errors of the section only when it is present.
     */
    public function test_module_validation(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $wrapper = $this->wrapper(\context_course::instance($course->id));
        $this->assertSame([], \local_ltqcontent_coursemodule_validation($wrapper, ['name' => 'Page']));
        $errors = \local_ltqcontent_coursemodule_validation($wrapper, ['ltqcontent_provenance' => 'nonsense',
            'ltqcontent_lang' => 'xx']);
        $this->assertArrayHasKey('ltqcontent_provenance', $errors);
        $this->assertArrayHasKey('ltqcontent_lang', $errors);
    }

    /**
     * Creating and updating an activity with the fields stores the metadata through the callback.
     */
    public function test_module_post_actions(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $timereviewed = time() - DAYSECS;
        $moduleinfo = (object) [
            'modulename' => 'page',
            'module' => $this->module_id('page'),
            'course' => $course->id,
            'section' => 0,
            'visible' => 1,
            'name' => 'Hand hygiene',
            'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'content' => 'Text',
            'contentformat' => FORMAT_HTML,
            'display' => 5,
            'printintro' => 0,
            'printlastmodified' => 1,
            'ltqcontent_objective' => 'Steps',
            'ltqcontent_level' => '',
            'ltqcontent_durationmin' => '10',
            'ltqcontent_lang' => 'de',
            'ltqcontent_license' => 'cc-4.0',
            'ltqcontent_provenance' => 'machine',
            'ltqcontent_provenancemethod' => 'Method',
            'ltqcontent_reviewerrole' => 'editingteacher',
            'ltqcontent_timereviewed' => $timereviewed,
        ];
        $result = create_module($moduleinfo);
        $record = metadata::get(\context_module::instance($result->coursemodule));
        $this->assertSame('machine', $record->provenance);
        $this->assertSame('cc-4.0', $record->license);
        $this->assertEquals($timereviewed, $record->timereviewed);

        // Without the section in the submitted data nothing changes.
        $this->assertSame($moduleinfo, form_section::module_post_actions($moduleinfo, $course));
        $other = (object) ['coursemodule' => $result->coursemodule, 'modulename' => 'page'];
        form_section::module_post_actions($other, $course);
        $this->assertSame('machine', metadata::get(\context_module::instance($result->coursemodule))->provenance);
    }

    /**
     * An origin of a removed plugin stays selectable and valid in the form.
     */
    public function test_stored_value_of_removed_plugin(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $DB->insert_record('local_ltqcontent_meta', (object) ['contextid' => $context->id, 'component' => 'core_course',
            'itemtype' => 'module', 'itemid' => $page->cmid, 'provenance' => 'converted', 'usermodified' => 0,
            'timecreated' => time(), 'timemodified' => time()]);
        $cm = get_coursemodule_from_id('page', $page->cmid);
        $mform = new \MoodleQuickForm('test', 'post', '');
        form_section::module_definition($this->wrapper($context, $cm), $mform);
        $this->assertSame(['converted'], $mform->getElement('ltqcontent_provenance')->getValue());
        $this->assertSame([], form_section::module_validation(
            $this->wrapper($context, $cm),
            ['ltqcontent_provenance' => 'converted', 'ltqcontent_level' => 'advanced']
        ));
    }

    /**
     * A role and a licence restored from another site stay selected; saving the form with these values keeps
     * them and does not block the activity (QA-C0.1.0-001).
     */
    public function test_stored_role_and_licence_of_other_site(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $DB->insert_record('local_ltqcontent_meta', (object) ['contextid' => $context->id, 'component' => 'core_course',
            'itemtype' => 'module', 'itemid' => $page->cmid, 'provenance' => 'machine', 'reviewerrole' => 'gone_role',
            'license' => 'gone_licence', 'timereviewed' => time() - DAYSECS, 'usermodified' => 0,
            'timecreated' => time(), 'timemodified' => time()]);
        $cm = get_coursemodule_from_id('page', $page->cmid);
        $mform = new \MoodleQuickForm('test', 'post', '');
        form_section::module_definition($this->wrapper($context, $cm), $mform);
        $this->assertSame(['gone_role'], $mform->getElement('ltqcontent_reviewerrole')->getValue());
        $this->assertSame(['gone_licence'], $mform->getElement('ltqcontent_license')->getValue());

        $submitted = [];
        foreach (metadata::FIELDS as $field) {
            $value = $mform->getElement('ltqcontent_' . $field)->getValue();
            $submitted['ltqcontent_' . $field] = is_array($value) ? reset($value) : $value;
        }
        $submitted['ltqcontent_timereviewed'] = (int) metadata::get($context)->timereviewed;
        $this->assertSame([], form_section::module_validation($this->wrapper($context, $cm), $submitted));
        form_section::module_post_actions((object) (['coursemodule' => $page->cmid] + $submitted), $course);
        $record = metadata::get($context);
        $this->assertSame('gone_role', $record->reviewerrole);
        $this->assertSame('gone_licence', $record->license);
    }

    /**
     * Id of a module type.
     *
     * @param string $name Module name.
     * @return int
     */
    private function module_id(string $name): int {
        global $DB;
        return (int) $DB->get_field('modules', 'id', ['name' => $name], MUST_EXIST);
    }
}
