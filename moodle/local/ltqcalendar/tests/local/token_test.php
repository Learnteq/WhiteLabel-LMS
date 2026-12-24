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

namespace local_ltqcalendar\local;

use local_ltqcalendar\tests\calendar_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/calendar_testcase.php');

/**
 * Tests of the subscription keys (US-E09-003 AK1, AK3).
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(token::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcalendar\event\token_reset::class)]
final class token_test extends calendar_testcase {
    /**
     * A new key is random, and the table stores only its hash.
     */
    public function test_reset_stores_only_the_hash(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $key);
        $record = $DB->get_record(token::TABLE, ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame(hash('sha256', $key), $record->tokenhash);
        $this->assertNotSame($key, $record->tokenhash);
        $this->assertSame(self::NOW, (int) $record->timecreated);
        $this->assertSame(0, (int) $record->timelastused);
        $this->assertStringNotContainsString($key, json_encode($record));
        $this->assertSame((int) $record->id, (int) token::find($key)->id);
        $this->assertSame((int) $record->id, (int) token::get((int) $user->id)->id);
    }

    /**
     * Replacing the key leaves one record per person, and the old key finds nothing (AK3).
     */
    public function test_reset_replaces_the_key(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $old = token::reset((int) $user->id);
        $otherkey = token::reset((int) $other->id);
        $this->set_time(DAYSECS);
        $new = token::reset((int) $user->id);

        $this->assertNotSame($old, $new);
        $this->assertNull(token::find($old));
        $this->assertSame((int) $user->id, (int) token::find($new)->userid);
        $this->assertSame((int) $other->id, (int) token::find($otherkey)->userid);
        $this->assertSame(1, $DB->count_records(token::TABLE, ['userid' => $user->id]));
        $this->assertSame(self::NOW + DAYSECS, (int) token::get((int) $user->id)->timecreated);
        $this->assertSame(2, token::count());
    }

    /**
     * Malformed keys find nothing and never reach the database as a different value.
     */
    public function test_find_rejects_malformed_keys(): void {
        $user = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);

        $this->assertNull(token::find(''));
        $this->assertNull(token::find('abc'));
        $this->assertNull(token::find(strtoupper($key)));
        $this->assertNull(token::find($key . '0'));
        $this->assertNull(token::find(substr($key, 0, 63)));
        $this->assertNull(token::find(hash('sha256', $key)));
        $this->assertNull(token::find(str_repeat('0', 64)));
    }

    /**
     * The subscription address points to the export of the plugin and carries the key.
     */
    public function test_url(): void {
        $key = str_repeat('ab', 32);
        $url = token::url($key);
        $this->assertStringEndsWith('/local/ltqcalendar/export.php', $url->get_path(false));
        $this->assertSame($key, $url->get_param('token'));
    }

    /**
     * Each new key triggers the event, in the user context and without the key or its hash.
     */
    public function test_event(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $sink = $this->redirectEvents();
        $key = token::reset((int) $user->id);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqcalendar\event\token_reset
        ));
        $sink->close();

        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertSame((int) $user->id, (int) $event->userid);
        $this->assertSame((int) $user->id, (int) $event->relateduserid);
        $this->assertSame(CONTEXT_USER, (int) $event->contextlevel);
        $this->assertSame((int) token::get((int) $user->id)->id, (int) $event->objectid);
        $this->assertSame('u', $event->crud);
        $data = json_encode($event->get_data()) . $event->get_description();
        $this->assertStringNotContainsString($key, $data);
        $this->assertStringNotContainsString(token::hash($key), $data);
        $this->assertNotEmpty($event::get_name());
        $this->assertInstanceOf(\moodle_url::class, $event->get_url());
        $this->assertTrue($event::get_catalog_info()['personaldata']);
        $this->assertFalse($event::get_other_schema()['additionalProperties']);
    }

    /**
     * The time of the last retrieval is written at most once per hour.
     */
    public function test_mark_used(): void {
        $user = $this->getDataGenerator()->create_user();
        token::reset((int) $user->id);

        token::mark_used(token::get((int) $user->id));
        $this->assertSame(self::NOW, (int) token::get((int) $user->id)->timelastused);

        $this->set_time(token::USED_INTERVAL - 1);
        token::mark_used(token::get((int) $user->id));
        $this->assertSame(self::NOW, (int) token::get((int) $user->id)->timelastused);

        $this->set_time(token::USED_INTERVAL);
        token::mark_used(token::get((int) $user->id));
        $this->assertSame(self::NOW + token::USED_INTERVAL, (int) token::get((int) $user->id)->timelastused);
    }

    /**
     * Deleting the account removes the subscription.
     */
    public function test_user_deleted(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);
        token::reset((int) $other->id);

        delete_user($user);
        $this->assertNull(token::get((int) $user->id));
        $this->assertNull(token::find($key));
        $this->assertNotNull(token::get((int) $other->id));
    }

    /**
     * A new password ends the subscription of that person only.
     *
     * @return void
     */
    public function test_password_change_ends_subscription(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);
        token::reset((int) $other->id);

        update_internal_user_password($user, 'N3w-passw0rd!for-test');

        $this->assertNull(token::find($key));
        $this->assertNotNull(token::get((int) $other->id));
    }
}
