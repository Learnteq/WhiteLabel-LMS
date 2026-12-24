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
 * Hook callbacks of theme_ltq.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core\hook\output\before_html_attributes::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'before_html_attributes'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'before_standard_head_html_generation'],
    ],
    [
        'hook' => \core_user\hook\extend_user_menu::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'extend_user_menu'],
    ],
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'primary_extend'],
    ],
    [
        'hook' => \core_user\hook\after_login_completed::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'after_login_completed'],
    ],
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\theme_ltq\local\hook_callbacks::class, 'declare_features'],
    ],
];
