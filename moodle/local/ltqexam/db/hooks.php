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
 * Hook callbacks of local_ltqexam.
 *
 * All hooks exist with the same signature in Moodle 5.1, 5.2 and 5.3: the feature registration of the control console,
 * the output hooks of the core (public/lib/classes/hook/output) and the state change of quiz attempts
 * (public/mod/quiz/classes/hook/attempt_state_changed.php).
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqexam\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_ltqexam\local\hook_callbacks::class, 'before_http_headers'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_ltqexam\local\hook_callbacks::class, 'before_footer_html_generation'],
    ],
    [
        'hook' => \mod_quiz\hook\attempt_state_changed::class,
        'callback' => [\local_ltqexam\local\hook_callbacks::class, 'attempt_state_changed'],
    ],
];
