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
 * Hook callbacks of local_ltqcompliance.
 *
 * The hooks core_enrol\hook\after_user_enrolled, core_enrol\hook\before_user_enrolment_removed,
 * core_completion\hook\after_cm_completion_updated, core_course\hook\before_course_deleted,
 * core_user\hook\before_user_deleted and core\hook\navigation\primary_extend exist with the same signature in
 * Moodle 5.1, 5.2 and 5.3; the feature registration hook of the control console exists in local_ltqconsole.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core_enrol\hook\after_user_enrolled::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'user_enrolled'],
    ],
    [
        'hook' => \core_enrol\hook\before_user_enrolment_removed::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'user_enrolment_removed'],
    ],
    [
        'hook' => \core_completion\hook\after_cm_completion_updated::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'cm_completion_updated'],
    ],
    [
        'hook' => \core_course\hook\before_course_deleted::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'course_deleted'],
    ],
    [
        'hook' => \core_user\hook\before_user_deleted::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'user_deleted'],
    ],
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\local_ltqcompliance\local\hook_callbacks::class, 'primary_extend'],
    ],
];
