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

namespace local_ltqcompliance\event;

/**
 * Common base of the events about rules (07, section 7.2). other contains only the ID number of the rule and, for
 * changes, the names of the changed fields.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class rule_base extends \core\event\base {
    /**
     * Object table and education level.
     *
     * @return void
     */
    protected function init() {
        $this->data['objecttable'] = 'local_ltqcompliance_rule';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Link to the rule.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqcompliance/edit.php', ['id' => $this->objectid]);
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If the ID number of the rule is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['ruleidnumber'])) {
            throw new \coding_exception('The other value ruleidnumber must be set.');
        }
    }

    /**
     * Mapping of the object for restore and log export.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqcompliance_rule', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of other: no ids.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
