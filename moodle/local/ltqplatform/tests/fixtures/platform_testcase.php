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

namespace local_ltqplatform\tests;

use local_ltqplatform\local\capacity_client;
use local_ltqplatform\local\compat;
use local_ltqplatform\local\limits;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/test_transport.php');

/**
 * Base class of the tests: configures the connection to the platform and resets the overrides.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class platform_testcase extends \advanced_testcase {
    /** @var string Instance id used by the tests. */
    public const INSTANCE = '0f8fad5b-d9cb-469f-a165-70867728950e';

    /** @var string Token used by the tests. */
    public const TOKEN = 'instance-token-0123456789abcdef';

    /**
     * Reset the database and the overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        limits::purge_cache();
        \cache::make('local_ltqplatform', 'status')->purge();
    }

    /**
     * Remove the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        capacity_client::set_transport_for_testing(null);
        parent::tearDown();
    }

    /**
     * Force a setting as the platform does in config.php; only forced values take effect.
     *
     * @param string $name Setting name.
     * @param mixed $value Value.
     * @return void
     */
    protected function force(string $name, $value): void {
        global $CFG;
        $CFG->forced_plugin_settings['local_ltqplatform'][$name] = $value;
    }

    /**
     * Configure the connection to the capacity planner and install a transport.
     *
     * @param test_transport|null $transport Transport, a confirming one without.
     * @return test_transport
     */
    protected function configure_planner(?test_transport $transport = null): test_transport {
        $dir = make_request_directory();
        file_put_contents($dir . '/token', self::TOKEN . "\n");
        $this->force('instanceid', self::INSTANCE);
        $this->force('capacityapiurl', 'https://planner.example.org/api/');
        $this->force('tokenfile', $dir . '/token');
        $transport = $transport ?? new test_transport();
        capacity_client::set_transport_for_testing($transport);
        return $transport;
    }

    /**
     * Number of accounts as the limit "users" counts them by default.
     *
     * @return int
     */
    protected function count_accounts(): int {
        global $CFG, $DB;
        return $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND id <> ?', [$CFG->siteguest]);
    }

    /**
     * Set the package limits.
     *
     * @param array $limits Limit key to definition.
     * @return void
     */
    protected function set_limits(array $limits): void {
        $this->force('limits', json_encode(['schemaVersion' => '1.0.0', 'limits' => $limits]));
    }

    /**
     * A quiz in a new course.
     *
     * @return array With course and cm (cm_info).
     */
    protected function create_quiz(): array {
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        return ['course' => $course, 'cm' => get_fast_modinfo($course)->get_cm($quiz->cmid)];
    }
}
