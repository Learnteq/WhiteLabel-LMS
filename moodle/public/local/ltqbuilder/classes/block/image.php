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
 * Block B03 Image with alternative text or decorative mark (R01) and an optional caption as figcaption.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class image extends base {
    #[\Override]
    public function get_name(): string {
        return 'image';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'media';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/files';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        $schema = self::image_schema();
        $schema['properties']['caption'] = ['type' => 'string', 'maxLength' => 300];
        $schema['properties']['ratio'] = ['enum' => ['auto', '16:9', '4:3', '1:1']];
        return $schema;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        $image = self::export_image($props, $context);
        return [
            'image' => $image,
            'caption' => $props->caption ?? '',
            'ratio' => str_replace(':', 'x', $props->ratio ?? 'auto'),
        ];
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        return [[
            'field' => '',
            'file' => $props->file,
            'alt' => (string) ($props->alt ?? ''),
            'decorative' => (bool) $props->decorative,
            'hero' => false,
        ]];
    }
}
