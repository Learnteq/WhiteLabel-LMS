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

namespace local_ltqcalendar\external;

use core_external\external_api;
use local_ltqcalendar\local\feed;
use local_ltqcalendar\local\hook_callbacks;
use local_ltqcalendar\local\token;
use local_ltqcalendar\tests\calendar_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/calendar_testcase.php');

/**
 * Tests of the external function local_ltqcalendar_reset_token.
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(reset_token::class)]
final class reset_token_test extends calendar_testcase {
    /**
     * Call the function and clean the result as the web service layer does.
     *
     * @return array
     */
    private function call(): array {
        return external_api::clean_returnvalue(reset_token::execute_returns(), reset_token::execute());
    }

    /**
     * Key in a subscription address.
     *
     * @param string $url Subscription address.
     * @return string
     */
    private function key_of(string $url): string {
        return (string) (new \moodle_url($url))->get_param('token');
    }

    /**
     * The function returns an address for the calling person; a second call replaces it (AK1, AK3).
     */
    public function test_reset_for_the_calling_person(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $otherkey = token::reset((int) $other->id);
        $this->setUser($user);

        $first = $this->call();
        $this->assertStringContainsString('/local/ltqcalendar/export.php?token=', $first['url']);
        $this->assertSame(self::NOW, $first['timecreated']);
        $this->assertSame((int) $user->id, (int) feed::resolve_user($this->key_of($first['url']))->id);

        $this->set_time(HOURSECS);
        $second = $this->call();
        $this->assertNotSame($first['url'], $second['url']);
        $this->assertSame(self::NOW + HOURSECS, $second['timecreated']);
        $this->assertNull(feed::resolve_user($this->key_of($first['url'])));
        $this->assertSame((int) $user->id, (int) feed::resolve_user($this->key_of($second['url']))->id);
        $this->assertSame((int) $other->id, (int) feed::resolve_user($otherkey)->id);
    }

    /**
     * Guests get no address.
     */
    public function test_guest_is_refused(): void {
        $this->setGuestUser();
        try {
            reset_token::execute();
            $this->fail('A guest created a subscription address.');
        } catch (\moodle_exception $e) {
            $this->assertSame(0, token::count());
        }
    }

    /**
     * With the feature switched off the function fails with the error of the control console and stores nothing.
     */
    public function test_feature_off(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->setUser($user);
        try {
            reset_token::execute();
            $this->fail('The function worked with the feature switched off.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
            $this->assertSame(0, token::count());
        }
    }

    /**
     * Without the capability the function fails and stores nothing.
     */
    public function test_without_capability(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        assign_capability('local/ltqcalendar:subscribe', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->setUser($user);
        try {
            reset_token::execute();
            $this->fail('The function worked without the capability.');
        } catch (\required_capability_exception $e) {
            $this->assertSame(0, token::count());
        }
    }
}
