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

use core_reportbuilder\datasource;
use core_reportbuilder\manager;
use core_reportbuilder\local\helpers\report as report_helper;

/**
 * Creates a custom report of the core from a template (US-E10-001 AK2).
 *
 * The result is an ordinary report of the report builder: its columns, conditions and filters can be edited, and the
 * template stays as it is. The plugin only remembers which template the report came from.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class creator {
    /** @var string Table with the origin of reports. */
    public const TABLE = 'local_ltqreports_origin';

    /**
     * Create a report from a template of the plugin, for the current person.
     *
     * @param string $key Key of the template.
     * @return int Id of the new report.
     * @throws \moodle_exception When the feature is off, the person may not create reports or the template is
     *         unknown or cannot be used on this site.
     */
    public static function create(string $key): int {
        access::require_use();
        $template = templates::get($key);
        if ($template === null) {
            throw new \moodle_exception('error_unknowntemplate', 'local_ltqreports');
        }
        return self::build($template, templates::name($template));
    }

    /**
     * Whether the report source of a template exists and is available on this site.
     *
     * @param array $template Definition.
     * @return bool
     */
    public static function available(array $template): bool {
        return manager::report_source_exists($template['source'], datasource::class)
            && manager::report_source_available($template['source']);
    }

    /**
     * Build a report from a definition. Does not check permissions; callers use create().
     *
     * A definition that does not fit the report source (unknown column, aggregation that the column does not allow)
     * leaves no report behind.
     *
     * @param array $template Definition as templates::normalise() returns it.
     * @param string $name Name of the report.
     * @return int Id of the new report.
     * @throws \moodle_exception When the report source is not available or the definition does not fit it.
     */
    public static function build(array $template, string $name): int {
        global $DB;
        if (!self::available($template)) {
            throw new \moodle_exception('error_sourceunavailable', 'local_ltqreports');
        }
        $report = report_helper::create_report((object) [
            'name' => $name,
            'source' => $template['source'],
        ], false);
        $reportid = (int) $report->get('id');
        try {
            foreach ($template['columns'] as $definition) {
                $column = report_helper::add_report_column($reportid, $definition['id']);
                if ($definition['aggregation'] !== null || $definition['heading'] !== null) {
                    if ($definition['aggregation'] !== null) {
                        self::require_aggregation($reportid, $definition['id'], $definition['aggregation']);
                        $column->set('aggregation', $definition['aggregation']);
                    }
                    if ($definition['heading'] !== null) {
                        $column->set('heading', get_string($definition['heading'], 'local_ltqreports'));
                    }
                    $column->update();
                }
                // Columns sort in the order of the template. Sorting is off for a new column.
                if ($definition['sort'] !== null) {
                    report_helper::toggle_report_column_sorting(
                        $reportid,
                        (int) $column->get('id'),
                        true,
                        $definition['sort'] === 'desc' ? SORT_DESC : SORT_ASC
                    );
                }
            }
            foreach ($template['conditions'] as $identifier) {
                report_helper::add_report_condition($reportid, $identifier);
            }
            foreach ($template['filters'] as $identifier) {
                report_helper::add_report_filter($reportid, $identifier);
            }
            if ($template['conditionvalues']) {
                // One call with all values: the core stores them as one document.
                manager::get_report_from_persistent($report)->set_condition_values($template['conditionvalues']);
            }
        } catch (\Throwable $e) {
            try {
                report_helper::delete_report($reportid);
            } catch (\Throwable $cleanup) {
                // The first error is the one to report, also when the clean-up fails.
                debugging('Report ' . $reportid . ' could not be removed: ' . $cleanup->getMessage(), DEBUG_DEVELOPER);
            }
            throw new \moodle_exception('error_templatebroken', 'local_ltqreports', '', $template['key'], $e->getMessage());
        }
        $DB->insert_record(self::TABLE, (object) [
            'reportid' => $reportid,
            'templatekey' => $template['key'],
            'templateversion' => $template['version'],
            'timecreated' => compat::now(),
        ]);
        return $reportid;
    }

    /**
     * Refuse an aggregation that the column does not allow: unknown, not fitting the type, or disabled for the
     * column. The check works on a copy, the column of the report source stays untouched.
     *
     * @param int $reportid Report.
     * @param string $identifier Column, for example user:username.
     * @param string $aggregation Short name of the aggregation, for example count.
     * @return void
     * @throws \coding_exception When the column does not allow the aggregation.
     */
    private static function require_aggregation(int $reportid, string $identifier, string $aggregation): void {
        $instance = manager::get_report_from_id($reportid)->get_column($identifier);
        if ($instance === null) {
            throw new \coding_exception('Unknown column ' . $identifier);
        }
        if (in_array($aggregation, $instance->get_disabled_aggregation(), true)) {
            throw new \coding_exception('Aggregation ' . $aggregation . ' is disabled for ' . $identifier);
        }
        // Throws for an unknown aggregation and for one that does not fit the type of the column.
        (clone $instance)->set_aggregation($aggregation);
    }

    /**
     * Number of existing reports by template.
     *
     * @return int[] Number indexed by key of the template.
     */
    public static function counts(): array {
        global $DB;
        $sql = "SELECT o.templatekey, COUNT(o.id) AS reports
                  FROM {" . self::TABLE . "} o
              GROUP BY o.templatekey";
        return array_map('intval', $DB->get_records_sql_menu($sql));
    }
}
