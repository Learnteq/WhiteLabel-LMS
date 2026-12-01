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

namespace local_ltqfixture\builder;

use local_ltqbuilder\block\base;
use local_ltqbuilder\local\render\render_context;

/**
 * Block type of the test plugin with media, motion and the login form, to test the rules R05, R07 and R10 before
 * the builder ships such blocks.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class media extends base {
    #[\Override]
    public function get_name(): string {
        return 'local_ltqfixture_media';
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
    public function get_template(): string {
        return 'local_ltqbuilder/block/heading';
    }

    #[\Override]
    public function get_amd_module(): ?string {
        return 'local_ltqbuilder/preview_host';
    }

    #[\Override]
    public function provides(): array {
        return [];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'kind' => ['enum' => ['video', 'audio']],
                'captions' => ['type' => 'boolean'],
                'nospeech' => ['type' => 'boolean'],
                'transcript' => ['type' => 'boolean'],
                'autoplay' => ['type' => 'boolean'],
                'duration' => ['type' => 'integer', 'minimum' => 0],
                'pausable' => ['type' => 'boolean'],
                'reducedmotion' => ['type' => 'boolean'],
            ],
        ];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        return ['text' => 'Media', 'level' => 6];
    }

    #[\Override]
    public function get_media(\stdClass $props): array {
        if (!isset($props->kind)) {
            return [];
        }
        return [[
            'field' => '/kind',
            'kind' => $props->kind,
            'captions' => !empty($props->captions),
            'nospeech' => !empty($props->nospeech),
            'transcript' => !empty($props->transcript),
        ]];
    }

    #[\Override]
    public function get_motion(\stdClass $props): array {
        return [[
            'field' => '/autoplay',
            'autoplay' => !empty($props->autoplay),
            'duration' => (int) ($props->duration ?? 0),
            'pausable' => !empty($props->pausable),
            'reducedmotion' => !empty($props->reducedmotion),
        ]];
    }
}
