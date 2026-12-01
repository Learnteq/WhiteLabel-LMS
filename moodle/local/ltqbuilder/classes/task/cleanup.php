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

namespace local_ltqbuilder\task;

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;

/**
 * Remove old revisions (US-E13-007 AK4), copies of media no revision references any more, and expired edit locks.
 *
 * The task runs whether the feature flag is on or off: locks hold personal data until they expire and revisions
 * follow the retention rules even if the builder was switched off after use (QA-B0.1.0-017).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskcleanup', 'local_ltqbuilder');
    }

    /**
     * Run the task.
     *
     * @return void
     */
    public function execute() {
        $now = time();
        $revisions = 0;
        foreach (page::get_records() as $page) {
            $revisions += page_manager::apply_retention($page, $now);
        }
        $locks = page_manager::delete_expired_locks($now);
        mtrace("Deleted {$revisions} revisions and {$locks} expired locks.");
    }
}
