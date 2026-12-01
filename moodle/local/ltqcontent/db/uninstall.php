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

/**
 * Uninstallation of local_ltqcontent.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: custom reports built on the data source of this plugin and the
 * flags of the control console. The tables with metadata, origin and field profiles, the capabilities, the settings
 * and the external functions with the service are removed by the core. Only this uninstallation removes the values
 * of the origin field; the uninstallation of another plugin that set them leaves them in place (ADR-0005).
 *
 * @return bool
 */
function xmldb_local_ltqcontent_uninstall() {
    global $DB;
    $reports = $DB->get_fieldset_select('reportbuilder_report', 'id', 'source = :source', [
        'source' => \local_ltqcontent\reportbuilder\datasource\content_metadata::class,
    ]);
    foreach ($reports as $reportid) {
        try {
            \core_reportbuilder\local\helpers\report::delete_report((int) $reportid);
        } catch (\Throwable $e) {
            debugging('local_ltqcontent: report ' . $reportid . ' could not be deleted: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqcontent');
    }
    return true;
}
