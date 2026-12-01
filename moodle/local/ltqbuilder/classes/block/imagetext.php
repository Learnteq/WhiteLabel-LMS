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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;
use local_ltqbuilder\local\richtext;

/**
 * Block B04 Image with text: rich text next to an image.
 *
 * The text comes first in the document whatever side the image is shown on, so the reading order never depends on
 * the layout (Phase 5 section 6). The image follows rule R01, headings and links in the text follow R03 and R04.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class imagetext extends base {
    #[\Override]
    public function get_name(): string {
        return 'imagetext';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'content';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/files';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R03', 'R04', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['html', 'image'],
            'additionalProperties' => false,
            'properties' => self::heading_properties() + [
                'html' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 20000],
                'image' => self::image_schema(),
                'imageside' => ['enum' => ['end', 'start']],
                'ratio' => ['enum' => ['auto', '16:9', '4:3', '1:1']],
            ],
        ];
    }

    #[\Override]
    public function get_richtext_fields(): array {
        return ['html'];
    }

    #[\Override]
    public function sanitise(\stdClass $props, \context $context): \stdClass {
        $props->html = richtext::clean((string) $props->html);
        return $props;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'html' => richtext::format((string) $props->html, $context->context),
            'image' => self::export_image($props->image ?? null, $context),
            'imageside' => $props->imageside ?? 'end',
            'ratio' => str_replace(':', 'x', $props->ratio ?? 'auto'),
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        $headings = self::block_heading($props);
        foreach (richtext::headings((string) $props->html) as $heading) {
            $headings[] = ['field' => '/html', 'level' => $heading['level'], 'text' => $heading['text']];
        }
        return $headings;
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        return [[
            'field' => '/image',
            'file' => (string) $props->image->file,
            'alt' => (string) ($props->image->alt ?? ''),
            'decorative' => (bool) $props->image->decorative,
            'hero' => false,
        ]];
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        return array_map(
            fn($l) => ['field' => '/html', 'text' => $l['text'], 'url' => $l['url'], 'newwindow' => $l['newwindow']],
            richtext::links((string) $props->html)
        );
    }
}
