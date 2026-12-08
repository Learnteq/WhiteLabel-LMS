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

namespace local_ltqsso\privacy;

use core_privacy\local\metadata\null_provider;

/**
 * Tests of the privacy provider (pattern P0).
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The plugin stores no personal data and explains why.
     */
    public function test_null_provider(): void {
        $this->assertContains(null_provider::class, class_implements(provider::class));
        $reason = provider::get_reason();
        $this->assertSame('privacy:metadata', $reason);
        $this->assertNotEmpty(get_string($reason, 'local_ltqsso'));
        $this->assertTrue(get_string_manager()->string_exists($reason, 'local_ltqsso'));
    }
}
