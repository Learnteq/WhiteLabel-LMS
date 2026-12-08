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

namespace local_ltqcontent\tests;

use local_ltqcontent\api\provenance;
use local_ltqcontent\local\compat;

/**
 * Base class of the tests: resets the database, the list of origins and the overrides.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class content_testcase extends \advanced_testcase {
    /**
     * Reset the database and the caches of the plugin.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        provenance::reset();
        if (class_exists(\local_ltqconsole\api\features::class)) {
            \local_ltqconsole\api\features::reset_caches();
        }
    }

    /**
     * Remove the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        provenance::reset();
        parent::tearDown();
    }

    /**
     * Use the hook callbacks of fixture files instead of the installed plugins.
     *
     * @param array $files Component to path of a hooks file.
     * @return void
     */
    protected function use_fixture_hooks(array $files): void {
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($files));
        provenance::reset();
    }

    /**
     * Delete a course module with the function of the installed version: the action class where present, else the
     * library function (deprecated from Moodle 5.2 on).
     *
     * @param int $cmid Course module id.
     * @return void
     */
    protected function delete_module(int $cmid): void {
        global $CFG;
        $class = '\\core_courseformat\\local\\cmactions';
        if (class_exists($class) && method_exists($class, 'delete')) {
            $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);
            $course = get_course((int) $cm->course);
            (new $class($course))->delete($cmid);
            return;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        course_delete_module($cmid);
    }

    /**
     * Duplicate a course module with the function of the installed version: the action class where present, else
     * the library function (deprecated from Moodle 5.2 on).
     *
     * @param \stdClass $course Course.
     * @param int $cmid Course module id.
     * @return \core_course\cm_info The new course module.
     */
    protected function duplicate_module(\stdClass $course, int $cmid): \core_course\cm_info {
        global $CFG;
        $class = '\\core_courseformat\\local\\cmactions';
        if (class_exists($class) && method_exists($class, 'duplicate')) {
            return (new $class($course))->duplicate($cmid);
        }
        require_once($CFG->dirroot . '/course/lib.php');
        return duplicate_module($course, get_fast_modinfo($course)->get_cm($cmid));
    }
}
