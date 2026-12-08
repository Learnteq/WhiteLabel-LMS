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

use theme_ltq\local\scss_validator;

/**
 * Additional SCSS for experts, validated before it goes live (US-E12-015).
 *
 * The code is first parsed on its own, then compiled together with the whole theme in a staging run. Only code that
 * passes both is saved and compiled into the live CSS. Otherwise the error (with line number) is shown, the entered
 * code stays in the form as a draft and the last valid CSS stays live.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_customscss extends \admin_setting_configtextarea {
    use accessible_error;

    /**
     * Validate the SCSS.
     *
     * @param string $data Submitted SCSS.
     * @return mixed True if valid, else the error message.
     */
    public function validate($data) {
        $error = (new scss_validator())->validate((string) $data);
        return $error === null ? true : $error;
    }

    /**
     * Save valid SCSS and forget the result of the check of the previous code.
     *
     * @param string $data Submitted SCSS.
     * @return string Empty string on success, else the error message.
     */
    public function write_setting($data) {
        $error = parent::write_setting($data);
        if ($error === '') {
            unset_config('customscssstate', 'theme_ltq');
        }
        return $error;
    }

    /**
     * Render the setting with an accessible error message.
     *
     * @param mixed $data Current value.
     * @param string $query Search query.
     * @return string HTML.
     */
    public function output_html($data, $query = '') {
        return $this->render_with_accessible_error(fn() => parent::output_html($data, $query));
    }
}
