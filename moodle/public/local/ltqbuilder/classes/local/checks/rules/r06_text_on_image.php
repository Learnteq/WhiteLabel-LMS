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
 * Rule R06 Text on image: text on an image lies on a scrim or on a surface, and the computed contrast reaches 4.5:1
 * over a white and a black image pixel in both modes (error, US-E15-004 AK2).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r06_text_on_image implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R06';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        foreach ($context->blocks as $entry) {
            foreach (check_context::type($entry)->get_text_on_image($entry['block']->props) as $item) {
                if ($item['overlay'] === 'none') {
                    $result->add('R06', result::ERROR, 'r06_nooverlay', [], $entry, $item['field']);
                    continue;
                }
                if ($item['overlay'] !== 'scrim') {
                    continue;
                }
                foreach (tokens::MODES as $mode) {
                    $ratio = tokens::contrast_on_overlay(
                        tokens::colour('text-on-overlay', $mode),
                        tokens::colour('hero-overlay', $mode)
                    );
                    if ($ratio < tokens::THRESHOLDS['text']) {
                        $result->add('R06', result::ERROR, 'r06_contrast', [
                            'ratio' => format_float(floor($ratio * 100) / 100, 2),
                            'mode' => get_string('mode:' . $mode, 'local_ltqbuilder'),
                        ], $entry, $item['field']);
                        break;
                    }
                }
            }
        }
    }
}
