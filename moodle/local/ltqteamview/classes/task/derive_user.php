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

namespace local_ltqteamview\task;

use local_ltqteamview\api\relations;
use local_ltqteamview\local\compat;

/**
 * Adhoc task: derive the line manager of one person from the profile field (US-E16-014 AK1). Queued by the observers
 * of user_created, user_updated and user_loggedin; duplicates are merged by the core.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class derive_user extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:derive', 'local_ltqteamview');
    }

    /**
     * Derive the line manager; does nothing with the key relations off.
     *
     * @return void
     */
    public function execute() {
        if (!compat::relations_enabled()) {
            return;
        }
        $userid = (int) ($this->get_custom_data()->userid ?? 0);
        if ($userid > 0) {
            relations::derive($userid);
        }
    }
}
