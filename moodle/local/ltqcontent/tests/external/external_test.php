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

namespace local_ltqcontent\external;

use core_external\external_api;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;
use local_ltqcontent\local\compat;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/content_testcase.php');

/**
 * Tests of the web services of the content interface (EP-06, EP-07, EP-08, EP-09; US-E28-003 to US-E28-006).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_course_structure::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_content_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_metadata::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_metadata::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_fieldprofile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(structures::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\api\content::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\event\content_retrieved::class)]
final class external_test extends content_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Teacher with the capability to read. */
    private \stdClass $teacher;

    /** @var \stdClass Student without the capability to read. */
    private \stdClass $student;

    /** @var array Activities: page, hidden page, label. */
    private array $cms = [];

    /**
     * Course with a page, a hidden page and a label; teacher and student.
     */
    protected function setUp(): void {
        parent::setUp();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['fullname' => 'Hygiene basics', 'summary' => '<p>Course <b>summary</b></p>']);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher', ['email' => 'teacher@example.org']);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->cms['page'] = $generator->create_module('page', ['course' => $this->course->id, 'name' => 'Hand hygiene',
            'intro' => '<p>Intro of the page</p>', 'content' => '<h3>Steps</h3><p>Clean your <a href="https://example.org">'
            . 'hands</a> <img src="x.png" alt="picture"> often.</p>', 'contentformat' => FORMAT_HTML]);
        $this->cms['hidden'] = $generator->create_module('page', ['course' => $this->course->id, 'name' => 'Draft',
            'visible' => 0]);
        $this->cms['label'] = $generator->create_module('label', ['course' => $this->course->id,
            'intro' => 'Label text']);
    }

    /**
     * Call the course structure and clean the result like the web service server.
     *
     * @param int $courseid Course id.
     * @param int $page Page.
     * @param int $perpage Items per page.
     * @return array
     */
    private function structure(int $courseid, int $page = 0, int $perpage = 50): array {
        $result = get_course_structure::execute($courseid, $page, $perpage);
        return external_api::clean_returnvalue(get_course_structure::execute_returns(), $result);
    }

    /**
     * Keys anywhere in a nested array.
     *
     * @param array $data Data.
     * @return string[]
     */
    private function all_keys(array $data): array {
        $keys = [];
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $keys[] = $key;
            }
            if (is_array($value)) {
                $keys = array_merge($keys, $this->all_keys($value));
            }
        }
        return array_values(array_unique($keys));
    }

    /**
     * A person with the capability gets sections and activities with ids, titles, type, objectives and visibility
     * (US-E28-003 AK1); the call is logged (AK3).
     */
    public function test_structure_with_capability(): void {
        $this->setAdminUser();
        metadata::set(\context_module::instance($this->cms['page']->cmid), ['objective' => 'Name the steps',
            'provenance' => 'imported']);
        $this->setUser($this->teacher);
        $sink = $this->redirectEvents();
        $result = $this->structure((int) $this->course->id);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_ltqcontent\event\content_retrieved
        ));
        $sink->close();

        $this->assertSame('Hygiene basics', $result['course']['title']);
        $this->assertSame('Course summary', $result['course']['summary']);
        $this->assertNotEmpty($result['sections']);
        $this->assertSame(3, $result['total']);
        $items = array_column($result['items'], null, 'id');
        $page = $items[$this->cms['page']->cmid];
        $this->assertSame('Hand hygiene', $page['title']);
        $this->assertSame('page', $page['type']);
        $this->assertTrue($page['visible']);
        $this->assertSame('Name the steps', $page['objective']);
        $this->assertSame('imported', $page['provenance']);
        $this->assertSame([], $page['competencies']);
        $this->assertFalse($items[$this->cms['hidden']->cmid]['visible']);

        $this->assertCount(1, $events);
        $this->assertEquals($this->teacher->id, $events[0]->userid);
        $this->assertSame('local_ltqcontent_get_course_structure', $events[0]->other['function']);
        $this->assertSame(3, $events[0]->other['itemcount']);
        $this->assertSame(0, $events[0]->other['serviceid']);
    }

    /**
     * Without the capability the call fails and returns no data (US-E28-003 AK2).
     */
    public function test_structure_without_capability(): void {
        $this->setUser($this->student);
        $this->expectException(\required_capability_exception::class);
        $this->structure((int) $this->course->id);
    }

    /**
     * Without access to the course the call fails.
     */
    public function test_structure_without_course_access(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\require_login_exception::class);
        $this->structure((int) $this->course->id);
    }

    /**
     * Hidden activities are left out for a reader without the capability to see them.
     */
    public function test_hidden_activities(): void {
        global $DB;
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('local/ltqcontent:read', CAP_ALLOW, $roleid, \context_course::instance($this->course->id));
        $this->setUser($this->student);
        $result = $this->structure((int) $this->course->id);
        $ids = array_column($result['items'], 'id');
        $this->assertSame(2, $result['total']);
        $this->assertNotContains((int) $this->cms['hidden']->cmid, $ids);
        $text = get_content_text::execute((int) $this->course->id, [(int) $this->cms['hidden']->cmid]);
        $this->assertSame(0, $text['total']);
    }

    /**
     * The profile "content only" returns no names, e-mail addresses, user ids or grades (US-E28-004 AK1).
     */
    public function test_no_personal_data(): void {
        $this->setUser($this->teacher);
        metadata::set(\context_course::instance($this->course->id), ['level' => 'advanced']);
        $result = $this->structure((int) $this->course->id);
        $keys = $this->all_keys($result);
        foreach (['userid', 'usermodified', 'email', 'fullname', 'firstname', 'lastname', 'grade', 'user'] as $key) {
            $this->assertNotContains($key, $keys);
        }
        $json = json_encode($result);
        $this->assertStringNotContainsString('teacher@example.org', $json);
        $this->assertStringNotContainsString(fullname($this->teacher), $json);
    }

    /**
     * The profile of the service of the token removes the fields that it does not list.
     */
    public function test_profile_of_service(): void {
        global $DB;
        $this->setAdminUser();
        $serviceid = (int) $DB->get_field('external_services', 'id', ['shortname' => 'ltq_integration']);
        $structure = fieldprofile::get_by_shortname(fieldprofile::DEFAULT_STRUCTURE);
        fieldprofile::save(['id' => $structure->id, 'shortname' => $structure->shortname, 'name' => $structure->name,
            'fields' => fieldprofile::get_fields($structure), 'services' => [$serviceid]]);
        metadata::set(\context_module::instance($this->cms['page']->cmid), ['objective' => 'Hidden by profile']);
        compat::override_for_testing(['serviceid' => $serviceid]);
        $this->setUser($this->teacher);
        $result = $this->structure((int) $this->course->id);
        $this->assertSame(['id', 'title', 'visible'], array_keys($result['course']));
        $this->assertSame(['id', 'section', 'title', 'type', 'visible'], array_keys($result['items'][0]));
        $this->assertStringNotContainsString('Hidden by profile', json_encode($result));

        $text = get_content_text::execute((int) $this->course->id);
        $this->assertArrayNotHasKey('text', $text['items'][0]);
    }

    /**
     * Paging over the activities.
     */
    public function test_paging(): void {
        $this->setUser($this->teacher);
        $result = $this->structure((int) $this->course->id, 1, 2);
        $this->assertSame(3, $result['total']);
        $this->assertCount(1, $result['items']);
        $this->assertSame(1, $result['page']);
        $this->assertSame(2, $result['perpage']);
        $this->assertCount(0, $this->structure((int) $this->course->id, 5, 2)['items']);
    }

    /**
     * Data for invalid calls.
     *
     * @return array
     */
    public static function invalid_paging_provider(): array {
        return [
            'perpage zero' => [0, 0],
            'perpage too high' => [0, 501],
            'negative page' => [-1, 10],
        ];
    }

    /**
     * Invalid paging is refused.
     *
     * @param int $page Page.
     * @param int $perpage Items per page.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_paging_provider')]
    public function test_invalid_paging(int $page, int $perpage): void {
        $this->setUser($this->teacher);
        $this->expectException(\invalid_parameter_exception::class);
        $this->structure((int) $this->course->id, $page, $perpage);
    }

    /**
     * An unknown course and the front page are refused.
     */
    public function test_invalid_course(): void {
        $this->setAdminUser();
        try {
            $this->structure(SITEID);
            $this->fail('The front page must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('front page', $e->getMessage());
        }
        $this->expectException(\moodle_exception::class);
        $this->structure(999999);
    }

    /**
     * With the feature off the call fails with featuredisabled.
     */
    public function test_feature_disabled(): void {
        $this->setUser($this->teacher);
        compat::override_for_testing(['feature:' . \local_ltqcontent\api\content::FEATURE => false]);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqconsole'));
        $this->structure((int) $this->course->id);
    }

    /**
     * Competency identifiers of course and activity; an activity without competency has an empty list
     * (US-E28-006).
     */
    public function test_competencies(): void {
        $this->setAdminUser();
        set_config('enabled', 1, 'core_competency');
        $generator = $this->getDataGenerator()->get_plugin_generator('core_competency');
        $framework = $generator->create_framework(['shortname' => 'FW-HYG']);
        $competency = $generator->create_competency(['competencyframeworkid' => $framework->get('id'),
            'idnumber' => 'HYG-1']);
        $generator->create_course_competency(['courseid' => $this->course->id, 'competencyid' => $competency->get('id')]);
        $generator->create_course_module_competency(['cmid' => $this->cms['page']->cmid,
            'competencyid' => $competency->get('id')]);
        $this->setUser($this->teacher);
        $result = $this->structure((int) $this->course->id);
        $expected = [['idnumber' => 'HYG-1', 'framework' => 'FW-HYG']];
        $this->assertSame($expected, $result['course']['competencies']);
        $items = array_column($result['items'], null, 'id');
        $this->assertSame($expected, $items[$this->cms['page']->cmid]['competencies']);
        $this->assertSame([], $items[$this->cms['label']->cmid]['competencies']);

        set_config('enabled', 0, 'core_competency');
        $result = $this->structure((int) $this->course->id);
        $this->assertSame([], $result['course']['competencies']);
    }

    /**
     * Plain text of the activities without markup and links, shortened to the highest length.
     */
    public function test_content_text(): void {
        $this->setUser($this->teacher);
        $result = external_api::clean_returnvalue(
            get_content_text::execute_returns(),
            get_content_text::execute((int) $this->course->id, [(int) $this->cms['page']->cmid])
        );
        $this->assertSame(1, $result['total']);
        $text = $result['items'][0]['text'];
        $this->assertStringContainsString('Intro of the page', $text);
        $this->assertStringContainsString('Clean your hands', $text);
        $this->assertStringNotContainsString('<', $text);
        $this->assertStringNotContainsString('https://example.org', $text);
        $this->assertFalse($result['items'][0]['truncated']);

        $this->setAdminUser();
        $long = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id, 'name' => 'Long',
            'intro' => '', 'content' => '<p>' . str_repeat('abcde ', 400) . '</p>', 'contentformat' => FORMAT_HTML]);
        $this->setUser($this->teacher);
        set_config('maxtextlength', 1000, 'local_ltqcontent');
        $result = get_content_text::execute((int) $this->course->id, [], 0, 2);
        $this->assertSame(4, $result['total']);
        $this->assertCount(2, $result['items']);
        $this->assertSame(1000, $result['maxlength']);
        $result = get_content_text::execute((int) $this->course->id, [(int) $long->cmid]);
        $this->assertTrue($result['items'][0]['truncated']);
        $this->assertSame(1000, \core_text::strlen($result['items'][0]['text']));

        // Values outside of the allowed range are brought into it (QA-C0.1.0-008).
        set_config('maxtextlength', 10, 'local_ltqcontent');
        $this->assertSame(\local_ltqcontent\api\content::MAXTEXT_MIN, \local_ltqcontent\api\content::max_text_length());
        set_config('maxtextlength', 5000000, 'local_ltqcontent');
        $this->assertSame(\local_ltqcontent\api\content::MAXTEXT_MAX, \local_ltqcontent\api\content::max_text_length());
    }

    /**
     * More than 500 activities in cmids are refused (QA-C0.1.0-008).
     */
    public function test_content_text_too_many_cmids(): void {
        $this->setUser($this->teacher);
        $this->expectException(\invalid_parameter_exception::class);
        get_content_text::execute((int) $this->course->id, range(1, 501));
    }

    /**
     * The text is plain text: entities of the stored text are decoded, also angle brackets, and the description of
     * the return value tells consumers to escape it (QA-C0.1.0-006).
     */
    public function test_content_text_is_plain_text(): void {
        $this->setAdminUser();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id, 'name' => 'Formula',
            'intro' => '', 'content' => '<p>a &lt; b &amp;&amp; &lt;img src=x&gt;</p>', 'contentformat' => FORMAT_HTML]);
        $this->setUser($this->teacher);
        $result = external_api::clean_returnvalue(
            get_content_text::execute_returns(),
            get_content_text::execute((int) $this->course->id, [(int) $page->cmid])
        );
        $this->assertStringEndsWith("\n\na < b && <img src=x>", $result['items'][0]['text']);
        $desc = get_content_text::execute_returns()->keys['items']->content->keys['text']->desc;
        $this->assertStringContainsString('must be escaped', $desc);
    }

    /**
     * The description of an assignment that is hidden until submissions open is left out for readers who cannot
     * manage the activity (QA-C0.1.0-007).
     */
    public function test_content_text_hidden_assignment_description(): void {
        global $DB;
        $this->setAdminUser();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id,
            'name' => 'Task', 'intro' => 'Hidden description', 'alwaysshowdescription' => 0,
            'allowsubmissionsfromdate' => time() + DAYSECS]);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('local/ltqcontent:read', CAP_ALLOW, $roleid, \context_course::instance($this->course->id));
        $this->setUser($this->student);
        $result = get_content_text::execute((int) $this->course->id, [(int) $assign->cmid]);
        $this->assertSame(1, $result['total']);
        $this->assertSame('', $result['items'][0]['text']);
        $this->setUser($this->teacher);
        $result = get_content_text::execute((int) $this->course->id, [(int) $assign->cmid]);
        $this->assertSame('Hidden description', $result['items'][0]['text']);
    }

    /**
     * Summaries of course and sections are shortened to the highest length and marked (QA-C0.1.0-008).
     */
    public function test_structure_summaries_shortened(): void {
        global $DB;
        $this->setAdminUser();
        $long = str_repeat('Summary ', 200);
        $DB->set_field('course', 'summary', $long, ['id' => $this->course->id]);
        $DB->set_field('course_sections', 'summary', $long, ['course' => $this->course->id, 'section' => 0]);
        rebuild_course_cache((int) $this->course->id, true);
        set_config('maxtextlength', 1000, 'local_ltqcontent');
        $this->setUser($this->teacher);
        $result = $this->structure((int) $this->course->id);
        $this->assertSame(1000, \core_text::strlen($result['course']['summary']));
        $this->assertTrue($result['course']['summarytruncated']);
        $this->assertSame(1000, \core_text::strlen($result['sections'][0]['summary']));
        $this->assertTrue($result['sections'][0]['summarytruncated']);
        $this->assertFalse($result['sections'][1]['summarytruncated']);
    }

    /**
     * Activities and sections come in the order of the course page, a subsection after its parent section with
     * its activities after the activity of the subsection (QA-C0.1.0-005, QA-C0.1.0-013).
     */
    public function test_order_with_subsection(): void {
        global $DB;
        if (!$DB->record_exists('modules', ['name' => 'subsection', 'visible' => 1])) {
            $this->markTestSkipped('Subsections are not available on this site.');
        }
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 2]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $a = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'A']);
        $sub = $generator->create_module('subsection', ['course' => $course->id, 'section' => 1, 'name' => 'Sub']);
        $c = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'C']);
        $d = $generator->create_module('page', ['course' => $course->id, 'section' => 2, 'name' => 'D']);
        $delegated = get_fast_modinfo($course)->get_cm($sub->cmid)->get_delegated_section_info();
        $b = $generator->create_module('page', ['course' => $course->id, 'section' => $delegated->section,
            'name' => 'B']);

        $this->setUser($teacher);
        $result = $this->structure((int) $course->id);
        $this->assertSame(
            [(int) $a->cmid, (int) $sub->cmid, (int) $b->cmid, (int) $c->cmid, (int) $d->cmid],
            array_column($result['items'], 'id')
        );
        $this->assertSame([0, 1, (int) $delegated->section, 2], array_column($result['sections'], 'number'));
        $section1 = $DB->get_field('course_sections', 'id', ['course' => $course->id, 'section' => 1]);
        $this->assertSame([0, 0, (int) $section1, 0], array_column($result['sections'], 'parent'));
        $this->assertSame((int) $delegated->id, array_column($result['items'], 'section', 'id')[(int) $b->cmid]);
        $text = get_content_text::execute((int) $course->id);
        $this->assertSame(['A', 'Sub', 'B', 'C', 'D'], array_column($text['items'], 'title'));
    }

    /**
     * Order over several sections, a hidden section and an activity with an unmet access restriction for a reader
     * without the capability to see hidden sections (QA-C0.1.0-013).
     */
    public function test_hidden_section_and_restriction(): void {
        global $CFG, $DB;
        $CFG->enableavailability = 1;
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 3]);
        $student = $generator->create_and_enrol($course, 'student');
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('local/ltqcontent:read', CAP_ALLOW, $roleid, \context_course::instance($course->id));
        $first = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'First']);
        $restricted = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Later',
            'availability' => json_encode(\core_availability\tree::get_root_json(
                [\availability_date\condition::get_json('>=', time() + DAYSECS)]
            ))]);
        $hidden = $generator->create_module('page', ['course' => $course->id, 'section' => 2, 'name' => 'Hidden']);
        $third = $generator->create_module('page', ['course' => $course->id, 'section' => 3, 'name' => 'Third']);
        $intro = $generator->create_module('page', ['course' => $course->id, 'section' => 0, 'name' => 'Intro']);
        $DB->set_field('course_sections', 'visible', 0, ['course' => $course->id, 'section' => 2]);
        rebuild_course_cache((int) $course->id, true);

        $this->setUser($student);
        $result = $this->structure((int) $course->id);
        $this->assertSame([(int) $intro->cmid, (int) $first->cmid, (int) $third->cmid], array_column($result['items'], 'id'));
        $this->assertSame([0, 1, 3], array_column($result['sections'], 'number'));
        $text = get_content_text::execute((int) $course->id, [(int) $hidden->cmid, (int) $restricted->cmid]);
        $this->assertSame(0, $text['total']);
    }

    /**
     * A web service call without an assigned profile gets only the identifiers: no text, no metadata
     * (QA-C0.1.0-003).
     */
    public function test_service_without_profile(): void {
        global $CFG;
        require_once($CFG->dirroot . '/webservice/lib.php');
        $this->setAdminUser();
        $serviceid = (new \webservice())->add_external_service((object) ['name' => 'Other', 'shortname' => 'otherservice',
            'enabled' => 1, 'restrictedusers' => 0, 'component' => null, 'timecreated' => time()]);
        $context = \context_module::instance($this->cms['page']->cmid);
        metadata::set($context, ['objective' => 'Secret objective']);
        compat::override_for_testing(['serviceid' => $serviceid]);
        $this->setUser($this->teacher);
        $result = $this->structure((int) $this->course->id);
        $this->assertSame(['id'], array_keys($result['course']));
        $this->assertSame(['id', 'section'], array_keys($result['items'][0]));
        $text = get_content_text::execute((int) $this->course->id);
        $this->assertSame(['id', 'section'], array_keys($text['items'][0]));
        $this->assertStringNotContainsString('Clean your hands', json_encode($text));
        $meta = get_metadata::execute($context->id);
        $this->assertSame(['contextid', 'itemtype', 'itemid'], array_keys($meta));
    }

    /**
     * Text without the capability fails.
     */
    public function test_content_text_without_capability(): void {
        $this->setUser($this->student);
        $this->expectException(\required_capability_exception::class);
        get_content_text::execute((int) $this->course->id);
    }

    /**
     * Set and get metadata through the web services (US-E28-005 AK1).
     */
    public function test_set_and_get_metadata(): void {
        $this->setUser($this->teacher);
        $context = \context_module::instance($this->cms['page']->cmid);
        $result = external_api::clean_returnvalue(set_metadata::execute_returns(), set_metadata::execute($context->id, [
            'objective' => 'Name the steps',
            'duration' => 15,
            'provenance' => 'machine',
            'provenancemethod' => 'Method A',
            'reviewerrole' => 'editingteacher',
            'timereviewed' => time() - 60,
        ]));
        $this->assertSame('module', $result['itemtype']);
        $this->assertSame((int) $this->cms['page']->cmid, $result['itemid']);
        $this->assertSame(15, $result['duration']);
        $this->assertSame('machine', $result['provenance']);

        $read = external_api::clean_returnvalue(get_metadata::execute_returns(), get_metadata::execute($context->id));
        $this->assertSame($result, $read);
        $this->assertSame('Method A', metadata::get($context)->provenancemethod);
    }

    /**
     * Invalid metadata, missing capability and unsupported contexts are refused.
     */
    public function test_set_metadata_refused(): void {
        $context = \context_module::instance($this->cms['page']->cmid);
        $this->setUser($this->teacher);
        try {
            set_metadata::execute($context->id, ['provenance' => 'unregistered']);
            $this->fail('Invalid origin must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertNull(metadata::get($context));
        }
        try {
            set_metadata::execute(\context_system::instance()->id, ['level' => 'advanced']);
            $this->fail('The system context must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('neither', $e->getMessage());
        }
        $this->setUser($this->student);
        $this->expectException(\required_capability_exception::class);
        set_metadata::execute($context->id, ['level' => 'advanced']);
    }

    /**
     * Metadata of a hidden activity are not readable without the capability to see it.
     */
    public function test_get_metadata_hidden(): void {
        global $DB;
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('local/ltqcontent:read', CAP_ALLOW, $roleid, \context_course::instance($this->course->id));
        $this->setUser($this->student);
        $this->expectException(\moodle_exception::class);
        get_metadata::execute(\context_module::instance($this->cms['hidden']->cmid)->id);
    }

    /**
     * Save a field profile through the web service: only for holders of the capability, with preview.
     */
    public function test_save_fieldprofile(): void {
        $this->setAdminUser();
        $result = external_api::clean_returnvalue(
            save_fieldprofile::execute_returns(),
            save_fieldprofile::execute(0, 'minimal', 'Minimal', ['title', 'provenance'])
        );
        $this->assertSame(['title', 'provenance'], $result['fields']);
        $preview = json_decode($result['preview'], true);
        $this->assertSame(['id', 'section', 'title', 'provenance'], array_keys($preview['items'][0]));

        $this->setUser($this->teacher);
        $this->expectException(\required_capability_exception::class);
        save_fieldprofile::execute(0, 'other', 'Other', ['title']);
    }

    /**
     * With the feature off an unknown id gives featuredisabled, not an error about the missing record (AK4).
     */
    public function test_feature_disabled_before_record_is_loaded(): void {
        $this->setAdminUser();
        compat::override_for_testing(['feature:' . \local_ltqcontent\api\content::FEATURE => false]);
        $calls = [
            'get_course_structure' => fn() => get_course_structure::execute(999999),
            'get_content_text' => fn() => get_content_text::execute(999999),
            'get_metadata' => fn() => get_metadata::execute(999999999),
        ];
        foreach ($calls as $function => $call) {
            try {
                $call();
                $this->fail("$function ran with the feature switched off.");
            } catch (\moodle_exception $e) {
                $this->assertSame('featuredisabled', $e->errorcode, $function);
            }
        }
    }

    /**
     * With the feature off no field profile is saved and the call fails with featuredisabled.
     */
    public function test_save_fieldprofile_feature_disabled(): void {
        global $DB;
        $this->setAdminUser();
        compat::override_for_testing(['feature:' . \local_ltqcontent\api\content::FEATURE => false]);
        try {
            save_fieldprofile::execute(0, 'minimal', 'Minimal', ['title']);
            $this->fail('A switched off module must refuse the call.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('local_ltqcontent_profile', ['shortname' => 'minimal']));
    }

    /**
     * The PHP interface applies the profile of the calling component and logs the component.
     */
    public function test_php_interface_with_component(): void {
        $this->setAdminUser();
        fieldprofile::save(['shortname' => 'forexample', 'name' => 'Example', 'fields' => ['title'],
            'components' => ['local_example']]);
        $sink = $this->redirectEvents();
        $result = \local_ltqcontent\api\content::get_course_structure((int) $this->course->id, 0, 50, 'local_example');
        $event = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_ltqcontent\event\content_retrieved
        ))[0];
        $sink->close();
        $this->assertSame(['id', 'section', 'title'], array_keys($result['items'][0]));
        $this->assertSame('local_example', $event->other['function']);
    }
}
