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

namespace local_ltqcontent\local;

use local_ltqcontent\api\metadata;
use local_ltqcontent\api\provenance;

/**
 * Display of the metadata on the page of a course or an activity.
 *
 * The box appears at the end of the main content, through the output hook before_footer_html_generation, which the
 * documentation names as the fallback of the output regions of EP-01. It appears only with stored values and never
 * leaves an empty element. The origin is shown as text with a label for screen readers, only for values that are
 * marked for display (ADR-0005; manual and template are not shown).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class display {
    /**
     * Context of the item shown on a page, null on other pages.
     *
     * @param \moodle_page $page Page.
     * @return \context|null Course or module context.
     */
    public static function page_item_context(\moodle_page $page): ?\context {
        $pagetype = (string) $page->pagetype;
        $context = $page->context;
        if (!$context) {
            return null;
        }
        if ($context->contextlevel == CONTEXT_MODULE && preg_match('/^mod-[a-z0-9_]+-view$/', $pagetype)) {
            return $context;
        }
        if (
            $context->contextlevel == CONTEXT_COURSE && (int) $context->instanceid !== (int) SITEID
                && str_starts_with($pagetype, 'course-view-')
        ) {
            return $context;
        }
        return null;
    }

    /**
     * HTML of the box for the current page, empty if nothing is to be shown.
     *
     * @param \renderer_base $output Renderer.
     * @param \moodle_page $page Page.
     * @return string
     */
    public static function render(\renderer_base $output, \moodle_page $page): string {
        $setting = get_config('local_ltqcontent', 'display');
        if ($setting !== false && empty($setting)) {
            return '';
        }
        $context = self::page_item_context($page);
        if ($context === null) {
            return '';
        }
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext || !compat::feature_enabled(form_section::FEATURE, $coursecontext)) {
            return '';
        }
        $templatecontext = self::export(metadata::get($context), $context);
        if ($templatecontext === null) {
            return '';
        }
        return $output->render_from_template('local_ltqcontent/metadata', $templatecontext);
    }

    /**
     * Template context of stored metadata, null if nothing is to be shown.
     *
     * @param \stdClass|null $record Stored metadata.
     * @param \context $context Course or module context.
     * @return array|null
     */
    public static function export(?\stdClass $record, \context $context): ?array {
        if ($record === null) {
            return null;
        }
        $values = metadata::export($record);
        $items = [];
        if ($values['objective'] !== '') {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $values['objective'])), 'strlen'));
            $items[] = ['label' => get_string('objective', 'local_ltqcontent'), 'lines' => $lines];
        }
        if ($values['level'] !== '') {
            $items[] = ['label' => get_string('level', 'local_ltqcontent'),
                'lines' => [metadata::level_options()[$values['level']] ?? $values['level']]];
        }
        if ($values['duration'] > 0) {
            $items[] = ['label' => get_string('field_duration', 'local_ltqcontent'),
                'lines' => [get_string(
                    $values['duration'] === 1 ? 'durationvalue_one' : 'durationvalue',
                    'local_ltqcontent',
                    $values['duration']
                )]];
        }
        if ($values['lang'] !== '') {
            $items[] = ['label' => get_string('lang', 'local_ltqcontent'),
                'lines' => [metadata::language_options()[$values['lang']] ?? $values['lang']]];
        }
        if ($values['license'] !== '') {
            $items[] = ['label' => get_string('license', 'local_ltqcontent'),
                'lines' => [metadata::license_options()[$values['license']] ?? $values['license']]];
        }
        foreach ($items as $index => $item) {
            $items[$index]['multiline'] = count($item['lines']) > 1;
        }
        $provenancetext = self::provenance_text($values);
        if ($items === [] && $provenancetext === '') {
            return null;
        }
        $id = 'local-ltqcontent-metadata-' . $context->id;
        return [
            'headingid' => $id,
            'heading' => get_string(
                $context->contextlevel == CONTEXT_MODULE ? 'displayheading_module' : 'displayheading_course',
                'local_ltqcontent'
            ),
            'hasitems' => $items !== [],
            'items' => $items,
            'hasprovenance' => $provenancetext !== '',
            'provenancelabel' => get_string('provenance_srlabel', 'local_ltqcontent'),
            'provenance' => $provenancetext,
        ];
    }

    /**
     * Neutral sentence of the origin, empty if the value is not shown to learners.
     *
     * Example: "Machine-created (method), reviewed by Teacher on 1 December 2026". The method is content and is
     * shown as stored.
     *
     * @param array $values Values from {@see metadata::export()}.
     * @return string
     */
    public static function provenance_text(array $values): string {
        $value = $values['provenance'];
        if (!provenance::is_displayed($value)) {
            return '';
        }
        $text = provenance::title($value);
        if ($values['provenancemethod'] !== '') {
            $text = get_string('provenance_withmethod', 'local_ltqcontent', (object) [
                'title' => $text,
                'method' => $values['provenancemethod'],
            ]);
        }
        if ($values['reviewerrole'] !== '' && $values['timereviewed'] > 0) {
            $text = get_string('provenance_withreview', 'local_ltqcontent', (object) [
                'text' => $text,
                'role' => metadata::role_name($values['reviewerrole']),
                'date' => userdate($values['timereviewed'], get_string('strftimedate', 'langconfig')),
            ]);
        }
        return $text;
    }
}
