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

use theme_ltq\hook\slot_content;

/**
 * Test fixture that fills theme slots like a builder plugin would.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class slot_fixture {
    /** @var string[] Slots seen by the callbacks. */
    public static array $seen = [];

    /**
     * Add a section to the front page slot.
     *
     * @param slot_content $hook The hook.
     * @return void
     */
    public static function fill(slot_content $hook): void {
        self::$seen[] = $hook->slot;
        if ($hook->slot === slot_content::FRONTPAGE) {
            $hook->add_content('<section aria-label="Fixture">Fixture content</section>', 'local_ltqfixture');
        }
    }

    /**
     * Fill the login slot around the output of the core, like the login block of the builder.
     *
     * @param slot_content $hook The hook.
     * @return void
     */
    public static function fill_login(slot_content $hook): void {
        self::$seen[] = $hook->slot;
        if ($hook->slot === slot_content::LOGIN) {
            $hook->add_content('<section aria-label="Welcome"><p>Before the form</p><div class="block">' . slot_content::CORE_MARKER
                . '</div><p>After the form</p></section>', 'local_ltqfixture');
        }
    }

    /**
     * Fill the login slot without the marker.
     *
     * @param slot_content $hook The hook.
     * @return void
     */
    public static function fill_login_plain(slot_content $hook): void {
        if ($hook->slot === slot_content::LOGIN) {
            $hook->add_content('<p>Notice</p>', 'local_ltqfixture');
        }
    }

    /**
     * Add a fragment with a higher priority.
     *
     * @param slot_content $hook The hook.
     * @return void
     */
    public static function fill_first(slot_content $hook): void {
        $hook->add_content('<p>First</p>', 'local_ltqfirst', 200);
    }

    /**
     * A callback that fails.
     *
     * @param slot_content $hook The hook.
     * @return void
     */
    public static function fail(slot_content $hook): void {
        throw new \coding_exception('Broken slot callback');
    }
}
