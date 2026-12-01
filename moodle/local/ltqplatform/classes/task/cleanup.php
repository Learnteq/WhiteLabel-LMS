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

namespace local_ltqplatform\task;

use local_ltqplatform\local\compat;
use local_ltqplatform\local\reservations;

/**
 * Delete data after the retention periods of 07, section 5: exam registrations 90 days after the end of the exam,
 * cleared warning levels after one year, registrations of course modules that no longer exist.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /** @var int Retention of exam registrations after the end of the exam, in seconds. */
    public const RESERVATION_RETENTION = 90 * DAYSECS;

    /** @var int Retention of cleared warning levels, in seconds. */
    public const LIMIT_RETENTION = 365 * DAYSECS;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_cleanup', 'local_ltqplatform');
    }

    /**
     * Run the task.
     *
     * @return void
     */
    public function execute() {
        global $DB;
        $now = compat::now();
        $expired = $DB->get_records_select(
            reservations::TABLE,
            'timestart + duration * 60 < :cutoff',
            ['cutoff' => $now - self::RESERVATION_RETENTION],
            '',
            'id, cmid'
        );
        $orphans = $DB->get_fieldset_sql('SELECT r.cmid
                                            FROM {' . reservations::TABLE . '} r
                                       LEFT JOIN {course_modules} cm ON cm.id = r.cmid
                                           WHERE cm.id IS NULL');
        $deleted = reservations::delete_for_cms(array_column($expired, 'cmid'), false)
            + reservations::delete_for_cms(array_diff($orphans, array_column($expired, 'cmid')));
        $limits = $DB->count_records_select(
            'local_ltqplatform_limit',
            'timecleared > 0 AND timecleared < :cutoff',
            ['cutoff' => $now - self::LIMIT_RETENTION]
        );
        $DB->delete_records_select(
            'local_ltqplatform_limit',
            'timecleared > 0 AND timecleared < :cutoff',
            ['cutoff' => $now - self::LIMIT_RETENTION]
        );
        mtrace("Exam registrations deleted: {$deleted}. Cleared warning levels deleted: {$limits}.");
    }
}
