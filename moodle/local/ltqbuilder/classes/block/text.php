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
 * Block B02 Text: rich text, cleaned when saved and formatted when rendered (US-E13-014 AK2).
 *
 * Headings inside the text count for rule R03, links for rule R04.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text extends base {
    #[\Override]
    public function get_name(): string {
        return 'text';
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
        return 'i/report';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03', 'R04'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['html'],
            'additionalProperties' => false,
            'properties' => [
                'html' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 20000],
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
        return ['html' => richtext::format((string) $props->html, $context->context)];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return array_map(
            fn($h) => ['field' => '/html', 'level' => $h['level'], 'text' => $h['text']],
            richtext::headings((string) $props->html)
        );
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        return array_map(
            fn($l) => ['field' => '/html', 'text' => $l['text'], 'url' => $l['url'], 'newwindow' => $l['newwindow']],
            richtext::links((string) $props->html)
        );
    }
}
