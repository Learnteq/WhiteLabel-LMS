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

namespace local_ltqfixture\builder;

use local_ltqbuilder\hook\block_registration;

/**
 * Hook callbacks of the test plugin local_ltqfixture.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registration {
    /**
     * Register the block types of the test plugin.
     *
     * @param block_registration $hook The hook.
     * @return void
     */
    public static function register(block_registration $hook): void {
        $hook->add_block_type(new quote());
        $hook->add_block_type(new media());
        $hook->add_block_type(new loginform());
    }

    /**
     * Registrations that must be rejected: a name of another component and a duplicate of a builder type.
     *
     * @param block_registration $hook The hook.
     * @return void
     */
    public static function register_invalid(block_registration $hook): void {
        $hook->add_block_type(new invalid_prefix());
        $hook->add_block_type(new quote());
        $hook->add_block_type(new quote());
    }

    /**
     * Register a type that relies on its cleaning, as a plugin installed after publication would.
     *
     * @param block_registration $hook The hook.
     * @return void
     */
    public static function register_late(block_registration $hook): void {
        $hook->add_block_type(new richquote());
    }

    /**
     * A callback that fails after registering one type.
     *
     * @param block_registration $hook The hook.
     * @return void
     */
    public static function register_broken(block_registration $hook): void {
        $hook->add_block_type(new quote());
        throw new \coding_exception('Broken registration');
    }
}
