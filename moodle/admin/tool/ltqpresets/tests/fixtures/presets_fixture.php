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

namespace tool_ltqpresets;

use tool_ltqpresets\hook\offonly_registration;

/**
 * Test fixture: declares feature keys like a subject plugin and registers a function that presets may only switch off.
 *
 * The keys belong to the fictitious component local_ltqpfixture.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class presets_fixture {
    /**
     * Declare the fixture keys through the hook of the control console.
     *
     * @param object $hook Hook \local_ltqconsole\hook\feature_registration.
     * @return void
     */
    public static function declare_features(object $hook): void {
        $hook->add_feature('local_ltqpfixture', default: false, levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE]);
        $hook->add_feature(
            'local_ltqpfixture:reports',
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE]
        );
        $hook->add_feature('local_ltqpfixture:teamview', levels: [CONTEXT_SYSTEM], requiresapproval: true);
        $hook->add_feature('local_ltqpfixture:assistant', default: false, levels: [CONTEXT_SYSTEM]);
    }

    /**
     * Register a function that presets may only switch off.
     *
     * @param offonly_registration $hook Hook.
     * @return void
     */
    public static function register_offonly(offonly_registration $hook): void {
        $hook->add_offonly('local_ltqpfixture:assistant');
    }

    /**
     * A callback that fails, to check that the engine then switches nothing on.
     *
     * @param offonly_registration $hook Hook.
     * @return void
     * @throws \coding_exception Always.
     */
    public static function register_broken(offonly_registration $hook): void {
        throw new \coding_exception('Broken registration');
    }
}
