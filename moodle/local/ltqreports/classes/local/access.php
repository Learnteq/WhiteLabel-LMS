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


namespace local_ltqreports\local;

use core_reportbuilder\permission;

/**
 * Who may create reports from templates.
 *
 * The plugin has no capability of its own: a report from a template is a custom report of the core, so the rules of
 * the core for creating custom reports apply (custom reports switched on, moodle/reportbuilder:edit or :editall).
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string[] Capabilities of the core that allow creating custom reports. */
    public const CAPABILITIES = ['moodle/reportbuilder:edit', 'moodle/reportbuilder:editall'];

    /**
     * Whether the feature is switched on.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return compat::feature_enabled(hook_callbacks::FEATURE);
    }

    /**
     * Whether the current person may create a report from a template.
     *
     * @return bool
     */
    public static function can_use(): bool {
        return self::enabled() && permission::can_create_report();
    }

    /**
     * Refuse when the feature is off or the person may not create custom reports.
     *
     * @return void
     * @throws \moodle_exception When the feature is switched off.
     * @throws \core_reportbuilder\exception\report_access_exception Without the permission of the core.
     */
    public static function require_use(): void {
        if (!self::enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        permission::require_can_create_report();
    }
}
