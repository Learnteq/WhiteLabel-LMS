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
 * Hook callbacks of local_ltqa11y.
 *
 * The output hook before_footer_html_generation exists in Moodle 5.1, 5.2 and 5.3 (public/lib/classes/hook/output/,
 * dispatched in core_renderer::footer()); the feature registration hook of the control console exists in
 * local_ltqconsole.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqa11y\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_ltqa11y\local\hook_callbacks::class, 'add_footer_links'],
    ],
    [
        'hook' => \local_ltqa11y\hook\known_limitations::class,
        'callback' => [\local_ltqa11y\local\limitations::class, 'add_builtin'],
    ],
];
