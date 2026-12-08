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
 * Rule R10 Mandatory login block: the login page contains the block with login form and single sign-on exactly
 * once (error, US-E13-006 AK1). Other pages must not contain it.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r10_login_block implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R10';
    }

    /** @var string Function a block provides to count as login block. */
    public const PROVIDES = 'loginform';

    #[\Override]
    public function check(check_context $context, result $result): void {
        $found = [];
        foreach ($context->blocks as $entry) {
            if (in_array(self::PROVIDES, check_context::type($entry)->provides(), true)) {
                $found[] = $entry;
            }
        }
        if ($context->kind === 'login') {
            if (!$found) {
                $result->add('R10', result::ERROR, 'r10_missing', [], null, '/sections');
            }
            foreach (array_slice($found, 1) as $entry) {
                $result->add('R10', result::ERROR, 'r10_multiple', [], $entry, '');
            }
            return;
        }
        foreach ($found as $entry) {
            $result->add('R10', result::ERROR, 'r10_wrongpage', [], $entry, '');
        }
    }
}
