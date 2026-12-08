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
 * Scheduled task: hourly backstop for all ways without an event (LDAP synchronisation, direct writes, a changed user
 * name of a line manager). Removes the assignments of suspended line managers always (decision D4), removes all
 * derived assignments with the key relations off (QA-TV0.1.0-002) and derives all line managers with the key on.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_relations extends \core\task\scheduled_task {
    /** @var int Seconds after which a run stops; the next run continues after the last person (QA-TV0.1.0-014). */
    public const TIME_LIMIT = 1800;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:sync', 'local_ltqteamview');
    }

    /**
     * Run the synchronisation.
     *
     * @return void
     */
    public function execute() {
        if (!compat::relations_enabled()) {
            $revoked = relations::revoke_suspended();
            $removed = relations::remove_derived();
            mtrace("local_ltqteamview: relations off, revoked: {$revoked}, derived removed: {$removed}");
            return;
        }
        $stats = relations::derive_all(self::TIME_LIMIT);
        mtrace("local_ltqteamview: persons: {$stats['persons']}, added: {$stats['added']}, removed: {$stats['removed']}, "
            . "revoked: {$stats['revoked']}" . ($stats['complete'] ? '' : ', stopped at the time limit'));
    }
}
