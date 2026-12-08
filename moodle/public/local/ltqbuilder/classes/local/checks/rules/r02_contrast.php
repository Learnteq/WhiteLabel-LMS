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
use local_ltqbuilder\local\tokens;

/**
 * Rule R02 Contrast: text and background tokens reach 4.5:1, large text and UI components 3:1, in light and dark
 * mode (error, US-E13-009 AK2, US-E18-007). Findings carry the measured value and a conformant suggestion.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r02_contrast implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R02';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        foreach ($context->doc->sections ?? [] as $s => $section) {
            $background = (string) ($section->background ?? 'surface');
            foreach (self::section_pairs($background) as $pair) {
                $failure = self::failure($pair);
                if ($failure !== null) {
                    $suggestion = self::suggest_background();
                    $result->add('R02', result::ERROR, 'r02_section', $failure + [
                        'section' => $s + 1,
                        'suggestion' => $suggestion,
                    ], null, "/sections/{$s}/background");
                    break;
                }
            }
        }
        foreach ($context->blocks as $entry) {
            $background = check_context::background($entry);
            foreach (check_context::type($entry)->get_colour_pairs($entry['block']->props, $background) as $pair) {
                $failure = self::failure($pair);
                if ($failure !== null) {
                    $params = $failure + ['label' => $pair['label']];
                    $result->add('R02', result::ERROR, 'r02_block', $params, $entry, $pair['field']);
                }
            }
        }
    }

    /**
     * Pairs every section background must meet: body text, headings and links.
     *
     * @param string $background Background token.
     * @return array[]
     */
    public static function section_pairs(string $background): array {
        $text = tokens::text_on($background);
        return [
            ['fg' => $text, 'bg' => $background, 'kind' => 'text'],
            ['fg' => $background === 'brand' ? $text : 'text-heading', 'bg' => $background, 'kind' => 'text'],
            ['fg' => tokens::link_on($background), 'bg' => $background, 'kind' => 'text'],
        ];
    }

    /**
     * First failing mode of a pair, or null if it passes in both modes.
     *
     * @param array $pair Pair with fg, bg, kind.
     * @return array|null Parameters ratio, min, mode.
     */
    public static function failure(array $pair): ?array {
        $min = tokens::THRESHOLDS[$pair['kind']];
        foreach (tokens::MODES as $mode) {
            $ratio = tokens::contrast(tokens::colour($pair['fg'], $mode), tokens::colour($pair['bg'], $mode));
            if ($ratio < $min) {
                return [
                    'ratio' => format_float(floor($ratio * 100) / 100, 2),
                    'min' => format_float($min, 1),
                    'mode' => get_string('mode:' . $mode, 'local_ltqbuilder'),
                ];
            }
        }
        return null;
    }

    /**
     * First section background whose pairs pass in both modes.
     *
     * @return string Localised name of the background.
     */
    private static function suggest_background(): string {
        foreach (tokens::BACKGROUNDS as $candidate) {
            $ok = true;
            foreach (self::section_pairs($candidate) as $pair) {
                if (self::failure($pair) !== null) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return get_string('background:' . $candidate, 'local_ltqbuilder');
            }
        }
        return '';
    }
}
