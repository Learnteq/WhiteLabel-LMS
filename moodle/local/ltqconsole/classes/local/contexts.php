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

namespace local_ltqconsole\local;

/**
 * Helpers for contexts in which feature flags can be stored.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contexts {
    /**
     * Context for a context id, the system context for 0.
     *
     * Only system, category and course contexts are accepted.
     *
     * @param int $contextid Context id or 0.
     * @return \context
     * @throws \invalid_parameter_exception If the context does not exist or has another level.
     */
    public static function get_flag_context(int $contextid): \context {
        if ($contextid === 0) {
            return \context_system::instance();
        }
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context) {
            throw new \invalid_parameter_exception('Context does not exist');
        }
        if (!in_array($context->contextlevel, declaration::LEVELS, true)) {
            throw new \invalid_parameter_exception('Feature flags can only be set on system, category or course level');
        }
        return $context;
    }

    /**
     * Readable state name of a stored value.
     *
     * @param bool|null $state Stored state.
     * @return string on, off or inherit.
     */
    public static function state_name(?bool $state): string {
        return $state === null ? 'inherit' : ($state ? 'on' : 'off');
    }

    /**
     * Stored value of a readable state name.
     *
     * @param string $name on, off or inherit.
     * @return bool|null
     * @throws \invalid_parameter_exception For other names.
     */
    public static function state_value(string $name): ?bool {
        return match ($name) {
            'on' => true,
            'off' => false,
            'inherit' => null,
            default => throw new \invalid_parameter_exception('State must be on, off or inherit'),
        };
    }
}
