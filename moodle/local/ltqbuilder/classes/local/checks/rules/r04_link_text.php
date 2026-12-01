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
 * Rule R04 Link text: no empty links, no texts like 'click here' without context (errors), links that open a new
 * window are announced and equal texts lead to equal targets (warnings), US-E18-003.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r04_link_text implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R04';
    }

    /** @var string[] Link texts without context, in German and English. */
    private const GENERIC = ['hier', 'hier klicken', 'klicken sie hier', 'mehr', 'mehr erfahren', 'weiter', 'weiterlesen',
        'link', 'here', 'click here', 'more', 'read more', 'learn more', 'continue', 'details'];

    #[\Override]
    public function check(check_context $context, result $result): void {
        $targets = [];
        foreach ($context->blocks as $entry) {
            $type = check_context::type($entry);
            foreach ($type->get_links($entry['block']->props) as $link) {
                $text = trim(preg_replace("/\s+/u", ' ', (string) $link['text']));
                $normalised = \core_text::strtolower(trim($text, ' .:!?…»›>'));
                if ($text === '') {
                    $result->add('R04', result::ERROR, 'r04_empty', [], $entry, $link['field']);
                    continue;
                }
                if (in_array($normalised, self::GENERIC, true)) {
                    $result->add('R04', result::ERROR, 'r04_generic', ['text' => $text], $entry, $link['field']);
                }
                if (!empty($link['newwindow']) && !$type instanceof \local_ltqbuilder\block\button) {
                    $result->add('R04', result::WARNING, 'r04_newwindow', ['text' => $text], $entry, $link['field']);
                }
                $url = (string) $link['url'];
                if (isset($targets[$normalised]) && $targets[$normalised] !== $url) {
                    $result->add('R04', result::WARNING, 'r04_ambiguous', ['text' => $text], $entry, $link['field']);
                }
                $targets[$normalised] = $targets[$normalised] ?? $url;
            }
        }
    }
}
