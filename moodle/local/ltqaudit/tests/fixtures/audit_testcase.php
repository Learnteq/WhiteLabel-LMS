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

namespace local_ltqaudit\tests;

use local_ltqaudit\local\compat;
use local_ltqaudit\local\forwarder;
use local_ltqaudit\local\observer;
use local_ltqaudit\local\seclog;

/**
 * Common set-up of the tests of local_ltqaudit: frozen clock, feature on, fixed IP address and request id, forwarded
 * lines collected in memory.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class audit_testcase extends \advanced_testcase {
    /** @var int Frozen start time of the tests: 1 March 2027, 12:00 UTC. */
    protected const START = 1803902400;

    /** @var string IP address of the requests in the tests (documentation range, RFC 5737). */
    protected const IP = '192.0.2.10';

    /** @var \core\clock|null Frozen clock. */
    protected $clock = null;

    /**
     * Reset the database, freeze the clock, switch the feature on and collect forwarded lines.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // The observers are not internal: inside the transaction of the test reset they would wait for a commit.
        $this->preventResetByRollback();
        $this->clock = $this->mock_clock_with_frozen(self::START);
        compat::override_for_testing(['feature' => true, 'ip' => self::IP, 'requestid' => 'req-0001',
            'instance' => '0b6f3f43-8f8e-4a57-9c0e-8a1d4d7e2b11', 'origin' => 'web']);
        forwarder::capture_for_testing(true);
        observer::reset();
        $this->setAdminUser();
        $this->clear_log();
    }

    /**
     * Reset the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        forwarder::capture_for_testing(false);
        observer::reset();
        $this->clock = null;
        parent::tearDown();
    }

    /**
     * Empty the security log and the collected lines (the set-up itself triggers events).
     *
     * @return void
     */
    protected function clear_log(): void {
        global $DB;
        $DB->delete_records(seclog::TABLE);
        forwarder::capture_for_testing(true);
    }

    /**
     * Entries of an event class, oldest first.
     *
     * @param string $eventname Event class with leading backslash or own record name.
     * @return \stdClass[]
     */
    protected function entries(string $eventname): array {
        global $DB;
        return array_values($DB->get_records(seclog::TABLE, ['eventname' => $eventname], 'id ASC'));
    }

    /**
     * Update an account like the core does: \core\user::update_user() from Moodle 5.3 on (user_update_user() is
     * deprecated there, MDL-82650), user_update_user() in Moodle 5.1 and 5.2. Both dispatch the hook
     * before_user_updated and trigger user_updated.
     *
     * @param \stdClass $user Fields to change, with id.
     * @return void
     */
    protected function update_user(\stdClass $user): void {
        global $CFG;
        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($user, false);
            return;
        }
        require_once($CFG->dirroot . '/user/lib.php');
        user_update_user($user, false);
    }

    /**
     * Move the frozen clock.
     *
     * @param int $time New time.
     * @return void
     */
    protected function set_time(int $time): void {
        $this->clock->set_to($time);
    }
}
