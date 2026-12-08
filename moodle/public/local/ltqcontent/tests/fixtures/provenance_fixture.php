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

namespace local_ltqcontent\tests;

/**
 * Callbacks of a plugin that contributes values to the list of origins.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provenance_fixture {
    /**
     * Add a valid value, an invalid one, a duplicate and one that tries to replace a fixed value.
     *
     * @param \local_ltqcontent\hook\provenance_values $hook Hook.
     * @return void
     */
    public static function register(\local_ltqcontent\hook\provenance_values $hook): void {
        $hook->add_value('converted', 'pluginname', displayed: true, requiresreview: false);
        $hook->add_value('Invalid Value', 'pluginname');
        $hook->add_value('converted', 'pluginname');
        $hook->add_value('manual', 'pluginname', displayed: true);
    }

    /**
     * A callback that fails.
     *
     * @param \local_ltqcontent\hook\provenance_values $hook Hook.
     * @return void
     * @throws \coding_exception Always.
     */
    public static function broken(\local_ltqcontent\hook\provenance_values $hook): void {
        throw new \coding_exception('broken');
    }
}
