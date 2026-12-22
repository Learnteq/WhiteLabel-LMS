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

/**
 * Calendar of a person in the iCalendar format for a subscription (US-E09-003 AK2).
 *
 * The events come from the calendar API of the core with the same selection as the export of the core for "all
 * events": events of the person, of their groups, of their courses, of the categories and of the site. Activities the
 * person cannot see are left out. Each event carries a link in its description, because calendar applications show
 * the description everywhere, while the URL property of the iCalendar library of the core rejects https addresses.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class feed {
    /** @var int Days into the past when the site sets no value (default of the core). */
    private const DEFAULT_LOOKBACK = 5;

    /** @var int Days into the future when the site sets no value (default of the core). */
    private const DEFAULT_LOOKAHEAD = 365;

    /**
     * Person that belongs to a subscription key, if the key is valid and the person may retrieve the calendar. A
     * successful call stores the time of the retrieval.
     *
     * @param string $key Key from the subscription address.
     * @return \stdClass|null Record of the person, null if the address delivers no data.
     */
    public static function resolve_user(string $key): ?\stdClass {
        $record = token::find($key);
        if (!$record) {
            return null;
        }
        $user = \core_user::get_user($record->userid);
        if (!$user || !access::can_retrieve($user)) {
            return null;
        }
        token::mark_used($record);
        return $user;
    }

    /**
     * Start and end of the exported period, from the settings of the core for the custom export range.
     *
     * @return int[] Start and end as Unix time.
     */
    public static function period(): array {
        global $CFG;
        $now = compat::now();
        $lookback = max(0, (int) ($CFG->calendar_exportlookback ?? self::DEFAULT_LOOKBACK));
        $lookahead = max(1, (int) ($CFG->calendar_exportlookahead ?? self::DEFAULT_LOOKAHEAD));
        return [$now - $lookback * DAYSECS, $now + $lookahead * DAYSECS];
    }

    /**
     * Build the calendar of a person. The person must be the current user, because the calendar API and the text
     * filters of the core check access for the current user.
     *
     * @param \stdClass $user Record of the person.
     * @return string Calendar in the iCalendar format.
     * @throws \coding_exception If the person is not the current user.
     */
    public static function build(\stdClass $user): string {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/calendar/lib.php');
        require_once($CFG->libdir . '/bennu/bennu.inc.php');

        if ((int) $USER->id !== (int) $user->id) {
            throw new \coding_exception('feed::build() needs the person as the current user.');
        }

        [$timestart, $timeend] = self::period();
        $courses = enrol_get_users_courses($user->id, true, 'id, visible, shortname');
        $groups = [];
        foreach ($courses as $course) {
            $groups = array_merge($groups, array_keys(groups_get_all_groups($course->id, $user->id)));
        }
        $courses[SITEID] = (object) ['shortname' => get_string('siteevents', 'calendar')];

        // Same call as the export of the core for "all events".
        $events = calendar_get_legacy_events(
            $timestart,
            $timeend,
            $user->id,
            $groups ?: false,
            array_keys($courses),
            false,
            true,
            true,
            // True as in the export of the core: a number would be read as a category id and, as 0, would match
            // the personal events of every person.
            true
        );

        $host = preg_replace('#^https?://#', '', $CFG->wwwroot);
        $stamp = \Bennu::timestamp_to_datetime(compat::now());
        $ical = new \iCalendar();
        $ical->add_property('method', 'PUBLISH');
        $ical->add_property('prodid', '-//Learnteq//NONSGML local_ltqcalendar//EN');

        foreach ($events as $event) {
            if ($event->timeduration < 0) {
                continue;
            }
            $link = new \moodle_url('/calendar/view.php', ['view' => 'day', 'time' => $event->timestart]);
            if (!empty($event->modulename)) {
                $instances = get_fast_modinfo($event->courseid, $user->id)->get_instances_of($event->modulename);
                $cm = $instances[$event->instance] ?? null;
                if (!$cm || !$cm->uservisible) {
                    continue;
                }
                $link = $cm->url ?? new \moodle_url('/course/view.php', ['id' => $event->courseid]);
            }

            $calendarevent = new \calendar_event($event);
            $entry = new \iCalendar_event();
            $entry->add_property('uid', $event->id . '@' . $host);
            $entry->add_property(
                'summary',
                format_string($event->name, true, ['context' => $calendarevent->context])
            );
            $description = format_text(
                $calendarevent->description,
                $calendarevent->format,
                ['context' => $calendarevent->context]
            );
            $description = trim(html_to_text($description, 0));
            $entry->add_property(
                'description',
                ($description === '' ? '' : $description . "\n\n") . $link->out(false)
            );
            $entry->add_property('class', 'PUBLIC');
            $entry->add_property('last-modified', \Bennu::timestamp_to_datetime($event->timemodified));
            if (!empty($event->location)) {
                $entry->add_property('location', $event->location);
            }
            $entry->add_property('dtstamp', $stamp);
            // Times in UTC, so that every calendar application shows them in the time zone of the device.
            $entry->add_property('dtstart', \Bennu::timestamp_to_datetime($event->timestart));
            $entry->add_property('dtend', \Bennu::timestamp_to_datetime($event->timestart + $event->timeduration));
            if (!empty($event->courseid) && isset($courses[$event->courseid])) {
                $entry->add_property('categories', format_string(
                    $courses[$event->courseid]->shortname,
                    true,
                    ['context' => \context_course::instance($event->courseid)]
                ));
            }
            $ical->add_component($entry);
        }

        return (string) $ical->serialize();
    }
}
