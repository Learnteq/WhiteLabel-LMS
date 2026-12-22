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
 * Hook callbacks of block_ltqnext.
 *
 * The hook core_completion\hook\after_cm_completion_updated exists with the same signature in Moodle 5.1, 5.2 and 5.3
 * (public/completion/classes/hook/after_cm_completion_updated.php).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\block_ltqnext\local\hook_callbacks::class, 'report_milestone'],
    ],
    [
        'hook' => \core_completion\hook\after_cm_completion_updated::class,
        'callback' => [\block_ltqnext\local\hook_callbacks::class, 'completion_updated'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\block_ltqnext\local\hook_callbacks::class, 'declare_features'],
    ],
];
