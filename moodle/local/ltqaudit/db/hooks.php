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
 * Hook callbacks of local_ltqaudit.
 *
 * The hook core_user\hook\before_user_updated exists with the same signature (properties user and currentuserdata)
 * in Moodle 5.1, 5.2 and 5.3; the feature registration hook of the control console exists in local_ltqconsole.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqaudit\local\hook_callbacks::class, 'declare_features'],
    ],
    [
        'hook' => \core_user\hook\before_user_updated::class,
        'callback' => [\local_ltqaudit\local\hook_callbacks::class, 'before_user_updated'],
    ],
];
