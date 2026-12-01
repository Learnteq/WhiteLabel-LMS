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
 * Card grid: up to twelve cards with title, text, optional image and one link per card, rendered as a list.
 *
 * The title of a card is the name of its link (one link per card). Card titles are headings one level below the
 * heading of the block, or on the level of the block without heading.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cardgrid extends base {
    #[\Override]
    public function get_name(): string {
        return 'cardgrid';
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
        return 'i/course';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R03', 'R04'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['items'],
            'additionalProperties' => false,
            'properties' => [
                'heading' => ['type' => 'string', 'maxLength' => 120],
                'level' => ['type' => 'integer', 'minimum' => 2, 'maximum' => 5],
                'columns' => ['enum' => [2, 3, 4]],
                'items' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 12,
                    'items' => [
                        'type' => 'object',
                        'required' => ['title'],
                        'additionalProperties' => false,
                        'properties' => [
                            'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120],
                            'text' => ['type' => 'string', 'maxLength' => 300],
                            'url' => self::url_schema(),
                            'image' => self::image_schema(),
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Levels of the block heading and of the card titles.
     *
     * @param \stdClass $props Properties.
     * @return int[] Level of the heading and level of the titles.
     */
    private static function levels(\stdClass $props): array {
        $level = (int) ($props->level ?? 2);
        $hasheading = trim((string) ($props->heading ?? '')) !== '';
        return [$level, $hasheading ? $level + 1 : $level];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level, $itemlevel] = self::levels($props);
        $items = [];
        foreach ($props->items as $item) {
            $items[] = [
                'title' => $item->title,
                'text' => $item->text ?? '',
                'url' => isset($item->url) ? self::export_url($item->url) : '',
                'image' => self::export_image($item->image ?? null, $context),
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'itemlevel' => $itemlevel,
            'columns' => (int) ($props->columns ?? 3),
            'items' => $items,
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        [$level, $itemlevel] = self::levels($props);
        $headings = [];
        if (trim((string) ($props->heading ?? '')) !== '') {
            $headings[] = ['field' => '/level', 'level' => $level, 'text' => $props->heading];
        }
        foreach ($props->items as $i => $item) {
            $headings[] = ['field' => "/items/{$i}/title", 'level' => $itemlevel, 'text' => $item->title];
        }
        return $headings;
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        $images = [];
        foreach ($props->items as $i => $item) {
            if (isset($item->image)) {
                $images[] = ['field' => "/items/{$i}/image", 'file' => $item->image->file,
                    'alt' => (string) ($item->image->alt ?? ''), 'decorative' => (bool) $item->image->decorative, 'hero' => false];
            }
        }
        return $images;
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        $links = [];
        foreach ($props->items as $i => $item) {
            if (isset($item->url)) {
                $links[] = ['field' => "/items/{$i}/title", 'text' => $item->title, 'url' => $item->url, 'newwindow' => false];
            }
        }
        return $links;
    }
}
