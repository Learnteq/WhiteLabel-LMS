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

namespace local_ltqbuilder\persistent;

/**
 * Persistent of an installed starter site (US-E12-007 AK3). Installation follows in a later increment; the table
 * and the privacy declaration exist from the start.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class starter extends \core\persistent {
    /** @var string Table name. */
    public const TABLE = 'local_ltqbuilder_starter';

    /**
     * Property definitions.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'starterkey' => ['type' => PARAM_ALPHANUMEXT],
            'version' => ['type' => PARAM_RAW_TRIMMED],
            'manifest' => ['type' => PARAM_RAW],
            'installedat' => ['type' => PARAM_INT],
        ];
    }
}
