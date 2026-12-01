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
 * Block B08 Button or link (call to action) with a link text rule (R04) and contrast of the variant (R02).
 *
 * Version 2 renamed text, href and target of version 1 to label, url and newwindow and added the variant.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class button extends base {
    #[\Override]
    public function get_name(): string {
        return 'button';
    }

    #[\Override]
    public function get_version(): int {
        return 2;
    }

    #[\Override]
    public function get_category(): string {
        return 'action';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/link';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R02', 'R04'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['label', 'url'],
            'additionalProperties' => false,
            'properties' => [
                'label' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 80],
                'url' => self::url_schema(),
                'variant' => ['enum' => ['primary', 'secondary', 'link']],
                'newwindow' => ['type' => 'boolean'],
                'align' => ['enum' => ['start', 'center']],
            ],
        ];
    }

    #[\Override]
    public function migrate(int $from, \stdClass $props): \stdClass {
        if ($from !== 1) {
            return parent::migrate($from, $props);
        }
        $migrated = (object) [
            'label' => (string) ($props->text ?? ''),
            'url' => (string) ($props->href ?? ''),
            'variant' => 'primary',
            'newwindow' => ($props->target ?? '') === '_blank',
        ];
        return $migrated;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        $variant = $props->variant ?? 'primary';
        return [
            'label' => $props->label,
            'url' => self::export_url($props->url),
            'variant' => $variant,
            'islink' => $variant === 'link',
            'newwindow' => !empty($props->newwindow),
            'align' => $props->align ?? 'start',
        ];
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        return [['field' => '/label', 'text' => $props->label, 'url' => $props->url, 'newwindow' => !empty($props->newwindow)]];
    }

    #[\Override]
    public function get_colour_pairs(\stdClass $props, string $background): array {
        $variant = $props->variant ?? 'primary';
        if ($variant === 'link') {
            return [['field' => '/variant', 'fg' => \local_ltqbuilder\local\tokens::link_on($background), 'bg' => $background,
                'kind' => 'text', 'label' => $props->label]];
        }
        $pairs = [['field' => '/variant', 'fg' => "button-{$variant}-fg", 'bg' => "button-{$variant}-bg",
            'kind' => 'text', 'label' => $props->label]];
        $boundary = $variant === 'primary' ? 'button-primary-bg' : 'button-secondary-border';
        $pairs[] = ['field' => '/variant', 'fg' => $boundary, 'bg' => $background, 'kind' => 'ui', 'label' => $props->label];
        return $pairs;
    }
}
