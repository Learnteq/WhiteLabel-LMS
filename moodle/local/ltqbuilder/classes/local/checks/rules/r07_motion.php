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
 * Rule R07 Motion: autoplay only when reduced motion is respected, and a pause control for movement longer than
 * 5 seconds (error, US-E12-004, WCAG 2.2.2).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r07_motion implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R07';
    }

    /** @var int Seconds of movement that need a pause control. */
    public const MAX_SECONDS = 5;

    #[\Override]
    public function check(check_context $context, result $result): void {
        foreach ($context->blocks as $entry) {
            foreach (check_context::type($entry)->get_motion($entry['block']->props) as $motion) {
                if (empty($motion['autoplay'])) {
                    continue;
                }
                if (empty($motion['reducedmotion'])) {
                    $result->add('R07', result::ERROR, 'r07_reducedmotion', [], $entry, $motion['field']);
                }
                if ((int) ($motion['duration'] ?? 0) > self::MAX_SECONDS && empty($motion['pausable'])) {
                    $result->add('R07', result::ERROR, 'r07_pause', ['seconds' => self::MAX_SECONDS], $entry, $motion['field']);
                }
            }
        }
    }
}
