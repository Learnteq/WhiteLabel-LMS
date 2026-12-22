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

namespace local_ltqconsole;

use local_ltqconsole\api\lifecycle;

/**
 * Event observers that keep flag entries consistent with the context tree.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Remove flag entries of a deleted course or category.
     *
     * @param \core\event\base $event Course or category deletion event.
     * @return void
     */
    public static function context_deleted(\core\event\base $event): void {
        lifecycle::purge_context((int) $event->contextid);
    }

    /**
     * Forget the index of the settings search when a feature key was switched: modules add, remove and hide
     * pages of the administration with their key (US-E14-002 AK4).
     *
     * @param \core\event\base $event Event feature_state_updated.
     * @return void
     */
    public static function feature_state_updated(\core\event\base $event): void {
        \local_ltqconsole\local\settings_index::reset();
    }
}
