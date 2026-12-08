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
 * Tests of the platform metrics for tool_ltqmetrics (OP-7.M03).
 *
 * The samples are checked without tool_ltqmetrics; the tests with the hook run only if it is installed.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(metrics::class)]
final class metrics_test extends platform_testcase {
    /**
     * Store a registration directly.
     *
     * @param int $cmid Course module id.
     * @param int $timestart Start.
     * @param int $participants Participants.
     * @param string $status State.
     * @param int $userid Registering person.
     * @return void
     */
    private function insert(int $cmid, int $timestart, int $participants, string $status, int $userid): void {
        global $DB;
        $DB->insert_record(reservations::TABLE, (object) ['uuid' => \core\uuid::generate(), 'cmid' => $cmid,
            'timestart' => $timestart, 'duration' => 90, 'participants' => $participants, 'status' => $status,
            'userid' => $userid, 'timecreated' => time(), 'timemodified' => time()]);
    }

    /**
     * Fill limits and registrations.
     *
     * @return array With now and the registering person.
     */
    private function fill(): array {
        $now = 1803456000;
        $this->mock_clock_with_frozen($now);
        $person = $this->getDataGenerator()->create_user(['firstname' => 'Erika', 'lastname' => 'Mustermann',
            'email' => 'erika@example.org']);
        $this->set_limits([
            'users' => ['max' => $this->count_accounts() * 2],
            'courses' => ['max' => 100],
            'storageGb' => ['max' => 200, 'used' => 150, 'enforcedBy' => 'platform'],
        ]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $sink->close();
        $hour = $now - ($now % HOURSECS) + 2 * HOURSECS;
        $this->insert(1001, $hour + 10 * MINSECS, 400, reservations::STATUS_CONFIRMED, (int) $person->id);
        $this->insert(1002, $hour + 40 * MINSECS, 350, reservations::STATUS_CONFIRMED, (int) $person->id);
        $this->insert(1003, $hour + DAYSECS, 500, reservations::STATUS_CONFIRMED, (int) $person->id);
        $this->insert(1004, $hour, 900, reservations::STATUS_REJECTED, (int) $person->id);
        $this->insert(1005, $hour, 900, reservations::STATUS_UNCONFIRMED, (int) $person->id);
        $this->insert(1006, $now + 8 * DAYSECS, 700, reservations::STATUS_CONFIRMED, (int) $person->id);
        $this->insert(1007, $now - 2 * HOURSECS, 700, reservations::STATUS_CONFIRMED, (int) $person->id);
        return [$now, $person];
    }

    /**
     * Ratios per limit and confirmed participants per hour of the next seven days.
     */
    public function test_samples(): void {
        [$now] = $this->fill();
        $samples = metrics::samples($now);
        $usage = array_values(array_filter($samples, fn($s) => $s['name'] === metrics::USAGE));
        $this->assertSame(['courses', 'storageGb', 'users'], array_map(fn($s) => $s['labels']['limit'], $usage));
        $this->assertSame(0.75, $usage[1]['value']);
        $this->assertSame(0.5, $usage[2]['value']);
        $exam = array_values(array_filter($samples, fn($s) => $s['name'] === metrics::EXAM));
        $hour = $now - ($now % HOURSECS) + 2 * HOURSECS;
        $this->assertSame([
            gmdate('Y-m-d\TH:00:00\Z', $hour) => 750,
            gmdate('Y-m-d\TH:00:00\Z', $hour + DAYSECS) => 500,
        ], array_combine(array_map(fn($s) => $s['labels']['window_start'], $exam), array_column($exam, 'value')));
    }

    /**
     * No sample refers to a person, a course or a quiz.
     */
    public function test_no_personal_data(): void {
        [$now, $person] = $this->fill();
        $text = json_encode(metrics::samples($now));
        foreach (['Erika', 'Mustermann', 'erika@example.org', '"' . $person->id . '"', '1001', 'cmid', 'userid'] as $needle) {
            $this->assertStringNotContainsString($needle, $text);
        }
        foreach (metrics::samples($now) as $sample) {
            $this->assertContains(array_keys($sample['labels']), [['limit'], ['window_start']]);
        }
    }

    /**
     * The feature switch removes the limit metric; without limits there are no samples.
     */
    public function test_feature_off_and_empty(): void {
        $this->assertSame([], metrics::samples(time()));
        [$now] = $this->fill();
        compat::override_for_testing(['feature:local_ltqplatform:limits' => false]);
        $names = array_unique(array_column(metrics::samples($now), 'name'));
        $this->assertSame([metrics::EXAM], array_values($names));
    }

    /**
     * The callback is registered for the hook of tool_ltqmetrics in db/hooks.php, without needing the class.
     */
    public function test_hook_registration(): void {
        global $CFG;
        $callbacks = [];
        include($CFG->dirroot . '/local/ltqplatform/db/hooks.php');
        $hooks = array_column($callbacks, 'callback', 'hook');
        $this->assertArrayHasKey('tool_ltqmetrics\\hook\\metrics_collection', $hooks);
        $this->assertSame([metrics::class, 'collect'], $hooks['tool_ltqmetrics\\hook\\metrics_collection']);
        $this->assertTrue(is_callable($hooks['tool_ltqmetrics\\hook\\metrics_collection']));
        // A hook manager with this file only dispatches other hooks without problems.
        $manager = \core\hook\manager::phpunit_get_instance([
            'local_ltqplatform' => $CFG->dirroot . '/local/ltqplatform/db/hooks.php',
        ]);
        $this->assertCount(1, $manager->get_callbacks_for_hook('tool_ltqmetrics\\hook\\metrics_collection'));
        $manager->dispatch(new \core_course\hook\before_course_deleted((object) ['id' => -1]));
        $this->assertDebuggingNotCalled();
    }

    /**
     * With tool_ltqmetrics every sample is accepted by its checks, including the names reserved for this plugin.
     */
    public function test_samples_accepted_by_tool_ltqmetrics(): void {
        if (!compat::has_metrics_hook()) {
            $this->markTestSkipped('tool_ltqmetrics is not installed.');
        }
        [$now] = $this->fill();
        $hookclass = '\\tool_ltqmetrics\\hook\\metrics_collection';
        $hook = new $hookclass($now, 'local_ltqplatform');
        metrics::collect($hook);
        $this->assertSame([], $hook->get_rejected());
        $names = array_map(fn($family) => $family->name, $hook->get_families());
        $this->assertSame([metrics::USAGE, metrics::EXAM], $names);
        // Another component may not use the names.
        $other = new $hookclass($now, 'local_other');
        metrics::collect($other);
        $this->assertSame([], $other->get_families());
    }

    /**
     * The endpoint of tool_ltqmetrics finds the contribution of this plugin through the hook manager.
     */
    public function test_contribution_in_registry(): void {
        if (!compat::has_metrics_hook() || !class_exists('\\tool_ltqmetrics\\local\\registry')) {
            $this->markTestSkipped('tool_ltqmetrics is not installed.');
        }
        $this->fill();
        $registry = '\\tool_ltqmetrics\\local\\registry';
        $result = $registry::collect(true);
        $this->assertArrayHasKey('hook:local_ltqplatform', $result['status']);
        $this->assertTrue($result['status']['hook:local_ltqplatform']['ok']);
        $this->assertSame(0, (int) $result['status']['hook:local_ltqplatform']['rejected']);
    }
}
