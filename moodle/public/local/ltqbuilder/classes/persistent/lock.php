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
 * Persistent of the edit lock of a page (US-E13-008 AK3).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lock extends \core\persistent {
    /** @var string Table name. */
    public const TABLE = 'local_ltqbuilder_lock';

    /**
     * Property definitions.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'pageid' => ['type' => PARAM_INT],
            'userid' => ['type' => PARAM_INT],
            'timeacquired' => ['type' => PARAM_INT],
            'timeexpires' => ['type' => PARAM_INT],
        ];
    }

    /**
     * Whether the lock is still valid.
     *
     * @param int|null $now Time to compare with, the current time if null.
     * @return bool
     */
    public function is_active(?int $now = null): bool {
        return (int) $this->get('timeexpires') > ($now ?? time());
    }
}
