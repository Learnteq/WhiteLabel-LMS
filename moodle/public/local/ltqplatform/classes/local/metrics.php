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

/**
 * Platform metrics for tool_ltqmetrics (07, section 8.4; OP-7.M03), without any reference to persons or courses.
 *
 * - ltq_limit_usage_ratio{limit}: usage of every measured package limit as a ratio (1 is 100 percent).
 * - ltq_exam_reserved_participants{window_start}: confirmed exam participants of the next seven days, summed per
 *   full hour of the start; the label is the hour in ISO 8601 (UTC).
 *
 * The samples are plain arrays, so that they can be built and checked without tool_ltqmetrics. The hook callback
 * in db/hooks.php only runs if tool_ltqmetrics is installed.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class metrics {
    /** @var string Name of the limit metric. */
    public const USAGE = 'ltq_limit_usage_ratio';

    /** @var string Name of the exam metric. */
    public const EXAM = 'ltq_exam_reserved_participants';

    /** @var int Look-ahead of the exam metric in seconds. */
    public const EXAM_WINDOW = 7 * DAYSECS;

    /**
     * Add the samples to the hook of tool_ltqmetrics.
     *
     * @param \tool_ltqmetrics\hook\metrics_collection $hook Hook.
     * @return void
     */
    public static function collect(\tool_ltqmetrics\hook\metrics_collection $hook): void {
        foreach (self::samples($hook->now) as $sample) {
            $hook->gauge($sample['name'], $sample['help'], $sample['value'], $sample['labels']);
        }
    }

    /**
     * All samples.
     *
     * @param int $now Current time.
     * @return array List of arrays with name, help, value and labels.
     */
    public static function samples(int $now): array {
        $samples = [];
        if (compat::feature_enabled(banner::FEATURE)) {
            $snapshot = limits::snapshot();
            $usage = $snapshot['complete'] ? $snapshot['limits'] : limits::evaluate($now);
            foreach ($usage as $key => $state) {
                $samples[] = [
                    'name' => self::USAGE,
                    'help' => 'Usage of a package limit as a ratio, 1 is 100 percent.',
                    'value' => (float) $state['ratio'],
                    'labels' => ['limit' => (string) $key],
                ];
            }
        }
        foreach (self::reserved_participants($now) as $hour => $participants) {
            $samples[] = [
                'name' => self::EXAM,
                'help' => 'Confirmed exam participants of the next seven days per hour of the start.',
                'value' => $participants,
                'labels' => ['window_start' => gmdate('Y-m-d\TH:00:00\Z', $hour)],
            ];
        }
        return $samples;
    }

    /**
     * Confirmed participants per full hour of the start, for exams starting within the next seven days.
     *
     * @param int $now Current time.
     * @return array Start of the hour to participants, sorted by time.
     */
    public static function reserved_participants(int $now): array {
        global $DB;
        $records = $DB->get_records_select(
            reservations::TABLE,
            'status = :status AND timestart >= :from AND timestart < :to',
            ['status' => reservations::STATUS_CONFIRMED, 'from' => $now - ($now % HOURSECS), 'to' => $now + self::EXAM_WINDOW],
            '',
            'id, timestart, participants'
        );
        $hours = [];
        foreach ($records as $record) {
            $hour = (int) $record->timestart - ((int) $record->timestart % HOURSECS);
            $hours[$hour] = ($hours[$hour] ?? 0) + (int) $record->participants;
        }
        ksort($hours);
        return $hours;
    }
}
