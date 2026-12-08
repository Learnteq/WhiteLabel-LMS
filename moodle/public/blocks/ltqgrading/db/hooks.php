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
 * Hook callbacks of block_ltqgrading.
 *
 * The block registers its own sources (assignments, quizzes, forums) through its hook source_registration, the same
 * way other plugins add sources for further activity modules, and first, so that its sources cannot be replaced.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\block_ltqgrading\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \block_ltqgrading\hook\source_registration::class,
        'callback' => [\block_ltqgrading\local\hook_callbacks::class, 'register_sources'],
        // Before other plugins, so that a second source of another plugin for the same module is skipped.
        'priority' => 1000,
    ],
];
