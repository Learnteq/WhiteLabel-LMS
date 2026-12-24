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

namespace theme_ltq;

use theme_ltq\hook\region_extend;

/**
 * Test fixture that adds content to theme regions like a plugin would.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class region_fixture {
    /** @var string[] Regions seen by the callbacks. */
    public static array $seen = [];

    /**
     * Two contributions, the second with the higher priority.
     *
     * @param region_extend $hook The hook.
     * @return void
     */
    public static function fill(region_extend $hook): void {
        self::$seen[] = $hook->region;
        $url = new \moodle_url('/course/view.php');
        $hook->add('local_ltqfixture', 100, fn() => new \core\output\action_link($url, 'Fixture low'));
        $hook->add('local_ltqfixture', 200, fn() => new \core\output\action_link($url, 'Fixture high'));
    }

    /**
     * Contributions without output and failing contributions.
     *
     * @param region_extend $hook The hook.
     * @return void
     */
    public static function fill_broken(region_extend $hook): void {
        $hook->add('local_ltqbroken', 100, function () {
            throw new \coding_exception('Broken factory');
        });
        $hook->add('local_ltqempty', 100, fn() => null);
    }

    /**
     * A callback that fails itself.
     *
     * @param region_extend $hook The hook.
     * @return void
     */
    public static function fail(region_extend $hook): void {
        throw new \coding_exception('Broken region callback');
    }
}
