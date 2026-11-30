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

namespace local_ltqconsole\event;

/**
 * Contract for documented events of the suite (ADR-0024, decision 4).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface documented {
    /**
     * JSON Schema (draft 2020-12) of the `other` property as PHP array.
     *
     * @return array
     */
    public static function get_other_schema(): array;

    /**
     * Catalogue information: personaldata (bool), auditcategory (string), since (string).
     *
     * @return array
     */
    public static function get_catalog_info(): array;
}
