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

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\output\admin;

/**
 * Web service local_ltqbuilder_compare_revisions: compare two revisions on block level (US-E13-007 AK2).
 *
 * Uses the comparison of page_manager::diff() and adds names of block types and fields as well as the old and new
 * text of changed text fields, so the editor can mark changes with icon, text, del and ins.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class compare_revisions extends base {
    /** @var int Longest text of a changed value. */
    private const MAX_TEXT = 300;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'fromid' => new external_value(PARAM_INT, 'Older revision'),
            'toid' => new external_value(PARAM_INT, 'Newer revision'),
        ]);
    }

    /**
     * Compare two revisions.
     *
     * @param int $pageid Page id.
     * @param int $fromid Older revision.
     * @param int $toid Newer revision.
     * @return array
     */
    public static function execute(int $pageid, int $fromid, int $toid): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['pageid' => $pageid, 'fromid' => $fromid, 'toid' => $toid]
        );
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        $from = page_manager::get_revision($page, $params['fromid']);
        $to = page_manager::get_revision($page, $params['toid']);
        $diff = page_manager::diff($from, $to);
        $old = self::index(page_manager::load_document($from));
        $new = self::index(page_manager::load_document($to));
        $entries = [];
        foreach (['added', 'removed', 'changed'] as $kind) {
            foreach ($diff[$kind] as $entry) {
                $block = $new[$entry['id']] ?? $old[$entry['id']];
                $type = registry::get((string) $entry['type']);
                $component = $type ? $type->get_component() : 'local_ltqbuilder';
                $fields = [];
                foreach ($entry['fields'] as $field) {
                    $fields[] = [
                        'name' => $field,
                        'label' => admin::field_label($field, $component),
                        'old' => self::text($old[$entry['id']] ?? null, $field),
                        'new' => self::text($new[$entry['id']] ?? null, $field),
                    ];
                }
                $entries[] = [
                    'kind' => $kind,
                    'blockid' => (string) $entry['id'],
                    'type' => (string) $entry['type'],
                    'typename' => $type ? $type->get_title() : (string) $entry['type'],
                    'label' => self::label($block),
                    'section' => (int) $entry['section'],
                    'position' => (int) $entry['position'],
                    'fields' => $fields,
                ];
            }
        }
        usort($entries, fn(array $a, array $b): int => [$a['position'], $a['kind']] <=> [$b['position'], $b['kind']]);
        return ['entries' => $entries, 'unchanged' => (int) $diff['unchanged']];
    }

    /**
     * Blocks of a document by id.
     *
     * @param \stdClass $doc Document.
     * @return \stdClass[]
     */
    private static function index(\stdClass $doc): array {
        $blocks = [];
        foreach (document::blocks($doc) as $entry) {
            $blocks[(string) $entry['block']->id] = $entry['block'];
        }
        return $blocks;
    }

    /**
     * Short label of a block: its first text property.
     *
     * @param \stdClass $block Block.
     * @return string
     */
    private static function label(\stdClass $block): string {
        foreach (['heading', 'title', 'label', 'text', 'html'] as $name) {
            $value = $block->props->{$name} ?? null;
            if (is_string($value) && trim(strip_tags($value)) !== '') {
                return \core_text::substr(self::plain($value), 0, 80);
            }
        }
        return '';
    }

    /**
     * Text of a scalar field of a block, empty for other values.
     *
     * @param \stdClass|null $block Block or null.
     * @param string $field Field as page_manager::diff() names it.
     * @return string
     */
    private static function text(?\stdClass $block, string $field): string {
        if ($block === null || !str_starts_with($field, 'props.')) {
            return '';
        }
        $value = $block->props->{substr($field, 6)} ?? null;
        if (is_bool($value)) {
            return get_string($value ? 'yes' : 'no');
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return '';
        }
        $text = self::plain((string) $value);
        return \core_text::strlen($text) > self::MAX_TEXT ? \core_text::substr($text, 0, self::MAX_TEXT) . '…' : $text;
    }

    /**
     * Plain text of a value that may hold HTML.
     *
     * @param string $value Value.
     * @return string
     */
    private static function plain(string $value): string {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'entries' => new external_multiple_structure(new external_single_structure([
                'kind' => new external_value(PARAM_ALPHA, 'added, removed or changed'),
                'blockid' => new external_value(PARAM_RAW, 'Block id'),
                'type' => new external_value(PARAM_ALPHANUMEXT, 'Block type'),
                'typename' => new external_value(PARAM_TEXT, 'Localised name of the block type'),
                'label' => new external_value(PARAM_TEXT, 'First text of the block'),
                'section' => new external_value(PARAM_INT, 'Section from 1'),
                'position' => new external_value(PARAM_INT, 'Position on the page from 1'),
                'fields' => new external_multiple_structure(new external_single_structure([
                    'name' => new external_value(PARAM_RAW, 'Field, for example props.heading or position'),
                    'label' => new external_value(PARAM_TEXT, 'Localised name of the field'),
                    'old' => new external_value(PARAM_TEXT, 'Old text of a text field, empty otherwise'),
                    'new' => new external_value(PARAM_TEXT, 'New text of a text field, empty otherwise'),
                ]), 'Fields of the block that differ'),
            ]), 'Blocks that differ between the two revisions'),
            'unchanged' => new external_value(PARAM_INT, 'Number of unchanged blocks'),
        ]);
    }
}
