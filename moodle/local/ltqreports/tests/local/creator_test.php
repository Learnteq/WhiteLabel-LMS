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

namespace local_ltqreports\local;

use core_reportbuilder\manager;
use core_reportbuilder\local\filters\{boolean_select, date, select};
use core_reportbuilder\local\helpers\report as report_helper;
use core_reportbuilder\local\models\column as column_model;
use core_reportbuilder\local\models\report as report_model;
use core_reportbuilder\tests\core_reportbuilder_testcase;
use core_user\output\status_field;

/**
 * Tests of the templates and of the reports created from them (US-E10-001).
 *
 * @package    local_ltqreports
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(creator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(templates::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class creator_test extends core_reportbuilder_testcase {
    /** @var string[] Keys of the templates in their order. */
    private const KEYS = [
        'coursecompletion',
        'completionbycourse',
        'completionbycategory',
        'inactive30',
        'enrolmentsperiod',
        'enrolmentsbycourse',
        'courseaccess',
        'neveraccessed',
    ];

    /** @var array Condition values of the templates that only list active participants. */
    private const ACTIVE = [
        'enrolment:status_operator' => select::EQUAL_TO,
        'enrolment:status_value' => status_field::STATUS_ACTIVE,
        'user:suspended_operator' => boolean_select::NOT_CHECKED,
    ];

    /**
     * Reset the database, the overrides and the templates read so far.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        compat::override_for_testing(null);
        templates::reset();
        set_config('enablecompletion', 1);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        templates::reset();
        parent::tearDown();
    }

    /**
     * Rows of a report as lists of plain texts.
     *
     * @param int $reportid Report.
     * @return string[][]
     */
    private function rows(int $reportid): array {
        return array_map(
            static fn(array $row): array => array_map(
                static fn($value): string => trim(strip_tags((string) $value)),
                array_values($row)
            ),
            $this->get_custom_report_content($reportid)
        );
    }

    /**
     * Columns of a report in their order.
     *
     * @param int $reportid Report.
     * @return string[] Identifiers, for example user:fullname.
     */
    private function columns(int $reportid): array {
        return array_values(array_map(
            static fn($column): string => $column->get_unique_identifier(),
            manager::get_report_from_id($reportid)->get_active_columns()
        ));
    }

    /**
     * A course with completion tracking and participants with a completion record.
     *
     * @param string $fullname Name of the course.
     * @param int $completed Number of participants who completed the course.
     * @param int $open Number of participants who did not.
     * @return \stdClass Course.
     */
    private function course_with_participants(string $fullname, int $completed, int $open): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => $fullname, 'enablecompletion' => 1]);
        for ($i = 0; $i < $completed + $open; $i++) {
            $user = $generator->create_and_enrol($course, 'student');
            $completion = new \completion_completion(['course' => $course->id, 'userid' => $user->id]);
            if ($i < $completed) {
                $completion->mark_complete();
            } else {
                $completion->mark_enrolled();
            }
        }
        return $course;
    }

    /**
     * There are at least eight templates, among them the four the story names, and every one has a name and a
     * description (AK1).
     */
    public function test_templates(): void {
        $templates = templates::all();
        $this->assertSame(self::KEYS, array_keys($templates));
        $this->assertGreaterThanOrEqual(8, count($templates));
        $strings = get_string_manager();
        foreach ($templates as $key => $template) {
            $this->assertTrue($strings->string_exists('template_' . $key, 'local_ltqreports'), $key);
            $this->assertTrue($strings->string_exists('template_' . $key . '_desc', 'local_ltqreports'), $key);
            $this->assertGreaterThanOrEqual(1, $template['version'], $key);
            $this->assertTrue(creator::available($template), $key);
            foreach ($template['columns'] as $column) {
                if ($column['heading'] !== null) {
                    $this->assertTrue($strings->string_exists($column['heading'], 'local_ltqreports'), $key);
                }
            }
        }
        $this->assertNull(templates::get('doesnotexist'));
        $this->assertSame('Course completion by course', templates::name($templates['coursecompletion']));
    }

    /**
     * Every template builds a report with exactly its columns, conditions and filters, and the report runs.
     */
    public function test_every_template_builds(): void {
        global $DB;
        $this->setAdminUser();
        $this->course_with_participants('Course one', 1, 1);

        foreach (templates::all() as $key => $template) {
            $reportid = creator::create($key);
            $persistent = new report_model($reportid);
            $this->assertSame($template['source'], ltrim($persistent->get('source'), '\\'), $key);
            $this->assertSame(templates::name($template), $persistent->get('name'), $key);

            $report = manager::get_report_from_persistent($persistent);
            $this->assertSame(array_column($template['columns'], 'id'), $this->columns($reportid), $key);
            $this->assertSame($template['conditions'], array_keys($report->get_active_conditions()), $key);
            $this->assertSame($template['filters'], array_keys($report->get_active_filters()), $key);

            foreach ($template['columns'] as $definition) {
                $stored = column_model::get_record(['reportid' => $reportid, 'uniqueidentifier' => $definition['id']]);
                $this->assertSame($definition['aggregation'], $stored->get('aggregation'), $key . ' ' . $definition['id']);
                $this->assertSame($definition['sort'] !== null, (bool) $stored->get('sortenabled'), $key . ' ' . $definition['id']);
            }

            $origin = $DB->get_record(creator::TABLE, ['reportid' => $reportid], '*', MUST_EXIST);
            $this->assertSame($key, $origin->templatekey);
            $this->assertEquals($template['version'], $origin->templateversion, $key);

            // The report runs against the database.
            $this->assertIsArray($this->get_custom_report_content($reportid), $key);
        }
        $this->assertEquals(array_fill_keys(self::KEYS, 1), creator::counts());
    }

    /**
     * The conditions carry the values of the template, written with the constants of the filters of the core.
     */
    public function test_condition_values(): void {
        $this->setAdminUser();
        $values = static fn(string $key): array => manager::get_report_from_id(creator::create($key))->get_condition_values();

        $this->assertEquals(self::ACTIVE, $values('coursecompletion'));
        $this->assertEquals(self::ACTIVE, $values('completionbycourse'));
        $this->assertEquals(self::ACTIVE, $values('completionbycategory'));
        $this->assertEquals(self::ACTIVE, $values('courseaccess'));
        $this->assertEquals([
            'user:lastaccess_operator' => date::DATE_BEFORE,
            'user:lastaccess_value' => 30,
            'user:lastaccess_unit' => date::DATE_UNIT_DAY,
            'user:suspended_operator' => boolean_select::NOT_CHECKED,
        ], $values('inactive30'));
        $period = [
            'enrolment:timecreated_operator' => date::DATE_LAST,
            'enrolment:timecreated_value' => 30,
            'enrolment:timecreated_unit' => date::DATE_UNIT_DAY,
        ];
        $this->assertEquals($period, $values('enrolmentsperiod'));
        $this->assertEquals($period, $values('enrolmentsbycourse'));
        $this->assertEquals(['access:timeaccess_operator' => date::DATE_EMPTY] + self::ACTIVE, $values('neveraccessed'));
    }

    /**
     * Completion rate by course: one row per course with the number of active enrolments and the share of
     * completions. Suspended accounts do not count.
     */
    public function test_completion_by_course(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->course_with_participants('Fire safety', 1, 1);
        $this->course_with_participants('Data protection', 2, 0);
        $suspended = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $DB->set_field('user', 'suspended', 1, ['id' => $suspended->id]);

        $rows = $this->rows(creator::create('completionbycourse'));
        $this->assertCount(2, $rows);
        $this->assertSame(['Data protection', '2', '2'], array_slice($rows[0], 0, 3));
        $this->assertStringStartsWith('100', $rows[0][3]);
        $this->assertSame(['Fire safety', '2', '1'], array_slice($rows[1], 0, 3));
        $this->assertStringStartsWith('50', $rows[1][3]);
    }

    /**
     * A participant without a completion record counts as an enrolment and not as a completion. The share only
     * looks at participants with a record, so the two counts are what tells how many completed (QA-RP0.1.0-001).
     */
    public function test_participant_without_completion_record(): void {
        $this->setAdminUser();
        $course = $this->course_with_participants('Fire safety', 1, 1);
        $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->getDataGenerator()->create_and_enrol($course, 'student');

        $reportid = creator::create('completionbycourse');
        $this->assertSame(
            ['course:fullname', 'user:username', 'completion:timecompleted', 'completion:completed'],
            $this->columns($reportid)
        );
        $rows = $this->rows($reportid);
        $this->assertCount(1, $rows);
        $this->assertSame(['Fire safety', '4', '1'], array_slice($rows[0], 0, 3));
        $this->assertStringStartsWith('50', $rows[0][3]);

        $rows = $this->rows(creator::create('completionbycategory'));
        $this->assertCount(1, $rows);
        $this->assertSame(['4', '1'], array_slice($rows[0], 1, 2));

        // In the list per person the state of the two without a record is empty, not "No".
        $states = array_count_values(array_column($this->rows(creator::create('coursecompletion')), 2));
        $this->assertSame(1, $states[get_string('yes')]);
        $this->assertSame(1, $states[get_string('no')]);
        $this->assertSame(2, $states['']);
    }
    /**
     * Course completion by course lists every active participant with the completion state.
     */
    public function test_course_completion(): void {
        $this->setAdminUser();
        $this->course_with_participants('Fire safety', 1, 2);

        $rows = $this->rows(creator::create('coursecompletion'));
        $this->assertCount(3, $rows);
        $this->assertSame(['Fire safety'], array_values(array_unique(array_column($rows, 0))));
        $states = array_count_values(array_column($rows, 2));
        $this->assertSame(1, $states[get_string('yes')]);
        $this->assertSame(2, $states[get_string('no')]);
    }

    /**
     * Inactive participants: accounts that were not on the site for 30 days or never, without suspended accounts
     * and without accounts that were active lately.
     */
    public function test_inactive(): void {
        global $DB;
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $now = time();
        $old = $generator->create_user(['firstname' => 'Olga', 'lastname' => 'Old', 'lastaccess' => $now - 40 * DAYSECS]);
        $never = $generator->create_user(['firstname' => 'Nora', 'lastname' => 'Never', 'lastaccess' => 0]);
        $recent = $generator->create_user(['firstname' => 'Rita', 'lastname' => 'Recent', 'lastaccess' => $now - 2 * DAYSECS]);
        $suspended = $generator->create_user(['firstname' => 'Sam', 'lastname' => 'Suspended', 'suspended' => 1,
            'lastaccess' => $now - 40 * DAYSECS]);
        $DB->set_field('user', 'lastaccess', $now - 40 * DAYSECS, ['id' => $old->id]);
        $DB->set_field('user', 'lastaccess', $now - 2 * DAYSECS, ['id' => $recent->id]);
        $DB->set_field('user', 'lastaccess', $now - 40 * DAYSECS, ['id' => $suspended->id]);
        $DB->set_field('user', 'lastaccess', 0, ['id' => $never->id]);

        $names = array_column($this->rows(creator::create('inactive30')), 0);
        $this->assertContains('Olga Old', $names);
        $this->assertContains('Nora Never', $names);
        $this->assertNotContains('Rita Recent', $names);
        $this->assertNotContains('Sam Suspended', $names);
    }

    /**
     * Enrolments of the period: only enrolments of the last 30 days count.
     */
    public function test_enrolments_of_the_period(): void {
        global $DB;
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Fire safety']);
        $generator->create_and_enrol($course, 'student');
        $generator->create_and_enrol($course, 'student');
        $earlier = $generator->create_and_enrol($course, 'student');
        $DB->set_field('user_enrolments', 'timecreated', time() - 60 * DAYSECS, ['userid' => $earlier->id]);

        $this->assertSame([['Fire safety', '2']], $this->rows(creator::create('enrolmentsbycourse')));
        $this->assertCount(2, $this->rows(creator::create('enrolmentsperiod')));
    }

    /**
     * Enrolled, never in the course: participants with an access to the course are not listed.
     */
    public function test_never_accessed(): void {
        global $DB;
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Fire safety']);
        $generator->create_and_enrol($course, 'student', ['firstname' => 'Nora', 'lastname' => 'Never']);
        $visitor = $generator->create_and_enrol($course, 'student', ['firstname' => 'Vera', 'lastname' => 'Visitor']);
        $DB->insert_record('user_lastaccess', ['userid' => $visitor->id, 'courseid' => $course->id, 'timeaccess' => time()]);

        $this->assertSame(['Nora Never'], array_column($this->rows(creator::create('neveraccessed')), 1));
        // Databases order rows without an access differently, so the test does not look at the order.
        $names = array_column($this->rows(creator::create('courseaccess')), 1);
        sort($names);
        $this->assertSame(['Nora Never', 'Vera Visitor'], $names);
    }

    /**
     * A report from a template is an ordinary report: changing it changes neither the template nor other reports
     * from the same template (AK2).
     */
    public function test_report_is_independent_of_the_template(): void {
        $this->setAdminUser();
        $first = creator::create('coursecompletion');
        $second = creator::create('coursecompletion');
        $this->assertNotSame($first, $second);

        $column = column_model::get_record(['reportid' => $first, 'uniqueidentifier' => 'completion:timecompleted']);
        report_helper::delete_report_column($first, (int) $column->get('id'));
        report_helper::add_report_column($first, 'user:email');

        $this->assertSame(
            ['course:coursefullnamewithlink', 'user:fullnamewithlink', 'completion:completed', 'user:email'],
            $this->columns($first)
        );
        $this->assertSame(array_column(templates::get('coursecompletion')['columns'], 'id'), $this->columns($second));
        $this->assertCount(4, templates::get('coursecompletion')['columns']);
        $this->assertSame(2, creator::counts()['coursecompletion']);
    }

    /**
     * Deleting a report removes the note about its origin.
     */
    public function test_report_deleted(): void {
        global $DB;
        $this->setAdminUser();
        $reportid = creator::create('inactive30');
        $keep = creator::create('inactive30');
        $this->assertSame(2, $DB->count_records(creator::TABLE));

        report_helper::delete_report($reportid);

        $this->assertFalse($DB->record_exists(creator::TABLE, ['reportid' => $reportid]));
        $this->assertTrue($DB->record_exists(creator::TABLE, ['reportid' => $keep]));
    }

    /**
     * Only persons who may create custom reports of the core create reports from templates.
     */
    public function test_needs_the_permission_of_the_core(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse(access::can_use());
        try {
            creator::create('coursecompletion');
            $this->fail('Exception expected');
        } catch (\core_reportbuilder\exception\report_access_exception $e) {
            $this->assertSame(0, $DB->count_records(report_model::TABLE));
            $this->assertSame(0, $DB->count_records(creator::TABLE));
        }

        // The capability of the core is enough; the plugin has none of its own.
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/reportbuilder:edit', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $user->id, \context_system::instance()->id);
        $this->assertTrue(access::can_use());
        $this->assertGreaterThan(0, creator::create('coursecompletion'));
    }

    /**
     * With custom reports switched off in the core there are no reports from templates either.
     */
    public function test_custom_reports_switched_off(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        $CFG->enablecustomreports = 0;
        $this->assertFalse(access::can_use());
        try {
            creator::create('coursecompletion');
            $this->fail('Exception expected');
        } catch (\core_reportbuilder\exception\report_access_exception $e) {
            $this->assertSame(0, $DB->count_records(report_model::TABLE));
        }
    }

    /**
     * With the feature switched off nobody creates a report from a template, and reports that exist keep working
     * (AK3).
     */
    public function test_feature_switched_off(): void {
        global $DB;
        $this->setAdminUser();
        $this->course_with_participants('Fire safety', 1, 1);
        $reportid = creator::create('coursecompletion');

        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);

        $this->assertFalse(access::enabled());
        $this->assertFalse(access::can_use());
        try {
            creator::create('coursecompletion');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        $this->assertSame(1, $DB->count_records(report_model::TABLE));
        $this->assertCount(2, $this->rows($reportid));
        $this->assertTrue($DB->record_exists(creator::TABLE, ['reportid' => $reportid]));
    }

    /**
     * An unknown key creates nothing.
     */
    public function test_unknown_template(): void {
        global $DB;
        $this->setAdminUser();
        try {
            creator::create('doesnotexist');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_unknowntemplate', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records(report_model::TABLE));
    }

    /**
     * Definitions that do not fit the report source.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $source = 'core_course\\reportbuilder\\datasource\\participants';
        return [
            'unknown column' => [['source' => $source, 'columns' => [['id' => 'user:fullname'], ['id' => 'user:doesnotexist']]]],
            'aggregation that does not fit' => [['source' => $source, 'columns' => [
                ['id' => 'user:username', 'aggregation' => 'percent'],
            ]]],
            'unknown aggregation' => [['source' => $source, 'columns' => [
                ['id' => 'user:username', 'aggregation' => 'doesnotexist'],
            ]]],
            'unknown condition' => [['source' => $source, 'columns' => [['id' => 'user:fullname']],
                'conditions' => ['user:doesnotexist']]],
            'unknown filter' => [['source' => $source, 'columns' => [['id' => 'user:fullname']],
                'filters' => ['user:doesnotexist']]],
        ];
    }

    /**
     * A definition that does not fit the report source leaves no report behind.
     *
     * @param array $data Content of a template file.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_broken_definition(array $data): void {
        global $DB;
        $this->setAdminUser();
        $template = templates::normalise($data, 'broken');
        $this->assertNotNull($template);
        try {
            creator::build($template, 'Broken');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_templatebroken', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records(report_model::TABLE));
        $this->assertSame(0, $DB->count_records(column_model::TABLE));
        $this->assertSame(0, $DB->count_records(creator::TABLE));
    }

    /**
     * A report source that does not exist is refused before anything is created.
     */
    public function test_unknown_source(): void {
        global $DB;
        $this->setAdminUser();
        $template = templates::normalise(['source' => 'local_doesnotexist\\datasource\\nothing',
            'columns' => [['id' => 'user:fullname']]], 'nosource');
        $this->assertFalse(creator::available($template));
        try {
            creator::build($template, 'No source');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_sourceunavailable', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records(report_model::TABLE));
    }

    /**
     * A file that is not a template is skipped with a note for developers.
     */
    public function test_normalise(): void {
        $this->assertNull(templates::normalise(null, 'empty'));
        $this->assertDebuggingCalled();
        $this->assertNull(templates::normalise(['source' => 'x'], 'nocolumns'));
        $this->assertDebuggingCalled();
        $template = templates::normalise(['source' => '\\a\\b', 'columns' => [['id' => 'user:fullname']]], 'minimal');
        $this->assertSame('a\\b', $template['source']);
        $this->assertSame(1, $template['version']);
        $this->assertSame([], $template['conditions']);
        $this->assertSame(
            [['id' => 'user:fullname', 'aggregation' => null, 'heading' => null, 'sort' => null]],
            $template['columns'],
        );
    }
}
