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
 * Support of the official Moodle app (US-E04-011): "My feedback" in the main menu of the app.
 *
 * The handler asks the instance first (init method); with the feature switched off or without the capability the
 * handler is disabled and the app shows no entry and no error (US-E04-011 AK3).
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'local_ltqfeedback' => [
        'handlers' => [
            'myfeedback' => [
                'delegate' => 'CoreMainMenuDelegate',
                'method' => 'mobile_view',
                'init' => 'mobile_init',
                'displaydata' => [
                    'title' => 'myfeedback',
                    'icon' => 'fas-comments',
                    'class' => 'local-ltqfeedback-mobile',
                ],
                'priority' => 300,
            ],
        ],
        'lang' => [
            ['myfeedback', 'local_ltqfeedback'],
        ],
    ],
];
