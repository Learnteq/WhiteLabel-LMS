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

namespace local_ltqcompliance\tests;

/**
 * Stand-in for \local_ltqteamview\api\relations in unit tests that run without local_ltqteamview: a fixed map from
 * line managers to members.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class relations_fixture {
    /** @var array Line manager to list of members. */
    public static array $teams = [];

    /** @var array Line manager to list of members hidden from the manager (viewmember prohibited). */
    public static array $hidden = [];

    /**
     * Line managers of a person.
     *
     * @param int $userid Person.
     * @return int[]
     */
    public static function managers_of(int $userid): array {
        $result = [];
        foreach (self::$teams as $managerid => $members) {
            if (in_array($userid, $members, true)) {
                $result[] = (int) $managerid;
            }
        }
        return $result;
    }

    /**
     * Members of a team.
     *
     * @param int $managerid Line manager.
     * @return int[]
     */
    public static function members_of(int $managerid): array {
        return self::$teams[$managerid] ?? [];
    }

    /**
     * Line managers of a person who may see the person.
     *
     * @param int $userid Person.
     * @return int[]
     */
    public static function visible_managers_of(int $userid): array {
        return array_values(array_filter(
            self::managers_of($userid),
            fn(int $managerid) => !in_array($userid, self::$hidden[$managerid] ?? [], true)
        ));
    }

    /**
     * Members of a team that the line manager may see.
     *
     * @param int $managerid Line manager.
     * @return int[]
     */
    public static function visible_members_of(int $managerid): array {
        return array_values(array_diff(self::members_of($managerid), self::$hidden[$managerid] ?? []));
    }

    /**
     * The source is safe.
     *
     * @return bool
     */
    public static function source_safe(): bool {
        return true;
    }

    /**
     * No problem of the source.
     *
     * @return string
     */
    public static function source_problem(): string {
        return '';
    }

    /**
     * Number of assignments in the map.
     *
     * @param bool $derived Derived or manual; the map counts as manual.
     * @return int
     */
    public static function count_assignments(bool $derived): int {
        return $derived ? 0 : array_sum(array_map('count', self::$teams));
    }
}
