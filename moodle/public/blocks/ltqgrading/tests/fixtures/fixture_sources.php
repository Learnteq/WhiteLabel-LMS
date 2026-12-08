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

namespace block_ltqgrading\tests;

use block_ltqgrading\hook\source_registration;

/**
 * Callbacks of the plugins of the tests for the hook source_registration.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fixture_sources {
    /**
     * Register the source for pages and a second source for assignments, which is skipped.
     *
     * @param source_registration $hook Hook.
     * @return void
     */
    public static function register(source_registration $hook): void {
        $hook->add_source(new page_source());
        $hook->add_source(new \block_ltqgrading\local\source\assign());
    }

    /**
     * A callback that fails; the registry continues with the other callbacks.
     *
     * @param source_registration $hook Hook.
     * @return void
     */
    public static function broken(source_registration $hook): void {
        throw new \coding_exception('Broken source callback');
    }
}
