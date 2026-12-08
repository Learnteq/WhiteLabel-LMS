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

namespace local_ltqassessment\local;

/**
 * Texts that the plugin writes to the database for everybody (letters "passed" and "failed", names of the default
 * presets and rubric templates) are written in the default language of the site, not in the language of the person
 * who happens to apply the scheme or to install the plugin.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class site_language {
    /**
     * Run a call with the default language of the site and restore the language afterwards.
     *
     * @param callable $call Call.
     * @return mixed Result of the call.
     */
    public static function call(callable $call): mixed {
        global $CFG;
        $previous = force_current_language((string) ($CFG->lang ?? 'en'));
        try {
            return $call();
        } finally {
            force_current_language($previous);
        }
    }
}
