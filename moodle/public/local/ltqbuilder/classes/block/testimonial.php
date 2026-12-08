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

/**
 * Block B10 Testimonial: quotation with its source.
 *
 * The quotation is a blockquote, with the cite attribute when the source has an address; the name of the person is
 * marked as cite in the caption. An optional portrait follows rule R01.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class testimonial extends base {
    #[\Override]
    public function get_name(): string {
        return 'testimonial';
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
        return 't/message';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        $source = self::url_schema();
        $source['pattern'] = '^(https?://[^\\s]+|/[^\\s]*)$';
        return [
            'type' => 'object',
            'required' => ['quote', 'name'],
            'additionalProperties' => false,
            'properties' => [
                'quote' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 600],
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120],
                'role' => ['type' => 'string', 'maxLength' => 120],
                'source' => $source,
                'portrait' => self::image_schema(),
            ],
        ];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        return [
            'quote' => $props->quote,
            'name' => $props->name,
            'role' => trim((string) ($props->role ?? '')),
            'source' => isset($props->source) ? self::export_url($props->source) : '',
            'portrait' => self::export_image($props->portrait ?? null, $context),
        ];
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        if (!isset($props->portrait)) {
            return [];
        }
        return [[
            'field' => '/portrait',
            'file' => (string) $props->portrait->file,
            'alt' => (string) ($props->portrait->alt ?? ''),
            'decorative' => (bool) $props->portrait->decorative,
            'hero' => false,
        ]];
    }
}
