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

namespace local_ltqpaths\tests;

use local_ltqpaths\local\compat;

/**
 * Common set-up of the tests of local_ltqpaths: completion tracking and access restrictions switched on and helpers
 * for courses and activities.
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class paths_testcase extends \advanced_testcase {
    /**
     * Reset the database and switch on what a learning path needs.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        compat::override_for_testing(null);
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Create a course with completion tracking.
     *
     * @param array $record Further fields.
     * @return \stdClass
     */
    protected function course(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_course($record + ['enablecompletion' => 1]);
    }

    /**
     * Create a page in a course.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param bool $tracked Whether the page has manual completion tracking.
     * @param array $record Further fields, for example section or availability.
     * @return \stdClass Module record of the generator (with cmid).
     */
    protected function page(\stdClass $course, string $name, bool $tracked = true, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('page', $record + [
            'course' => $course->id,
            'name' => $name,
            'completion' => $tracked ? COMPLETION_TRACKING_MANUAL : COMPLETION_TRACKING_NONE,
        ]);
    }

    /**
     * Restriction of an activity as the database stores it.
     *
     * @param \stdClass $module Module record of the generator.
     * @return string|null
     */
    protected function availability(\stdClass $module): ?string {
        global $DB;
        return $DB->get_field('course_modules', 'availability', ['id' => $module->cmid]);
    }

    /**
     * A restriction of the core that is not the one of the path: available from a date on.
     *
     * @return string JSON.
     */
    protected function date_restriction(): string {
        return json_encode(\core_availability\tree::get_root_json([
            \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, 1893456000),
        ]));
    }

    /**
     * Whether a participant may open an activity according to its restrictions.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $module Module record of the generator.
     * @param \stdClass $user Participant.
     * @return bool
     */
    protected function open_for(\stdClass $course, \stdClass $module, \stdClass $user): bool {
        $cm = get_fast_modinfo($course->id)->get_cm($module->cmid);
        $information = '';
        return (new \core_availability\info_module($cm))->is_available($information, false, $user->id);
    }
}
