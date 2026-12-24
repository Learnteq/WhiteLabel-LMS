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

namespace tool_ltqmetrics\local;

use tool_ltqmetrics\local\collectors\adhoc;
use tool_ltqmetrics\local\collectors\build;
use tool_ltqmetrics\local\collectors\coreai;
use tool_ltqmetrics\local\collectors\courses;
use tool_ltqmetrics\local\collectors\cron;
use tool_ltqmetrics\local\collectors\features;
use tool_ltqmetrics\local\collectors\plugins;
use tool_ltqmetrics\local\collectors\site;
use tool_ltqmetrics\local\collectors\users;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * Tests of every built-in collector with test data.
 *
 * Values are compared with the state before the test data was added, never with absolute numbers, because the
 * number of tasks, plugins and accounts differs between Moodle versions.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collector::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\build::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\plugins::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\cron::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\adhoc::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\users::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\courses::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\site::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\coreai::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\collectors\features::class)]
final class collectors_test extends \advanced_testcase {
    use \tool_ltqmetrics\metrics_setup;

    /**
     * Reset caches and overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->reset_metrics();
    }

    /**
     * Reset overrides.
     */
    protected function tearDown(): void {
        $this->reset_metrics();
        parent::tearDown();
    }

    /**
     * Build information carries the versions of the running site.
     */
    public function test_build(): void {
        global $CFG;
        $families = (new build())->collect(time());
        $family = $this->find_family($families, 'ltq_build_info');
        $this->assertSame(1, $family->count());
        $labels = $family->get_samples()[0]['labels'];
        $this->assertSame((string) $CFG->version, $labels['moodle_version']);
        $this->assertSame((string) $CFG->release, $labels['moodle_release']);
        $this->assertSame((string) $CFG->branch, $labels['moodle_branch']);
        $this->assertSame(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION, $labels['php_version']);
        $this->assertSame((string) $CFG->dbtype, $labels['db_type']);
        $this->assertNotSame('', $labels['db_version']);
        $this->assertSame((string) $CFG->theme, $labels['theme']);
        $this->assertSame('unknown', $labels['suite_version']);
        $this->assertSame(1, $family->get_samples()[0]['value']);

        set_config('suiteversion', '2027.1', 'tool_ltqmetrics');
        $labels = $this->find_family((new build())->collect(time()), 'ltq_build_info')->get_samples()[0]['labels'];
        $this->assertSame('2027.1', $labels['suite_version']);
        set_config('suiteversion', '<b>2027</b> "x"', 'tool_ltqmetrics');
        $labels = $this->find_family((new build())->collect(time()), 'ltq_build_info')->get_samples()[0]['labels'];
        $this->assertSame('unknown', $labels['suite_version']);
    }

    /**
     * Plugin information lists the plugins of the suite and every additional plugin that is not a standard plugin of
     * the core, with installed version and release (US-E23-006 AK3, QA-M0.1.0-004).
     */
    public function test_plugins(): void {
        // The real inventory: the plugins of the suite, no standard plugin of the core.
        $inventory = compat::plugin_inventory();
        $this->assertSame('suite', $inventory['tool_ltqmetrics']['source']);
        $this->assertSame((string) get_config('tool_ltqmetrics', 'version'), $inventory['tool_ltqmetrics']['version']);
        $this->assertSame('0.2.0', $inventory['tool_ltqmetrics']['release']);
        $this->assertArrayNotHasKey('tool_task', $inventory);
        $manager = \core_plugin_manager::instance();
        foreach ($inventory as $component => $plugin) {
            $info = $manager->get_plugin_info($component);
            $this->assertNotNull($info, $component);
            $this->assertSame($plugin['source'] === 'suite', str_starts_with($info->name, 'ltq'), $component);
            if ($plugin['source'] === 'addon') {
                $this->assertFalse($info->is_standard(), $component);
            }
        }

        $family = $this->find_family((new plugins())->collect(time()), 'ltq_plugin_info');
        $own = array_values(array_filter($family->get_samples(), fn($s) => $s['labels']['component'] === 'tool_ltqmetrics'));
        $this->assertSame(
            ['component' => 'tool_ltqmetrics', 'version' => $inventory['tool_ltqmetrics']['version'], 'release' => '0.2.0',
                'source' => 'suite'],
            $own[0]['labels']
        );

        // An additional plugin that is not part of the suite appears with source addon.
        compat::override_for_testing(['plugininventory' => [
            'block_zqaddon' => ['version' => '2026010100', 'release' => "1.2.3\n(build 7)", 'source' => 'addon'],
            'tool_ltqmetrics' => ['version' => '2026120400', 'release' => '0.1.0', 'source' => 'suite'],
        ]]);
        $families = (new plugins())->collect(time());
        $this->assertSame(1, $this->sample_value($families, 'ltq_plugin_info', [
            'component' => 'block_zqaddon', 'version' => '2026010100', 'release' => '1.2.3 (build 7)', 'source' => 'addon',
        ]));
        $this->assertSame(0, $this->sample_value($families, 'ltq_plugin_info_truncated'));
        $labels = $this->find_family($families, 'ltq_plugin_info')->get_samples()[0]['labels'];
        $this->assertSame('tool_ltqmetrics', $labels['component']);

        // The number of series is limited; plugins of the suite are never cut off.
        $many = [];
        for ($i = 0; $i < plugins::MAX_PLUGINS + 5; $i++) {
            $many[sprintf('block_a%03d', $i)] = ['version' => '1', 'release' => '', 'source' => 'addon'];
        }
        $many['tool_ltqmetrics'] = ['version' => '2026120400', 'release' => '0.1.0', 'source' => 'suite'];
        compat::override_for_testing(['plugininventory' => $many]);
        $families = (new plugins())->collect(time());
        $this->assertSame(plugins::MAX_PLUGINS, $this->find_family($families, 'ltq_plugin_info')->count());
        $this->assertSame(6, $this->sample_value($families, 'ltq_plugin_info_truncated'));
        $this->assertNotNull($this->sample_value($families, 'ltq_plugin_info', [
            'component' => 'tool_ltqmetrics', 'version' => '2026120400', 'release' => '0.1.0', 'source' => 'suite',
        ]));
    }

    /**
     * Cron: last start, last successful task, its age and failing scheduled tasks per component.
     */
    public function test_cron(): void {
        global $DB;
        $now = time();
        $before = (new cron())->collect($now);
        $failuresbefore = $this->sample_value($before, 'ltq_scheduled_task_failures');
        $ownbefore = $this->sample_value($before, 'ltq_task_failures', ['component' => 'tool_ltqmetrics']) ?? 0;

        set_config('lastcronstart', $now - 30, 'tool_task');
        $DB->set_field('task_scheduled', 'lastruntime', 0, []);
        $DB->set_field('task_scheduled', 'lastruntime', $now - 20, ['classname' => '\\tool_ltqmetrics\\task\\refresh_metrics']);
        $DB->set_field('task_scheduled', 'faildelay', 60, ['classname' => '\\tool_ltqmetrics\\task\\refresh_metrics']);
        // A disabled failing task does not count.
        $other = $DB->get_record_select(
            'task_scheduled',
            "component <> 'tool_ltqmetrics' AND faildelay = 0",
            [],
            '*',
            IGNORE_MULTIPLE
        );
        $DB->update_record('task_scheduled', (object) ['id' => $other->id, 'faildelay' => 60, 'disabled' => 1]);

        $after = (new cron())->collect($now);
        $this->assertSame($now - 30, $this->sample_value($after, 'ltq_cron_last_start_timestamp_seconds'));
        $this->assertSame($now - 20, $this->sample_value($after, 'ltq_cron_last_success_timestamp_seconds'));
        $this->assertSame(20, $this->sample_value($after, 'ltq_cron_last_success_age_seconds'));
        $this->assertSame($failuresbefore + 1, $this->sample_value($after, 'ltq_scheduled_task_failures'));
        $this->assertSame($ownbefore + 1, $this->sample_value($after, 'ltq_task_failures', ['component' => 'tool_ltqmetrics']));

        // Without any successful run the age is -1.
        $DB->set_field('task_scheduled', 'lastruntime', 0, []);
        $none = (new cron())->collect($now);
        $this->assertSame(0, $this->sample_value($none, 'ltq_cron_last_success_timestamp_seconds'));
        $this->assertSame(-1, $this->sample_value($none, 'ltq_cron_last_success_age_seconds'));
    }

    /**
     * Component labels: core names are merged, invalid names become other, and the number of labels is limited.
     */
    public function test_component_labels(): void {
        $this->assertSame('core', collector::component_label(''));
        $this->assertSame('core', collector::component_label('moodle'));
        $this->assertSame('mod_quiz', collector::component_label('mod_quiz'));
        $this->assertSame('other', collector::component_label('Bad Name; DROP'));
        $counts = [];
        for ($i = 0; $i < 70; $i++) {
            $counts['local_c' . $i] = $i + 1;
        }
        $limited = collector::limit_components($counts);
        $this->assertCount(collector::MAX_COMPONENTS, $limited);
        $this->assertSame(array_sum($counts), array_sum($limited));
        $this->assertArrayHasKey('other', $limited);
        $this->assertArrayHasKey('local_c69', $limited);
        $this->assertArrayNotHasKey('local_c0', $limited);
    }

    /**
     * Adhoc queue: due, running, failed, stopped and scheduled tasks.
     */
    public function test_adhoc(): void {
        global $DB;
        $now = time();
        $before = (new adhoc())->collect($now);
        $base = fn(string $name, array $labels = []) => $this->sample_value($before, $name, $labels) ?? 0;

        $task = fn(array $fields) => $DB->insert_record('task_adhoc', (object) ($fields + [
            'component' => 'tool_ltqmetrics',
            'classname' => '\\tool_ltqmetrics\\task\\fixture_adhoc',
            'nextruntime' => $now - 60,
            'faildelay' => 0,
            'customdata' => '',
            'userid' => null,
            'timecreated' => $now - 3600,
            'timestarted' => null,
        ]));
        // Two due tasks, the older one became due 2 hours ago (older than every task of the core in the test site).
        $task(['nextruntime' => $now - 7200]);
        $task([]);
        // One running, one failed and waiting for a retry (due again), one scheduled for later.
        $task(['timestarted' => $now - 5, 'hostname' => 'worker', 'pid' => 1]);
        $task(['faildelay' => 120, 'nextruntime' => $now - 1]);
        $task(['nextruntime' => $now + 3600]);
        if (compat::has_adhoc_attempts()) {
            // A failed task without attempts left stays in the table but is no longer queued.
            $task(['faildelay' => 600, 'attemptsavailable' => 0]);
        }

        $after = (new adhoc())->collect($now);
        $this->assertSame($base('ltq_adhoc_queue_length') + 3, $this->sample_value($after, 'ltq_adhoc_queue_length'));
        $this->assertSame(
            $base('ltq_adhoc_queue_length_by_component', ['component' => 'tool_ltqmetrics']) + 3,
            $this->sample_value($after, 'ltq_adhoc_queue_length_by_component', ['component' => 'tool_ltqmetrics'])
        );
        $this->assertGreaterThanOrEqual(7200, $this->sample_value($after, 'ltq_adhoc_oldest_age_seconds'));
        $this->assertSame($base('ltq_adhoc_running') + 1, $this->sample_value($after, 'ltq_adhoc_running'));
        $failed = compat::has_adhoc_attempts() ? 2 : 1;
        $this->assertSame($base('ltq_adhoc_failed') + $failed, $this->sample_value($after, 'ltq_adhoc_failed'));
        $this->assertSame($base('ltq_adhoc_scheduled') + 1, $this->sample_value($after, 'ltq_adhoc_scheduled'));

        // An empty queue reports age 0.
        $DB->delete_records('task_adhoc');
        $empty = (new adhoc())->collect($now);
        $this->assertSame(0, $this->sample_value($empty, 'ltq_adhoc_queue_length'));
        $this->assertSame(0, $this->sample_value($empty, 'ltq_adhoc_oldest_age_seconds'));
        $this->assertSame(0, $this->find_family($empty, 'ltq_adhoc_queue_length_by_component')->count());
    }

    /**
     * Accounts by state and active accounts per window; deleted accounts and the guest are not counted.
     */
    public function test_users(): void {
        global $DB;
        // Frozen in the middle of an hour; the windows start at the full hour.
        $hour = 1800000000 - (1800000000 % HOURSECS);
        $now = $hour + 1200;
        $this->mock_clock_with_frozen($now);
        $before = (new users())->collect($now);
        $base = users::active_counts($hour);

        $generator = $this->getDataGenerator();
        $recent = $generator->create_user();
        $week = $generator->create_user();
        $month = $generator->create_user();
        $old = $generator->create_user();
        $suspended = $generator->create_user(['suspended' => 1]);
        $deleted = $generator->create_user();
        $DB->set_field('user', 'lastaccess', $hour - 3600, ['id' => $recent->id]);
        $DB->set_field('user', 'lastaccess', $hour - 3 * DAYSECS, ['id' => $week->id]);
        $DB->set_field('user', 'lastaccess', $hour - 20 * DAYSECS, ['id' => $month->id]);
        $DB->set_field('user', 'lastaccess', $hour - 60 * DAYSECS, ['id' => $old->id]);
        $DB->set_field('user', 'lastaccess', $hour - 60, ['id' => $suspended->id]);
        delete_user($deleted);
        $DB->set_field('user', 'lastaccess', $hour - 60, ['id' => $deleted->id]);
        $guest = guest_user();
        $DB->set_field('user', 'lastaccess', $hour - 60, ['id' => $guest->id]);

        $after = (new users())->collect($now);
        $this->assertSame(
            $this->sample_value($before, 'ltq_users_accounts', ['state' => 'active']) + 4,
            $this->sample_value($after, 'ltq_users_accounts', ['state' => 'active'])
        );
        $this->assertSame(
            $this->sample_value($before, 'ltq_users_accounts', ['state' => 'suspended']) + 1,
            $this->sample_value($after, 'ltq_users_accounts', ['state' => 'suspended'])
        );
        $counts = users::active_counts($hour);
        $this->assertSame($base['1d'] + 1, $counts['1d']);
        $this->assertSame($base['7d'] + 2, $counts['7d']);
        $this->assertSame($base['30d'] + 3, $counts['30d']);
    }

    /**
     * Active accounts are taken once per hour and small numbers are reported as 0, so that the values do not show when
     * a single person uses the site (QA-M0.1.0-003).
     */
    public function test_users_active_does_not_follow_single_logins(): void {
        global $DB;
        $hour = 1800000000 - (1800000000 % HOURSECS);
        $now = $hour + 600;
        $clock = $this->mock_clock_with_frozen($now);
        $generator = $this->getDataGenerator();
        // Enough active accounts for the smallest reported group, whatever the site had before.
        for ($i = 0; $i < users::MIN_GROUP; $i++) {
            $user = $generator->create_user();
            $DB->set_field('user', 'lastaccess', $hour - 7200, ['id' => $user->id]);
        }
        $first = $this->sample_value((new users())->collect($now), 'ltq_users_active', ['window' => '1d']);
        $this->assertSame(users::active_counts($hour)['1d'], $first);
        $this->assertGreaterThanOrEqual(users::MIN_GROUP, $first);

        // A person logs in again within the hour: the reported value does not change, also after the cache of the
        // collector expired.
        $single = $generator->create_user();
        $DB->set_field('user', 'lastaccess', $now + 60, ['id' => $single->id]);
        $clock->bump(1800);
        $again = (new users())->collect($clock->time());
        $this->assertSame($first, $this->sample_value($again, 'ltq_users_active', ['window' => '1d']));
        registry::collect();
        $this->assertSame($first, $this->sample_value(registry::collect()['families'], 'ltq_users_active', ['window' => '1d']));

        // The next hour takes the counts again.
        $clock->bump(1200);
        $next = $this->sample_value((new users())->collect($clock->time()), 'ltq_users_active', ['window' => '1d']);
        $this->assertSame($first + 1, $next);

        // Numbers below the smallest group are reported as 0.
        $this->assertSame(0, users::publishable(0));
        $this->assertSame(0, users::publishable(users::MIN_GROUP - 1));
        $this->assertSame(users::MIN_GROUP, users::publishable(users::MIN_GROUP));
        $this->assertSame(1234, users::publishable(1234));
    }

    /**
     * Courses by visibility; the front page is not counted.
     */
    public function test_courses(): void {
        $now = time();
        $before = (new courses())->collect($now);
        $generator = $this->getDataGenerator();
        $generator->create_course(['visible' => 1]);
        $generator->create_course(['visible' => 1]);
        $generator->create_course(['visible' => 0]);
        $after = (new courses())->collect($now);
        $this->assertSame(
            $this->sample_value($before, 'ltq_courses', ['visible' => '1']) + 2,
            $this->sample_value($after, 'ltq_courses', ['visible' => '1'])
        );
        $this->assertSame(
            $this->sample_value($before, 'ltq_courses', ['visible' => '0']) + 1,
            $this->sample_value($after, 'ltq_courses', ['visible' => '0'])
        );
        $this->assertSame(
            (int) $GLOBALS['DB']->count_records_select('course', 'id <> ?', [SITEID]),
            $this->sample_value($after, 'ltq_courses', ['visible' => '1'])
                + $this->sample_value($after, 'ltq_courses', ['visible' => '0'])
        );
    }

    /**
     * Maintenance mode of the web and of the command line, pending upgrade.
     */
    public function test_site(): void {
        global $CFG;
        $families = (new site())->collect(time());
        $this->assertSame(0, $this->sample_value($families, 'ltq_maintenance_mode', ['mode' => 'web']));
        $this->assertSame(0, $this->sample_value($families, 'ltq_maintenance_mode', ['mode' => 'cli']));
        $this->assertSame(moodle_needs_upgrading() ? 1 : 0, $this->sample_value($families, 'ltq_upgrade_pending'));
        compat::override_for_testing(['upgradepending' => true]);
        $this->assertSame(1, $this->sample_value((new site())->collect(time()), 'ltq_upgrade_pending'));
        compat::override_for_testing(['upgradepending' => false]);
        $this->assertSame(0, $this->sample_value((new site())->collect(time()), 'ltq_upgrade_pending'));
        compat::override_for_testing(null);

        set_config('maintenance_enabled', 1);
        $file = $CFG->dataroot . '/climaintenance.html';
        file_put_contents($file, 'maintenance');
        try {
            $families = (new site())->collect(time());
        } finally {
            unlink($file);
        }
        $this->assertSame(1, $this->sample_value($families, 'ltq_maintenance_mode', ['mode' => 'web']));
        $this->assertSame(1, $this->sample_value($families, 'ltq_maintenance_mode', ['mode' => 'cli']));
    }

    /**
     * Provider instances and placements of the AI subsystem of the core (US-E19-014 AK5): counted, with forced
     * settings taken into account, and without names of instances.
     */
    public function test_coreai(): void {
        global $CFG, $DB;
        $now = time();
        $before = (new coreai())->collect($now);
        $this->assertSame(0, $this->sample_value($before, 'ltq_core_ai_provider_instances', ['state' => 'enabled']));
        $this->assertSame(0, $this->sample_value($before, 'ltq_core_ai_provider_instances', ['state' => 'disabled']));
        $this->assertSame(0, $this->sample_value($before, 'ltq_core_ai_placements_enabled'));
        $this->assertSame(0, $this->sample_value($before, 'ltq_core_ai_placement_enabled', ['component' => 'aiplacement_editor']));
        $this->assertSame(
            0,
            $this->sample_value($before, 'ltq_core_ai_placement_enabled', ['component' => 'aiplacement_courseassist'])
        );

        foreach ([1, 1, 0] as $number => $enabled) {
            $DB->insert_record('ai_providers', [
                'name' => 'Secret instance ' . $number,
                'provider' => 'aiprovider_openai\\provider',
                'enabled' => $enabled,
                'config' => '{"apikey":"secret4711"}',
            ]);
        }
        set_config('enabled', 1, 'aiplacement_editor');
        $after = (new coreai())->collect($now);
        $this->assertSame(2, $this->sample_value($after, 'ltq_core_ai_provider_instances', ['state' => 'enabled']));
        $this->assertSame(1, $this->sample_value($after, 'ltq_core_ai_provider_instances', ['state' => 'disabled']));
        $this->assertSame(1, $this->sample_value($after, 'ltq_core_ai_placements_enabled'));
        $this->assertSame(1, $this->sample_value($after, 'ltq_core_ai_placement_enabled', ['component' => 'aiplacement_editor']));
        $this->assertSame(
            0,
            $this->sample_value($after, 'ltq_core_ai_placement_enabled', ['component' => 'aiplacement_courseassist'])
        );
        foreach ($after as $family) {
            $this->assertStringNotContainsString('ecret', json_encode($family->get_samples()));
        }

        // A value forced in config.php wins over the database: the placement stays off.
        $CFG->forced_plugin_settings['aiplacement_editor'] = ['enabled' => 0];
        $forced = (new coreai())->collect($now);
        $this->assertSame(0, $this->sample_value($forced, 'ltq_core_ai_placements_enabled'));
        $this->assertSame(0, $this->sample_value($forced, 'ltq_core_ai_placement_enabled', ['component' => 'aiplacement_editor']));
        // Instances can not be locked that way and are still counted.
        $this->assertSame(2, $this->sample_value($forced, 'ltq_core_ai_provider_instances', ['state' => 'enabled']));

        $this->assertContains('coreai', array_map(fn($c) => $c->get_name(), registry::collectors()));
    }

    /**
     * Feature flags of the control console as 0 or 1; without the console the collector is not used.
     */
    public function test_features(): void {
        if (!compat::has_console()) {
            $this->markTestSkipped('local_ltqconsole is not installed.');
        }
        $this->use_fixture_hooks(['good']);
        $families = (new features())->collect(time());
        $this->assertSame(0, $this->sample_value($families, 'ltq_feature_enabled', ['feature' => 'local_ltqmgood:demo']));
        $this->assertSame(1, $this->sample_value($families, 'ltq_feature_enabled', ['feature' => 'local_ltqmgood:other']));

        \local_ltqconsole\api\features::set_state('local_ltqmgood:demo', \context_system::instance(), true);
        $families = (new features())->collect(time());
        $this->assertSame(1, $this->sample_value($families, 'ltq_feature_enabled', ['feature' => 'local_ltqmgood:demo']));

        $names = array_map(fn($c) => $c->get_name(), registry::collectors());
        $this->assertContains('features', $names);
        compat::override_for_testing(['console' => false]);
        $names = array_map(fn($c) => $c->get_name(), registry::collectors());
        $this->assertNotContains('features', $names);
        $this->assertSame([], compat::console_flags());
    }
}
