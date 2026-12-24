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

namespace local_ltqbuilder\external;

use core_external\external_api;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

/**
 * Shared steps of the web services: page, context, capability and feature flag.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base extends external_api {
    /**
     * Load a page and check context, capability and feature flag.
     *
     * @param int $pageid Page id.
     * @param string $capability Capability required in the context of the page.
     * @return page
     */
    protected static function require_page(int $pageid, string $capability): page {
        // The key exists on instance level only: check it before the page is loaded (US-E17-011 AK4).
        feature::require_enabled(\context_system::instance());
        $page = page_manager::get_page($pageid);
        $context = $page->get_context();
        self::validate_context($context);
        require_capability($capability, $context);
        feature::require_enabled($context);
        return $page;
    }

    /**
     * Return structure of a check result.
     *
     * @return external_single_structure
     */
    protected static function check_structure(): external_single_structure {
        return new external_single_structure([
            'errors' => new external_value(PARAM_INT, 'Number of errors'),
            'warnings' => new external_value(PARAM_INT, 'Number of warnings'),
            'passed' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Rule without findings'),
                'Rules the page passes',
            ),
            'findings' => new external_multiple_structure(new external_single_structure([
                'rule' => new external_value(PARAM_ALPHANUMEXT, 'Rule R01 to R11 or UNAVAILABLE'),
                'severity' => new external_value(PARAM_ALPHA, 'error or warning'),
                'message' => new external_value(PARAM_TEXT, 'Localised message'),
                'blockid' => new external_value(PARAM_RAW, 'Block id, empty for the page'),
                'blocktype' => new external_value(PARAM_ALPHANUMEXT, 'Block type'),
                'section' => new external_value(PARAM_INT, 'Section number from 1, 0 for the page'),
                'position' => new external_value(PARAM_INT, 'Block position on the page from 1'),
                'pointer' => new external_value(PARAM_RAW, 'JSON pointer of the field'),
            ]), 'Findings of the check'),
        ], 'Result of the accessibility check');
    }

    /**
     * Export a check result.
     *
     * @param result $result Result.
     * @return array
     */
    protected static function export_check(result $result): array {
        $findings = [];
        foreach ($result->get_findings() as $finding) {
            $findings[] = [
                'rule' => $finding['rule'],
                'severity' => $finding['severity'],
                'message' => result::message($finding),
                'blockid' => $finding['blockid'],
                'blocktype' => $finding['blocktype'],
                'section' => $finding['section'],
                'position' => $finding['position'],
                'pointer' => $finding['pointer'],
            ];
        }
        return [
            'errors' => $result->count_errors(),
            'warnings' => $result->count_warnings(),
            'passed' => $result->get_passed_rules(),
            'findings' => $findings,
        ];
    }

    /**
     * Return structure of a revision.
     *
     * @return external_single_structure
     */
    protected static function revision_structure(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Revision id'),
            'status' => new external_value(PARAM_ALPHA, 'draft, published, archived or scheduled'),
            'schemaversion' => new external_value(PARAM_RAW, 'Schema version'),
            'checksum' => new external_value(PARAM_ALPHANUM, 'SHA-256 of the document'),
            'userid' => new external_value(PARAM_INT, 'Author, 0 for system revisions'),
            'timecreated' => new external_value(PARAM_INT, 'Time of creation'),
        ], 'Revision of the page');
    }

    /**
     * Export a revision.
     *
     * @param revision $revision Revision.
     * @return array
     */
    protected static function export_revision(revision $revision): array {
        return [
            'id' => (int) $revision->get('id'),
            'status' => $revision->get('status'),
            'schemaversion' => $revision->get('schemaversion'),
            'checksum' => $revision->get('checksum'),
            'userid' => (int) $revision->get('userid'),
            'timecreated' => (int) $revision->get('timecreated'),
        ];
    }
}
