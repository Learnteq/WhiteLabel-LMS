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
 * Hook callbacks of local_ltqtemplates.
 *
 * Both hooks exist with the same signature in Moodle 5.1, 5.2 and 5.3: the feature registration of the control console
 * and the definition of the course settings form (public/course/classes/hook/after_form_definition.php).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqtemplates\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core_course\hook\after_form_definition::class,
        'callback' => [\local_ltqtemplates\local\hook_callbacks::class, 'after_course_form_definition'],
    ],
];
