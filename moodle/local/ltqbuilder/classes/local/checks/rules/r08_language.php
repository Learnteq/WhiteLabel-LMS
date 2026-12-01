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
 * Rule R08 Language: the page language is set and installed and matches the language of the page record; block
 * languages differ from the page language (warnings, US-E15-008).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r08_language implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R08';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        $lang = (string) ($context->doc->meta->lang ?? '');
        $installed = get_string_manager()->get_list_of_translations(true);
        if ($lang === '') {
            $result->add('R08', result::WARNING, 'r08_missing', [], null, '/meta/lang');
        } else if (!isset($installed[$lang])) {
            $result->add('R08', result::WARNING, 'r08_notinstalled', ['lang' => $lang], null, '/meta/lang');
        }
        if ($context->pagelang !== '' && $lang !== '' && $context->pagelang !== $lang) {
            $result->add(
                'R08',
                result::WARNING,
                'r08_mismatch',
                ['lang' => $lang, 'pagelang' => $context->pagelang],
                null,
                '/meta/lang'
            );
        }
        foreach ($context->blocks as $entry) {
            $blocklang = (string) ($entry['block']->lang ?? '');
            if ($blocklang !== '' && $blocklang === $lang) {
                $result->add('R08', result::WARNING, 'r08_redundant', ['lang' => $blocklang], $entry, '');
            }
        }
    }
}
