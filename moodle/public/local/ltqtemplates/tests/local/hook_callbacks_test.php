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

use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of the entry points: hint in the form "Add a new course" (hook after_form_definition) and the navigation
 * callbacks of course and category (US-E05-001 AK1, AK4; US-E05-002 AK4).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqtemplates_extend_navigation_course')]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqtemplates_extend_navigation_category_settings')]
final class hook_callbacks_test extends templates_testcase {
    /**
     * Render the course settings form of the core.
     *
     * @param \stdClass $category Category record.
     * @param \stdClass|null $course Existing course or null for a new course.
     * @return string HTML.
     */
    private function render_course_form(\stdClass $category, ?\stdClass $course = null): string {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/edit_form.php');
        $context = $course ? \context_course::instance($course->id) : \context_coursecat::instance($category->id);
        $PAGE = new \moodle_page();
        $PAGE->set_url('/course/edit.php', $course ? ['id' => $course->id] : ['category' => $category->id]);
        $PAGE->set_context($context);
        $editoroptions = ['maxfiles' => EDITOR_UNLIMITED_FILES, 'maxbytes' => 0, 'trusttext' => false, 'noclean' => true,
            'context' => $context, 'subdirs' => 0];
        // As public/course/edit.php: a new course is an object with the prepared editor fields only.
        $record = $course ? course_get_format($course)->get_course() : null;
        $record = file_prepare_standard_editor(
            $record,
            'summary',
            $editoroptions,
            $course ? $context : null,
            'course',
            'summary',
            $course ? 0 : null
        );
        $form = new \course_edit_form(null, [
            'course' => $record,
            'category' => $category,
            'editoroptions' => $editoroptions,
            'returnto' => 0,
            'returnurl' => new \moodle_url('/'),
        ]);
        return $form->render();
    }

    /**
     * The form "Add a new course" shows the released templates as links; existing courses, categories without
     * templates and the feature off leave the form unchanged (US-E05-001 AK4).
     */
    public function test_course_form_hint(): void {
        global $DB;
        $category = $DB->get_record('course_categories', ['id' => $this->getDataGenerator()->create_category()->id]);
        $empty = $DB->get_record('course_categories', ['id' => $this->getDataGenerator()->create_category()->id]);
        $template = $this->publish($this->create_source_course(), [(int) $category->id]);

        $html = $this->render_course_form($category);
        $this->assertStringContainsString('id="local-ltqtemplates-hint"', $html);
        $this->assertStringContainsString('Source course template', $html);
        $this->assertStringContainsString('template=' . $template->id, $html);
        $this->assertStringContainsString('category=' . $category->id, $html);
        $this->assertLessThan(strpos($html, 'id="id_fullname"'), strpos($html, 'local-ltqtemplates-hint'));

        $this->assertStringNotContainsString('local-ltqtemplates-hint', $this->render_course_form($empty));
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $this->assertStringNotContainsString('local-ltqtemplates-hint', $this->render_course_form($category, $course));

        \local_ltqconsole\api\features::set_state(access::FEATURE, \context_system::instance(), false);
        $html = $this->render_course_form($category);
        $this->assertStringNotContainsString('local-ltqtemplates-hint', $html);
        $this->assertStringContainsString('id="id_fullname"', $html);
    }

    /**
     * More than five templates: the hint names five and links to the full selection.
     */
    public function test_course_form_hint_limit(): void {
        global $DB;
        $category = $DB->get_record('course_categories', ['id' => $this->getDataGenerator()->create_category()->id]);
        $source = $this->create_source_course();
        $template = $this->publish($source);
        for ($i = 1; $i <= hook_callbacks::HINT_LIMIT; $i++) {
            $copy = clone $template;
            unset($copy->id);
            $copy->uuid = \core\uuid::generate();
            $copy->idnumber = null;
            $copy->name = 'Copy ' . $i;
            $copyid = $DB->insert_record(repository::TPL, $copy);
            $version = repository::current_version($template);
            $version->tplid = $copyid;
            unset($version->id);
            $DB->insert_record(repository::VER, $version);
            repository::set_categories($copyid, [0], true);
        }
        $html = $this->render_course_form($category);
        $this->assertSame(hook_callbacks::HINT_LIMIT, substr_count($html, 'local/ltqtemplates/create.php?category='
            . $category->id . '&amp;template='));
        $this->assertStringContainsString(get_string('alltemplates', 'local_ltqtemplates'), $html);
    }

    /**
     * "Publish as template" is in the course administration of managers, not of teachers (US-E05-002 AK4); "Create
     * course from template" is in the category administration of course creators.
     */
    public function test_navigation(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqtemplates/lib.php');
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);

        $node = \navigation_node::create('Course administration');
        local_ltqtemplates_extend_navigation_course($node, $course, $context);
        $this->assertNotFalse($node->find('local_ltqtemplates_publish', \navigation_node::TYPE_SETTING));

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $node = \navigation_node::create('Course administration');
        local_ltqtemplates_extend_navigation_course($node, $course, $context);
        $this->assertFalse($node->find('local_ltqtemplates_publish', \navigation_node::TYPE_SETTING));

        $this->setAdminUser();
        $this->publish($this->create_source_course(), [(int) $category->id]);
        $this->setUser($this->create_course_creator($category));
        $catcontext = \context_coursecat::instance($category->id);
        $node = \navigation_node::create('Category administration');
        local_ltqtemplates_extend_navigation_category_settings($node, $catcontext);
        $this->assertNotFalse($node->find('local_ltqtemplates_create', \navigation_node::TYPE_SETTING));

        $this->setUser($this->getDataGenerator()->create_user());
        $node = \navigation_node::create('Category administration');
        local_ltqtemplates_extend_navigation_category_settings($node, $catcontext);
        $this->assertFalse($node->find('local_ltqtemplates_create', \navigation_node::TYPE_SETTING));
    }
}
