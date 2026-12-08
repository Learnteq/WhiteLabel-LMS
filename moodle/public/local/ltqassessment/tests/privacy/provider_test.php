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

namespace local_ltqassessment\privacy;

use core_privacy\local\metadata\null_provider;

/**
 * Tests of the privacy provider (pattern P0).
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The plugin declares that it stores no personal data, with a reason in both languages.
     */
    public function test_null_provider(): void {
        $this->assertTrue(is_subclass_of(provider::class, null_provider::class));
        $this->assertSame('privacy:metadata', provider::get_reason());
        $this->assertNotEmpty(get_string(provider::get_reason(), 'local_ltqassessment'));
    }

    /**
     * Presets and undo states carry no person: no configuration value of the plugin contains a user id field.
     */
    public function test_configuration_has_no_person(): void {
        global $DB;
        $this->resetAfterTest();
        [$course] = [$this->getDataGenerator()->create_course()];
        $this->setAdminUser();
        \local_ltqassessment\local\gradescheme\applier::apply(
            (int) $course->id,
            \local_ltqassessment\local\gradescheme\scheme::from_array(['type' => 'natural', 'letters' => 'ihk'])
        );
        $values = $DB->get_fieldset_select('config_plugins', 'value', 'plugin = ?', ['local_ltqassessment']);
        $this->assertNotEmpty($values);
        foreach ($values as $value) {
            $this->assertStringNotContainsString('userid', $value);
            $this->assertStringNotContainsString('"user', $value);
        }
    }
}
