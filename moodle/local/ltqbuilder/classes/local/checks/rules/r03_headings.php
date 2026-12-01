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

namespace local_ltqbuilder\local\checks\rules;

use local_ltqbuilder\local\checks\check_context;
use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\checks\rule;

/**
 * Rule R03 Headings: exactly one first level heading or none when the layout provides it, no skipped levels and no
 * headings without text (error, US-E13-009 AK3). Findings suggest the level that fits the structure.
 *
 * Pages shown in a slot of the theme (front page, login page) get their first level heading from the layout
 * (page header with the site name), so the document must start at level 2 there.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r03_headings implements rule {
    /** @var string[] Kinds of pages whose layout provides the first level heading. */
    public const LAYOUT_H1_KINDS = ['frontpage', 'login'];
    #[\Override]
    public function get_id(): string {
        return 'R03';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        $start = $context->headingstart;
        if ($start === 1 && in_array($context->kind, self::LAYOUT_H1_KINDS, true)) {
            $result->add('R03', result::ERROR, 'r03_layoutstart', ['suggestion' => 2], null, '/meta/headingStart');
        }
        $previous = null;
        $h1count = 0;
        foreach ($context->blocks as $entry) {
            foreach (check_context::type($entry)->get_headings($entry['block']->props, $start) as $heading) {
                $level = (int) $heading['level'];
                $text = \core_text::substr(trim((string) $heading['text']), 0, 60);
                if ($text === '' && empty($heading['dynamic'])) {
                    $result->add('R03', result::ERROR, 'r03_empty', [], $entry, $heading['field']);
                }
                if ($level === 1) {
                    $h1count++;
                    if ($start > 1) {
                        $result->add(
                            'R03',
                            result::ERROR,
                            'r03_h1layout',
                            ['text' => $text, 'suggestion' => $start],
                            $entry,
                            $heading['field']
                        );
                        $previous = $level;
                        continue;
                    }
                    if ($h1count > 1) {
                        $result->add(
                            'R03',
                            result::ERROR,
                            'r03_h1multiple',
                            ['text' => $text, 'suggestion' => 2],
                            $entry,
                            $heading['field']
                        );
                        $previous = $level;
                        continue;
                    }
                }
                $allowed = $previous === null ? $start : $previous + 1;
                if ($level > $allowed) {
                    $result->add('R03', result::ERROR, 'r03_skipped', [
                        'text' => $text,
                        'level' => $level,
                        'suggestion' => $allowed,
                    ], $entry, $heading['field']);
                }
                $previous = $level;
            }
        }
    }
}
