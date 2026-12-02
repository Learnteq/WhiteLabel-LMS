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

namespace block_ltqgrading\privacy;

use core_privacy\local\metadata\null_provider;

/**
 * Tests of the privacy provider (pattern P0).
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The block declares that it stores no personal data, with an existing reason.
     */
    public function test_null_provider(): void {
        $this->assertContains(null_provider::class, class_implements(provider::class));
        $reason = provider::get_reason();
        $this->assertTrue(get_string_manager()->string_exists($reason, 'block_ltqgrading'));
        $this->assertStringContainsString('no personal data', get_string($reason, 'block_ltqgrading'));
    }

    /**
     * The block keeps no user preferences and no tables of its own.
     */
    public function test_no_stored_data(): void {
        global $DB;
        $this->resetAfterTest();
        $tables = array_filter($DB->get_tables(false), fn(string $table): bool => str_starts_with($table, 'block_ltqgrading'));
        $this->assertSame([], array_values($tables));
        $this->assertSame(0, $DB->count_records_select('user_preferences', $DB->sql_like('name', ':name'), [
            'name' => 'block_ltqgrading%',
        ]));
    }
}
