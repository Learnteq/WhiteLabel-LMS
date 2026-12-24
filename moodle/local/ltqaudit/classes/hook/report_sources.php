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

namespace local_ltqaudit\hook;

use local_ltqaudit\reportbuilder\local\systemreports\source_report;

/**
 * Hook through which plugins register report sources for the audit centre (EP-11, US-E28-008).
 *
 * A source is a system report of the core report builder that extends source_report and lives in the namespace of the
 * registering component. Every registration declares a capability; without an existing capability it is rejected.
 *
 * Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add(
 *         new \lang_string('report_usage', 'local_ltqexample'),
 *         \local_ltqexample\reportbuilder\local\systemreports\usage::class,
 *         'local/ltqexample:view'
 *     );
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to register report sources for the audit centre.')]
#[\core\attribute\tags('local_ltqaudit', 'reportbuilder')]
final class report_sources {
    /** @var array[] Accepted sources, indexed by report class. */
    private array $sources = [];

    /** @var string Component of the callback that is currently executed. */
    private string $component = '';

    /**
     * Set the component whose callback is executed next. Called by the collector only.
     *
     * @param string $component Frankenstyle component name.
     * @return void
     */
    public function set_component(string $component): void {
        $this->component = $component;
    }

    /**
     * Register a report source. Invalid registrations are skipped with a debugging message, they never throw.
     *
     * @param \lang_string $title Title of the report.
     * @param string $report Class of the system report.
     * @param string $capability Capability in the system context that is required to see the report.
     * @param string|null $feature Feature key of the control console that must be on, null for none.
     * @return bool True if the source was accepted.
     */
    public function add(\lang_string $title, string $report, string $capability = '', ?string $feature = null): bool {
        $report = ltrim($report, '\\');
        $reason = null;
        try {
            if ($capability === '' || !get_capability_info($capability)) {
                $reason = 'no existing capability is declared';
            } else if (!str_starts_with($report, $this->component . '\\') || !is_subclass_of($report, source_report::class)) {
                $reason = 'the report must be a source_report of the component';
            }
        } catch (\Throwable $e) {
            $reason = $e->getMessage();
        }
        if ($reason !== null) {
            debugging("Report source '{$report}' of '{$this->component}' rejected: {$reason}", DEBUG_DEVELOPER);
            return false;
        }
        $this->sources[$report] = ['title' => $title, 'report' => $report, 'capability' => $capability,
            'feature' => $feature, 'component' => $this->component];
        return true;
    }

    /**
     * Accepted sources, indexed by report class.
     *
     * @return array[]
     */
    public function get_sources(): array {
        return $this->sources;
    }
}
