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
use local_ltqbuilder\local\richtext;

/**
 * Block type of the test plugin local_ltqfixture that relies on its cleaning: rich text printed unescaped.
 *
 * Used to prove that a type registered after a page was published neither bypasses the cleaning nor the
 * accessibility checks (QA-B0.1.0-012).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class richquote extends base {
    #[\Override]
    public function get_name(): string {
        return 'local_ltqfixture_richquote';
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
    public function get_template(): string {
        return 'local_ltqbuilder/block/text';
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['html'],
            'additionalProperties' => false,
            'properties' => [
                'html' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
            ],
        ];
    }

    #[\Override]
    public function sanitise(\stdClass $props, \context $context): \stdClass {
        $props->html = richtext::clean((string) $props->html);
        return $props;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        // Relies on sanitise(), like a careless third party type would.
        return ['html' => $props->html];
    }
}
