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

namespace factor_ltqrecovery\local;

/**
 * Renewed confirmation by the person before codes are generated (07, section 6.2: only a form with renewed sign-in).
 *
 * Moodle 5.1 to 5.3 have no general mechanism of the core for sensitive actions. The plugin therefore uses the
 * functions of the core for the sign-in itself:
 * - accounts with a password stored in Moodle (authentication plugins with is_internal(), for example manual) enter
 *   their current password, checked with validate_internal_user_password() of the core;
 * - accounts of other authentication plugins (single sign-on, LDAP) confirm with a sign-in that is not older than the
 *   configured window; otherwise the page offers to sign out and in again (with the factors of tool_mfa).
 * After five wrong passwords in a session only a renewed sign-in helps. A confirmation is valid for two minutes and
 * for one generation; a one-time token of the form prevents that reloading the result page generates codes again.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reauth {
    /** @var string Confirmation with the current password. */
    public const METHOD_PASSWORD = 'password';

    /** @var string Confirmation with a recent sign-in. */
    public const METHOD_RECENTLOGIN = 'recentlogin';

    /** @var int Wrong passwords per session before only a renewed sign-in helps. */
    public const MAX_FAILURES = 5;

    /** @var int Seconds for which a confirmation is valid. */
    public const CONFIRMATION_LIFETIME = 120;

    /** @var int Default window for a recent sign-in in seconds. */
    public const DEFAULT_WINDOW = 300;

    /**
     * Confirmation method for a person.
     *
     * @param \stdClass $user Person.
     * @return string One of the METHOD_ constants.
     */
    public static function get_method(\stdClass $user): string {
        $auth = empty($user->auth) ? 'manual' : $user->auth;
        if (is_enabled_auth($auth) && get_auth_plugin($auth)->is_internal()) {
            return self::METHOD_PASSWORD;
        }
        return self::METHOD_RECENTLOGIN;
    }

    /**
     * Window for a recent sign-in in seconds.
     *
     * @return int
     */
    public static function get_window(): int {
        $window = (int) get_config('factor_ltqrecovery', 'reauthwindow');
        return $window >= 60 ? $window : self::DEFAULT_WINDOW;
    }

    /**
     * Whether the person signed in within the window.
     *
     * @param \stdClass $user Person of the current session.
     * @return bool
     */
    public static function is_login_recent(\stdClass $user): bool {
        return !empty($user->currentlogin) && (int) $user->currentlogin >= time() - self::get_window();
    }

    /**
     * Whether too many wrong passwords were entered in this session.
     *
     * @return bool
     */
    public static function is_blocked(): bool {
        global $SESSION;
        return (int) ($SESSION->factor_ltqrecovery_failures ?? 0) >= self::MAX_FAILURES;
    }

    /**
     * Check the current password of a person with the function of the core. A wrong password is counted.
     *
     * @param \stdClass $user Person.
     * @param string $password Entered password.
     * @return bool
     */
    public static function check_password(\stdClass $user, #[\SensitiveParameter] string $password): bool {
        global $DB, $SESSION;
        if (self::is_blocked() || self::get_method($user) !== self::METHOD_PASSWORD) {
            return false;
        }
        $record = $DB->get_record('user', ['id' => $user->id, 'deleted' => 0, 'suspended' => 0]);
        $valid = $record && $password !== '' && validate_internal_user_password($record, $password);
        if (!$valid) {
            $SESSION->factor_ltqrecovery_failures = (int) ($SESSION->factor_ltqrecovery_failures ?? 0) + 1;
        }
        return $valid;
    }

    /**
     * Record the confirmation of a person for the next generation.
     *
     * @param \stdClass $user Person.
     * @return void
     */
    public static function confirm(\stdClass $user): void {
        global $SESSION;
        $SESSION->factor_ltqrecovery_confirmed = ['userid' => (int) $user->id, 'time' => time()];
        unset($SESSION->factor_ltqrecovery_failures);
    }

    /**
     * Whether a valid confirmation of the person exists.
     *
     * @param \stdClass $user Person.
     * @return bool
     */
    public static function is_confirmed(\stdClass $user): bool {
        global $SESSION;
        $confirmed = $SESSION->factor_ltqrecovery_confirmed ?? null;
        return is_array($confirmed)
            && (int) $confirmed['userid'] === (int) $user->id
            && (int) $confirmed['time'] >= time() - self::CONFIRMATION_LIFETIME;
    }

    /**
     * Use up the confirmation of a person.
     *
     * @param \stdClass $user Person.
     * @return bool Whether a valid confirmation existed.
     */
    public static function consume_confirmation(\stdClass $user): bool {
        global $SESSION;
        $valid = self::is_confirmed($user);
        unset($SESSION->factor_ltqrecovery_confirmed);
        return $valid;
    }

    /**
     * Create the one-time token of the form, or return the token that is not used yet.
     *
     * @return string
     */
    public static function get_token(): string {
        global $SESSION;
        if (empty($SESSION->factor_ltqrecovery_token)) {
            $SESSION->factor_ltqrecovery_token = random_string(32);
        }
        return $SESSION->factor_ltqrecovery_token;
    }

    /**
     * Whether a submitted token is the current one-time token.
     *
     * @param string $token Submitted token.
     * @return bool
     */
    public static function check_token(string $token): bool {
        global $SESSION;
        $expected = (string) ($SESSION->factor_ltqrecovery_token ?? '');
        return $expected !== '' && hash_equals($expected, $token);
    }

    /**
     * Use up the one-time token after a generation.
     *
     * @return void
     */
    public static function consume_token(): void {
        global $SESSION;
        unset($SESSION->factor_ltqrecovery_token);
    }
}
