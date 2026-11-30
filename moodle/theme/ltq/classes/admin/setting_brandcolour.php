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

use theme_ltq\local\tokens\brand;
use theme_ltq\local\tokens\color;

/**
 * Brand colour setting with contrast check on save (US-E15-001 AK2).
 *
 * Only #rgb and #rrggbb are accepted. The colour is checked against all contrast pairs in light and dark mode.
 * A colour that fails is corrected to the nearest conformant step of its scale (like the token build); the entered
 * value and the conformant variants are both shown. A colour without any conformant step is rejected, and the last
 * valid value stays live (US-E12-015).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_brandcolour extends \admin_setting_configcolourpicker {
    use accessible_error;

    /**
     * Constructor.
     *
     * @param string $name Setting name with plugin prefix.
     * @param string $visiblename Label.
     * @param string $description Help text.
     * @param string $defaultsetting Default value, empty for the colour of the design system.
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, null, false);
    }

    /**
     * Check a value.
     *
     * @param string $data Submitted value.
     * @return string Empty string if valid, else the error message as plain text (the admin template escapes it).
     */
    public function check(string $data): string {
        $data = trim($data);
        if ($data === '') {
            return '';
        }
        if (!color::is_valid_hex($data)) {
            return get_string('brandcolourinvalid', 'theme_ltq', $data);
        }
        $result = (new brand())->compute($data);
        if (!$result['ok']) {
            return get_string('brandcolournoconformant', 'theme_ltq', $data);
        }
        return '';
    }

    /**
     * Save the setting after the contrast check.
     *
     * @param string $data Submitted value.
     * @return string Empty string on success, else the error message.
     */
    public function write_setting($data) {
        $data = trim((string) $data);
        $error = $this->check($data);
        if ($error !== '') {
            return $error;
        }
        if ($data !== '' && $data[0] !== '#') {
            $data = '#' . $data;
        }
        $data = $data === '' ? '' : color::to_hex(color::parse_hex($data));
        return $this->config_write($this->name, $data) ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * Summary of the conformant variants of a valid brand colour.
     *
     * @param string $value Stored brand colour.
     * @return string HTML.
     */
    public static function summary(string $value): string {
        if ($value === '' || !color::is_valid_hex($value)) {
            return '';
        }
        $result = (new brand())->compute($value);
        if (!$result['ok']) {
            return '';
        }
        $a = (object) [
            'input' => $result['input'],
            'light' => $result['conformant']['light'],
            'dark' => $result['conformant']['dark'],
            'lightratio' => format_float(color::contrast('#ffffff', $result['conformant']['light']), 2),
        ];
        $key = $result['adjustments'] ? 'brandcolourcorrected' : 'brandcolourconformant';
        return \html_writer::div(
            get_string($key, 'theme_ltq', $a),
            'ltq-brandcolour-summary alert alert-info mt-2',
            ['data-region' => 'ltq-brandcolour-summary']
        );
    }

    /**
     * Render the setting with the summary of the conformant variants below the description and an accessible error.
     *
     * @param mixed $data Current value.
     * @param string $query Search query.
     * @return string HTML.
     */
    public function output_html($data, $query = '') {
        $description = $this->description;
        $this->description .= self::summary((string) $data);
        try {
            return $this->render_with_accessible_error(fn() => parent::output_html($data, $query));
        } finally {
            $this->description = $description;
        }
    }
}
