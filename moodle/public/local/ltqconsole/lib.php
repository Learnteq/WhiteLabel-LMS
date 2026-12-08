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
 * Navigation callbacks of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the console link to the course administration.
 *
 * @param navigation_node $navigation Course administration node.
 * @param stdClass $course Course.
 * @param context_course $context Course context.
 * @return void
 */
function local_ltqconsole_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    if (!has_capability('local/ltqconsole:manageflags', $context)) {
        return;
    }
    $navigation->add(
        get_string('featureflags', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/index.php', ['contextid' => $context->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_ltqconsole',
        new pix_icon('i/settings', ''),
    );
}

/**
 * Add the console link to the category administration.
 *
 * @param navigation_node $navigation Category administration node.
 * @param context_coursecat $context Category context.
 * @return void
 */
function local_ltqconsole_extend_navigation_category_settings(navigation_node $navigation, context_coursecat $context): void {
    if (!has_capability('local/ltqconsole:manageflags', $context)) {
        return;
    }
    $navigation->add(
        get_string('featureflags', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/index.php', ['contextid' => $context->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_ltqconsole',
        new pix_icon('i/settings', ''),
    );
}
