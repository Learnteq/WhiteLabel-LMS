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
 * Tests of the calendar in the iCalendar format and of the access through a subscription key (US-E09-003 AK2, AK3).
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(feed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class feed_test extends calendar_testcase {
    /**
     * Calendar of a person, with the line folding undone.
     *
     * @param \stdClass $user Person.
     * @return string
     */
    private function calendar(\stdClass $user): string {
        $this->setUser($user);
        return $this->unfold(feed::build($user));
    }

    /**
     * The calendar contains the events of the person, of their courses and of the site, with title, times in UTC and
     * a link; events of other persons and of other courses are missing (AK2).
     */
    public function test_own_events_with_time_and_link(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['shortname' => 'ACC']);
        $foreign = $generator->create_course(['shortname' => 'FOR']);
        $user = $generator->create_and_enrol($course, 'student');
        $stranger = $generator->create_and_enrol($foreign, 'student');
        $assign = $generator->create_module('assign', [
            'course' => $course->id,
            'name' => 'Balance sheet',
            'duedate' => self::NOW + DAYSECS,
        ]);
        $meeting = $this->create_event('Course meeting', 'course', self::NOW + 2 * DAYSECS, [
            'courseid' => $course->id,
            'timeduration' => HOURSECS,
            'description' => '<p>Bring your notes</p>',
            'location' => 'Room 1',
        ]);
        $this->create_event('Private note', 'user', self::NOW + 3 * DAYSECS, ['userid' => $user->id]);
        $this->create_event('Site day', 'site', self::NOW + 4 * DAYSECS);
        $this->create_event('Area day', 'category', self::NOW + 4 * DAYSECS, ['categoryid' => $course->category]);
        $this->create_event('Foreign course event', 'course', self::NOW + 2 * DAYSECS, ['courseid' => $foreign->id]);
        $this->create_event('Foreign private note', 'user', self::NOW + 3 * DAYSECS, ['userid' => $stranger->id]);

        $calendar = $this->calendar($user);
        $this->assertStringStartsWith('BEGIN:VCALENDAR', $calendar);
        $this->assertStringContainsString('PRODID:-//Learnteq//NONSGML local_ltqcalendar//EN', $calendar);

        $this->assertStringContainsString('SUMMARY:Course meeting', $calendar);
        $this->assertStringContainsString('DTSTART:' . $this->ical_time(self::NOW + 2 * DAYSECS), $calendar);
        $this->assertStringContainsString('DTEND:' . $this->ical_time(self::NOW + 2 * DAYSECS + HOURSECS), $calendar);
        $this->assertStringContainsString('DTSTAMP:' . $this->ical_time(self::NOW), $calendar);
        $this->assertStringContainsString('LOCATION:Room 1', $calendar);
        $this->assertStringContainsString('CATEGORIES:ACC', $calendar);
        $this->assertStringContainsString('Bring your notes', $calendar);
        $this->assertStringContainsString('UID:' . $meeting->id . '@', $calendar);
        $this->assertStringContainsString('/calendar/view.php?view=day&time=' . (self::NOW + 2 * DAYSECS), $calendar);

        $this->assertStringContainsString('Balance sheet', $calendar);
        $this->assertStringContainsString('DTSTART:' . $this->ical_time(self::NOW + DAYSECS), $calendar);
        $this->assertStringContainsString('/mod/assign/view.php?id=' . $assign->cmid, $calendar);

        $this->assertStringContainsString('SUMMARY:Private note', $calendar);
        $this->assertStringContainsString('SUMMARY:Site day', $calendar);
        $this->assertStringContainsString('SUMMARY:Area day', $calendar);
        $this->assertStringNotContainsString('Foreign', $calendar);
    }

    /**
     * Without events the calendar is still a valid, empty calendar.
     */
    public function test_empty_calendar(): void {
        $user = $this->getDataGenerator()->create_user();
        $calendar = $this->calendar($user);
        $this->assertStringStartsWith('BEGIN:VCALENDAR', $calendar);
        $this->assertStringContainsString('VERSION:2.0', $calendar);
        $this->assertStringContainsString('END:VCALENDAR', $calendar);
        $this->assertStringNotContainsString('BEGIN:VEVENT', $calendar);
    }

    /**
     * Activities the person cannot see are missing, also when their event is still visible in the calendar table.
     */
    public function test_hidden_activity_is_missing(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_and_enrol($course, 'student');
        $generator->create_module('assign', [
            'course' => $course->id,
            'name' => 'Open task',
            'duedate' => self::NOW + DAYSECS,
        ]);
        $hidden = $generator->create_module('assign', [
            'course' => $course->id,
            'name' => 'Secret task',
            'duedate' => self::NOW + DAYSECS,
        ]);
        // Hide the activity in the course table only, so that the calendar event itself stays visible.
        $DB->set_field('course_modules', 'visible', 0, ['id' => $hidden->cmid]);
        rebuild_course_cache($course->id, true);

        $calendar = $this->calendar($user);
        $this->assertStringContainsString('Open task', $calendar);
        $this->assertStringNotContainsString('Secret task', $calendar);
    }

    /**
     * The period follows the settings of the core for the export range.
     */
    public function test_period(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->create_event('Recent', 'user', self::NOW - 2 * DAYSECS, ['userid' => $user->id]);
        $this->create_event('Long ago', 'user', self::NOW - 20 * DAYSECS, ['userid' => $user->id]);
        $this->create_event('Next month', 'user', self::NOW + 30 * DAYSECS, ['userid' => $user->id]);
        $this->create_event('Far future', 'user', self::NOW + 400 * DAYSECS, ['userid' => $user->id]);

        set_config('calendar_exportlookback', 5);
        set_config('calendar_exportlookahead', 365);
        $this->assertSame([self::NOW - 5 * DAYSECS, self::NOW + 365 * DAYSECS], feed::period());
        $calendar = $this->calendar($user);
        $this->assertStringContainsString('SUMMARY:Recent', $calendar);
        $this->assertStringContainsString('SUMMARY:Next month', $calendar);
        $this->assertStringNotContainsString('Long ago', $calendar);
        $this->assertStringNotContainsString('Far future', $calendar);

        set_config('calendar_exportlookback', 30);
        set_config('calendar_exportlookahead', 500);
        $calendar = $this->calendar($user);
        $this->assertStringContainsString('SUMMARY:Long ago', $calendar);
        $this->assertStringContainsString('SUMMARY:Far future', $calendar);
    }

    /**
     * The calendar is only built for the current user.
     */
    public function test_build_needs_the_current_user(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $this->expectException(\coding_exception::class);
        feed::build($user);
    }

    /**
     * A valid key leads to the person and stores the retrieval; after the replacement the old key leads nowhere (AK3).
     */
    public function test_resolve_user(): void {
        $user = $this->getDataGenerator()->create_user();
        $old = token::reset((int) $user->id);
        $this->set_time(MINSECS);

        $this->assertSame((int) $user->id, (int) feed::resolve_user($old)->id);
        $this->assertSame(self::NOW + MINSECS, (int) token::get((int) $user->id)->timelastused);

        $new = token::reset((int) $user->id);
        $this->assertNull(feed::resolve_user($old));
        $this->assertSame((int) $user->id, (int) feed::resolve_user($new)->id);
        $this->assertNull(feed::resolve_user(''));
        $this->assertNull(feed::resolve_user('not-a-key'));
    }

    /**
     * Accounts that cannot log in get no data, and the retrieval is not stored.
     *
     * @param string $field Field of the user record.
     * @param string|int $value Value that locks the account.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('locked_account_provider')]
    public function test_resolve_user_refuses_locked_accounts(string $field, string|int $value): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);
        $DB->set_field('user', $field, $value, ['id' => $user->id]);

        $this->assertNull(feed::resolve_user($key));
        $this->assertSame(0, (int) token::get((int) $user->id)->timelastused);
    }

    /**
     * Fields that lock an account.
     *
     * @return array
     */
    public static function locked_account_provider(): array {
        return [
            'suspended' => ['suspended', 1],
            'deleted' => ['deleted', 1],
            'not confirmed' => ['confirmed', 0],
            'nologin' => ['auth', 'nologin'],
            'authentication plugin switched off' => ['auth', 'db'],
        ];
    }

    /**
     * With the feature switched off every address delivers nothing; switched on again the same address works.
     */
    public function test_resolve_user_with_feature_off(): void {
        $user = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);

        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertNull(feed::resolve_user($key));
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), true);
        $this->assertSame((int) $user->id, (int) feed::resolve_user($key)->id);
    }

    /**
     * Without the capability the address delivers nothing.
     */
    public function test_resolve_user_without_capability(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $key = token::reset((int) $user->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        assign_capability(access::CAPABILITY, CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);

        $this->assertNull(feed::resolve_user($key));
    }
}
