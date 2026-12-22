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

namespace local_ltqcalendar\tests;

use local_ltqcalendar\local\compat;

/**
 * Common set-up of the tests of local_ltqcalendar: a frozen clock and helpers for calendar events.
 *
 * The calendar API of the core selects events by the period the plugin passes, and the plugin takes the period from
 * the frozen clock. No test depends on the real time.
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class calendar_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Move the frozen clock.
     *
     * @param int $seconds Seconds after NOW.
     * @return void
     */
    protected function set_time(int $seconds): void {
        $this->mock_clock_with_frozen(self::NOW + $seconds);
    }

    /**
     * Create a calendar event as administrator, because the generator of the core checks the capability of the
     * current user. Tests set the person under test afterwards.
     *
     * @param string $name Name.
     * @param string $type Event type of the core: user, course or site.
     * @param int $timestart Start.
     * @param array $record Further fields, for example userid, courseid, timeduration, description, location.
     * @return \stdClass Properties of the event.
     */
    protected function create_event(string $name, string $type, int $timestart, array $record = []): \stdClass {
        $this->setAdminUser();
        return $this->getDataGenerator()->create_event($record + [
            'name' => $name,
            'eventtype' => $type,
            'timestart' => $timestart,
            'timeduration' => 0,
            'userid' => get_admin()->id,
            'courseid' => $type === 'site' ? SITEID : 0,
            'description' => '',
            'format' => FORMAT_HTML,
        ]);
    }

    /**
     * Undo the line folding of the iCalendar format, so that tests can search for whole values.
     *
     * @param string $calendar Calendar in the iCalendar format.
     * @return string
     */
    protected function unfold(string $calendar): string {
        return preg_replace('/\r\n[\t ]/', '', $calendar);
    }

    /**
     * Time as the iCalendar format writes it in UTC.
     *
     * @param int $time Unix time.
     * @return string
     */
    protected function ical_time(int $time): string {
        return gmdate('Ymd\THis\Z', $time);
    }
}
