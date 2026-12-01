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
 * Accessible error messages of admin settings (US-E12-015 AK2, QA-T0.1.0-007).
 *
 * The core template shows setting errors as plain text above the field, without a live region and without a link to
 * the field. Settings of the theme render the error themselves instead: in an element with an id and role="alert",
 * referenced by aria-describedby of the field, which is marked with aria-invalid="true".
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait accessible_error {
    /**
     * Render the setting with an accessible error message, if there is one.
     *
     * @param callable $render Renders the setting with the core template, returns HTML.
     * @return string HTML.
     */
    protected function render_with_accessible_error(callable $render): string {
        $adminroot = admin_get_root();
        $fullname = $this->get_full_name();
        if (!isset($adminroot->errors[$fullname])) {
            return $render();
        }
        // The core template would show the message a second time without the relation to the field.
        $entry = $adminroot->errors[$fullname];
        unset($adminroot->errors[$fullname]);
        try {
            $html = $render();
        } finally {
            $adminroot->errors[$fullname] = $entry;
        }
        $id = $this->get_id();
        $errorid = $id . '_error';
        $alert = \html_writer::div(s((string) $entry->error), 'error text-danger mb-2', ['id' => $errorid, 'role' => 'alert']);
        $count = 0;
        $html = preg_replace(
            '/<(textarea|input)\b(?=[^>]*\bid="' . preg_quote($id, '/') . '")/',
            '<$1 aria-invalid="true" aria-describedby="' . $errorid . '"',
            $html,
            1,
            $count
        );
        $marker = '<div class="form-setting col-sm-9">';
        $position = strpos($html, $marker);
        if ($position === false) {
            return $alert . $html;
        }
        $position += strlen($marker);
        return substr($html, 0, $position) . $alert . substr($html, $position);
    }
}
