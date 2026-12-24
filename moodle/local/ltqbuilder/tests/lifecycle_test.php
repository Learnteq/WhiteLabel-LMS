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

namespace local_ltqbuilder;

/**
 * Tests of the uninstallation (US-E29-010, US-E14-009).
 *
 * @package    local_ltqbuilder
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqbuilder_uninstall')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The uninstallation removes the flags of the control console and runs without the console as well.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/local/ltqbuilder/db/uninstall.php');
        $console = class_exists(\local_ltqconsole\api\features::class);
        if ($console) {
            \local_ltqconsole\api\features::set_state('local_ltqbuilder', \context_system::instance(), true);
            $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => 'local_ltqbuilder']));
        }

        $this->assertTrue(xmldb_local_ltqbuilder_uninstall());
        if ($console) {
            $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => 'local_ltqbuilder']));
        }
    }
}
