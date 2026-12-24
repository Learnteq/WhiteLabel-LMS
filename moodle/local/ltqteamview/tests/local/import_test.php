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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the CSV import of line managers (US-E16-014 AK2 and AK4).
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(importer::class)]
final class import_test extends teamview_testcase {
    /**
     * Lock the ID number and create accounts with ID numbers.
     *
     * @return array Accounts by ID number.
     */
    private function setup_accounts(): array {
        $this->lock_user_fields(['idnumber']);
        $generator = $this->getDataGenerator();
        $accounts = [];
        $names = ['M-1' => 'boss', 'M-2' => 'chief', 'E-1' => 'emp1', 'E-2' => 'emp2', 'E-3' => 'emp3', 'E-4' => 'emp4',
            'E-5' => 'emp5', 'E-6' => 'emp6'];
        foreach ($names as $idnumber => $name) {
            $accounts[$idnumber] = $generator->create_user(['idnumber' => $idnumber, 'username' => $name]);
        }
        $accounts['M-9'] = $generator->create_user(['idnumber' => 'M-9', 'username' => 'gone', 'suspended' => 1]);
        $generator->create_user(['idnumber' => 'D-1', 'username' => 'dup1']);
        $generator->create_user(['idnumber' => 'D-1', 'username' => 'dup2']);
        return $accounts;
    }

    /**
     * Valid rows create, change and remove assignments; faulty rows are reported with their number and reason.
     */
    public function test_import_with_errors(): void {
        $a = $this->setup_accounts();
        $this->set_manager_value((int) $a['E-2']->id, 'chief');
        relations::derive((int) $a['E-2']->id);
        $this->set_manager_value((int) $a['E-3']->id, 'boss');
        relations::derive((int) $a['E-3']->id);
        $csv = "personalnummer;personalnummer_fuehrungskraft\n"
            . "E-1;M-1\n"
            . "E-2;M-1\n"
            . "E-3;\n"
            . ";M-1\n"
            . "X-404;M-1\n"
            . "D-1;M-1\n"
            . "E-1;M-2\n"
            . "E-4;X-404\n"
            . "E-5;D-1\n"
            . "E-6;M-9\n"
            . "M-1;M-1\n";
        $parsed = importer::parse($csv, 'UTF-8', 'semicolon');
        $this->assertSame('', $parsed['error']);
        $this->assertCount(11, $parsed['rows']);

        $preview = importer::process($parsed['rows'], false);
        $this->assertSame([1, 1, 1, 0], [$preview['created'], $preview['changed'], $preview['removed'],
            $preview['unchanged']]);
        $this->assertSame([], $this->assignments((int) $a['E-1']->id));
        $this->assertSame([(int) $a['M-2']->id], $this->assignments((int) $a['E-2']->id));

        $sink = $this->redirectEvents();
        $report = importer::process($parsed['rows'], true);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqteamview\event\relations_imported
        ));
        $updated = array_map(fn($event) => (int) $event->relateduserid, array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \core\event\user_updated
        )));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqteamview\event\relations_imported::class);
        $sink->close();
        // Every written profile field leaves user_updated for the log and the observers (QA-TV0.1.0-013).
        $this->assertEqualsCanonicalizing([(int) $a['E-1']->id, (int) $a['E-2']->id, (int) $a['E-3']->id], $updated);
        $this->assertSame(11, $report['rows']);
        $this->assertSame(3, $report['valid']);
        $this->assertSame([1, 1, 1], [$report['created'], $report['changed'], $report['removed']]);
        $this->assertSame([
            [5, 'emptyperson'],
            [6, 'unknownperson'],
            [7, 'ambiguousperson'],
            [8, 'duplicaterow'],
            [9, 'unknownmanager'],
            [10, 'ambiguousmanager'],
            [11, 'managersuspended'],
            [12, 'selfassignment'],
        ], array_map(fn($error) => [$error['line'], $error['reason']], $report['errors']));
        $this->assertSame([(int) $a['M-1']->id], $this->assignments((int) $a['E-1']->id));
        $this->assertSame([(int) $a['M-1']->id], $this->assignments((int) $a['E-2']->id));
        $this->assertSame([], $this->assignments((int) $a['E-3']->id));
        $this->assertSame('boss', relations::profile_value((int) $a['E-1']->id));
        $this->assertCount(1, $events);
        $this->assertSame(['rows' => 11, 'created' => 1, 'changed' => 1, 'removed' => 1, 'errors' => 8], $events[0]->other);
        foreach (importer::REASONS as $reason) {
            $this->assertNotEmpty(get_string('error:' . $reason, 'local_ltqteamview'));
        }
    }

    /**
     * Aliases of the columns, missing columns, empty files and the size limit.
     */
    public function test_parse(): void {
        $parsed = importer::parse("IDNUMBER,ManagerIDNumber\nE-1,M-1\n", 'UTF-8', 'comma');
        $this->assertSame([['line' => 2, 'person' => 'E-1', 'manager' => 'M-1', 'reason' => '']], $parsed['rows']);
        $this->assertSame(
            get_string('error:missingcolumns', 'local_ltqteamview'),
            importer::parse("idnumber,manager\nE-1,M-1\n", 'UTF-8', 'comma')['error']
        );
        $this->assertNotSame('', importer::parse('', 'UTF-8', 'comma')['error']);
        $this->assertSame(
            get_string('error:toolarge', 'local_ltqteamview'),
            importer::parse(str_repeat('a', importer::MAX_BYTES + 1), 'UTF-8', 'comma')['error']
        );
    }

    /**
     * Without a locked ID number, a locked field or a role the import stops (fail closed).
     */
    public function test_precondition(): void {
        $this->setup_accounts();
        $this->assertSame('', importer::precondition());
        $this->lock_user_fields(['idnumber'], 'unlocked');
        $this->assertSame('idnumberunlocked', importer::precondition());
        try {
            importer::process([['line' => 2, 'person' => 'E-1', 'manager' => 'M-1']], true);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:idnumberunlocked', $e->errorcode);
        }
        $this->lock_user_fields(['idnumber']);
        set_config('managerfield', '', 'local_ltqteamview');
        $this->assertSame('nofield', importer::precondition());
    }

    /**
     * Without moodle/user:update or managerelations nobody changes line managers (AK4).
     */
    public function test_capabilities(): void {
        $a = $this->setup_accounts();
        $rows = [['line' => 2, 'person' => 'E-1', 'manager' => 'M-1']];
        $managerrole = (int) array_key_first(get_archetype_roles('manager'));
        $user = $this->getDataGenerator()->create_user();
        role_assign($managerrole, (int) $user->id, \context_system::instance()->id);
        $this->setUser($user);
        $this->assertTrue(access::can_manage_relations());

        unassign_capability('moodle/user:update', $managerrole);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(access::can_manage_relations());
        try {
            importer::process($rows, true);
            $this->fail('Exception expected.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_capability_string('moodle/user:update'), $e->getMessage());
        }

        assign_capability('moodle/user:update', CAP_ALLOW, $managerrole, \context_system::instance()->id, true);
        unassign_capability('local/ltqteamview:managerelations', $managerrole);
        accesslib_clear_all_caches_for_unit_testing();
        $this->expectException(\required_capability_exception::class);
        try {
            importer::process($rows, true);
        } finally {
            $this->assertSame([], $this->assignments((int) $a['E-1']->id));
        }
    }

    /**
     * The CSV report protects against formulas in spreadsheets.
     */
    public function test_csv_safe(): void {
        $this->assertSame("'=1+1", importer::csv_safe('=1+1'));
        $this->assertSame("'+49", importer::csv_safe('+49'));
        $this->assertSame("'-2", importer::csv_safe('-2'));
        $this->assertSame("'@SUM(A1)", importer::csv_safe('@SUM(A1)'));
        $this->assertSame("'\tx", importer::csv_safe("\tx"));
        $this->assertSame('E-1', importer::csv_safe('E-1'));
        $this->assertSame('', importer::csv_safe(''));
    }

    /**
     * Rows are numbered by their line in the file, also after empty lines; a row with a different number of columns
     * no longer rejects the file: fewer columns mean empty values, more columns give the reason columncount
     * (regression of QA-TV0.1.0-006, Review B F-02).
     */
    public function test_parse_lines_and_columns(): void {
        $a = $this->setup_accounts();
        $csv = "\xEF\xBB\xBFpersonalnummer;personalnummer_fuehrungskraft\r\n"
            . "E-1;M-1\r\n"
            . "\r\n"
            . "X-1;M-1\r\n"
            . "E-5\r\n"
            . "E-6;M-1;x\r\n"
            . "\"E-4\";\"M-1\"\r\n";
        $parsed = importer::parse($csv, 'UTF-8', 'semicolon');
        $this->assertSame('', $parsed['error']);
        $this->assertSame([
            ['line' => 2, 'person' => 'E-1', 'manager' => 'M-1', 'reason' => ''],
            ['line' => 4, 'person' => 'X-1', 'manager' => 'M-1', 'reason' => ''],
            ['line' => 5, 'person' => 'E-5', 'manager' => '', 'reason' => ''],
            ['line' => 6, 'person' => 'E-6', 'manager' => 'M-1', 'reason' => 'columncount'],
            ['line' => 7, 'person' => 'E-4', 'manager' => 'M-1', 'reason' => ''],
        ], $parsed['rows']);
        $report = importer::process($parsed['rows'], false);
        $this->assertSame(
            [[4, 'unknownperson'], [6, 'columncount']],
            array_map(fn($error) => [$error['line'], $error['reason']], $report['errors'])
        );
        $this->assertSame(3, $report['valid']);

        // Leading empty lines count as well; the header is the first line with content.
        $parsed = importer::parse("\n\nidnumber,manageridnumber\nE-1,M-1\n", 'UTF-8', 'comma');
        $this->assertSame(4, $parsed['rows'][0]['line']);
        $this->assertSame(get_string('csvemptyfile', 'error'), importer::parse("\n\n", 'UTF-8', 'comma')['error']);
        $this->assertNotEmpty($a);
    }

    /**
     * A line manager without a value in the matching column gets its own reason, not ambiguousmanager (regression of
     * QA-TV0.1.0-017, Review B F-09).
     */
    public function test_manager_without_value(): void {
        global $DB;
        $a = $this->setup_accounts();
        set_config('managermatch', 'email', 'local_ltqteamview');
        $DB->set_field('user', 'email', '', ['id' => $a['M-1']->id]);
        $parsed = importer::parse("personalnummer;personalnummer_fuehrungskraft\nE-1;M-1\nE-2;M-2\n", 'UTF-8', 'semicolon');
        $report = importer::process($parsed['rows'], false);
        $this->assertSame([[2, 'managernovalue']], array_map(
            fn($error) => [$error['line'], $error['reason']],
            $report['errors']
        ));
        $this->assertSame(1, $report['valid']);
    }
}
