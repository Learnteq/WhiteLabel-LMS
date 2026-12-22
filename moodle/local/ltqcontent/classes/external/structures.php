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

namespace local_ltqcontent\external;

use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Shared return structures of the external functions. Every field that a field profile can remove is optional, so
 * that a removed field is missing in the response instead of being empty.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structures {
    /** @var string Note on texts: plain text, not HTML, so that a consumer must escape it for HTML output. */
    public const PLAIN_TEXT = 'Plain text, not HTML; it may contain < and > and must be escaped for HTML output. ';

    /**
     * Optional metadata fields (EP-08).
     *
     * @return array
     */
    public static function metadata_fields(): array {
        return [
            'objective' => new external_value(PARAM_TEXT, 'Learning objectives, one per line', VALUE_OPTIONAL),
            'level' => new external_value(
                PARAM_ALPHANUMEXT,
                'Level: introductory, intermediate, advanced or empty',
                VALUE_OPTIONAL
            ),
            'duration' => new external_value(PARAM_INT, 'Typical learning time in minutes, 0 if not set', VALUE_OPTIONAL),
            'lang' => new external_value(
                PARAM_ALPHANUMEXT,
                'Language code of the content, empty if not set',
                VALUE_OPTIONAL
            ),
            'license' => new external_value(PARAM_TEXT, 'Short name of the licence, empty if not set', VALUE_OPTIONAL),
            'provenance' => new external_value(
                PARAM_ALPHANUMEXT,
                'Origin of the content, empty if not set',
                VALUE_OPTIONAL
            ),
            'provenancemethod' => new external_value(PARAM_TEXT, 'Method of creation as free text', VALUE_OPTIONAL),
            'reviewerrole' => new external_value(PARAM_ALPHANUMEXT, 'Short name of the reviewing role', VALUE_OPTIONAL),
            'timereviewed' => new external_value(PARAM_INT, 'Date of the review, 0 if none', VALUE_OPTIONAL),
            'timemodified' => new external_value(PARAM_INT, 'Last change of the metadata, 0 if none', VALUE_OPTIONAL),
        ];
    }

    /**
     * Optional list of competency identifiers (EP-09).
     *
     * @return external_multiple_structure
     */
    public static function competencies(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'idnumber' => new external_value(PARAM_RAW, 'Id number of the competency'),
            'framework' => new external_value(PARAM_RAW, 'Short name of the competency framework'),
        ]), 'Competency identifiers, empty list if none', VALUE_OPTIONAL);
    }

    /**
     * Course of the structure.
     *
     * @return external_single_structure
     */
    public static function course(): external_single_structure {
        return new external_single_structure(array_merge([
            'id' => new external_value(PARAM_INT, 'Course id'),
            'title' => new external_value(PARAM_TEXT, 'Full name', VALUE_OPTIONAL),
            'visible' => new external_value(PARAM_BOOL, 'Whether the course is visible', VALUE_OPTIONAL),
            'url' => new external_value(PARAM_URL, 'Address of the course page', VALUE_OPTIONAL),
            'summary' => new external_value(PARAM_RAW, self::PLAIN_TEXT . 'Summary as plain text', VALUE_OPTIONAL),
            'summarytruncated' => new external_value(
                PARAM_BOOL,
                'Whether the summary was shortened to the highest length',
                VALUE_OPTIONAL
            ),
            'competencies' => self::competencies(),
        ], self::metadata_fields()), 'Course with its metadata');
    }

    /**
     * Section of the structure.
     *
     * @return external_single_structure
     */
    public static function section(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Section id'),
            'number' => new external_value(PARAM_INT, 'Section number'),
            'parent' => new external_value(
                PARAM_INT,
                'Id of the parent section of a subsection, 0 for a section of the course',
                VALUE_OPTIONAL
            ),
            'title' => new external_value(PARAM_TEXT, 'Name of the section', VALUE_OPTIONAL),
            'visible' => new external_value(PARAM_BOOL, 'Whether the section is visible', VALUE_OPTIONAL),
            'summary' => new external_value(PARAM_RAW, self::PLAIN_TEXT . 'Summary as plain text', VALUE_OPTIONAL),
            'summarytruncated' => new external_value(
                PARAM_BOOL,
                'Whether the summary was shortened to the highest length',
                VALUE_OPTIONAL
            ),
        ]);
    }

    /**
     * Activity of the structure.
     *
     * @return external_single_structure
     */
    public static function activity(): external_single_structure {
        return new external_single_structure(array_merge([
            'id' => new external_value(PARAM_INT, 'Course module id'),
            'section' => new external_value(PARAM_INT, 'Section id'),
            'title' => new external_value(PARAM_TEXT, 'Name of the activity', VALUE_OPTIONAL),
            'type' => new external_value(PARAM_PLUGIN, 'Module name, for example page', VALUE_OPTIONAL),
            'visible' => new external_value(PARAM_BOOL, 'Whether the activity is visible', VALUE_OPTIONAL),
            'url' => new external_value(PARAM_URL, 'Address of the activity, empty if it has no page', VALUE_OPTIONAL),
            'competencies' => self::competencies(),
        ], self::metadata_fields()));
    }

    /**
     * Metadata of one item for get_metadata and set_metadata.
     *
     * @return external_single_structure
     */
    public static function metadata(): external_single_structure {
        return new external_single_structure(array_merge([
            'contextid' => new external_value(PARAM_INT, 'Context of the course or the activity'),
            'itemtype' => new external_value(PARAM_ALPHA, 'course or module'),
            'itemid' => new external_value(PARAM_INT, 'Course id or course module id'),
            'competencies' => self::competencies(),
        ], self::metadata_fields()));
    }

    /**
     * Response of get_metadata and set_metadata for a context, filtered by the profile.
     *
     * @param \context $context Course or module context.
     * @param \stdClass $profile Field profile.
     * @return array
     */
    public static function export_metadata(\context $context, \stdClass $profile): array {
        [$itemtype, $itemid] = \local_ltqcontent\api\metadata::item_for_context($context);
        $competencies = $itemtype === \local_ltqcontent\api\metadata::ITEM_COURSE
            ? \local_ltqcontent\api\content::course_competencies($itemid)
            : (\local_ltqcontent\api\content::module_competencies([$itemid])[$itemid] ?? []);
        $data = array_merge(
            \local_ltqcontent\api\metadata::export(\local_ltqcontent\api\metadata::get($context)),
            ['competencies' => $competencies]
        );
        return ['contextid' => (int) $context->id, 'itemtype' => $itemtype, 'itemid' => $itemid]
            + \local_ltqcontent\api\fieldprofile::apply($profile, $data);
    }
}
