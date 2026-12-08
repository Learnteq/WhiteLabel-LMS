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

namespace local_ltqaudit\local;

use local_ltqaudit\tests\audit_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the presentation: names only on the page, ids in the CSV, no formulas, filters of the page.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(report::class)]
final class report_test extends audit_testcase {
    /**
     * Items of the page resolve names, contexts, event names and pseudonyms.
     */
    public function test_items(): void {
        global $USER;
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Sam', 'lastname' => 'Student']);
        $entry = seclog::add(
            '\core\event\role_assigned',
            catalogue::ROLE,
            (int) $USER->id,
            (int) $user->id,
            (int) \context_system::instance()->id,
            ['objecttable' => 'role', 'objectid' => 1,
            'other' => ['component' => '']]
        );
        $suspended = seclog::add(
            catalogue::USER_SUSPENDED,
            catalogue::AUTH,
            0,
            0,
            1,
            ['pseudonym' => ['actor' => 'p-0123456789abcdef'], 'loginas' => true]
        );
        $items = report::items([$entry, $suspended]);
        $this->assertSame('Role assigned', $items[0]['event']);
        $this->assertSame('Roles and capabilities', $items[0]['category']);
        $this->assertSame('Sam Student (ID ' . $user->id . ')', $items[0]['related']);
        $this->assertSame('System', $items[0]['context']);
        $this->assertSame(self::IP, $items[0]['ip']);
        $this->assertStringContainsString('role 1', $items[0]['details']);
        $this->assertStringContainsString('origin: web', $items[0]['details']);
        $this->assertSame('Account suspended', $items[1]['event']);
        $this->assertSame('none', $items[1]['related']);
        $this->assertSame('2027-03-01T12:00:00Z', $items[0]['datetime']);
        $this->assertSame('pseudonym p-0123456789abcdef', $items[1]['actor']);
        $this->assertStringContainsString('in a "log in as" session', $items[1]['details']);
    }

    /**
     * CSV rows carry ids, UTC time and the payload, and never start with a formula character.
     */
    public function test_csv_row(): void {
        $row = report::csv_row((object) ['id' => 3, 'timecreated' => self::START, 'category' => 'login',
            'eventname' => '=HYPERLINK("x")', 'actorid' => 2, 'relateduserid' => 0, 'contextid' => 1,
            'ip' => '-1', 'payload' => '{"schemaVersion":"1.0.0"}']);
        $this->assertSame(array_keys(report::csv_columns()), array_keys($row));
        $this->assertSame('2027-03-01T12:00:00Z', $row['time']);
        $this->assertSame("'=HYPERLINK(\"x\")", $row['event']);
        $this->assertSame("'-1", $row['ip']);
        $this->assertSame('{"schemaVersion":"1.0.0"}', $row['payload']);
    }

    /**
     * The account filter finds persons by id, user name or e-mail address; unknown accounts show nothing.
     */
    public function test_query_filters(): void {
        $user = $this->getDataGenerator()->create_user(['username' => 'sstudent', 'email' => 'Sam@Example.com']);
        $base = ['category' => '', 'ip' => '', 'datefrom' => '', 'dateto' => ''];
        foreach ([(string) $user->id, 'sstudent', 'sam@example.com'] as $value) {
            [$query, $notfound] = report::query_filters($base + ['user' => $value]);
            $this->assertFalse($notfound, $value);
            $this->assertEquals($user->id, $query['userid'], $value);
        }
        [$query, $notfound] = report::query_filters($base + ['user' => 'nobody']);
        $this->assertTrue($notfound);
        $this->assertSame(-1, $query['userid']);
        $this->setTimezone('Europe/Berlin');
        [$query] = report::query_filters(['category' => '', 'ip' => '', 'user' => '', 'datefrom' => '2027-03-01',
            'dateto' => '2027-03-01']);
        $this->assertSame(1803855600, $query['timefrom']);
        $this->assertSame(1803855600 + DAYSECS - 1, $query['timeto']);
    }

    /**
     * QA-AU0.1.0-009: a user name of digits is found as user name; a number that is the user name of one account and
     * the id of another is ambiguous; "id:" searches only the id.
     */
    public function test_numeric_user_names(): void {
        $base = ['category' => '', 'ip' => '', 'datefrom' => '', 'dateto' => ''];
        $first = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user(['username' => '20261234']);
        [$query, $notfound, $ambiguous] = report::query_filters($base + ['user' => '20261234']);
        $this->assertEquals($student->id, $query['userid']);
        $this->assertFalse($notfound);
        $this->assertFalse($ambiguous);

        // The user name of $clash is the id of $first.
        $clash = $this->getDataGenerator()->create_user(['username' => (string) $first->id]);
        [$query, $notfound, $ambiguous] = report::query_filters($base + ['user' => (string) $first->id]);
        $this->assertSame(-1, $query['userid']);
        $this->assertFalse($notfound);
        $this->assertTrue($ambiguous);
        [$query, , $ambiguous] = report::query_filters($base + ['user' => 'id:' . $first->id]);
        $this->assertEquals($first->id, $query['userid']);
        $this->assertFalse($ambiguous);
        [$query] = report::query_filters($base + ['user' => 'ID: ' . $clash->id]);
        $this->assertEquals($clash->id, $query['userid']);
        [$query, $notfound] = report::query_filters($base + ['user' => 'id:999999']);
        $this->assertTrue($notfound);
    }

    /**
     * QA-AU0.1.0-015: the end of a day with a change of summer time is the start of the next day, not 24 hours later.
     */
    public function test_day_with_summer_time_change(): void {
        $this->setTimezone('Europe/Berlin');
        $base = ['category' => '', 'ip' => '', 'user' => ''];
        // 25 October 2026 has 25 hours in Berlin, 29 March 2026 has 23 hours.
        [$query] = report::query_filters($base + ['datefrom' => '2026-10-25', 'dateto' => '2026-10-25']);
        $this->assertSame(25 * HOURSECS - 1, $query['timeto'] - $query['timefrom']);
        [$query] = report::query_filters($base + ['datefrom' => '2026-03-29', 'dateto' => '2026-03-29']);
        $this->assertSame(23 * HOURSECS - 1, $query['timeto'] - $query['timefrom']);
        // The last day of a year moves into the next year.
        [$query] = report::query_filters($base + ['datefrom' => '', 'dateto' => '2026-12-31']);
        $this->assertSame(make_timestamp(2027, 1, 1) - 1, $query['timeto']);
    }

    /**
     * QA-AU0.1.0-012: names of contexts and labels are plain text and escaped only once, by the template.
     */
    public function test_context_name_escaped_once(): void {
        global $OUTPUT, $USER;
        $course = $this->getDataGenerator()->create_course(['fullname' => 'A & B', 'shortname' => 'A&B']);
        $entry = seclog::add(
            '\core\event\role_assigned',
            catalogue::ROLE,
            (int) $USER->id,
            0,
            (int) \context_course::instance($course->id)->id
        );
        $items = report::items([$entry]);
        $this->assertStringContainsString('A&B', $items[0]['context']);
        $this->assertStringNotContainsString('&amp;', $items[0]['context']);
        $html = $OUTPUT->render_from_template('local_ltqaudit/report', ['hasitems' => true, 'items' => $items,
            'categories' => [], 'total' => 1, 'retentiondays' => 1095]);
        $this->assertStringContainsString('A&amp;B', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertSame('<b>', catalogue::category_label('<b>'));
        $this->assertSame('x&y', seclog::rule_label('x&y'));
    }
}
