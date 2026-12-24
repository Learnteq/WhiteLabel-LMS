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

namespace local_ltqaudit\local;

use core_reportbuilder\system_report_factory;
use local_ltqaudit\hook\report_sources;

/**
 * Report sources of the audit centre (US-E28-008): collects the registrations, checks who may see them and renders
 * each one on its own, so that a broken source never breaks the page.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sources {
    /**
     * All accepted registrations. Nothing is stored, so an uninstalled plugin disappears with its callback.
     *
     * @return array[] Indexed by report class, see report_sources::add().
     */
    public static function all(): array {
        $hook = new report_sources();
        foreach (\core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(report_sources::class) as $definition) {
            if (!empty($definition['disabled'])) {
                continue;
            }
            $component = (string) $definition['component'];
            $hook->set_component($component);
            try {
                call_user_func($definition['callback'], $hook);
            } catch (\Throwable $e) {
                self::log_failure($component, $e);
            }
        }
        return $hook->get_sources();
    }

    /**
     * Sources the current user may see.
     *
     * @return array[] Indexed by report class.
     */
    public static function visible(): array {
        return array_filter(self::all(), [self::class, 'allowed']);
    }

    /**
     * Whether the current user may see a report class. Access to the audit centre, the capability of the source and
     * the feature keys are all required.
     *
     * @param string $report Class of the system report.
     * @return bool
     */
    public static function can_view(string $report): bool {
        $source = self::all()[$report] ?? null;
        return $source !== null && self::allowed($source);
    }

    /**
     * Access check of one registration.
     *
     * @param array $source Registration.
     * @return bool
     */
    private static function allowed(array $source): bool {
        $context = \context_system::instance();
        return compat::feature_enabled()
            && compat::source_enabled($source['feature'])
            && has_capability(auditors::VIEW, $context)
            && has_capability($source['capability'], $context);
    }

    /**
     * HTML of one report. Any error of the source is logged with its name and replaced by a notice.
     *
     * @param array $source Registration, the current user must be allowed to see it.
     * @return string
     */
    public static function render(array $source): string {
        global $OUTPUT;
        $level = ob_get_level();
        try {
            $report = system_report_factory::create($source['report'], \context_system::instance());
            $report->require_can_view();
            return $report->output();
        } catch (\Throwable $e) {
            // The core renderer buffers the table; close what the failed report left open.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            self::log_failure($source['report'], $e);
            return $OUTPUT->notification(
                get_string('source:unavailable', 'local_ltqaudit'),
                \core\output\notification::NOTIFY_WARNING,
                false
            );
        }
    }

    /**
     * Log the failure of a source for the developer and in the server log.
     *
     * @param string $name Component or report class.
     * @param \Throwable $e Error.
     * @return void
     */
    private static function log_failure(string $name, \Throwable $e): void {
        $message = "local_ltqaudit: report source '{$name}' failed: " . get_class($e) . ': ' . $e->getMessage();
        debugging($message, DEBUG_DEVELOPER);
        if (!PHPUNIT_TEST) {
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Operators see it without debugging.
            error_log($message);
        }
    }
}
