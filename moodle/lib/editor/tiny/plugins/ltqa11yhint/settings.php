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

/**
 * Settings of tiny_ltqa11yhint: active check rules of the instance and the state of the related core functions.
 *
 * Switching the whole check and the automatic hint is done with the feature keys of the control console, per
 * instance, category and course, and through presets of tool_ltqpresets.
 *
 * @package    tiny_ltqa11yhint
 * @category   admin
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $choices = [];
    foreach (\tiny_ltqa11yhint\local\rules::all() as $rule) {
        $choices[$rule] = new lang_string('rule_' . $rule, 'tiny_ltqa11yhint');
    }
    $settings->add(new admin_setting_configmulticheckbox(
        'tiny_ltqa11yhint/' . \tiny_ltqa11yhint\local\rules::SETTING,
        new lang_string('settings_rules', 'tiny_ltqa11yhint'),
        new lang_string('settings_rules_desc', 'tiny_ltqa11yhint'),
        \tiny_ltqa11yhint\local\rules::defaults(),
        $choices
    ));

    $yes = get_string('yes');
    $no = get_string('no');
    $status = (object) [
        'mediaalt' => \tiny_ltqa11yhint\local\compat::media_requires_alt() ? $yes : $no,
        'corechecker' => \tiny_ltqa11yhint\local\compat::core_checker_available() ? $yes : $no,
    ];
    $settings->add(new admin_setting_heading(
        'tiny_ltqa11yhint/corefunctions',
        new lang_string('settings_core', 'tiny_ltqa11yhint'),
        new lang_string('settings_core_desc', 'tiny_ltqa11yhint', $status)
    ));
}
