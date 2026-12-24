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

namespace local_ltqaudit\local;

/**
 * Catalogue of the security relevant events (US-E19-010): category of each event and the keys of the event data
 * "other" that may enter the payload.
 *
 * Only identifiers, numbers and states enter the log (07, section 7.1 and 8.6). User names, e-mail addresses, full
 * names, session ids, tokens and setting values are never listed, so they never reach the table or the forwarding.
 * All core classes exist with the same data in Moodle 5.1, 5.2 and 5.3 (public/lib/classes/event/ and
 * public/admin/tool/mfa/classes/event/). Events of other plugins of the suite are observed by name; when such a plugin
 * is missing, its observer never runs. The abstract class \core\event\grade_exported covers all grade export plugins,
 * because the event manager also calls the observers of the parent classes.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalogue {
    /** @var string Category: sign-in and sign-out, also failed attempts and multi-factor steps. */
    public const LOGIN = 'login';

    /** @var string Category: roles, role assignments and capabilities. */
    public const ROLE = 'role';

    /** @var string Category: settings, feature keys, presets and restores. */
    public const CONFIG = 'config';

    /** @var string Category: data leaving the instance (exports, backups, downloads). */
    public const EXPORT = 'export';

    /** @var string Category: accounts, passwords, factors, tokens and single sign-on. */
    public const AUTH = 'auth';

    /** @var string[] All categories in the order of the filter. */
    public const CATEGORIES = [self::LOGIN, self::ROLE, self::CONFIG, self::EXPORT, self::AUTH];

    /** @var string Name of the own record for a suspended account (no core event exists). */
    public const USER_SUSPENDED = 'local_ltqaudit:user_suspended';

    /** @var string Name of the own record for an account that is no longer suspended. */
    public const USER_UNSUSPENDED = 'local_ltqaudit:user_unsuspended';

    /** @var string Name of the own record for a CSV download of the security log (ASVS V7, data leaving the
     * instance). */
    public const LOG_DOWNLOADED = 'local_ltqaudit:log_downloaded';

    /** @var string Name of the own record for a read of the security log through the web service. */
    public const LOG_READ = 'local_ltqaudit:log_read';

    /** @var string Own record: an auditor opened the security log in the browser (US-E25-001 AK3). */
    public const LOG_VIEWED = 'local_ltqaudit:log_viewed';

    /** @var string Own record: an auditor opened the data protection evidence (US-E25-004). */
    public const DATAPROTECTION_VIEWED = 'local_ltqaudit:dataprotection_viewed';

    /** @var string Own record: an auditor opened a report source of the audit centre (US-E28-008). */
    public const SOURCE_VIEWED = 'local_ltqaudit:source_viewed';

    /** @var string Own record: an auditor downloaded a report source of the audit centre (US-E28-008). */
    public const SOURCE_DOWNLOADED = 'local_ltqaudit:source_downloaded';

    /** @var string Own record: read access for an auditor granted until a date (US-E25-001). */
    public const AUDITOR_GRANTED = 'local_ltqaudit:auditor_granted';

    /** @var string Own record: read access of an auditor ended (expired, revoked, replaced or removed). */
    public const AUDITOR_ENDED = 'local_ltqaudit:auditor_ended';

    /** @var string Name of the own record written when a plugin was found that was not installed before. */
    public const PLUGIN_INSTALLED = 'local_ltqaudit:plugin_installed';

    /** @var string Name of the own record written when the version of a plugin or of the core has changed. */
    public const PLUGIN_UPDATED = 'local_ltqaudit:plugin_updated';

    /** @var string Name of the own record written when a plugin is no longer installed. */
    public const PLUGIN_REMOVED = 'local_ltqaudit:plugin_removed';

    /** @var string Name of the own record written before the uninstallation deletes the security log. */
    public const LOG_UNINSTALLED = 'local_ltqaudit:log_uninstalled';

    /** @var string[] Settings of this plugin whose old and new values enter the payload: they are not secret and a
     * change of them affects the security log itself (US-E19-010 AK2). */
    public const OWN_SETTINGS = ['retention', 'forward'];

    /** @var array<string, string> Codes for the localised failure reason of tool_mfa user_failed_mfa (string
     * identifier of tool_mfa to code), the same in Moodle 5.1 to 5.3. */
    public const MFA_FAILURE_REASONS = [
        'event:faillockout' => 'lockout',
        'event:failfactor' => 'factor',
        'event:failnotenoughfactors' => 'notenoughfactors',
    ];

    /** @var int[] Backup modes that create a file for a person (general and asynchronous); automated backups,
     * imports and course copies stay inside the instance or run without a person (backup::MODE_* in
     * public/backup/backup.class.php, unchanged in 5.1 to 5.3). */
    public const BACKUP_MODES = [10, 70];

    /**
     * Events with category and the keys of "other" that may enter the payload.
     *
     * @return array<string, array{0: string, 1: string[]}>
     */
    public static function events(): array {
        return [
            // Sign-in.
            '\core\event\user_loggedin' => [self::LOGIN, []],
            '\core\event\user_loggedout' => [self::LOGIN, []],
            '\core\event\user_login_failed' => [self::LOGIN, ['reason']],
            '\core\event\user_loggedinas' => [self::LOGIN, []],
            '\core\event\webservice_login_failed' => [self::LOGIN, ['method', 'reason']],
            '\tool_mfa\event\user_passed_mfa' => [self::LOGIN, []],
            '\tool_mfa\event\user_failed_mfa' => [self::LOGIN, ['failurereason']],
            '\factor_email\event\unauth_email' => [self::AUTH, []],
            // Roles and capabilities.
            '\core\event\role_assigned' => [self::ROLE, ['component']],
            '\core\event\role_unassigned' => [self::ROLE, ['component']],
            '\core\event\role_created' => [self::ROLE, ['archetype']],
            '\core\event\role_updated' => [self::ROLE, []],
            '\core\event\role_deleted' => [self::ROLE, []],
            '\core\event\capability_assigned' => [self::ROLE, ['capability', 'oldpermission', 'permission']],
            '\core\event\capability_unassigned' => [self::ROLE, ['capability']],
            '\core\event\role_allow_assign_updated' => [self::ROLE, ['targetroleid', 'allow']],
            '\core\event\role_allow_override_updated' => [self::ROLE, ['targetroleid', 'allow']],
            '\core\event\role_allow_switch_updated' => [self::ROLE, ['targetroleid', 'allow']],
            '\core\event\role_allow_view_updated' => [self::ROLE, ['targetroleid', 'allow']],
            '\core\event\webservice_service_created' => [self::ROLE, []],
            '\core\event\webservice_service_updated' => [self::ROLE, []],
            '\core\event\webservice_service_deleted' => [self::ROLE, []],
            '\core\event\webservice_service_user_added' => [self::ROLE, []],
            '\core\event\webservice_service_user_removed' => [self::ROLE, []],
            // Configuration.
            '\core\event\config_log_created' => [self::CONFIG, ['plugin', 'name']],
            '\core\event\course_restored' => [self::CONFIG, ['type', 'target', 'mode', 'operation', 'samesite',
                'originalcourseid']],
            '\local_ltqconsole\event\feature_state_updated' => [self::CONFIG, ['feature', 'oldstate', 'newstate', 'level']],
            '\local_ltqconsole\event\approval_recorded' => [self::CONFIG, ['feature']],
            '\local_ltqconsole\event\approval_revoked' => [self::CONFIG, ['feature', 'reason']],
            '\tool_ltqpresets\event\preset_applied' => [self::CONFIG, ['presetid', 'runuuid', 'changecount', 'origin']],
            '\tool_ltqpresets\event\preset_undone' => [self::CONFIG, ['presetid', 'undonerunuuid', 'changecount']],
            '\tool_ltqpresets\event\preset_imported' => [self::CONFIG, ['presetid', 'presetversion']],
            '\tool_ltqpresets\event\preset_deleted' => [self::CONFIG, ['presetid', 'presetversion']],
            // Exports.
            '\core\event\course_backup_created' => [self::EXPORT, ['format', 'mode', 'type', 'interactive']],
            '\core\event\grade_exported' => [self::EXPORT, []],
            '\core\event\questions_exported' => [self::EXPORT, ['format', 'categoryid']],
            '\tool_ltqexport\event\export_started' => [self::EXPORT, ['jobuuid', 'kind', 'itemcount']],
            '\tool_ltqexport\event\export_completed' => [self::EXPORT, ['jobuuid', 'status', 'filecount', 'sha256']],
            '\tool_ltqexport\event\export_downloaded' => [self::EXPORT, ['jobuuid']],
            '\tool_ltqpresets\event\preset_exported' => [self::EXPORT, ['presetid', 'presetversion', 'type', 'origin']],
            // Accounts and authentication.
            '\core\event\user_created' => [self::AUTH, []],
            '\core\event\user_deleted' => [self::AUTH, []],
            '\core\event\user_password_updated' => [self::AUTH, ['forgottenreset']],
            '\core\event\user_password_policy_failed' => [self::AUTH, []],
            '\core\event\webservice_token_created' => [self::AUTH, ['auto']],
            '\core\event\webservice_token_sent' => [self::AUTH, []],
            '\tool_mfa\event\user_setup_factor' => [self::AUTH, ['factorname']],
            '\tool_mfa\event\user_revoked_factor' => [self::AUTH, ['factorname']],
            '\tool_mfa\event\user_deleted_factor' => [self::AUTH, ['factorname']],
            '\factor_ltqrecovery\event\codes_generated' => [self::AUTH, ['count']],
            '\factor_ltqrecovery\event\code_used' => [self::AUTH, ['remaining']],
            '\local_ltqsso\event\configuration_updated' => [self::AUTH, ['area', 'protocol']],
            '\local_ltqsso\event\configuration_rolled_back' => [self::AUTH, ['backuptime']],
        ];
    }

    /**
     * Catalogue entry of an event class, also for subclasses of a listed abstract class.
     *
     * @param string $eventname Event class with leading backslash.
     * @return array{0: string, 1: string[]}|null
     */
    public static function lookup(string $eventname): ?array {
        $events = self::events();
        if (isset($events[$eventname])) {
            return $events[$eventname];
        }
        $class = ltrim($eventname, '\\');
        if (class_exists($class)) {
            foreach (class_parents($class) as $parent) {
                if (isset($events['\\' . $parent])) {
                    return $events['\\' . $parent];
                }
            }
        }
        return null;
    }

    /**
     * Whether a value may enter the payload: integers, booleans and identifiers of at most 100 characters without
     * spaces (keys, capabilities, setting names, UUIDs, hashes). Free text and names never match.
     *
     * @param mixed $value Value from "other".
     * @return bool
     */
    public static function is_safe_value($value): bool {
        if (is_int($value) || is_bool($value) || $value === null) {
            return true;
        }
        if (is_float($value)) {
            return is_finite($value);
        }
        return is_string($value) && preg_match('~^[A-Za-z0-9_:./\\\\-]{0,100}$~D', $value) === 1;
    }

    /**
     * Code of the localised failure reason of tool_mfa user_failed_mfa: the core stores a translated sentence, which
     * is_safe_value() would always drop. Unknown texts give "other".
     *
     * @param mixed $reason Value of other['failurereason'].
     * @return string lockout, factor, notenoughfactors or other.
     */
    public static function mfa_failure_code($reason): string {
        if (!is_string($reason)) {
            return 'other';
        }
        $manager = get_string_manager();
        foreach (self::MFA_FAILURE_REASONS as $identifier => $code) {
            if (!$manager->string_exists($identifier, 'tool_mfa')) {
                continue;
            }
            // The event was created in the language of the current request; English is compared as well.
            foreach ([current_language(), 'en'] as $lang) {
                if ($reason === $manager->get_string($identifier, 'tool_mfa', null, $lang)) {
                    return $code;
                }
            }
        }
        return 'other';
    }

    /**
     * Label of a category for the report.
     *
     * @param string $category Category.
     * @return string Plain text, escaped by the template.
     */
    public static function category_label(string $category): string {
        if (!in_array($category, self::CATEGORIES, true)) {
            return $category;
        }
        return get_string('category:' . $category, 'local_ltqaudit');
    }
}
