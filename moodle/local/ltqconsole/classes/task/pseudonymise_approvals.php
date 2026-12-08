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

namespace local_ltqconsole\task;

use local_ltqconsole\api\lifecycle;

/**
 * Pseudonymise approvals revoked longer than the retention period ago (pattern P5, 05 section 9.3: approvals until
 * revocation plus three years, then pseudonym; QA-C0.1.1-002).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pseudonymise_approvals extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:pseudonymiseapprovals', 'local_ltqconsole');
    }

    /**
     * Run the task. It runs independent of every feature key, because it only removes a reference to a person.
     *
     * @return void
     */
    public function execute() {
        $count = lifecycle::pseudonymise_revoked(time());
        mtrace(get_string('task:pseudonymiseapprovals:result', 'local_ltqconsole', $count));
    }
}
