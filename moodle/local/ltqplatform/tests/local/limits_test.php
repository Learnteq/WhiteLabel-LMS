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

namespace local_ltqplatform\local;

use local_ltqplatform\tests\platform_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/platform_testcase.php');

/**
 * Tests of the package limits and their warning levels (US-E22-002).
 *
 * Counts are always relative to the accounts and courses the test site has, so that the tests do not depend on
 * the defaults of a Moodle version.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(limits::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(cli::class)]
final class limits_test extends platform_testcase {
    /**
     * The example of 07, section 8.3 is valid; storage needs a value from the platform.
     */
    public function test_parse_example(): void {
        $json = '{"schemaVersion": "1.0.0", "package": {"name": "professional", "version": 3}, "limits": {'
            . '"users": {"max": 1000, "count": "accounts_not_suspended", "warnAt": [80, 100]},'
            . '"courses": {"max": 500, "warnAt": [80, 100]},'
            . '"storageGb": {"max": 200, "warnAt": [80, 100], "enforcedBy": "platform"}}}';
        $parsed = limits::parse($json);
        $this->assertSame([], $parsed['errors']);
        $this->assertSame(['users', 'courses', 'storageGb'], array_keys($parsed['limits']));
        $this->assertSame([80, 100], $parsed['limits']['users']['warnat']);
        $this->assertNull($parsed['limits']['storageGb']['used']);
        $this->assertNull(limits::measure('storageGb', $parsed['limits']['storageGb'], time()));
        $withused = limits::parse('{"schemaVersion": "1.0.0", "limits": {"storageGb": {"max": 200, "used": 150.5}}}');
        $this->assertSame(150.5, limits::measure('storageGb', $withused['limits']['storageGb'], time()));
        $this->assertSame(limits::DEFAULT_WARN_AT, $withused['limits']['storageGb']['warnat']);
    }

    /**
     * Invalid settings are reported and the affected limits left out.
     *
     * @param string $json Setting.
     * @param string $error Expected error identifier.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_parse_invalid(string $json, string $error): void {
        $parsed = limits::parse($json);
        $this->assertSame([], $parsed['limits']);
        $this->assertSame($error, $parsed['errors'][0][0]);
        $this->assertTrue(get_string_manager()->string_exists($error, 'local_ltqplatform'));
    }

    /**
     * Invalid settings.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'no json' => ['not json', 'error_limits_json'],
            'no limits' => ['{"schemaVersion": "1.0.0"}', 'error_limits_json'],
            'schema 2' => ['{"schemaVersion": "2.0.0", "limits": {}}', 'error_limits_schema'],
            'max zero' => ['{"schemaVersion": "1.0.0", "limits": {"users": {"max": 0}}}', 'error_limit_max'],
            'max text' => ['{"schemaVersion": "1.0.0", "limits": {"users": {"max": "500"}}}', 'error_limit_max'],
            'warnat text' => ['{"schemaVersion": "1.0.0", "limits": {"users": {"max": 5, "warnAt": ["80"]}}}',
                'error_limit_warnat'],
            'warnat zero' => ['{"schemaVersion": "1.0.0", "limits": {"users": {"max": 5, "warnAt": [0, 100]}}}',
                'error_limit_warnat'],
            'count' => ['{"schemaVersion": "1.0.0", "limits": {"users": {"max": 5, "count": "everyone"}}}', 'error_limit_count'],
            'used negative' => ['{"schemaVersion": "1.0.0", "limits": {"storageGb": {"max": 5, "used": -1}}}', 'error_limit_used'],
            'bad key' => ['{"schemaVersion": "1.0.0", "limits": {"user-count": {"max": 5}}}', 'error_limit_invalid'],
        ];
    }

    /**
     * Boundaries of the warning levels: a level counts from exactly its percentage.
     *
     * @param float $value Usage.
     * @param float $max Limit.
     * @param array $warnat Levels.
     * @param int $expected Expected level.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('level_provider')]
    public function test_level_for(float $value, float $max, array $warnat, int $expected): void {
        $this->assertSame($expected, limits::level_for($value, $max, $warnat));
    }

    /**
     * Usage values around the boundaries.
     *
     * @return array
     */
    public static function level_provider(): array {
        return [
            'empty' => [0, 500, [80, 100], 0],
            'just below 80' => [399, 500, [80, 100], 0],
            'exactly 80' => [400, 500, [80, 100], 80],
            'between' => [499, 500, [80, 100], 80],
            'exactly 100' => [500, 500, [80, 100], 100],
            'above 100' => [650, 500, [80, 100], 100],
            'three levels at 90' => [450, 500, [80, 90, 100], 90],
            'three levels below 90' => [449, 500, [80, 90, 100], 80],
            'fractions' => [159.99, 200, [80, 100], 0],
            'fraction exactly' => [160.0, 200, [80, 100], 80],
            'level above 100' => [600, 500, [80, 100, 120], 120],
            'max zero' => [10, 0, [80, 100], 0],
        ];
    }

    /**
     * Accounts are counted after the configured counting; deleted, suspended and the guest are left out.
     */
    public function test_measure_users(): void {
        $base = $this->count_accounts();
        $generator = $this->getDataGenerator();
        $generator->create_user();
        $generator->create_user(['suspended' => 1]);
        $deleted = $generator->create_user();
        delete_user($deleted);
        $now = time();
        $limit = ['max' => 10.0, 'warnat' => [80, 100], 'count' => limits::COUNT_NOT_SUSPENDED, 'used' => null];
        $this->assertSame((float) ($base + 1), limits::measure('users', $limit, $now));
        $limit['count'] = limits::COUNT_ACCOUNTS;
        $this->assertSame((float) ($base + 2), limits::measure('users', $limit, $now));
        $limit['count'] = limits::COUNT_ACTIVE_MONTH;
        $before = limits::measure('users', $limit, $now);
        $generator->create_user(['lastaccess' => $now]);
        $generator->create_user(['lastaccess' => limits::month_start($now) - 1]);
        $this->assertSame($before + 1, limits::measure('users', $limit, $now));
    }

    /**
     * Courses are counted without the front page.
     */
    public function test_measure_courses(): void {
        global $DB;
        $limit = ['max' => 10.0, 'warnat' => [80, 100], 'count' => '', 'used' => null];
        $this->getDataGenerator()->create_course();
        $this->assertSame((float) ($DB->count_records('course') - 1), limits::measure('courses', $limit, time()));
    }

    /**
     * Reaching, keeping, clearing and reaching again: events and notifications only for newly reached levels.
     */
    public function test_refresh_records_levels_and_notifies_once(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $count = $this->count_accounts();
        $this->set_limits(['users' => ['max' => $count, 'warnAt' => [80, 100]]]);
        $recipients = count(notifier::recipients());
        $this->assertGreaterThan(0, $recipients);

        $events = $this->redirectEvents();
        $messages = $this->redirectMessages();
        $snapshot = limits::refresh();
        $this->assertSame(100, $snapshot['limits']['users']['level']);
        $this->assertTrue($snapshot['complete']);
        $reached = array_filter($events->get_events(), fn($e) => $e instanceof \local_ltqplatform\event\limit_reached);
        $this->assert_other_matches_schema($events->get_events(), \local_ltqplatform\event\limit_reached::class);
        $this->assertCount(2, $reached);
        $this->assertCount($recipients, $messages->get_messages());
        $this->assertStringContainsString(get_string('limit_users', 'local_ltqplatform'), $messages->get_messages()[0]->subject);
        $this->assertSame('limitwarning', $messages->get_messages()[0]->eventtype);
        $rows = $DB->get_records('local_ltqplatform_limit', ['limitkey' => 'users', 'timecleared' => 0]);
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertGreaterThan(0, (int) $row->timenotified);
            $this->assertSame($count, (int) $row->value);
        }

        // Still reached: nothing new.
        $events->clear();
        $messages->clear();
        limits::refresh();
        $this->assertCount(0, array_filter($events->get_events(), fn($e) => $e instanceof \local_ltqplatform\event\limit_reached));
        $this->assertCount(0, $messages->get_messages());

        // Upgrade of the package: both levels are cleared.
        $this->set_limits(['users' => ['max' => $count * 10, 'warnAt' => [80, 100]]]);
        $snapshot = limits::refresh();
        $this->assertSame(0, $snapshot['limits']['users']['level']);
        $this->assertSame(0, $DB->count_records('local_ltqplatform_limit', ['timecleared' => 0]));

        // Reached again after the minimum time between notifications: notified again.
        $clock->bump(limits::RENOTIFY_AFTER + 1);
        $this->set_limits(['users' => ['max' => $count, 'warnAt' => [80, 100]]]);
        limits::refresh();
        $this->assertCount($recipients, $messages->get_messages());
        $this->assertSame(2, $DB->count_records('local_ltqplatform_limit', ['timecleared' => 0]));
        $messages->close();
    }

    /**
     * A usage around a level does not notify on every run (QA-L0.1.0-010): a level is cleared only clearly below it,
     * and a level reached again shortly after the last notification is recorded without a message.
     */
    public function test_refresh_hysteresis_and_renotify_interval(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $count = $this->count_accounts();
        // 100 percent of $count; values relative to the accounts of the test site.
        $limit = fn(float $percent) => ['users' => ['max' => $count * 100 / $percent, 'warnAt' => [80, 100]]];
        $messages = $this->redirectMessages();
        $this->set_limits($limit(80));
        limits::refresh();
        $notified = count($messages->get_messages());
        $this->assertGreaterThan(0, $notified);
        $this->assertSame(1, $DB->count_records('local_ltqplatform_limit', ['level' => 80, 'timecleared' => 0]));

        // Just below the level, within the hysteresis: not cleared, no new message when reached again.
        foreach ([79, 80, 78, 81, 80] as $percent) {
            $clock->bump(10 * MINSECS);
            $this->set_limits($limit($percent));
            limits::refresh();
            $this->assertSame(1, $DB->count_records('local_ltqplatform_limit', ['level' => 80, 'timecleared' => 0]));
        }
        $this->assertCount($notified, $messages->get_messages());

        // Clearly below: cleared. Reached again within the interval: recorded, but no message.
        $this->set_limits($limit(80 - limits::HYSTERESIS - 1));
        limits::refresh();
        $this->assertSame(0, $DB->count_records('local_ltqplatform_limit', ['level' => 80, 'timecleared' => 0]));
        $clock->bump(DAYSECS);
        $this->set_limits($limit(80));
        limits::refresh();
        $this->assertSame(1, $DB->count_records('local_ltqplatform_limit', ['level' => 80, 'timecleared' => 0]));
        $this->assertCount($notified, $messages->get_messages());
        $this->assertGreaterThan(0, (int) $DB->get_field('local_ltqplatform_limit', 'timenotified', ['level' => 80]));
        $messages->close();
    }

    /**
     * A notification that reached nobody is repeated on a later run (QA-L0.1.0-007).
     */
    public function test_refresh_repeats_undelivered_notification(): void {
        global $DB;
        $this->mock_clock_with_frozen();
        $count = $this->count_accounts();
        $this->set_limits(['users' => ['max' => $count, 'warnAt' => [100]]]);
        // No recipient: every administrator and holder of the capability is suspended.
        $admin = get_admin();
        $DB->set_field('user', 'suspended', 1, ['id' => $admin->id]);
        $this->assertSame([], notifier::recipients());
        $this->set_limits(['users' => ['max' => $this->count_accounts(), 'warnAt' => [100]]]);
        $messages = $this->redirectMessages();
        limits::refresh();
        $this->assertCount(0, $messages->get_messages());
        $this->assertSame(0, (int) $DB->get_field('local_ltqplatform_limit', 'timenotified', ['level' => 100]));

        // A recipient exists again: the next run notifies once.
        $DB->set_field('user', 'suspended', 0, ['id' => $admin->id]);
        $this->set_limits(['users' => ['max' => $this->count_accounts(), 'warnAt' => [100]]]);
        limits::refresh();
        $this->assertCount(count(notifier::recipients()), $messages->get_messages());
        $this->assertGreaterThan(0, (int) $DB->get_field('local_ltqplatform_limit', 'timenotified', ['level' => 100]));
        limits::refresh();
        $this->assertCount(count(notifier::recipients()), $messages->get_messages());
        $messages->close();
    }

    /**
     * The 80 percent level notifies with the warning text.
     */
    public function test_refresh_warning_level(): void {
        global $DB;
        // With at least five accounts, a limit of floor(count / 0.8) lies at 80 percent or more and below 100.
        for ($i = 0; $i < 5; $i++) {
            $this->getDataGenerator()->create_user();
        }
        $count = $this->count_accounts();
        $max = (int) floor($count * 100 / 80);
        $this->set_limits(['users' => ['max' => $max, 'warnAt' => [80, 100]]]);
        $messages = $this->redirectMessages();
        $snapshot = limits::refresh();
        $this->assertSame(80, $snapshot['limits']['users']['level']);
        $this->assertNotEmpty($messages->get_messages());
        $this->assertStringContainsString('80', $messages->get_messages()[0]->subject);
        $this->assertSame(1, $DB->count_records('local_ltqplatform_limit', ['timecleared' => 0]));
        $messages->close();
    }

    /**
     * Pages read the cache; after a change of the setting the state comes from the table and a recalculation is
     * queued, without counting on the page.
     */
    public function test_snapshot_uses_cache(): void {
        global $DB;
        $count = $this->count_accounts();
        $this->set_limits(['users' => ['max' => $count, 'warnAt' => [80, 100]]]);
        limits::refresh();
        limits::snapshot();
        $reads = $DB->perf_get_reads();
        $snapshot = limits::snapshot();
        $this->assertSame($reads, $DB->perf_get_reads(), 'A cached snapshot must not query the database.');
        $this->assertSame(100, $snapshot['limits']['users']['level']);

        // The setting changes in config.php: the snapshot is rebuilt from the table and a calculation is queued.
        $this->set_limits(['users' => ['max' => $count, 'warnAt' => [50, 100]]]);
        $snapshot = limits::snapshot();
        $this->assertFalse($snapshot['complete']);
        $this->assertSame(100, $snapshot['limits']['users']['level']);
        $this->assertSame(1, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\refresh_limits_now']));
        limits::snapshot();
        $this->assertSame(1, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\refresh_limits_now']));
        $this->runAdhocTasks(\local_ltqplatform\task\refresh_limits_now::class);
        $this->assertTrue(limits::snapshot()['complete']);
    }

    /**
     * A state rebuilt from the table keeps the limit of the setting, also when it is not a whole number.
     */
    public function test_snapshot_from_table_keeps_fractional_limit(): void {
        $count = $this->count_accounts();
        $this->set_limits(['users' => ['max' => $count / 0.8, 'warnAt' => [80, 100]]]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $sink->close();
        limits::purge_cache();
        $snapshot = limits::snapshot();
        $this->assertFalse($snapshot['complete']);
        $this->assertSame(80, $snapshot['limits']['users']['level']);
        $this->assertEqualsWithDelta($count / 0.8, $snapshot['limits']['users']['max'], 0.0001);
        $this->assertEqualsWithDelta(0.8, $snapshot['limits']['users']['ratio'], 0.0001);
    }

    /**
     * Without setting or with the feature switched off there are no limits and reached levels are cleared.
     */
    public function test_no_limits_without_setting_or_feature(): void {
        global $DB;
        $this->assertSame([], limits::refresh()['limits']);
        $this->set_limits(['users' => ['max' => $this->count_accounts()]]);
        limits::refresh();
        $this->assertGreaterThan(0, $DB->count_records('local_ltqplatform_limit', ['timecleared' => 0]));
        compat::override_for_testing(['feature:local_ltqplatform:limits' => false]);
        $this->assertSame([], limits::refresh()['limits']);
        $this->assertSame(0, $DB->count_records('local_ltqplatform_limit', ['timecleared' => 0]));
    }

    /**
     * The scheduled task calculates the limits.
     */
    public function test_task(): void {
        $this->set_limits(['courses' => ['max' => 100000]]);
        $task = new \local_ltqplatform\task\refresh_limits();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertArrayHasKey('courses', limits::snapshot()['limits']);
    }

    /**
     * The command line writes ltq-cli-result and reports problems of the setting with exit code 1.
     */
    public function test_cli(): void {
        $this->set_limits(['courses' => ['max' => 100000]]);
        $result = cli::run(['json' => true], []);
        $this->assertSame(0, $result['exitcode']);
        $data = json_decode($result['output'], true);
        $this->assertSame('1.0.0', $data['schemaVersion']);
        $this->assertSame('ok', $data['status']);
        $this->assertArrayHasKey('courses', $data['limits']);

        $this->force('limits', '{"schemaVersion": "1.0.0", "limits": {"courses": {"max": -1}}}');
        $result = cli::run(['json' => false], []);
        $this->assertSame(cli::EXIT_CONFIG, $result['exitcode']);
        $this->assertNotSame('', $result['errors']);

        $result = cli::run([], ['--unknown']);
        $this->assertSame(cli::EXIT_USAGE, $result['exitcode']);
        $help = cli::run(['help' => true], []);
        $this->assertSame(0, $help['exitcode']);
        $this->assertStringContainsString('--json', $help['output']);
    }
}
