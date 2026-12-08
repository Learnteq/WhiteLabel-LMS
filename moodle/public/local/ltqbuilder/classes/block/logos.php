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
 * Block B14 Logo bar: logos of partners or certifications as a list, without a marquee.
 *
 * Every logo has the name of the organisation as alternative text; a logo cannot be decorative (rule R01). With a link
 * the alternative text names the link target.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logos extends base {
    /** @var int Maximum number of logos. */
    public const MAX = 12;

    #[\Override]
    public function get_name(): string {
        return 'logos';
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
        return 'i/badge';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R03', 'R04', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['items'],
            'additionalProperties' => false,
            'properties' => self::heading_properties() + [
                'items' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => self::MAX,
                    'items' => [
                        'type' => 'object',
                        'required' => ['image'],
                        'additionalProperties' => false,
                        'properties' => [
                            'image' => self::image_schema(),
                            'url' => self::url_schema(),
                        ],
                    ],
                ],
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        $errors = [];
        foreach ($props->items as $i => $item) {
            if (!empty($item->image->decorative)) {
                $errors[] = ['path' => "/items/{$i}/image/decorative",
                    'message' => 'A logo is not decorative; its alternative text names the organisation.'];
            }
        }
        return $errors;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        $items = [];
        foreach ($props->items as $item) {
            $image = self::export_image($item->image, $context);
            if ($image === null) {
                continue;
            }
            // The link is part of the image: without an image there is no link, so no link without a name.
            $image['link'] = isset($item->url) ? self::export_url($item->url) : '';
            $items[] = ['image' => $image];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'items' => $items,
            'hasitems' => $items !== [],
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return self::block_heading($props);
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        $images = [];
        foreach ($props->items as $i => $item) {
            $images[] = [
                'field' => "/items/{$i}/image",
                'file' => (string) $item->image->file,
                'alt' => (string) ($item->image->alt ?? ''),
                'decorative' => (bool) $item->image->decorative,
                'hero' => false,
            ];
        }
        return $images;
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        $links = [];
        foreach ($props->items as $i => $item) {
            if (isset($item->url)) {
                $links[] = ['field' => "/items/{$i}/image/alt", 'text' => (string) ($item->image->alt ?? ''),
                    'url' => $item->url, 'newwindow' => false];
            }
        }
        return $links;
    }
}
