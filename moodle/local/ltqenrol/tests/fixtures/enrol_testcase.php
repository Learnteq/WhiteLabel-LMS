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

namespace local_ltqenrol\tests;

use local_ltqenrol\local\assistant;
use local_ltqenrol\local\compat;

/**
 * Common set-up of the tests of local_ltqenrol: all four enrolment plugins enabled and helpers for the data of the
 * form.
 *
 * @package    local_ltqenrol
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class enrol_testcase extends \advanced_testcase {
    /**
     * Reset the database and enable the enrolment plugins the assistant covers (the core ships meta switched off).
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        set_config('enrol_plugins_enabled', 'manual,guest,self,cohort,meta');
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Data of the form for a course: the current state with some fields changed.
     *
     * @param \stdClass $course Course.
     * @param array $changes Changed fields.
     * @return array
     */
    protected function data(\stdClass $course, array $changes = []): array {
        return $changes + assistant::current($course) + ['cohortid' => 0, 'metacourse' => 0];
    }

    /**
     * Validate and apply data of the form like the page does.
     *
     * @param \stdClass $course Course.
     * @param array $changes Changed fields.
     * @return string[] Changes the assistant reports.
     */
    protected function save(\stdClass $course, array $changes = []): array {
        $data = $this->data($course, $changes);
        $this->assertSame([], assistant::validate($course, $data));
        return assistant::apply($course, (object) $data);
    }

    /**
     * Id of a role by its short name.
     *
     * @param string $shortname Short name.
     * @return int
     */
    protected function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Enrolment instances of a plugin in a course.
     *
     * @param \stdClass $course Course.
     * @param string $type Name of the enrolment plugin.
     * @return \stdClass[]
     */
    protected function instances(\stdClass $course, string $type): array {
        global $DB;
        return array_values($DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => $type], 'sortorder, id'));
    }
}
