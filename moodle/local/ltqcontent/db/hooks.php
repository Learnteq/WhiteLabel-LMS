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
 * Hook callbacks of local_ltqcontent.
 *
 * The course form hooks of core_course exist with the same signatures in Moodle 5.1, 5.2 and 5.3
 * (public/course/classes/hook/). The output hook before_footer_html_generation is the fallback of the output
 * regions of EP-01 that the documentation names for pages without them.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core_course\hook\after_form_definition::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'course_form_definition'],
    ],
    [
        'hook' => \core_course\hook\after_form_validation::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'course_form_validation'],
    ],
    [
        'hook' => \core_course\hook\after_form_submission::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'course_form_submission'],
    ],
    [
        'hook' => \core_course\hook\before_course_deleted::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'before_course_deleted'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'before_footer'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqcontent\local\hook_callbacks::class, 'declare_features'],
    ],
];
