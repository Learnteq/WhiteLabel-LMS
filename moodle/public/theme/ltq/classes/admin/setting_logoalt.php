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

namespace theme_ltq\admin;

/**
 * Alternative text of the logo, required as soon as a logo is configured (US-E15-001 AK4).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_logoalt extends \admin_setting_configtext {
    /**
     * Validate the alternative text.
     *
     * @param string $data Submitted text.
     * @return mixed True if valid, else the error message.
     */
    public function validate($data) {
        $logo = get_config('theme_ltq', 'logo');
        if (trim((string) $data) === '' && !empty($logo)) {
            return get_string('logoaltrequired', 'theme_ltq');
        }
        return parent::validate($data);
    }
}
