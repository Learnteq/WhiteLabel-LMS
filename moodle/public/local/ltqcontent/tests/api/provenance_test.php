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

namespace local_ltqcontent\api;

use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/content_testcase.php');
require_once(__DIR__ . '/../fixtures/provenance_fixture.php');

/**
 * Tests of the list of origins and its registration hook (ADR-0005, EP-08).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provenance::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\hook\provenance_values::class)]
final class provenance_test extends content_testcase {
    /**
     * The five fixed values are present in the order of the documentation.
     */
    public function test_fixed_values(): void {
        $values = provenance::values();
        $this->assertSame(
            ['manual', 'imported', 'template', 'machine', 'machine_edited'],
            array_slice(array_keys($values), 0, 5)
        );
        $this->assertTrue(provenance::requires_review('machine'));
        $this->assertTrue(provenance::requires_review('machine_edited'));
        $this->assertFalse(provenance::requires_review('imported'));
        $this->assertFalse(provenance::is_displayed('manual'));
        $this->assertFalse(provenance::is_displayed('template'));
        $this->assertTrue(provenance::is_displayed('imported'));
        $this->assertTrue(provenance::is_displayed('machine'));
        $this->assertFalse(provenance::is_displayed(''));
        $this->assertSame(get_string('provenance_machine', 'local_ltqcontent'), provenance::title('machine'));
        $this->assertArrayHasKey('', provenance::options());
    }

    /**
     * Plugins add values through the hook; invalid values, duplicates and failing callbacks are skipped.
     */
    public function test_registration(): void {
        $this->use_fixture_hooks(['local_ltqcontent' => __DIR__ . '/../fixtures/hooks.php']);
        $values = provenance::values();
        $this->assertDebuggingCalledCount(3);
        $this->assertArrayHasKey('converted', $values);
        $this->assertArrayNotHasKey('Invalid Value', $values);
        $this->assertFalse($values['manual']['displayed']);
        $this->assertSame('local_ltqcontent', $values['converted']['component']);
        $this->assertTrue(provenance::is_registered('converted'));
        $this->assertTrue(provenance::is_displayed('converted'));
        $this->assertSame(get_string('pluginname', 'local_ltqcontent'), provenance::title('converted'));
        $this->assertSame(6, count($values));
    }

    /**
     * A value whose plugin is gone stays readable and is shown, so that a marking never disappears.
     */
    public function test_unregistered_value_is_kept(): void {
        $this->setAdminUser();
        $this->use_fixture_hooks(['local_ltqcontent' => __DIR__ . '/../fixtures/hooks.php']);
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        metadata::set_provenance($context, 'converted');
        $this->resetDebugging();

        // The contributing plugin is removed.
        $this->use_fixture_hooks([]);
        $this->assertFalse(provenance::is_registered('converted'));
        $this->assertSame('converted', metadata::get($context)->provenance);
        $this->assertSame(get_string('provenance_unknown', 'local_ltqcontent', 'converted'), provenance::title('converted'));
        $this->assertTrue(provenance::is_displayed('converted'));
        $record = metadata::set($context, ['objective' => 'Goal']);
        $this->assertSame('converted', $record->provenance);
    }
}
