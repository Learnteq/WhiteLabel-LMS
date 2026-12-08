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
 * Hook callbacks of local_ltqteamview.
 *
 * core\hook\navigation\primary_extend, core_user\hook\extend_user_menu, core\hook\access\after_role_assigned and
 * core\hook\access\after_role_unassigned exist in Moodle 5.1, 5.2 and 5.3; extend_user_menu changed in 5.3 (see
 * classes/local/compat.php). The feature registration hook exists in local_ltqconsole.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqteamview\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\local_ltqteamview\local\hook_callbacks::class, 'primary_extend'],
    ],
    [
        'hook' => \core_user\hook\extend_user_menu::class,
        'callback' => [\local_ltqteamview\local\hook_callbacks::class, 'extend_user_menu'],
    ],
    [
        'hook' => \core\hook\access\after_role_assigned::class,
        'callback' => [\local_ltqteamview\local\hook_callbacks::class, 'role_changed'],
    ],
    [
        'hook' => \core\hook\access\after_role_unassigned::class,
        'callback' => [\local_ltqteamview\local\hook_callbacks::class, 'role_changed'],
    ],
];
