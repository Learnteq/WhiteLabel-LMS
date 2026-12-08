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

namespace tool_ltqmetrics;

use tool_ltqmetrics\hook\metrics_collection;

/**
 * Contributors of the test fixture for the hook metrics_collection.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class metrics_fixture {
    /** @var int Number of calls of the valid contributor, to check the cache. */
    public static int $calls = 0;

    /**
     * Valid contributor: a gauge with labels and a counter.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function good(metrics_collection $hook): void {
        self::$calls++;
        $hook->gauge('ltq_fixture_queue_items', 'Items in the queue of the fixture.', 3, ['state' => 'open']);
        $hook->gauge('ltq_fixture_queue_items', 'Items in the queue of the fixture.', 1.5, ['state' => 'closed']);
        $hook->counter('ltq_fixture_runs_total', 'Runs of the fixture.', 7);
    }

    /**
     * Contributor registered as the platform plugin: it may use the names reserved for that plugin.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function platform(metrics_collection $hook): void {
        $hook->gauge('ltq_limit_usage_ratio', 'Usage of a package limit.', 0.25, ['limit' => 'users']);
        $hook->gauge('ltq_exam_reserved_participants', 'Reserved participants.', 40, ['window_start' => '2026-12-01T10']);
    }

    /**
     * Contributor that prints, like a callback with echo or a debugging message on the command line.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function noisy(metrics_collection $hook): void {
        $hook->gauge('ltq_fixture_noisy', 'Sample of a contributor that prints.', 1);
        echo "zq noisy output\n";
    }

    /**
     * Contributor with one valid and many invalid samples.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function bad(metrics_collection $hook): void {
        $help = 'Invalid sample of the fixture.';
        $hook->gauge('ltq_fixture_valid', 'Valid sample next to invalid ones.', 1);
        $hook->gauge('fixture_without_prefix', $help, 1);
        $hook->gauge('ltq_Fixture_Upper', $help, 1);
        $hook->gauge('ltq_build_info', $help, 1);
        $hook->gauge('ltq_metrics_own', $help, 1);
        $hook->gauge('ltq_fixture_gauge_total', $help, 1);
        $hook->counter('ltq_fixture_counter', $help, 1);
        $hook->counter('ltq_fixture_negative_total', $help, -1);
        $hook->gauge('ltq_fixture_nan', $help, NAN);
        $hook->gauge('ltq_fixture_help', "Two\nlines", 1);
        $hook->gauge('ltq_fixture_email', $help, 1, ['state' => 'zq.marker@example.invalid']);
        $hook->gauge('ltq_fixture_ip', $help, 1, ['state' => '203.0.113.77']);
        $hook->gauge('ltq_fixture_id', $help, 1, ['state' => '4711']);
        $hook->gauge('ltq_fixture_username', $help, 1, ['username' => 'zqmarker']);
        $hook->gauge('ltq_fixture_user_id', $help, 1, ['user_id' => 'zqmarker']);
        $hook->gauge('ltq_fixture_learner', $help, 1, ['learner' => 'zqmarker']);
        $hook->gauge('ltq_fixture_student', $help, 1, ['student' => 'zqmarker']);
        $hook->gauge('ltq_fixture_email_address', $help, 1, ['email_address' => 'zqmarker']);
        $hook->gauge('ltq_fixture_course_name', $help, 1, ['course_name' => 'zqmarker']);
        $hook->gauge('ltq_fixture_full_name', $help, 1, ['full_name' => 'zqmarker']);
        $hook->gauge('ltq_fixture_client_ip', $help, 1, ['client_ip' => 'zqmarker']);
        $hook->gauge('ltq_fixture_person_name', $help, 1, ['state' => 'Zq Mustermann']);
        $hook->gauge('ltq_limit_usage_ratio', $help, 1, ['limit' => 'users']);
        $hook->gauge('ltq_fixture_reserved_label', $help, 1, ['__name' => 'x']);
        $hook->gauge('ltq_fixture_long', $help, 1, ['state' => str_repeat('x', 101)]);
        $hook->gauge('ltq_fixture_many', $help, 1, ['a' => 'a', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'e' => 'e', 'f' => 'f']);
        $hook->gauge('ltq_fixture_valid', 'Another help text.', 2, ['state' => 'x']);
    }

    /**
     * Contributor that throws after adding a sample.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function broken(metrics_collection $hook): void {
        $hook->gauge('ltq_fixture_broken', 'Sample of a broken contributor.', 1);
        throw new \moodle_exception('error');
    }

    /**
     * Contributor with too many series.
     *
     * @param metrics_collection $hook Hook.
     * @return void
     */
    public static function flood(metrics_collection $hook): void {
        for ($i = 0; $i < metrics_collection::MAX_SERIES + 10; $i++) {
            $hook->gauge('ltq_fixture_flood', 'Series of a flooding contributor.', $i, ['slot' => 's' . $i]);
        }
    }

    /**
     * Declare a feature flag for the control console.
     *
     * @param object $hook Hook local_ltqconsole\hook\feature_registration.
     * @return void
     */
    public static function declare_features(object $hook): void {
        $hook->add_feature('local_ltqmgood:demo', default: false);
        $hook->add_feature('local_ltqmgood:other', default: true);
    }
}
