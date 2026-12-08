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
 * Rule R09 Landmarks: sections marked as landmark have a unique accessible name (error, US-E18-003).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r09_landmarks implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R09';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        $names = [];
        foreach ($context->doc->sections ?? [] as $s => $section) {
            if (empty($section->landmark)) {
                continue;
            }
            $label = trim((string) ($section->label ?? ''));
            if ($label === '') {
                $result->add('R09', result::ERROR, 'r09_noname', ['section' => $s + 1], null, "/sections/{$s}/label");
                continue;
            }
            $key = \core_text::strtolower($label);
            if (isset($names[$key])) {
                $result->add(
                    'R09',
                    result::ERROR,
                    'r09_duplicate',
                    ['section' => $s + 1, 'label' => $label],
                    null,
                    "/sections/{$s}/label"
                );
            }
            $names[$key] = true;
        }
    }
}
