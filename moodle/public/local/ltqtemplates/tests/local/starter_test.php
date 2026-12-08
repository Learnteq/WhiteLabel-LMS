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

use local_ltqtemplates\local\starter\definitions;
use local_ltqtemplates\local\starter\installer;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of the five starter templates (US-E05-002 AK3).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(installer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(definitions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqtemplates\task\install_starters::class)]
final class starter_test extends templates_testcase {
    /**
     * The installer creates five released starter templates for all categories, with hidden source courses in a
     * hidden category, decorative preview images and course images; a second run creates nothing new.
     */
    public function test_install(): void {
        global $DB;
        set_config('starterspending', 1, 'local_ltqtemplates');
        $templates = installer::install('en');
        $this->assertSame(definitions::KEYS, array_keys($templates));
        $this->assertFalse(installer::is_pending());
        $names = array_map(fn($t) => $t->name, $templates);
        $this->assertSame(['Seminar with term paper', 'Self-paced course', 'Mandatory training', 'School subject',
            'Blended learning'], array_values($names));

        $previews = repository::preview_files();
        foreach ($templates as $key => $template) {
            $this->assertSame(repository::PUBLISHED, $template->status);
            $this->assertSame(installer::PREFIX . $key, $template->idnumber);
            $this->assertNull($template->previewalt);
            $this->assertArrayHasKey((int) $template->id, $previews);
            $this->assertSame([0], array_keys(repository::categories((int) $template->id)));
            $course = get_course((int) $template->sourcecourseid);
            $this->assertSame(0, (int) $course->visible);
            $this->assertSame(1, (int) $course->enablecompletion);
            $this->assertCount(1, get_file_storage()->get_area_files(
                \context_course::instance($course->id)->id,
                'course',
                'overviewfiles',
                false,
                'id',
                false
            ));
        }
        $category = $DB->get_record('course_categories', ['idnumber' => installer::CATEGORY_IDNUMBER], '*', MUST_EXIST);
        $this->assertSame(0, (int) $category->visible);

        $count = $DB->count_records(repository::TPL);
        $this->assertCount(5, installer::install('en'));
        $this->assertSame($count, $DB->count_records(repository::TPL));
        $this->assertSame(5, $DB->count_records(repository::VER));
    }

    /**
     * Choice activities of the starter templates use the horizontal layout, so the label text keeps the radio buttons
     * apart (WCAG 2.5.8; finding QA-T0.1.0-015).
     */
    public function test_choices_are_horizontal(): void {
        global $DB;
        $templates = installer::install('en');
        $choices = 0;
        foreach ($templates as $template) {
            foreach ($DB->get_records('choice', ['course' => (int) $template->sourcecourseid]) as $choice) {
                $this->assertSame(0, (int) $choice->display, $choice->name);
                $choices++;
            }
        }
        $this->assertGreaterThan(0, $choices);
    }

    /**
     * Every starter template has the sections and activities of its definition, with learning goals in every section
     * summary, a formative check and a feedback activity; texts contain no images and no headings.
     */
    public function test_structure(): void {
        $templates = installer::install('en');
        $definitions = definitions::get('en');
        foreach ($templates as $key => $template) {
            $definition = $definitions[$key];
            $version = repository::current_version($template);
            $this->assertSame(count($definition['sections']) - 1, (int) $version->sectioncount, $key);
            $activities = array_merge(...array_map(fn($s) => $s[2], $definition['sections']));
            $this->assertSame(count($activities), (int) $version->activitycount, $key);
            $types = array_column($activities, 0);
            $last = array_column(end($definition['sections'])[2], 0);
            $this->assertNotEmpty(array_intersect(['feedback', 'choice'], $last), $key . ': feedback at the end');
            $this->assertNotEmpty(array_intersect(['quiz', 'choice', 'forum'], $types), $key);
            foreach (array_slice($definition['sections'], 1) as [$name, $summary]) {
                $this->assertNotSame('', $name);
                $this->assertMatchesRegularExpression('/^<p>Goal: /', $summary, $key);
            }
            foreach ($activities as [$type, $name, $intro, $completion, $extra]) {
                foreach ([$intro, (string) (is_string($extra) ? $extra : '')] as $html) {
                    $this->assertStringNotContainsString('<img', $html);
                    $this->assertDoesNotMatchRegularExpression('/<h[1-6]/', $html);
                }
                $this->assertContains($completion, ['view', 'submit', 'pass', 'manual']);
            }
            $modules = get_fast_modinfo((int) $template->sourcecourseid)->get_cms();
            $this->assertCount(count($activities) + 1, $modules, $key . ' (with the announcements forum)');
        }
        $seminar = repository::current_version($templates['seminar']);
        $this->assertSame(8, (int) $seminar->sectioncount);
        $this->assertSame(12, (int) $seminar->activitycount);
    }

    /**
     * English and German definitions have the same structure: sections, types, completion rules and extras.
     */
    public function test_languages_match(): void {
        $strip = function (array $definitions): array {
            $result = [];
            foreach ($definitions as $key => $definition) {
                foreach ($definition['sections'] as $number => $section) {
                    foreach ($section[2] as $activity) {
                        $result[$key][$number][] = [$activity[0], $activity[3], is_array($activity[4])
                            ? count($activity[4]) : (is_int($activity[4]) ? $activity[4] : gettype($activity[4]))];
                    }
                }
            }
            return $result;
        };
        $this->assertSame($strip(definitions::get('en')), $strip(definitions::get('de')));
        $this->assertSame('Seminar mit Hausarbeit', definitions::get('de_du')['seminar']['name']);
        $templates = installer::install('de', ['compliance']);
        $this->assertSame('Pflichtschulung', $templates['compliance']->name);
    }

    /**
     * No text of a starter template contains the name of one of its activities: the filter "Activity names
     * auto-linking" of the core would turn it into a link inside the text, which fails the axe rule link-in-text-block.
     */
    public function test_texts_without_activity_names(): void {
        $found = [];
        foreach (['en', 'de'] as $lang) {
            foreach (definitions::get($lang) as $key => $definition) {
                $names = [];
                $texts = [$definition['summary']];
                foreach ($definition['sections'] as $section) {
                    $texts[] = $section[1];
                    foreach ($section[2] as $activity) {
                        $names[] = $activity[1];
                        $texts[] = $activity[2];
                        if (is_string($activity[4])) {
                            $texts[] = $activity[4];
                        }
                    }
                }
                foreach ($names as $name) {
                    foreach ($texts as $text) {
                        $plain = \core_text::strtolower(strip_tags($text));
                        if (\core_text::strpos($plain, \core_text::strtolower($name)) !== false) {
                            $found[] = $lang . ' ' . $key . ': ' . $name;
                        }
                    }
                }
            }
        }
        $this->assertSame([], array_values(array_unique($found)));
    }

    /**
     * The pass mark of the mandatory training is stored in the quiz and the course of a starter template passes
     * restore into a new course with the same completion rules.
     */
    public function test_compliance_pass_mark(): void {
        global $DB;
        $template = installer::install('en', ['compliance'])['compliance'];
        $category = $this->getDataGenerator()->create_category();
        $course = creator::create_unchecked($template, 'Training 2027', '', (int) $category->id, 2)['course'];
        $quiz = $DB->get_record('quiz', ['course' => $course->id, 'name' => 'Final test'], '*', MUST_EXIST);
        $item = \grade_item::fetch(['courseid' => $course->id, 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id]);
        $this->assertEquals(80, (float) $item->gradepass);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
        $this->assertSame(1, (int) $cm->completionpassgrade);
    }

    /**
     * Tests and feedback activities without questions are hidden from learners in the source courses and in created
     * courses, all other activities are visible; the description of every starter template says so (QA-T0.1.0-003).
     */
    public function test_empty_activities_hidden(): void {
        $templates = installer::install('en');
        $category = $this->getDataGenerator()->create_category();
        $note = definitions::empty_activities_note('en');
        $hidden = 0;
        foreach ($templates as $key => $template) {
            $this->assertStringEndsWith($note, $template->description, $key);
            $created = creator::create_unchecked($template, 'From ' . $key, '', (int) $category->id, 2)['course'];
            foreach ([(int) $template->sourcecourseid, (int) $created->id] as $courseid) {
                foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
                    if (in_array($cm->modname, definitions::EMPTY_TYPES, true)) {
                        $this->assertSame(0, (int) $cm->visible, $key . ': ' . $cm->name);
                        $hidden++;
                    } else {
                        $this->assertSame(1, (int) $cm->visible, $key . ': ' . $cm->name);
                    }
                }
            }
        }
        $this->assertGreaterThan(0, $hidden);
        $this->assertStringStartsWith('Tests und Feedbacks', definitions::empty_activities_note('de'));
    }

    /**
     * The ad-hoc task of the installation creates the starter templates.
     */
    public function test_adhoc_task(): void {
        global $DB;
        $this->assertTrue(installer::is_test_installation());
        \core\task\manager::queue_adhoc_task(new \local_ltqtemplates\task\install_starters());
        $this->expectOutputRegex('/5 starter templates available/');
        $this->run_all_adhoc_tasks();
        $this->assertSame(5, $DB->count_records(repository::TPL));
    }
}
