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

namespace block_ltqnext\local;

/**
 * User preferences of the block (privacy pattern P1): collapsed list of further activities and their number.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preferences {
    /** @var string Preference: list of further activities collapsed (1) or expanded (0). */
    public const COLLAPSED = 'block_ltqnext_collapsed';

    /** @var string Preference: number of further activities below the first one. */
    public const COUNT = 'block_ltqnext_count';

    /** @var int[] Allowed numbers of further activities. */
    public const COUNTS = [1, 3, 5, 10];

    /** @var int Number of further activities without a preference. */
    public const DEFAULT_COUNT = 3;

    /**
     * Definitions for the user preference API of the core (callback user_preferences in lib.php).
     *
     * @return array
     */
    public static function definitions(): array {
        return [
            self::COLLAPSED => [
                'type' => PARAM_INT,
                'null' => NULL_NOT_ALLOWED,
                'default' => 0,
                'choices' => [0, 1],
                'permissioncallback' => [\core_user::class, 'is_current_user'],
            ],
            self::COUNT => [
                'type' => PARAM_INT,
                'null' => NULL_NOT_ALLOWED,
                'default' => self::DEFAULT_COUNT,
                'choices' => self::COUNTS,
                'permissioncallback' => [\core_user::class, 'is_current_user'],
            ],
        ];
    }

    /**
     * Whether the list of further activities is collapsed for a person.
     *
     * @param int|null $userid Person, the current one if null.
     * @return bool
     */
    public static function is_collapsed(?int $userid = null): bool {
        return (int) get_user_preferences(self::COLLAPSED, 0, $userid) === 1;
    }

    /**
     * Number of further activities for a person; invalid stored values fall back to the default.
     *
     * @param int|null $userid Person, the current one if null.
     * @return int
     */
    public static function get_count(?int $userid = null): int {
        $count = (int) get_user_preferences(self::COUNT, self::DEFAULT_COUNT, $userid);
        return in_array($count, self::COUNTS, true) ? $count : self::DEFAULT_COUNT;
    }

    /**
     * Store the collapsed state of the current person.
     *
     * @param bool $collapsed Collapsed or expanded.
     * @return void
     */
    public static function set_collapsed(bool $collapsed): void {
        set_user_preference(self::COLLAPSED, $collapsed ? 1 : 0);
    }

    /**
     * Store the number of further activities of the current person.
     *
     * @param int $count One of COUNTS.
     * @return void
     * @throws \invalid_parameter_exception For a number outside of COUNTS.
     */
    public static function set_count(int $count): void {
        if (!in_array($count, self::COUNTS, true)) {
            throw new \invalid_parameter_exception('Invalid number of further activities.');
        }
        set_user_preference(self::COUNT, $count);
    }

    /**
     * Stored preferences of a person including target dates and milestones (see goals), indexed by name; empty if
     * the person has none.
     *
     * @param int $userid Person.
     * @return array
     */
    public static function get_stored(int $userid): array {
        global $DB;
        [$select, $params] = self::name_select();
        $params['userid'] = $userid;
        $select = "userid = :userid AND {$select}";
        return $DB->get_records_select_menu('user_preferences', $select, $params, 'name', 'name, value');
    }

    /**
     * Delete the preferences of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function delete_for_user(int $userid): void {
        foreach (array_keys(self::get_stored($userid)) as $name) {
            unset_user_preference($name, $userid);
        }
    }

    /**
     * Delete the preferences of all persons (uninstallation).
     *
     * @return void
     */
    public static function delete_all(): void {
        global $DB;
        [$select, $params] = self::name_select();
        $DB->delete_records_select('user_preferences', $select, $params);
    }

    /**
     * SQL condition on the names of all preferences of the block.
     *
     * @return array Condition and named parameters.
     */
    private static function name_select(): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal([self::COLLAPSED, self::COUNT], SQL_PARAMS_NAMED);
        $conditions = ["name {$insql}"];
        foreach (['target' => goals::TARGET, 'milestone' => goals::MILESTONE] as $key => $prefix) {
            $conditions[] = $DB->sql_like('name', ':' . $key);
            $params[$key] = $DB->sql_like_escape($prefix) . '%';
        }
        return ['(' . implode(' OR ', $conditions) . ')', $params];
    }
}
