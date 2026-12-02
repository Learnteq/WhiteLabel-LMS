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

use factor_ltqrecovery\event\code_used;
use factor_ltqrecovery\event\codes_generated;

/**
 * Generation, storage and verification of recovery codes (US-E16-006 AK2, F-D17, A-5.D04).
 *
 * Each code is a row in the core table tool_mfa (factor "ltqrecovery"): the column secret holds only a bcrypt hash of
 * the normalised code, label holds a number, revoked marks a used or withdrawn code. Plain codes exist only in the
 * request that generated them. A new set removes all rows of the previous set of the person.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class code_manager {
    /** @var string Name of the factor in tool_mfa. */
    public const FACTOR = 'ltqrecovery';

    /** @var string Characters of a code: digits and capital letters without 0, 1, I, L and O. */
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** @var int Number of characters of a code without separators. */
    public const LENGTH = 12;

    /** @var int Characters per group in the displayed form. */
    public const GROUP = 4;

    /** @var int Default number of codes per set. */
    public const DEFAULT_COUNT = 10;

    /** @var int Smallest number of codes per set. */
    public const MIN_COUNT = 5;

    /** @var int Largest number of codes per set. */
    public const MAX_COUNT = 20;

    /** @var int Default number of remaining codes from which a warning appears. */
    public const DEFAULT_WARN = 3;

    /** @var int Cost of bcrypt. */
    public const HASH_COST = 10;

    /** @var string Hash of a random value that matches no code; checked for missing rows to keep the time constant. */
    private const DUMMY_HASH = '$2y$10$e6K2aMNT66WKwjNDdIe55.s20Xk8qKjf6WcfrZ0.LAhKgSp55VMqa';

    /** @var int Number of hash checks of the last verification, for the proof of the constant effort in tests. */
    private static int $lastchecks = 0;

    /**
     * Number of hash checks of the last verification. It equals the configured number of codes or, if more unused
     * codes exist, their number, independent of the entered value and of the matching code.
     *
     * @return int
     */
    public static function get_last_check_count(): int {
        return self::$lastchecks;
    }

    /**
     * Entropy of one code in bits.
     *
     * @return float
     */
    public static function entropy_bits(): float {
        return self::LENGTH * log(strlen(self::ALPHABET), 2);
    }

    /**
     * Create one random code from a cryptographically secure source, in the displayed form with groups.
     *
     * @return string For example "7KQM-2WXR-H9TD".
     */
    public static function generate_code(): string {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }
        return self::format($code);
    }

    /**
     * Normalise an entered code: capital letters, without spaces, hyphens and other separators.
     *
     * @param string $input Entered code.
     * @return string
     */
    public static function normalise(string $input): string {
        return preg_replace('/[^A-Z0-9]/', '', \core_text::strtoupper($input));
    }

    /**
     * Whether a normalised code has the length and the characters of a generated code.
     *
     * @param string $normalised Normalised code.
     * @return bool
     */
    public static function is_well_formed(string $normalised): bool {
        return strlen($normalised) === self::LENGTH && strspn($normalised, self::ALPHABET) === self::LENGTH;
    }

    /**
     * Displayed form of a code: groups of four characters separated by hyphens.
     *
     * @param string $code Code with or without separators.
     * @return string
     */
    public static function format(string $code): string {
        return implode('-', str_split(self::normalise($code), self::GROUP));
    }

    /**
     * Form of a code for screen readers: each character separated by a space, groups separated by a comma, so that
     * the code is read character by character.
     *
     * @param string $code Code with or without separators.
     * @return string
     */
    public static function spell(string $code): string {
        $groups = str_split(self::normalise($code), self::GROUP);
        return implode(', ', array_map(fn(string $group): string => implode(' ', str_split($group)), $groups));
    }

    /**
     * Hash of a code with bcrypt (password_hash of PHP, random salt per code).
     *
     * @param string $code Code with or without separators.
     * @return string
     */
    public static function hash(string $code): string {
        return password_hash(self::normalise($code), PASSWORD_BCRYPT, ['cost' => self::HASH_COST]);
    }

    /**
     * Configured number of codes per set, limited to the allowed range.
     *
     * @return int
     */
    public static function get_code_count(): int {
        $count = (int) get_config('factor_ltqrecovery', 'codecount');
        if ($count <= 0) {
            $count = self::DEFAULT_COUNT;
        }
        return max(self::MIN_COUNT, min(self::MAX_COUNT, $count));
    }

    /**
     * Configured number of remaining codes from which the person is warned.
     *
     * @return int
     */
    public static function get_warn_threshold(): int {
        $value = get_config('factor_ltqrecovery', 'warnthreshold');
        if ($value === false || $value === '') {
            return self::DEFAULT_WARN;
        }
        return max(0, (int) $value);
    }

    /**
     * Key of the language string that warns about few remaining codes: none left, one left or several left.
     *
     * @param int $remaining Number of remaining codes.
     * @return string
     */
    public static function warning_key(int $remaining): string {
        if ($remaining <= 0) {
            return 'warnnone';
        }
        return $remaining === 1 ? 'warnone' : 'warnfew';
    }

    /**
     * All rows of the current set of a person, used and unused, ordered by number.
     *
     * @param int $userid Id of the person.
     * @return array Rows of tool_mfa.
     */
    public static function get_records(int $userid): array {
        global $DB;
        return $DB->get_records('tool_mfa', ['userid' => $userid, 'factor' => self::FACTOR], 'id ASC');
    }

    /**
     * Number of codes of a person that can still be used.
     *
     * @param int $userid Id of the person.
     * @return int
     */
    public static function count_remaining(int $userid): int {
        global $DB;
        return $DB->count_records('tool_mfa', ['userid' => $userid, 'factor' => self::FACTOR, 'revoked' => 0]);
    }

    /**
     * Number of codes of the current set of a person, used or not.
     *
     * @param int $userid Id of the person.
     * @return int
     */
    public static function count_total(int $userid): int {
        global $DB;
        return $DB->count_records('tool_mfa', ['userid' => $userid, 'factor' => self::FACTOR]);
    }

    /**
     * Time when the current set of a person was generated.
     *
     * @param int $userid Id of the person.
     * @return int Unix time, 0 without a set.
     */
    public static function get_generated_time(int $userid): int {
        global $DB;
        $sql = "SELECT MAX(timecreated) FROM {tool_mfa} WHERE userid = ? AND factor = ?";
        return (int) $DB->get_field_sql($sql, [$userid, self::FACTOR]);
    }

    /**
     * Whether a person may generate codes: the factor must be usable and the person must have another active factor
     * with input (for example an authenticator app, a security key or email), because codes are only a replacement
     * for a lost factor. While someone is logged in as the person ("Log in as"), codes cannot be generated, because
     * the person did not confirm the action herself.
     *
     * @param \stdClass $user Person.
     * @return bool
     */
    public static function can_generate(\stdClass $user): bool {
        return !compat::is_loggedinas() && self::get_other_factor_names($user) !== [];
    }

    /**
     * Names of the other active factors with input of a person.
     *
     * @param \stdClass $user Person.
     * @return array Names of the factors.
     */
    public static function get_other_factor_names(\stdClass $user): array {
        $names = [];
        foreach (\tool_mfa\plugininfo\factor::get_active_user_factor_types($user) as $factor) {
            if ($factor->name !== self::FACTOR && $factor->has_input()) {
                $names[] = $factor->name;
            }
        }
        return $names;
    }

    /**
     * Generate a new set of codes after the person confirmed the action again (reauth). All codes of the previous set
     * are removed and so lose their validity. The lock counter of tool_mfa is carried over, so that a new set does not
     * lift a lock. The lock of the core per person is held while the old set is replaced, so that a parallel
     * sign-in cannot use an old code after the renewal. Triggers the event codes_generated and sends a message.
     *
     * @param \stdClass $user Person, normally the current user.
     * @return array The new codes in the displayed form; they are not stored anywhere in plain text.
     * @throws \moodle_exception If the action was not confirmed, the person may not generate codes or the lock of the
     *         person could not be taken.
     */
    public static function regenerate(\stdClass $user): array {
        global $DB;
        if (compat::is_loggedinas()) {
            throw new \moodle_exception('error:loggedinas', 'factor_ltqrecovery');
        }
        if (!reauth::consume_confirmation($user)) {
            throw new \moodle_exception('error:notconfirmed', 'factor_ltqrecovery');
        }
        if (!self::can_generate($user)) {
            throw new \moodle_exception('error:nootherfactor', 'factor_ltqrecovery');
        }

        $count = self::get_code_count();
        $codes = [];
        while (count($codes) < $count) {
            $code = self::generate_code();
            $codes[$code] = $code;
        }
        $codes = array_values($codes);

        $hashes = array_map([self::class, 'hash'], $codes);
        $now = time();
        $ip = getremoteaddr();

        $lock = compat::get_user_lock((int) $user->id);
        if ($lock === null) {
            throw new \moodle_exception('error:busy', 'factor_ltqrecovery');
        }
        try {
            $lockcounter = (int) $DB->get_field_sql(
                "SELECT MAX(lockcounter) FROM {tool_mfa} WHERE userid = ? AND factor = ?",
                [$user->id, self::FACTOR]
            );
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records('tool_mfa', ['userid' => $user->id, 'factor' => self::FACTOR]);
            foreach ($hashes as $index => $hash) {
                $DB->insert_record('tool_mfa', (object) [
                    'userid' => $user->id,
                    'factor' => self::FACTOR,
                    'secret' => $hash,
                    'label' => get_string('codelabel', 'factor_ltqrecovery', $index + 1),
                    'timecreated' => $now,
                    'createdfromip' => $ip,
                    'timemodified' => $now,
                    'lastverified' => 0,
                    'revoked' => 0,
                    'lockcounter' => $lockcounter,
                ]);
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        codes_generated::create_for_user((int) $user->id, $count)->trigger();
        notifier::codes_generated($user, $count);
        return $codes;
    }

    /**
     * Check an entered code and use it up if it matches an unused code of the person.
     *
     * The entered value is checked against every unused hash of the person and, up to the configured number of codes,
     * against a hash that matches nothing. The loop never stops early, so that the time does not reveal which code
     * matched or how many codes remain. A lock of the core per person makes sure that a code works only once, even
     * with parallel requests. On success the event code_used is triggered and a message is sent.
     *
     * @param \stdClass $user Person.
     * @param string $input Entered code.
     * @return int|null Number of remaining codes after the use, null if the code is not valid.
     */
    public static function verify_and_consume(\stdClass $user, string $input): ?int {
        global $DB;
        $lock = compat::get_user_lock((int) $user->id);
        if ($lock === null) {
            return null;
        }
        try {
            $candidate = self::normalise($input);
            if (!self::is_well_formed($candidate)) {
                // Still check, so that a wrong format takes as long as a wrong code.
                $candidate = '';
            }
            $records = $DB->get_records(
                'tool_mfa',
                ['userid' => $user->id, 'factor' => self::FACTOR, 'revoked' => 0],
                'id ASC',
                'id, secret'
            );
            $matchid = null;
            self::$lastchecks = 0;
            foreach ($records as $record) {
                self::$lastchecks++;
                $matches = password_verify($candidate, (string) $record->secret);
                if ($matches && $candidate !== '' && $matchid === null) {
                    $matchid = (int) $record->id;
                }
            }
            for ($i = count($records); $i < self::get_code_count(); $i++) {
                self::$lastchecks++;
                password_verify($candidate, self::DUMMY_HASH);
            }
            if ($matchid === null) {
                return null;
            }
            $now = time();
            // Conditional update: only a row that is still unused counts as a match.
            $DB->execute(
                "UPDATE {tool_mfa} SET revoked = 1, lastverified = ?, timemodified = ? WHERE id = ? AND revoked = 0",
                [$now, $now, $matchid]
            );
            if (!$DB->record_exists('tool_mfa', ['id' => $matchid, 'revoked' => 1, 'lastverified' => $now])) {
                return null;
            }
            $remaining = self::count_remaining((int) $user->id);
        } finally {
            $lock->release();
        }

        code_used::create_for_user((int) $user->id, $remaining)->trigger();
        notifier::code_used($user, $remaining);
        return $remaining;
    }
}
