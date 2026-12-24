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

namespace local_ltqcompliance;

/**
 * Every event of the plugin is described for the event catalogue (US-E28-002 AK2, ADR-0024 decision 4).
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class event_schema_test extends \basic_testcase {
    public function test_events_have_schema_and_catalogue_information(): void {
        $checked = 0;
        foreach (glob(__DIR__ . '/../classes/event/*.php') as $file) {
            $class = '\\local_ltqcompliance\\event\\' . basename($file, '.php');
            $reflection = new \ReflectionClass($class);
            if ($reflection->isAbstract()) {
                continue;
            }
            $this->assertTrue($reflection->implementsInterface(\local_ltqconsole\event\documented::class), $class);
            $schema = $class::get_other_schema();
            $this->assertSame('object', $schema['type'], $class);
            $this->assertFalse($schema['additionalProperties'], $class);
            $this->assertSame([], array_diff($schema['required'], array_keys($schema['properties'])), $class);
            $info = $class::get_catalog_info();
            $this->assertSame(['personaldata', 'auditcategory', 'since'], array_keys($info), $class);
            $this->assertIsBool($info['personaldata'], $class);
            $checked++;
        }
        $this->assertGreaterThan(0, $checked);
    }
}
