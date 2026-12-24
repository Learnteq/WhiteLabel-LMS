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

namespace local_ltqfeedback\local;

use local_ltqfeedback\tests\feedback_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/feedback_testcase.php');

/**
 * Tests of the finder: which grades and feedback a person sees, in which order and with which data.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(grade_display::class)]
final class finder_test extends feedback_testcase {
    /**
     * Feedback in three courses appears newest first with course, activity, grade and feedback text (US-E06-007 AK1).
     */
    public function test_entries_of_three_courses_newest_first(): void {
        $accounting = $this->create_course(['fullname' => 'Accounting']);
        $biology = $this->create_course(['fullname' => 'Biology']);
        $chemistry = $this->create_course(['fullname' => 'Chemistry']);
        $student = $this->create_user_in([$accounting, $biology, $chemistry]);
        $other = $this->create_user_in([$accounting, $biology, $chemistry]);

        $balance = $this->create_assign($accounting, 'Balance sheet');
        $this->grade_assign($balance, $student, 87, '<p>Clear structure</p>', self::NOW - 3 * HOURSECS);
        $this->grade_assign($balance, $other, 40, '<p>Other feedback</p>', self::NOW - HOURSECS);
        $lab = $this->create_manual_item($biology, 'Lab work');
        $this->grade_manual($lab, $student, 12.5, 'Careful measurements', self::NOW - HOURSECS);
        $forum = $this->getDataGenerator()->create_module('forum', [
            'course' => $chemistry->id,
            'name' => 'Reaction debate',
            'grade_forum' => 10,
        ]);
        $this->grade_module($forum, 'forum', $student, 8, 1, self::NOW - 2 * HOURSECS);

        $entries = finder::get_entries((int) $student->id);
        $this->assertSame(['Lab work', 'Reaction debate whole forum', 'Balance sheet'], array_column($entries, 'name'));
        [$labentry, $forumentry, $balanceentry] = $entries;

        $this->assertSame('Biology', $labentry['coursename']);
        $this->assertSame(0, $labentry['cmid']);
        $this->assertSame('12.50 out of 100.00', $labentry['gradetext']);
        $this->assertSame('Careful measurements', $labentry['feedback']);
        $this->assertStringContainsString('/grade/report/user/index.php?id=' . $biology->id, $labentry['url']);
        $this->assertSame(self::NOW - HOURSECS, $labentry['time']);

        $this->assertSame('Chemistry', $forumentry['coursename']);
        $this->assertSame('forum', $forumentry['modname']);
        $this->assertSame('8.00 out of 10.00', $forumentry['gradetext']);
        $this->assertSame('', $forumentry['feedback']);

        $this->assertSame('Accounting', $balanceentry['coursename']);
        $this->assertSame('assign', $balanceentry['modname']);
        $this->assertSame((int) $balance->cmid, $balanceentry['cmid']);
        $this->assertSame('87.00 out of 100.00', $balanceentry['gradetext']);
        $this->assertStringContainsString('Clear structure', $balanceentry['feedback']);
        $this->assertStringContainsString('/mod/assign/view.php?id=' . $balance->cmid, $balanceentry['url']);

        // Nothing of the other participant.
        $this->assertStringNotContainsString('Other feedback', json_encode($entries));
    }

    /**
     * Hidden grade items and hidden grades are missing, also while hidden until a date; after that date the entry
     * appears with the date as its time (US-E06-007 AK3).
     */
    public function test_hidden_grades_are_missing(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $hiddenitem = $this->create_manual_item($course, 'Hidden item', ['hidden' => 1]);
        $this->grade_manual($hiddenitem, $student, 50, 'Hidden item feedback');
        $hiddengrade = $this->create_manual_item($course, 'Hidden grade');
        $this->grade_manual($hiddengrade, $student, 60, 'Hidden grade feedback')->set_hidden(1);
        $untilitem = $this->create_manual_item($course, 'Until later', ['hidden' => self::NOW + DAYSECS]);
        $this->grade_manual($untilitem, $student, 70);
        $until = $this->create_manual_item($course, 'Until past', ['hidden' => self::NOW - HOURSECS]);
        $this->grade_manual($until, $student, 80, '', self::NOW - DAYSECS);
        $untilgrade = $this->create_manual_item($course, 'Grade until later');
        $this->grade_manual($untilgrade, $student, 90)->set_hidden(self::NOW + HOURSECS);
        $visible = $this->create_manual_item($course, 'Visible');
        $this->grade_manual($visible, $student, 75, '', self::NOW - 2 * HOURSECS);

        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertSame(['Until past', 'Visible'], array_keys($entries));
        $this->assertSame(self::NOW - HOURSECS, $entries['Until past']['time']);

        // A teacher who sees hidden grades in the core does not see them here either.
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $this->grade_manual($hiddenitem, $teacher, 50, 'Hidden item feedback');
        $this->assertSame([], finder::get_entries((int) $teacher->id));
    }

    /**
     * Grade category of a course with a set of grade items.
     *
     * @param \stdClass $course Course.
     * @param string $name Name of the category.
     * @param \grade_item[] $items Grade items moved into the category.
     * @param int $hidden Hidden value of the category (1, a date or 0).
     * @return \grade_category
     */
    private function create_category(\stdClass $course, string $name, array $items, int $hidden): \grade_category {
        $category = new \grade_category(['courseid' => $course->id, 'fullname' => $name], false);
        $category->insert();
        foreach ($items as $item) {
            $item->set_parent($category->id);
        }
        $category = \grade_category::fetch(['id' => $category->id]);
        $category->set_hidden($hidden, true);
        return $category;
    }

    /**
     * Grades in a hidden grade category are missing, also for a quiz and an assignment whose grade items the core
     * leaves visible, for a manual item moved into the category later and below a hidden parent category; a category
     * hidden until a past date shows its grades with that date as time (US-E06-007 AK3).
     */
    public function test_hidden_categories(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id, 'name' => 'Secret quiz',
            'grade' => 10]);
        $this->grade_module($quiz, 'quiz', $student, 7.0);
        $assign = $this->create_assign($course, 'Secret task');
        $this->grade_assign($assign, $student, 80, '<p>Secret comment</p>');
        $secret = $this->create_category(
            $course,
            'Secret',
            [$this->module_item('quiz', (int) $quiz->id), $this->module_item('assign', (int) $assign->id)],
            1
        );
        // The core leaves the item of a quiz visible, as the quiz controls the visibility of its grades.
        $this->assertSame(0, (int) $this->module_item('quiz', (int) $quiz->id)->hidden);
        $later = $this->create_manual_item($course, 'Later', ['categoryid' => $secret->id]);
        $this->grade_manual($later, $student, 50, 'Secret feedback');

        $inner = $this->create_manual_item($course, 'Inner');
        $this->grade_manual($inner, $student, 40, 'Inner feedback');
        $innercategory = $this->create_category($course, 'Inner category', [$inner], 0);
        $innercategory->set_parent($secret->id);

        $soon = $this->create_manual_item($course, 'Until later');
        $this->grade_manual($soon, $student, 60, 'Soon');
        $this->create_category($course, 'Later category', [$soon], self::NOW + DAYSECS);
        $past = $this->create_manual_item($course, 'Until past');
        $this->grade_manual($past, $student, 70, 'Past', self::NOW - DAYSECS);
        $this->create_category($course, 'Past category', [$past], self::NOW - HOURSECS);
        $visible = $this->create_manual_item($course, 'Visible');
        $this->grade_manual($visible, $student, 75, '', self::NOW - 2 * HOURSECS);

        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertSame(['Until past', 'Visible'], array_keys($entries));
        $this->assertSame(self::NOW - HOURSECS, $entries['Until past']['time']);

        // Shown again once the category is visible.
        \grade_category::fetch(['id' => $secret->id])->set_hidden(0, true);
        $names = array_keys($this->by_name(finder::get_entries((int) $student->id)));
        $this->assertContains('Secret quiz', $names);
        $this->assertContains('Secret task', $names);
        $this->assertContains('Later', $names);
        $this->assertContains('Inner', $names);
    }

    /**
     * Hidden state of categories along the path: hidden, hidden until, unknown category.
     */
    public function test_category_hidden(): void {
        $categories = [
            1 => ['path' => [1], 'hidden' => 0],
            2 => ['path' => [1, 2], 'hidden' => self::NOW - 10],
            3 => ['path' => [1, 2, 3], 'hidden' => self::NOW - 5],
            4 => ['path' => [1, 4], 'hidden' => 1],
            5 => ['path' => [1, 4, 5], 'hidden' => 0],
            6 => ['path' => [1, 6], 'hidden' => self::NOW + 10],
        ];
        $this->assertSame(0, finder::category_hidden($categories, 1, self::NOW));
        $this->assertSame(self::NOW - 5, finder::category_hidden($categories, 3, self::NOW));
        $this->assertNull(finder::category_hidden($categories, 5, self::NOW));
        $this->assertNull(finder::category_hidden($categories, 6, self::NOW));
        $this->assertSame(0, finder::category_hidden($categories, 99, self::NOW));
    }

    /**
     * Without the capability to see the own user report of the core, manual grade items are missing; grades of
     * activities stay, as the activity shows them.
     */
    public function test_user_report_capability(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $manual = $this->create_manual_item($course, 'Manual');
        $this->grade_manual($manual, $student, 50, 'Manual feedback');
        $assign = $this->create_assign($course, 'Task');
        $this->grade_assign($assign, $student, 80, '<p>Comment</p>');
        $this->assertEqualsCanonicalizing(
            ['Manual', 'Task'],
            array_column(finder::get_entries((int) $student->id), 'name')
        );

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability(finder::CAP_USERREPORT, CAP_PROHIBIT, $roleid, \context_course::instance($course->id)->id);
        $this->assertSame(['Task'], array_column(finder::get_entries((int) $student->id), 'name'));
        $this->assertFalse(finder::get_courses((int) $student->id)[(int) $course->id]->userreport);
    }

    /**
     * Quiz grades follow the review options of the quiz, which the core writes into the grade item: shown while open,
     * hidden until the quiz closes when marks are shown only after closing, hidden when marks are never shown.
     */
    public function test_quiz_review_options(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        // Review options as the settings form of the quiz sends them: marks during the attempt, immediately after it,
        // later while the quiz is open and after it is closed.
        $afterclose = ['marksduring' => 0, 'marksimmediately' => 0, 'marksopen' => 0, 'marksclosed' => 1];
        $never = ['marksduring' => 0, 'marksimmediately' => 0, 'marksopen' => 0, 'marksclosed' => 0];
        $quizzes = [
            'Open review' => ['timeclose' => 0],
            'After close, closed' => $afterclose + ['timeclose' => self::NOW - HOURSECS],
            'After close, open' => $afterclose + ['timeclose' => self::NOW + DAYSECS],
            'Never' => $never + ['timeclose' => 0],
        ];
        foreach ($quizzes as $name => $settings) {
            $quiz = $this->getDataGenerator()->create_module('quiz', [
                'course' => $course->id,
                'name' => $name,
                'grade' => 10,
            ] + $settings);
            $this->grade_module($quiz, 'quiz', $student, 7, 0, self::NOW - DAYSECS);
        }

        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertSame(['After close, closed', 'Open review'], array_keys($entries));
        $this->assertSame(self::NOW - HOURSECS, $entries['After close, closed']['time']);
        $this->assertSame('quiz', $entries['Open review']['modname']);
        $this->assertSame('', $entries['Open review']['grader']);
        $this->assertStringContainsString('7', $entries['Open review']['gradetext']);
    }

    /**
     * Locked grades are shown, as in the user report of the core.
     */
    public function test_locked_grades_are_shown(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $item = $this->create_manual_item($course, 'Locked');
        $this->grade_manual($item, $student, 55)->set_locked(1);
        $item->set_locked(1);
        $this->assertSame(['Locked'], array_column(finder::get_entries((int) $student->id), 'name'));
    }

    /**
     * With marking workflow the grade appears only when it is released.
     */
    public function test_marking_workflow_release(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Workflow task', ['markingworkflow' => 1]);
        $this->grade_assign($assign, $student, 70, 'Draft feedback', null, 'inmarking');
        $this->assertSame([], finder::get_entries((int) $student->id));

        $this->grade_assign($assign, $student, 70, 'Final feedback', null, 'readyforrelease');
        $this->assertSame([], finder::get_entries((int) $student->id));

        $this->grade_assign($assign, $student, 70, 'Final feedback', null, 'released');
        $entries = finder::get_entries((int) $student->id);
        $this->assertCount(1, $entries);
        $this->assertSame('70.00 out of 100.00', $entries[0]['gradetext']);
        $this->assertStringContainsString('Final feedback', $entries[0]['feedback']);
    }

    /**
     * A grade that reached the gradebook stays missing while the workflow state is not released, for example after the
     * workflow was switched on later.
     */
    public function test_workflow_state_is_checked_against_gradebook(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Late workflow');
        $this->grade_assign($assign, $student, 65, 'Feedback');
        $this->assertCount(1, finder::get_entries((int) $student->id));
        $DB->set_field('assign', 'markingworkflow', 1, ['id' => $assign->id]);
        $this->assertSame([], finder::get_entries((int) $student->id));
    }

    /**
     * With blind marking the grade appears only after the identities were revealed; the grader is shown unless the
     * assignment hides the grader.
     */
    public function test_blind_marking_and_grader(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $teacher = $this->create_user_in([$course], 'editingteacher', ['firstname' => 'Tobias', 'lastname' => 'Lehmann']);
        $blind = $this->create_assign($course, 'Blind task', ['blindmarking' => 1]);
        $this->grade_assign($blind, $student, 81, 'Anonymous feedback', null, null, $teacher);
        $this->assertSame([], finder::get_entries((int) $student->id));

        $this->assign_object($blind)->reveal_identities();
        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertArrayHasKey('Blind task', $entries);
        $this->assertSame('Tobias Lehmann', $entries['Blind task']['grader']);

        $hidden = $this->create_assign($course, 'Hidden grader', ['hidegrader' => 1]);
        $this->grade_assign($hidden, $student, 50, 'Feedback', null, null, $teacher);
        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertSame('', $entries['Hidden grader']['grader']);
    }

    /**
     * Hidden activities and activities with access restrictions that the person does not meet are missing.
     */
    public function test_activity_visibility_and_availability(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $hidden = $this->create_assign($course, 'Hidden task');
        $this->grade_assign($hidden, $student, 50, 'Feedback');
        // Hide the activity in the course table only, so that the grade item stays visible.
        $DB->set_field('course_modules', 'visible', 0, ['id' => $hidden->cmid]);
        // The date condition of the core compares with the real time, not with the frozen clock of the tests.
        $restricted = $this->create_assign($course, 'Restricted task', [
            'availability' => json_encode(\core_availability\tree::get_root_json([
                \availability_date\condition::get_json('>=', time() + WEEKSECS),
            ], \core_availability\tree::OP_AND, false)),
        ]);
        $this->grade_assign($restricted, $student, 60, 'Feedback');
        $open = $this->create_assign($course, 'Open task');
        $this->grade_assign($open, $student, 70, 'Feedback');
        rebuild_course_cache($course->id, true);

        $this->assertSame(['Open task'], array_column(finder::get_entries((int) $student->id), 'name'));
    }

    /**
     * Ended enrolments, hidden courses, courses without grades for participants, the missing capability and the
     * feature switched off in a course remove the entries of the course.
     */
    public function test_course_rules(): void {
        global $DB;
        $ended = $this->create_course(['fullname' => 'Ended']);
        $hiddencourse = $this->create_course(['fullname' => 'Hidden', 'visible' => 0]);
        $nogrades = $this->create_course(['fullname' => 'No grades', 'showgrades' => 0]);
        $prohibited = $this->create_course(['fullname' => 'Prohibited']);
        $switchedoff = $this->create_course(['fullname' => 'Switched off']);
        $active = $this->create_course(['fullname' => 'Active']);
        $student = $this->getDataGenerator()->create_user();
        foreach ([$hiddencourse, $nogrades, $prohibited, $switchedoff, $active] as $course) {
            $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        }
        $this->getDataGenerator()->enrol_user($student->id, $ended->id, 'student', 'manual', 0, self::NOW - WEEKSECS);
        $DB->set_field('user_enrolments', 'timeend', self::NOW - DAYSECS, ['userid' => $student->id,
            'enrolid' => $DB->get_field('enrol', 'id', ['courseid' => $ended->id, 'enrol' => 'manual'])]);
        foreach ([$ended, $hiddencourse, $nogrades, $prohibited, $switchedoff, $active] as $course) {
            $item = $this->create_manual_item($course, 'Item ' . $course->fullname);
            $this->grade_manual($item, $student, 50, 'Feedback');
        }
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('moodle/grade:view', CAP_PROHIBIT, $roleid, \context_course::instance($prohibited->id)->id);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($switchedoff->id), false);

        $this->assertSame(['Item Active'], array_column(finder::get_entries((int) $student->id), 'name'));
        $this->assertSame([(int) $active->id], array_keys(finder::get_courses((int) $student->id)));
    }

    /**
     * Without grades or feedback the list is empty; grades of other persons never appear.
     */
    public function test_empty(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $other = $this->create_user_in([$course]);
        $this->assertSame([], finder::get_entries((int) $student->id));
        $assign = $this->create_assign($course, 'Task');
        $this->grade_assign($assign, $other, 90, 'Well done');
        $this->assertSame([], finder::get_entries((int) $student->id));
        $nocourses = $this->getDataGenerator()->create_user();
        $this->assertSame([], finder::get_entries((int) $nocourses->id));
    }

    /**
     * Feedback comments of an assignment appear when the gradebook has no feedback, for example when another feedback
     * plugin feeds the gradebook; feedback files make an entry without grade and comment.
     */
    public function test_assign_comments_and_files(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Essay', ['grade' => 0]);
        $grade = $this->grade_assign($assign, $student, null, '<p>Comment only</p>');
        $itemid = $this->module_item('assign', (int) $assign->id)->id;
        $DB->set_field('grade_grades', 'feedback', null, ['itemid' => $itemid, 'userid' => $student->id]);
        $this->add_feedback_file($assign, $grade, 'annotated.pdf');

        $entries = finder::get_entries((int) $student->id);
        $this->assertCount(1, $entries);
        $this->assertSame('', $entries[0]['gradetext']);
        $this->assertStringContainsString('Comment only', $entries[0]['feedback']);
        $this->assertSame(['assignfeedback_comments', 'feedback', (int) $grade->id], $entries[0]['feedbackarea']);
        $this->assertContains('file', $entries[0]['fileplugins']);
        $this->assertSame((int) $grade->id, $entries[0]['assigngradeid']);

        // Feedback plugins switched off in the assignment are not read.
        $DB->set_field('assign_plugin_config', 'value', '0', ['assignment' => $assign->id, 'plugin' => 'comments',
            'subtype' => 'assignfeedback', 'name' => 'enabled']);
        $DB->set_field('assign_plugin_config', 'value', '0', ['assignment' => $assign->id, 'plugin' => 'file',
            'subtype' => 'assignfeedback', 'name' => 'enabled']);
        $this->assertSame([], finder::get_entries((int) $student->id));
    }

    /**
     * Grades follow the display type of the gradebook: letters from the course, scales, percentages.
     */
    public function test_grade_display(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Weak,Fair,Good,Excellent']);
        $letter = $this->create_manual_item($course, 'Letter', ['display' => GRADE_DISPLAY_TYPE_LETTER_PERCENTAGE]);
        $this->grade_manual($letter, $student, 84);
        $percentage = $this->create_manual_item($course, 'Percentage', ['display' => GRADE_DISPLAY_TYPE_PERCENTAGE,
            'decimals' => 1]);
        $this->grade_manual($percentage, $student, 42.5);
        $scaleitem = $this->create_manual_item($course, 'Scale', ['scaleid' => $scale->id]);
        $this->grade_manual($scaleitem, $student, 3);
        $text = $this->create_manual_item($course, 'Text only', ['gradetype' => GRADE_TYPE_TEXT]);
        $this->grade_manual($text, $student, null, 'Only words');

        // Course letters replace the default letters of the site.
        $context = \context_course::instance($course->id);
        $DB->insert_record('grade_letters', ['contextid' => $context->id, 'lowerboundary' => 80, 'letter' => 'Very good']);
        $DB->insert_record('grade_letters', ['contextid' => $context->id, 'lowerboundary' => 0, 'letter' => 'Other']);

        $entries = $this->by_name(finder::get_entries((int) $student->id));
        $this->assertSame('Very good (84.00 %)', $entries['Letter']['gradetext']);
        $this->assertSame('42.5 %', $entries['Percentage']['gradetext']);
        $this->assertSame('Good', $entries['Scale']['gradetext']);
        $this->assertSame('', $entries['Text only']['gradetext']);
        $this->assertSame('Only words', $entries['Text only']['feedback']);

        // The same texts as the gradebook of the core.
        foreach (['Letter' => $letter, 'Percentage' => $percentage, 'Scale' => $scaleitem] as $name => $item) {
            $item = \grade_item::fetch(['id' => $item->id]);
            $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $student->id]);
            $core = grade_format_gradevalue((float) $grade->finalgrade, $item, true);
            $this->assertSame($core, $entries[$name]['gradetext'], $name);
        }
    }

    /**
     * Gradebook settings of the course set the display type and decimals when the grade item has none.
     */
    public function test_course_display_settings(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $item = $this->create_manual_item($course, 'Default display');
        $this->grade_manual($item, $student, 84);
        grade_set_setting($course->id, 'displaytype', GRADE_DISPLAY_TYPE_REAL_LETTER);
        grade_set_setting($course->id, 'decimalpoints', 0);
        $entries = finder::get_entries((int) $student->id);
        $this->assertSame('84 (B)', $entries[0]['gradetext']);
    }

    /**
     * Activities in the middle of deletion and grade items of deleted activities are missing.
     */
    public function test_deleted_activity(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Deleted task');
        $this->grade_assign($assign, $student, 50, 'Feedback');
        compat::delete_module((int) $assign->cmid);
        $this->assertSame([], finder::get_entries((int) $student->id));
    }

    /**
     * The order compares time first, then course, name and id.
     */
    public function test_compare(): void {
        $a = ['time' => 10, 'coursename' => 'A', 'name' => 'X', 'id' => 1];
        $b = ['time' => 20, 'coursename' => 'A', 'name' => 'X', 'id' => 2];
        $c = ['time' => 20, 'coursename' => 'B', 'name' => 'X', 'id' => 3];
        $list = [$a, $c, $b];
        usort($list, [finder::class, 'compare']);
        $this->assertSame([2, 3, 1], array_column($list, 'id'));
        $this->assertTrue(finder::is_hidden(1, self::NOW));
        $this->assertTrue(finder::is_hidden(self::NOW + 1, self::NOW));
        $this->assertFalse(finder::is_hidden(self::NOW, self::NOW));
        $this->assertFalse(finder::is_hidden(0, self::NOW));
    }
}
