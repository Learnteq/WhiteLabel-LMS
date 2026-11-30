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

namespace local_ltqconsole;

use local_ltqconsole\hook\feature_registration;

/**
 * Test fixture that declares feature keys like a subject plugin would.
 *
 * The keys belong to the fictitious component local_ltqfixture. Its records are kept
 * in the table ltqfixture_item that tests create when they need stored data.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class feature_fixture {
    /** @var string Table of the fixture records. */
    public const TABLE = 'ltqfixture_item';

    /**
     * Hook callback that declares the fixture keys.
     *
     * @param feature_registration $hook Registration hook.
     * @return void
     */
    public static function register(feature_registration $hook): void {
        $hook->add_feature(
            'local_ltqfixture:reports',
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            datacounter: [self::class, 'count_items'],
        );
        $hook->add_feature(
            'local_ltqfixture:badges',
            default: false,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            dependencies: ['local_ltqfixture:reports'],
        );
        $hook->add_feature(
            'local_ltqfixture:teamview',
            default: false,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT],
            requiresapproval: true,
        );
        $hook->add_feature(
            'local_ltqfixture:dashboard',
            default: true,
            levels: [CONTEXT_SYSTEM],
        );
    }

    /**
     * Hook callback that fails, used to test the error boundary.
     *
     * @param feature_registration $hook Registration hook.
     * @return void
     */
    public static function register_broken(feature_registration $hook): void {
        $hook->add_feature('local_ltqbroken:first', default: true);
        throw new \coding_exception('Broken registration');
    }

    /**
     * Hook callback that declares two keys depending on each other.
     *
     * @param feature_registration $hook Registration hook.
     * @return void
     */
    public static function register_cycle(feature_registration $hook): void {
        $hook->add_feature('local_ltqcycle:first', default: true, dependencies: ['local_ltqcycle:second']);
        $hook->add_feature('local_ltqcycle:second', default: true, dependencies: ['local_ltqcycle:first']);
    }

    /**
     * Hook callback that declares a key depending on a key of a plugin that is not installed.
     *
     * @param feature_registration $hook Registration hook.
     * @return void
     */
    public static function register_optional(feature_registration $hook): void {
        $hook->add_feature('local_ltqoptional:thing', default: true, dependencies: ['local_ltqmissing:other']);
    }

    /**
     * Hook callback of the component local_ltqconsole that uses an existing string as title.
     *
     * Tests replace the string with markup to check the escaping.
     *
     * @param feature_registration $hook Registration hook.
     * @return void
     */
    public static function register_markup(feature_registration $hook): void {
        $hook->add_feature('local_ltqconsole:markup', default: true, title: 'console');
    }

    /**
     * Number of fixture records, used by the deactivation dialog.
     *
     * @param \context $context Context the count refers to.
     * @return int
     */
    public static function count_items(\context $context): int {
        global $DB;
        if (!$DB->get_manager()->table_exists(self::TABLE)) {
            return 0;
        }
        return $DB->count_records(self::TABLE);
    }
}
