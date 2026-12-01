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

namespace local_ltqbuilder\local;

/**
 * Feature flag of the builder (ADR-0013): the key local_ltqbuilder, off by default.
 *
 * With the control console installed, the console decides. Without it, the setting local_ltqbuilder/enabled
 * decides. The privacy provider ignores the flag.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class feature {
    /** @var string Feature key. */
    public const KEY = 'local_ltqbuilder';

    /**
     * Whether the builder is enabled in a context.
     *
     * @param \context|null $context Context, the system context if null.
     * @return bool
     */
    public static function enabled(?\context $context = null): bool {
        if (self::uses_console()) {
            return \local_ltqconsole\api\features::enabled(self::KEY, $context ?? \context_system::instance());
        }
        return (bool) get_config('local_ltqbuilder', 'enabled');
    }

    /**
     * Whether the control console holds the flag.
     *
     * @return bool
     */
    public static function uses_console(): bool {
        return compat::has_console() && \local_ltqconsole\api\features::is_declared(self::KEY);
    }

    /**
     * Switch the builder on or off on instance level, through the console if installed.
     *
     * Capability checks are the duty of the caller.
     *
     * @param bool $enabled New state.
     * @return void
     */
    public static function set_enabled(bool $enabled): void {
        if (self::uses_console()) {
            \local_ltqconsole\api\features::set_state(self::KEY, \context_system::instance(), $enabled);
            return;
        }
        set_config('enabled', $enabled ? 1 : 0, 'local_ltqbuilder');
    }

    /**
     * Throw the defined web service error if the builder is disabled.
     *
     * @param \context $context Context.
     * @return void
     * @throws \moodle_exception featuredisabled
     */
    public static function require_enabled(\context $context): void {
        if (!self::enabled($context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqbuilder');
        }
    }
}
