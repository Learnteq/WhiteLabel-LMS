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

namespace theme_ltq\check;

use core\check\check;
use core\check\result;
use theme_ltq\local\scss;

/**
 * Status check: whether the stored additional SCSS of theme_ltq is applied (US-E12-015 AK3, AK4).
 *
 * The live compilation leaves out additional SCSS that does not compile or overrides protected colour tokens. This
 * check tells admins when that happened and why, with the time of the check.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class customscss extends check {
    #[\Override]
    public function get_name(): string {
        return get_string('check_customscss', 'theme_ltq');
    }

    #[\Override]
    public function get_action_link(): ?\action_link {
        return new \action_link(
            new \moodle_url('/admin/settings.php', ['section' => 'themesettingltq']),
            get_string('configtitle', 'theme_ltq')
        );
    }

    #[\Override]
    public function get_result(): result {
        $failure = scss::custom_scss_failure();
        if ($failure === null) {
            return new result(result::OK, get_string('check_customscss_ok', 'theme_ltq'));
        }
        return new result(
            result::ERROR,
            get_string('check_customscss_error', 'theme_ltq', userdate($failure['time'])),
            s($failure['error'])
        );
    }
}
