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
 * Observers of local_ltqaudit (07, section 7.3).
 *
 * The list matches classes/local/catalogue.php (a unit test compares both). Events of optional plugins of the suite
 * (local_ltqconsole, tool_ltqpresets, tool_ltqexport, factor_ltqrecovery, local_ltqsso) and of the optional core
 * plugin factor_email are observed by name; without the plugin the observer never runs. The observers are not
 * internal, so events inside a transaction are only logged after the commit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_loggedin',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_loggedout',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_login_failed',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_loggedinas',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_login_failed',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_mfa\event\user_passed_mfa',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_mfa\event\user_failed_mfa',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_unassigned',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_deleted',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\capability_assigned',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\capability_unassigned',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_allow_assign_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_allow_override_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_allow_switch_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_allow_view_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\config_log_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_restored',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\local_ltqconsole\event\feature_state_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\local_ltqconsole\event\approval_recorded',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\local_ltqconsole\event\approval_revoked',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqpresets\event\preset_applied',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqpresets\event\preset_undone',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqpresets\event\preset_imported',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqpresets\event\preset_deleted',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_backup_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\grade_exported',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqexport\event\export_started',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqexport\event\export_completed',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqexport\event\export_downloaded',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_ltqpresets\event\preset_exported',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_password_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_password_policy_failed',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_token_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_token_sent',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_mfa\event\user_setup_factor',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_mfa\event\user_revoked_factor',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\tool_mfa\event\user_deleted_factor',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\factor_ltqrecovery\event\codes_generated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\factor_ltqrecovery\event\code_used',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\local_ltqsso\event\configuration_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\local_ltqsso\event\configuration_rolled_back',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\factor_email\event\unauth_email',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_service_created',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_service_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_service_deleted',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_service_user_added',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\webservice_service_user_removed',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\questions_exported',
        'callback' => [\local_ltqaudit\local\observer::class, 'record'],
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => [\local_ltqaudit\local\observer::class, 'user_updated'],
        'internal' => false,
    ],
];
