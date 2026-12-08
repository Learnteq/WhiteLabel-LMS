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
 * Hook callbacks of local_ltqbuilder.
 *
 * The callbacks for theme_ltq and local_ltqconsole only run if these plugins are installed. Without them the hook
 * classes do not exist and the hook manager never dispatches them, so the builder has no hard dependency.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqbuilder\hook\block_registration::class,
        'callback' => [\local_ltqbuilder\local\hook_callbacks::class, 'register_block_types'],
        'priority' => 1000,
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_ltqbuilder\local\hook_callbacks::class, 'before_footer'],
    ],
    [
        'hook' => \theme_ltq\hook\slot_content::class,
        'callback' => [\local_ltqbuilder\local\hook_callbacks::class, 'slot_content'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqbuilder\local\hook_callbacks::class, 'declare_features'],
    ],
];
