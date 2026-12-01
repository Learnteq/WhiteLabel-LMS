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
 * Block type of the fictitious test plugin local_ltqfixture (US-E28-008, US-E28-009): a quote with source.
 *
 * Proves that a plugin without any relation to the AI package registers a block type through the neutral hook.
 * Version 2 split the former field "text" of version 1 into quote and source.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quote extends base {
    #[\Override]
    public function get_name(): string {
        return 'local_ltqfixture_quote';
    }

    #[\Override]
    public function get_version(): int {
        return 2;
    }

    #[\Override]
    public function get_category(): string {
        return 'content';
    }

    #[\Override]
    public function get_template(): string {
        return 'local_ltqbuilder/block/heading';
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['quote', 'source'],
            'additionalProperties' => false,
            'properties' => [
                'quote' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 300],
                'source' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
            ],
        ];
    }

    #[\Override]
    public function migrate(int $from, \stdClass $props): \stdClass {
        if ($from !== 1) {
            return parent::migrate($from, $props);
        }
        [$quote, $source] = array_pad(explode(' -- ', (string) ($props->text ?? ''), 2), 2, 'unknown');
        return (object) ['quote' => $quote, 'source' => $source];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        return ['text' => $props->quote . ' (' . $props->source . ')', 'level' => 6];
    }
}
