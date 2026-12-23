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

namespace local_ltqaudit\reportbuilder\local\systemreports;

use core_reportbuilder\system_report;
use local_ltqaudit\local\auditors;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\seclog;
use local_ltqaudit\local\sources;

/**
 * Base class of a report source of the audit centre (US-E28-008). The sources implement initialise() with the
 * entities of the core report builder and register through local_ltqaudit\hook\report_sources.
 *
 * The access check is final: the core calls it on every path (page, paging, sorting, filters, download), so a source
 * cannot be opened without its declared capability. Report parameters come from the browser and are not trusted.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class source_report extends system_report {
    /**
     * Whether the current user may see the report. An access of an auditor is recorded once per request and report
     * (US-E25-001 AK3).
     *
     * @return bool
     */
    final protected function can_view(): bool {
        global $USER;
        // An access as auditor that has run out ends before the capability is checked (US-E25-001 AK2).
        auditors::expire((int) $USER->id);
        if (!sources::can_view(static::class)) {
            return false;
        }
        if (auditors::has_active((int) $USER->id)) {
            $cache = \core_cache\cache::make_from_params(\core_cache\store::MODE_REQUEST, 'local_ltqaudit', 'sourceviews');
            $key = sha1($USER->id . static::class);
            if (!$cache->get($key)) {
                seclog::record_access(catalogue::SOURCE_VIEWED, ['report' => static::class]);
                $cache->set($key, 1);
            }
        }
        return true;
    }
}
