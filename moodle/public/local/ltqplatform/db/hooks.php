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
 * Hook callbacks of local_ltqplatform.
 *
 * The callback for tool_ltqmetrics only runs if that plugin is installed. Without it the hook class does not exist
 * and the hook manager never dispatches the callback, so the metrics stay an optional addition.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
        'callback' => [\local_ltqplatform\local\hook_callbacks::class, 'before_standard_top_of_body_html'],
    ],
    [
        'hook' => \core_course\hook\before_course_deleted::class,
        'callback' => [\local_ltqplatform\local\hook_callbacks::class, 'before_course_deleted'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqplatform\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \tool_ltqmetrics\hook\metrics_collection::class,
        'callback' => [\local_ltqplatform\local\metrics::class, 'collect'],
    ],
];
