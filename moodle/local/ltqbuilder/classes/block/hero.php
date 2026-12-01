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
 * Block B01 Hero: head area with heading, short text, optional image and up to two actions.
 *
 * The heading is the first heading of the page (meta.headingStart). With an image, the text lies on a scrim or a
 * surface (rule R06); the image is decorative or has an alternative text (R01).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hero extends base {
    #[\Override]
    public function get_name(): string {
        return 'hero';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'head';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/home';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R02', 'R03', 'R04', 'R06'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['heading'],
            'additionalProperties' => false,
            'properties' => [
                'heading' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120],
                'text' => ['type' => 'string', 'maxLength' => 300],
                'image' => self::image_schema(),
                'overlay' => ['enum' => ['scrim', 'surface', 'none']],
                'tone' => ['enum' => ['surface', 'brand', 'brand-subtle']],
                'actions' => [
                    'type' => 'array',
                    'maxItems' => 2,
                    'items' => [
                        'type' => 'object',
                        'required' => ['label', 'url'],
                        'additionalProperties' => false,
                        'properties' => [
                            'label' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 80],
                            'url' => self::url_schema(),
                            'variant' => ['enum' => ['primary', 'secondary']],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Tone of the hero without image.
     *
     * @param \stdClass $props Properties.
     * @return string
     */
    private static function tone(\stdClass $props): string {
        return $props->tone ?? 'brand-subtle';
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        $image = self::export_image($props->image ?? null, $context, false);
        $actions = [];
        foreach ($props->actions ?? [] as $action) {
            $actions[] = [
                'label' => $action->label,
                'url' => self::export_url($action->url),
                'variant' => $action->variant ?? 'primary',
            ];
        }
        return [
            'heading' => $props->heading,
            'level' => $context->headingstart,
            'text' => $props->text ?? '',
            'image' => $image,
            'hasimage' => $image !== null,
            'overlay' => $props->overlay ?? 'scrim',
            'tone' => self::tone($props),
            'actions' => $actions,
            'hasactions' => $actions !== [],
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return [['field' => '/heading', 'level' => $headingstart, 'text' => $props->heading]];
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        if (!isset($props->image)) {
            return [];
        }
        return [[
            'field' => '/image',
            'file' => $props->image->file,
            'alt' => (string) ($props->image->alt ?? ''),
            'decorative' => (bool) $props->image->decorative,
            'hero' => true,
        ]];
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        $links = [];
        foreach ($props->actions ?? [] as $i => $action) {
            $links[] = ['field' => "/actions/{$i}/label", 'text' => $action->label, 'url' => $action->url, 'newwindow' => false];
        }
        return $links;
    }

    #[\Override]
    public function get_text_on_image(\stdClass $props): array {
        if (!isset($props->image)) {
            return [];
        }
        return [['field' => '/overlay', 'overlay' => $props->overlay ?? 'scrim']];
    }

    #[\Override]
    public function get_colour_pairs(\stdClass $props, string $background): array {
        $pairs = [];
        $bg = isset($props->image) ? (($props->overlay ?? 'scrim') === 'surface' ? 'surface' : null) : self::tone($props);
        if ($bg !== null) {
            $pairs[] = ['field' => '/tone', 'fg' => \local_ltqbuilder\local\tokens::text_on($bg), 'bg' => $bg,
                'kind' => 'text', 'label' => 'heading, text'];
        }
        $under = $bg ?? 'hero-overlay';
        foreach ($props->actions ?? [] as $i => $action) {
            $variant = $action->variant ?? 'primary';
            $pairs[] = ['field' => "/actions/{$i}/variant", 'fg' => "button-{$variant}-fg", 'bg' => "button-{$variant}-bg",
                'kind' => 'text', 'label' => $action->label];
            if ($variant === 'primary' && $under !== 'hero-overlay') {
                $pairs[] = ['field' => "/actions/{$i}/variant", 'fg' => 'button-primary-bg', 'bg' => $under,
                    'kind' => 'ui', 'label' => $action->label];
            }
        }
        return $pairs;
    }
}
