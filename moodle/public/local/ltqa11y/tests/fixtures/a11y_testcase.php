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

namespace local_ltqa11y\tests;

use local_ltqa11y\local\compat;
use local_ltqa11y\local\statement;

/**
 * Common set-up of the tests of local_ltqa11y: complete statements, reports and persons responsible.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class a11y_testcase extends \advanced_testcase {
    /**
     * Reset the database, remove the minimum filling time and act as administrator.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        set_config('minfilltime', 0, 'local_ltqa11y');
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
     * Document with all mandatory information.
     *
     * @param string $lang Language.
     * @param array $changes Changes of top level properties.
     * @return array
     */
    protected function complete_document(string $lang = 'en', array $changes = []): array {
        $doc = statement::new_document($lang);
        $doc['entity'] = 'Example Academy';
        $doc['prepared']['date'] = '2026-12-01';
        $doc['feedback']['email'] = 'accessibility@example.org';
        $doc['limitations'] = [[
            'component' => 'mod_example',
            'title' => 'Drag and drop task',
            'description' => 'The task needs a pointing device.',
            'reason' => 'noncompliance',
            'alternative' => 'Ask for the written version.',
        ]];
        return array_replace($doc, $changes);
    }

    /**
     * Save and publish a complete statement.
     *
     * @param string $lang Language.
     * @param array $changes Changes of top level properties.
     * @return \stdClass Published version.
     */
    protected function publish_statement(string $lang = 'en', array $changes = []): \stdClass {
        global $USER;
        statement::save_draft($lang, $this->complete_document($lang, $changes), (int) $USER->id);
        return statement::publish($lang, (int) $USER->id);
    }

    /**
     * Data of a report.
     *
     * @param array $changes Changes.
     * @return \stdClass
     */
    protected function report_data(array $changes = []): \stdClass {
        global $CFG;
        return (object) ($changes + [
            'url' => $CFG->wwwroot . '/course/view.php?id=2',
            'pagetype' => 'course-view-topics',
            'description' => 'The video has no captions.',
            'contactname' => '',
            'contactemail' => '',
            'anonymous' => 0,
            'lang' => 'en',
        ]);
    }

    /**
     * Person with the role manager in the system context, responsible for reports.
     *
     * @return \stdClass
     */
    protected function create_manager(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $user->id, \context_system::instance()->id);
        return $user;
    }
}
