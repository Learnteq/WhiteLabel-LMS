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

namespace local_ltqexam\tests;

use local_ltqexam\local\compat;
use local_ltqexam\local\quiz_settings;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings as core_quiz_settings;

/**
 * Common set-up of the tests of local_ltqexam: courses, quizzes with one question, attempts at a frozen time.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class exam_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /** @var int Time limit of the timed quizzes: 90 minutes (US-E06-016 AK2). */
    protected const TIMELIMIT = 5400;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
        $this->setAdminUser();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Move the frozen clock.
     *
     * @param int $seconds Seconds after NOW.
     * @return void
     */
    protected function set_time(int $seconds): void {
        $this->mock_clock_with_frozen(self::NOW + $seconds);
    }

    /**
     * Simulate a session of the current person that ends in the given number of seconds.
     *
     * @param int $seconds Remaining seconds of the session.
     * @return void
     */
    protected function session_ends_in(int $seconds): void {
        compat::set_session_expiry_for_testing(compat::now() + $seconds);
    }

    /**
     * Quiz with one true/false question and, if wanted, exam mode.
     *
     * @param \stdClass $course Course.
     * @param array $record Further fields of the quiz, for example timelimit.
     * @param bool|null $exammode Exam mode on, off or no settings (null).
     * @return \stdClass Quiz record with cmid.
     */
    protected function create_quiz(\stdClass $course, array $record = [], ?bool $exammode = true): \stdClass {
        $quiz = $this->getDataGenerator()->create_module('quiz', $record + [
            'course' => $course->id,
            'questionsperpage' => 0,
            'grade' => 100,
            'sumgrades' => 1,
        ]);
        $questiongenerator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $question = $questiongenerator->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        if ($exammode !== null) {
            quiz_settings::save((int) $quiz->cmid, $exammode, 60, 10);
        }
        return $quiz;
    }

    /**
     * Start an attempt of a person at the frozen time.
     *
     * @param \stdClass $quiz Quiz.
     * @param \stdClass $user Person.
     * @param bool $preview Preview attempt of a teacher.
     * @return quiz_attempt
     */
    protected function start_attempt(\stdClass $quiz, \stdClass $user, bool $preview = false): quiz_attempt {
        global $DB;
        $quizobj = core_quiz_settings::create($quiz->id, $user->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour($quizobj->get_quiz()->preferredbehaviour);
        $attempt = quiz_create_attempt($quizobj, 1, null, self::NOW, $preview, $user->id);
        quiz_start_new_attempt($quizobj, $quba, $attempt, 1, self::NOW);
        quiz_attempt_save_started($quizobj, $quba, $attempt);
        // The core takes the start time from the system clock; the tests work with the frozen time.
        $DB->set_field('quiz_attempts', 'timestart', self::NOW, ['id' => $attempt->id]);
        return quiz_attempt::create($attempt->id);
    }

    /**
     * Course with a student and a timed quiz in exam mode.
     *
     * @param array $record Further fields of the quiz.
     * @return array Course, quiz, student.
     */
    protected function create_setup(array $record = ['timelimit' => self::TIMELIMIT]): array {
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->create_quiz($course, $record);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        return [$course, $quiz, $student];
    }
}
