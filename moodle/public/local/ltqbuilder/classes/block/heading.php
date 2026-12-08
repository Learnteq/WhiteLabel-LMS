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
 * Heading block with an explicit level (rule R03 checks the outline).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class heading extends base {
    #[\Override]
    public function get_name(): string {
        return 'heading';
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
        return 'i/edit';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['text', 'level'],
            'additionalProperties' => false,
            'properties' => [
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                'level' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 6],
            ],
        ];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        return ['text' => $props->text, 'level' => (int) $props->level];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return [['field' => '/level', 'level' => (int) $props->level, 'text' => $props->text]];
    }
}
