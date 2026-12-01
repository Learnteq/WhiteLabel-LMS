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
 * Block B09 FAQ: questions and answers as disclosure widgets.
 *
 * Every question is a details element with a summary, so the answers open with Enter and Space and are readable
 * without JavaScript; browsers expose the expanded state to assistive technology. Answers are plain text with
 * paragraphs.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class faq extends base {
    /** @var int Maximum number of questions. */
    public const MAX = 20;

    #[\Override]
    public function get_name(): string {
        return 'faq';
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
        return 'e/question';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03'];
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
                    'maxItems' => self::MAX,
                    'items' => [
                        'type' => 'object',
                        'required' => ['question', 'answer'],
                        'additionalProperties' => false,
                        'properties' => [
                            'question' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                            'answer' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
                        ],
                    ],
                ],
                'openfirst' => ['type' => 'boolean'],
            ],
        ];
    }

    /**
     * Paragraphs of a plain text, separated by empty lines.
     *
     * @param string $text Text.
     * @return array[] Entries with key text.
     */
    public static function paragraphs(string $text): array {
        $parts = preg_split("/\R\s*\R/u", trim($text)) ?: [];
        $result = [];
        foreach ($parts as $part) {
            $part = trim(preg_replace("/\s+/u", ' ', $part));
            if ($part !== '') {
                $result[] = ['text' => $part];
            }
        }
        return $result;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        $items = [];
        foreach ($props->items as $i => $item) {
            $items[] = [
                'question' => $item->question,
                'paragraphs' => self::paragraphs((string) $item->answer),
                'open' => $i === 0 && !empty($props->openfirst),
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'items' => $items,
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return self::block_heading($props);
    }
}
