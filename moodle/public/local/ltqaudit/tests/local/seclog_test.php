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
 * Tests of the security log: immutability, filters, retention with the deletion log, and the forwarding.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(seclog::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(forwarder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqaudit\task\purge_security_log::class)]
final class seclog_test extends audit_testcase {
    /**
     * Add an entry at a given time.
     *
     * @param string $category Category.
     * @param int $time Time.
     * @param int $actorid Actor.
     * @param int $relateduserid Affected person.
     * @return \stdClass
     */
    private function add(string $category, int $time, int $actorid = 2, int $relateduserid = 0): \stdClass {
        $entry = seclog::add('\core\event\user_loggedin', $category, $actorid, $relateduserid, 1, [], $time);
        $this->assertNotNull($entry);
        return $entry;
    }

    /**
     * US-E19-010 AK2: there is no writing web service and no function to change entries; the plugin offers only
     * reading external functions and no page that writes.
     */
    public function test_no_way_to_change_entries(): void {
        global $CFG, $DB;
        $functions = [];
        require($CFG->dirroot . '/local/ltqaudit/db/services.php');
        $this->assertNotEmpty($functions);
        foreach ($functions as $name => $function) {
            $this->assertSame('read', $function['type'], $name);
        }
        foreach ($DB->get_records('external_functions', ['component' => 'local_ltqaudit']) as $function) {
            $this->assertSame('read', \core_external\external_api::external_function_info($function->name)->type);
        }
        $methods = array_map(
            fn($method) => $method->getName(),
            (new \ReflectionClass(seclog::class))->getMethods(\ReflectionMethod::IS_PUBLIC)
        );
        foreach ($methods as $method) {
            $this->assertDoesNotMatchRegularExpression('/^(update|edit|change|set|delete)/', $method);
        }
        foreach (['index.php', 'settings.php'] as $file) {
            $source = file_get_contents($CFG->dirroot . '/local/ltqaudit/' . $file);
            $this->assertStringNotContainsString('update_record', $source);
            $this->assertStringNotContainsString('delete_records', $source);
            $this->assertStringNotContainsString('set_field', $source);
        }
        $this->assertEmpty(get_capability_info('local/ltqaudit:manage'));
    }

    /**
     * Only administrators read the log by default: the capability has no archetype, a manager does not have it.
     */
    public function test_capability(): void {
        global $DB;
        $info = get_capability_info('local/ltqaudit:viewsecuritylog');
        $this->assertSame('read', $info->captype);
        $this->assertSame(RISK_PERSONAL, (int) $info->riskbitmask & RISK_PERSONAL);
        $user = $this->getDataGenerator()->create_user();
        $managerroleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($managerroleid, $user->id, \context_system::instance()->id);
        $this->assertFalse(has_capability('local/ltqaudit:viewsecuritylog', \context_system::instance(), $user));
        $this->assertTrue(has_capability('local/ltqaudit:viewsecuritylog', \context_system::instance(), get_admin()));
    }

    /**
     * Filters by category, person, IP address (exact and prefix), period and incremental download.
     */
    public function test_search_filters(): void {
        $this->add(catalogue::LOGIN, self::START - 300, 5);
        compat::override_for_testing(['feature' => true, 'ip' => '198.51.100.7']);
        $second = $this->add(catalogue::ROLE, self::START - 200, 2, 5);
        compat::override_for_testing(['feature' => true, 'ip' => '2001:db8::1']);
        $third = $this->add(catalogue::CONFIG, self::START - 100, 3);

        $this->assertSame(3, seclog::search([])[0]);
        $this->assertSame(1, seclog::search(['category' => catalogue::ROLE])[0]);
        $this->assertSame(3, seclog::search(['category' => 'unknown'])[0]);
        $this->assertSame(2, seclog::search(['userid' => 5])[0]);
        $this->assertSame(1, seclog::search(['actorid' => 5])[0]);
        $this->assertSame(1, seclog::search(['relateduserid' => 5])[0]);
        $this->assertSame(1, seclog::search(['ip' => '198.51.100.7'])[0]);
        $this->assertSame(1, seclog::search(['ip' => '198.51.'])[0]);
        $this->assertSame(1, seclog::search(['ip' => '2001:db8:'])[0]);
        $this->assertSame(0, seclog::search(['ip' => '198.51'])[0]);
        $this->assertSame(2, seclog::search(['timefrom' => self::START - 200])[0]);
        $this->assertSame(2, seclog::search(['timeto' => self::START - 200])[0]);
        [$total, $records] = seclog::search([], 0, 2);
        $this->assertSame(3, $total);
        $this->assertCount(2, $records);
        $this->assertEquals($third->id, $records[0]->id);
        [$total, $records] = seclog::search(['sinceid' => $second->id - 1]);
        $this->assertSame(2, $total);
        $this->assertEquals($second->id, $records[0]->id);
    }

    /**
     * US-E19-010 AK2 and US-E25-008 AK1: the task deletes entries older than the retention (default three years) and
     * records each run with category, rule, cutoff and number, without content.
     */
    public function test_retention_and_purge_log(): void {
        global $DB;
        $this->assertSame(seclog::DEFAULT_RETENTION_DAYS, seclog::retention_days());
        $old = $this->add(catalogue::LOGIN, self::START - 1096 * DAYSECS);
        $kept = $this->add(catalogue::LOGIN, self::START - 1094 * DAYSECS);

        $task = new \local_ltqaudit\task\purge_security_log();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        $output = ob_get_clean();
        $this->assertStringContainsString('1 security log entries deleted', $output);
        $this->assertFalse($DB->record_exists(seclog::TABLE, ['id' => $old->id]));
        $this->assertTrue($DB->record_exists(seclog::TABLE, ['id' => $kept->id]));

        $runs = seclog::purge_runs();
        $this->assertCount(2, $runs);
        $run = $DB->get_record(seclog::PURGE_TABLE, ['category' => seclog::RETENTION_CATEGORY], '*', MUST_EXIST);
        $this->assertSame('local_ltqaudit', $run->component);
        $this->assertSame('P1095D', $run->rule);
        $this->assertSame('done', $run->status);
        $this->assertEquals(1, $run->deleted);
        $this->assertEquals(self::START - 1095 * DAYSECS, $run->cutoff);
        $this->assertEquals(self::START, $run->timestarted);
        $this->assertSame('1095 days', seclog::rule_label($run->rule));

        // The deletion log itself is kept for three years.
        $DB->insert_record(seclog::PURGE_TABLE, (object) ['component' => 'local_ltqaudit',
            'category' => seclog::RETENTION_CATEGORY, 'rule' => 'P1095D', 'cutoff' => 0, 'deleted' => 0,
            'status' => 'done', 'timestarted' => self::START - 1100 * DAYSECS, 'timefinished' => 0]);
        seclog::purge();
        $this->assertSame(0, $DB->count_records_select(
            seclog::PURGE_TABLE,
            'timestarted < :cutoff',
            ['cutoff' => self::START - 1095 * DAYSECS]
        ));
        $purgerun = $DB->get_records(seclog::PURGE_TABLE, ['category' => seclog::PURGE_CATEGORY], 'id DESC');
        $this->assertEquals(1, reset($purgerun)->deleted);
    }

    /**
     * The retention can be set within three and ten years (QA-AU0.1.0-006: not below the three years of the category
     * audit log); values outside are corrected to the bounds, also when written directly into the configuration.
     */
    public function test_retention_bounds(): void {
        $this->assertSame(1095, seclog::MIN_RETENTION_DAYS);
        set_config('retention', 1200 * DAYSECS, 'local_ltqaudit');
        $this->assertSame(1200, seclog::retention_days());
        set_config('retention', 365 * DAYSECS, 'local_ltqaudit');
        $this->assertSame(seclog::MIN_RETENTION_DAYS, seclog::retention_days());
        set_config('retention', 5000 * DAYSECS, 'local_ltqaudit');
        $this->assertSame(seclog::MAX_RETENTION_DAYS, seclog::retention_days());

        set_config('retention', 365 * DAYSECS, 'local_ltqaudit');
        $kept = $this->add(catalogue::LOGIN, self::START - 400 * DAYSECS);
        set_config('retention', 1200 * DAYSECS, 'local_ltqaudit');
        $old = $this->add(catalogue::LOGIN, self::START - 1201 * DAYSECS);
        seclog::purge();
        $this->assertSame(1, seclog::search([])[0]);
        $this->assertEquals($kept->id, seclog::search([])[1][0]->id);
        $this->assertNotNull($old);
    }

    /**
     * QA-AU0.1.0-002: the deletion works in batches with a limited query; a backlog larger than one batch is deleted
     * completely in several statements, and the run is recorded once.
     */
    public function test_purge_in_batches(): void {
        global $DB;
        for ($i = 0; $i < 5; $i++) {
            $this->add(catalogue::LOGIN, self::START - 1200 * DAYSECS + $i);
        }
        $kept = $this->add(catalogue::LOGIN, self::START);
        $writes = $DB->perf_get_writes();
        $this->assertSame(5, seclog::purge(2));
        // Three delete statements (2, 2 and 1 entries) and one recorded run per table.
        $this->assertSame(5, $DB->perf_get_writes() - $writes);
        $this->assertSame(1, $DB->count_records(seclog::TABLE));
        $this->assertTrue($DB->record_exists(seclog::TABLE, ['id' => $kept->id]));
        $run = $DB->get_record(seclog::PURGE_TABLE, ['category' => seclog::RETENTION_CATEGORY], '*', MUST_EXIST);
        $this->assertSame('done', $run->status);
        $this->assertEquals(5, $run->deleted);
    }

    /**
     * QA-AU0.1.0-007: a CSV download and a read through the web service are recorded in category export, with the kind
     * of filter but without filter values; in a "log in as" session the real person is the actor.
     */
    public function test_record_access(): void {
        global $USER;
        $entry = seclog::record_access(catalogue::LOG_DOWNLOADED, ['count' => 3, 'category' => '', 'userfilter' => true,
            'ipfilter' => false, 'datefilter' => false]);
        $this->assertNotNull($entry);
        $this->assertSame(catalogue::EXPORT, $entry->category);
        $this->assertEquals($USER->id, $entry->actorid);
        $this->assertEquals(0, $entry->relateduserid);
        $this->assertEquals(\context_system::instance()->id, $entry->contextid);
        $payload = seclog::decode_payload($entry->payload);
        $this->assertSame(3, $payload['other']['count']);
        $this->assertTrue($payload['other']['userfilter']);
        $this->assertSame('Security log downloaded as CSV', report::event_label(catalogue::LOG_DOWNLOADED));
        $this->assertSame('Security log read through the web service', report::event_label(catalogue::LOG_READ));

        $admin = $USER;
        $user = $this->getDataGenerator()->create_user();
        \core\session\manager::loginas($user->id, \context_system::instance());
        $entry = seclog::record_access(catalogue::LOG_READ, ['count' => 0]);
        $this->assertEquals($admin->id, $entry->actorid);
        $this->assertTrue(seclog::decode_payload($entry->payload)['loginas']);
    }

    /**
     * QA-AU0.1.0-006: before the uninstallation deletes the log, one last line is forwarded and the number of
     * entries is reported to the operators.
     */
    public function test_uninstall_leaves_a_trace(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqaudit/db/uninstall.php');
        $this->add(catalogue::LOGIN, self::START);
        $this->add(catalogue::LOGIN, self::START);
        forwarder::capture_for_testing(true);
        $this->assertTrue(xmldb_local_ltqaudit_uninstall());
        $captured = forwarder::get_captured();
        $this->assertCount(2, $captured);
        $line = json_decode(explode(' ', $captured[0], 2)[1], true);
        $this->assertSame(catalogue::LOG_UNINSTALLED, $line['event']);
        $this->assertSame(catalogue::CONFIG, $line['category']);
        $this->assertSame(2, $line['actor']);
        $this->assertSame('notice uninstallation deletes the security log with 2 entries (actor 2)', $captured[1]);
    }

    /**
     * QA-AU0.1.0-011: a failing forwarding is reported once per request; the entries are stored anyway.
     */
    public function test_forwarding_failure_is_reported_once(): void {
        global $DB;
        forwarder::capture_for_testing(true, true);
        $this->add(catalogue::LOGIN, self::START);
        $this->add(catalogue::LOGIN, self::START);
        $captured = forwarder::get_captured();
        $this->assertCount(1, $captured);
        $this->assertStringStartsWith('failure forwarding to stderr failed: write failed', $captured[0]);
        $this->assertSame(2, $DB->count_records(seclog::TABLE));
    }

    /**
     * QA-AU0.1.0-014: IP addresses are stored and compared in lower case, so the exact search can use the index.
     */
    public function test_ip_in_lower_case(): void {
        compat::override_for_testing(['feature' => true, 'ip' => '2001:DB8::A']);
        $entry = $this->add(catalogue::LOGIN, self::START);
        $this->assertSame('2001:db8::a', $entry->ip);
        $this->assertSame(1, seclog::search(['ip' => '2001:DB8::A'])[0]);
        $this->assertSame(1, seclog::search(['ip' => '2001:DB8:'])[0]);
    }

    /**
     * Forwarding writes one line in the format ltq-seclog 1.0.0 with numeric ids only.
     */
    public function test_forwarded_line(): void {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Zacharias']);
        $this->clear_log();
        $entry = $this->add(catalogue::ROLE, self::START, 2, (int) $user->id);
        $lines = forwarder::get_captured();
        $this->assertCount(1, $lines);
        [$target, $json] = explode(' ', $lines[0], 2);
        $this->assertSame(forwarder::TARGET_STDERR, $target);
        $line = json_decode($json, true);
        $this->assertSame(['schemaVersion', 'ts', 'instance', 'event', 'category', 'actor', 'related', 'context', 'ip',
            'requestId'], array_keys($line));
        $this->assertSame('1.0.0', $line['schemaVersion']);
        $this->assertSame('2027-03-01T12:00:00Z', $line['ts']);
        $this->assertSame('0b6f3f43-8f8e-4a57-9c0e-8a1d4d7e2b11', $line['instance']);
        $this->assertSame('\core\event\user_loggedin', $line['event']);
        $this->assertSame('role', $line['category']);
        $this->assertSame(2, $line['actor']);
        $this->assertSame((int) $user->id, $line['related']);
        $this->assertSame(1, $line['context']);
        $this->assertSame(self::IP, $line['ip']);
        $this->assertSame('req-0001', $line['requestId']);
        $this->assertStringNotContainsString('Zacharias', $lines[0]);
        $this->assertSame(forwarder::format($entry), $json);

        // The line validates against the published schema.
        $schema = json_decode(file_get_contents(__DIR__ . '/../../schema/ltq-seclog-1.0.0.schema.json'), true);
        $this->assertSame(array_keys($line), $schema['required']);
        $this->assertFalse($schema['additionalProperties']);
    }

    /**
     * Without forwarding or with another target; an unknown target falls back to stderr.
     */
    public function test_forwarding_targets(): void {
        set_config('forward', forwarder::TARGET_NONE, 'local_ltqaudit');
        $this->add(catalogue::LOGIN, self::START);
        $this->assertCount(0, forwarder::get_captured());
        set_config('forward', forwarder::TARGET_SYSLOG, 'local_ltqaudit');
        $this->add(catalogue::LOGIN, self::START);
        $this->assertStringStartsWith('syslog {', forwarder::get_captured()[0]);
        set_config('forward', 'file:///etc/passwd', 'local_ltqaudit');
        $this->assertSame(forwarder::TARGET_STDERR, forwarder::target());
        compat::override_for_testing(['feature' => true, 'ip' => '', 'requestid' => null, 'instance' => null]);
        $line = json_decode(forwarder::format((object) ['eventname' => 'x', 'category' => 'login', 'actorid' => 0,
            'relateduserid' => 0, 'contextid' => 1, 'ip' => '', 'timecreated' => self::START]), true);
        $this->assertNull($line['ip']);
        $this->assertNull($line['instance']);
        $this->assertNull($line['requestId']);
    }

    /**
     * A failing write never throws: the entry is reported as lost and the request goes on.
     */
    public function test_failure_does_not_block(): void {
        $this->assertNull(seclog::add('\core\event\user_loggedin', 'unknown', 2, 0, 1));
        $captured = forwarder::get_captured();
        $this->assertCount(1, $captured);
        $this->assertStringStartsWith('failure security log entry', $captured[0]);
    }

    /**
     * The request id is only taken over when it consists of safe characters.
     */
    public function test_request_id(): void {
        compat::override_for_testing(null);
        $_SERVER['HTTP_X_REQUEST_ID'] = 'abc-123.def:4';
        $this->assertSame('abc-123.def:4', compat::request_id());
        $_SERVER['HTTP_X_REQUEST_ID'] = "abc\ninjected";
        $this->assertNull(compat::request_id());
        unset($_SERVER['HTTP_X_REQUEST_ID']);
        $this->assertNull(compat::request_id());
        $this->assertSame('cli', compat::origin());
    }
}
