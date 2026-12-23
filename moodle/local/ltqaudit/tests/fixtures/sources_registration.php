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

namespace local_ltqfixture;

/**
 * Hook callbacks of the test plugin local_ltqfixture.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registration {
    /** @var string An existing capability that stands for the capability of the test plugin. */
    public const CAPABILITY = 'moodle/site:configview';

    /**
     * Register a working and a broken source and two invalid ones.
     *
     * @param \local_ltqaudit\hook\report_sources $hook Hook.
     */
    public static function register(\local_ltqaudit\hook\report_sources $hook): void {
        $title = new \lang_string('user');
        $hook->add($title, reportbuilder\local\systemreports\users::class, self::CAPABILITY);
        $hook->add($title, reportbuilder\local\systemreports\broken::class, self::CAPABILITY);
        $long = reportbuilder\local\systemreports\users_with_a_class_name_that_is_longer_than_the_security_log_accepts::class;
        $hook->add($title, $long, self::CAPABILITY);
        $hook->add($title, reportbuilder\local\systemreports\nocapability::class);
        $hook->add($title, reportbuilder\local\systemreports\unknowncapability::class, 'local/ltqfixture:missing');
    }
}
