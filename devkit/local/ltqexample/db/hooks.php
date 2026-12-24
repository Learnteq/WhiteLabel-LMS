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
 * Registrations of the example plugin at every own hook of the suite.
 *
 * @package    local_ltqexample
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \theme_ltq\hook\slot_content::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'slot_content'],
    ],
    [
        'hook' => \local_ltqbuilder\hook\block_registration::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'block_types'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'features'],
    ],
    [
        'hook' => \local_ltqcontent\hook\provenance_values::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'provenance_values'],
    ],
    [
        'hook' => \local_ltqa11y\hook\known_limitations::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'known_limitations'],
    ],
    [
        'hook' => \block_ltqgrading\hook\source_registration::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'grading_sources'],
    ],
    [
        'hook' => \tool_ltqmetrics\hook\metrics_collection::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'metrics'],
    ],
    [
        'hook' => \tool_ltqpresets\hook\offonly_registration::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'offonly'],
    ],
];
