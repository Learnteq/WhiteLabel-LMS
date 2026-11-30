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
use theme_ltq\local\compat;

/**
 * Status check: which colour mode layer theme_ltq uses (US-E12-003, QA-T0.1.0-004).
 *
 * Where Moodle brings its own colour mode but it is switched off, the theme keeps its own layer. The check says so
 * and links to the core setting, so admins can hand the colour mode over to the core.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class colourmode extends check {
    #[\Override]
    public function get_name(): string {
        return get_string('check_colourmode', 'theme_ltq');
    }

    #[\Override]
    public function get_action_link(): ?\action_link {
        if (!compat::has_core_colour_mode()) {
            return null;
        }
        return new \action_link(
            new \moodle_url('/admin/settings.php', ['section' => 'themesettingboost']),
            get_string('corecolourmode', 'theme_ltq')
        );
    }

    #[\Override]
    public function get_result(): result {
        if (!compat::has_core_colour_mode()) {
            return new result(result::OK, get_string('check_colourmode_own', 'theme_ltq'));
        }
        if (compat::uses_core_colour_mode()) {
            return new result(result::OK, get_string('check_colourmode_core', 'theme_ltq'));
        }
        return new result(result::INFO, get_string('check_colourmode_coreoff', 'theme_ltq'));
    }
}
