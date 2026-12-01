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
 * Block B11 Key figures: one to six values with a label.
 *
 * Value and label form one text in one list item. The final value is in the document from the start; the optional
 * count animation runs only when the visitor does not prefer reduced motion, takes less than two seconds and keeps
 * the final value available to assistive technology (rule R07).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stats extends base {
    /** @var int Duration of the count animation in seconds, rounded up. */
    public const ANIMATION_SECONDS = 2;

    #[\Override]
    public function get_name(): string {
        return 'stats';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'data';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/report';
    }

    #[\Override]
    public function get_amd_module(): ?string {
        return 'local_ltqbuilder/block_stats';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03', 'R07', 'R11'];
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
                    'maxItems' => 6,
                    'items' => [
                        'type' => 'object',
                        'required' => ['value', 'label'],
                        'additionalProperties' => false,
                        'properties' => [
                            'value' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1000000000000],
                            'decimals' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 2],
                            'prefix' => ['type' => 'string', 'maxLength' => 10],
                            'suffix' => ['type' => 'string', 'maxLength' => 20],
                            'label' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120],
                        ],
                    ],
                ],
                'animate' => ['type' => 'boolean'],
            ],
        ];
    }

    /**
     * Value formatted with the separators of the current language.
     *
     * @param float|int $value Value.
     * @param int $decimals Decimal places.
     * @return string
     */
    public static function format_value(float|int $value, int $decimals): string {
        return number_format(
            (float) $value,
            $decimals,
            get_string('decsep', 'langconfig'),
            get_string('thousandssep', 'langconfig')
        );
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        $items = [];
        foreach ($props->items as $item) {
            $decimals = (int) ($item->decimals ?? 0);
            $items[] = [
                'value' => self::format_value($item->value, $decimals),
                'raw' => round((float) $item->value, $decimals),
                'decimals' => $decimals,
                'prefix' => (string) ($item->prefix ?? ''),
                'suffix' => (string) ($item->suffix ?? ''),
                'label' => $item->label,
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'items' => $items,
            'count' => count($items),
            'animate' => !empty($props->animate),
            'decsep' => get_string('decsep', 'langconfig'),
            'thousandssep' => get_string('thousandssep', 'langconfig'),
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return self::block_heading($props);
    }

    #[\Override]
    public function get_motion(\stdClass $props): array {
        if (empty($props->animate)) {
            return [];
        }
        return [[
            'field' => '/animate',
            'autoplay' => true,
            'duration' => self::ANIMATION_SECONDS,
            'pausable' => false,
            'reducedmotion' => true,
        ]];
    }
}
