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

namespace local_ltqa11y\local;

/**
 * Protection of the report form against automated submissions without external services (US-E18-006, OP-5.DA-09).
 *
 * - Signed form token: time of issue, random value and the numbers of the arithmetic task, signed with HMAC-SHA256
 *   and a random key of the site. A submission is refused when the signature is wrong, when it comes earlier than
 *   the minimum filling time, when the token is older than two hours or when it was already used for a report
 *   (the random value is marked as used in the application cache).
 * - Honeypot: a field that people do not see and that must stay empty.
 * - Optional arithmetic task as text (off by default). It is switched on automatically for persons without login
 *   while the site limit is reached.
 * - Rate limit per network (keyed hash of the IPv4 address or of the /64 prefix of an IPv6 address; the address
 *   itself is never stored, application cache). Check and count run under a lock of the core, so that parallel
 *   requests cannot pass the limit together.
 * - Site limit (reports without login of the last hour in the table): reaching it does not refuse reports, because
 *   the feedback mechanism is a duty by law (section 12b BGG). It switches on the arithmetic task and bundles the
 *   notifications to the persons responsible (QA-Y0.1.0-001).
 *
 * The protection against cross-site request forgery of the form is the session key of the Forms API.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spam_guard {
    /** @var int Default of the reports per network address and hour. */
    public const DEFAULT_LIMIT_IP = 5;

    /** @var int Default of the reports of the whole site per hour. */
    public const DEFAULT_LIMIT_SITE = 100;

    /** @var int Default of the minimum filling time in seconds. */
    public const DEFAULT_MINTIME = 3;

    /** @var int Largest age of a form token in seconds. */
    public const MAX_AGE = 7200;

    /** @var int Length of the rate limit window in seconds. */
    public const WINDOW = 3600;

    /** @var int Window in which an e-mail address without account gets at most one confirmation, in seconds. */
    public const MAIL_WINDOW = 86400;

    /**
     * Create the signing key when it is missing.
     *
     * @return string Key.
     */
    public static function ensure_secret(): string {
        $secret = (string) get_config('local_ltqa11y', 'secret');
        if (strlen($secret) < 64) {
            $secret = bin2hex(random_bytes(32));
            set_config('secret', $secret, 'local_ltqa11y');
        }
        return $secret;
    }

    /**
     * Signature of a token payload.
     *
     * @param string $payload Payload.
     * @return string
     */
    private static function sign(string $payload): string {
        return hash_hmac('sha256', 'form|' . $payload, self::ensure_secret());
    }

    /**
     * Issue a form token with two random numbers for the optional arithmetic task.
     *
     * @param int|null $now Time of issue, the current time when null.
     * @return string
     */
    public static function issue_token(?int $now = null): string {
        $payload = implode('.', [
            $now ?? compat::now(),
            bin2hex(random_bytes(8)),
            random_int(1, 9),
            random_int(1, 9),
        ]);
        return $payload . '.' . self::sign($payload);
    }

    /**
     * Parts of a correctly signed token.
     *
     * @param string $token Token.
     * @return array|null Time, random value, first and second number; null when the token is invalid.
     */
    public static function parse_token(string $token): ?array {
        if (!preg_match('/^(\d{1,12})\.([0-9a-f]{16})\.([1-9])\.([1-9])\.([0-9a-f]{64})$/', $token, $m)) {
            return null;
        }
        $payload = "{$m[1]}.{$m[2]}.{$m[3]}.{$m[4]}";
        if (!hash_equals(self::sign($payload), $m[5])) {
            return null;
        }
        return ['time' => (int) $m[1], 'nonce' => $m[2], 'a' => (int) $m[3], 'b' => (int) $m[4]];
    }

    /**
     * Whether the arithmetic task is switched on: by the setting, or for persons without login while the site limit is
     * reached.
     *
     * @param bool $loggedin Whether the person is logged in.
     * @param int|null $now Current time, the clock when null.
     * @return bool
     */
    public static function math_enabled(bool $loggedin = false, ?int $now = null): bool {
        return (bool) get_config('local_ltqa11y', 'mathchallenge') || (!$loggedin && self::site_limit_reached($now));
    }

    /**
     * Check the token, the honeypot and the arithmetic task of a submission.
     *
     * @param string $token Form token.
     * @param string $honeypot Value of the honeypot field.
     * @param string $answer Answer of the arithmetic task, ignored when the task is off.
     * @param int|null $now Current time, the clock when null.
     * @param bool $loggedin Whether the person is logged in.
     * @return string|null String identifier of the error, null when the submission passes.
     */
    public static function check_submission(
        string $token,
        string $honeypot,
        string $answer,
        ?int $now = null,
        bool $loggedin = false
    ): ?string {
        $now = $now ?? compat::now();
        if (trim($honeypot) !== '') {
            return 'error:spam';
        }
        $parts = self::parse_token($token);
        if ($parts === null) {
            return 'error:tokeninvalid';
        }
        $mintime = get_config('local_ltqa11y', 'minfilltime');
        $mintime = $mintime === false ? self::DEFAULT_MINTIME : max(0, (int) $mintime);
        if ($now - $parts['time'] > self::MAX_AGE || $parts['time'] > $now + 60) {
            return 'error:tokenexpired';
        }
        if ($now - $parts['time'] < $mintime) {
            return 'error:toofast';
        }
        if (self::is_token_used($parts['nonce'])) {
            return 'error:tokenused';
        }
        if (self::math_enabled($loggedin, $now) && trim($answer) !== (string) ($parts['a'] + $parts['b'])) {
            return 'error:mathwrong';
        }
        return null;
    }

    /**
     * Configured limit, the default when unset.
     *
     * @param string $name Name of the setting.
     * @param int $default Default.
     * @return int
     */
    private static function limit(string $name, int $default): int {
        $value = get_config('local_ltqa11y', $name);
        return $value === false || $value === '' ? $default : max(0, (int) $value);
    }

    /**
     * Part of a network address that identifies the network of the sender: an IPv4 address as a whole, an IPv6
     * address by its /64 prefix (one connection usually gets a whole /64 network), an IPv4 address mapped into IPv6 as
     * IPv4 address.
     *
     * @param string $ip Network address.
     * @return string
     */
    public static function network_of(string $ip): string {
        $ip = trim($ip);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $ip;
        }
        $packed = inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }
        if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            return (string) inet_ntop(substr($packed, 12));
        }
        return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /**
     * Cache key of a network: keyed hash, so that the address is not stored.
     *
     * @param string $ip Network address.
     * @return string
     */
    private static function ip_key(string $ip): string {
        return 'ip' . substr(hash_hmac('sha256', 'ip|' . self::network_of($ip), self::ensure_secret()), 0, 40);
    }

    /**
     * Times of the recent reports from a network within the window.
     *
     * @param string $ip Network address.
     * @param int $now Current time.
     * @return int[]
     */
    private static function recent(string $ip, int $now): array {
        $times = \cache::make('local_ltqa11y', 'ratelimit')->get(self::ip_key($ip));
        if (!is_array($times)) {
            return [];
        }
        return array_values(array_filter(array_map('intval', $times), fn(int $time): bool => $time > $now - self::WINDOW));
    }

    /**
     * Whether a further report from a network would exceed the limit per network. A limit of 0 switches it off.
     *
     * @param string $ip Network address.
     * @param int|null $now Current time, the clock when null.
     * @return string|null String identifier of the error, null within the limit.
     */
    public static function check_rate(string $ip, ?int $now = null): ?string {
        $now = $now ?? compat::now();
        $perip = self::limit('ratelimitip', self::DEFAULT_LIMIT_IP);
        if ($perip > 0 && count(self::recent($ip, $now)) >= $perip) {
            return 'error:ratelimit';
        }
        return null;
    }

    /**
     * Count a report of a network for the limit per network.
     *
     * @param string $ip Network address.
     * @param int|null $now Current time, the clock when null.
     * @return void
     */
    public static function record(string $ip, ?int $now = null): void {
        $now = $now ?? compat::now();
        $times = self::recent($ip, $now);
        $times[] = $now;
        \cache::make('local_ltqa11y', 'ratelimit')->set(self::ip_key($ip), array_slice($times, -100));
    }

    /**
     * Whether the random value of a token was already used for a report.
     *
     * @param string $nonce Random value of the token.
     * @return bool
     */
    private static function is_token_used(string $nonce): bool {
        return (bool) \cache::make('local_ltqa11y', 'tokens')->get('t' . $nonce);
    }

    /**
     * Admit a report that passed all other checks: under a lock of the core per network, check that the token was not
     * used and that the network is within its limit, then mark the token as used and count the report. Check and
     * count are therefore atomic for parallel requests.
     *
     * @param string $token Form token.
     * @param string $ip Network address.
     * @param int|null $now Current time, the clock when null.
     * @return string|null String identifier of the error, null when the report is admitted.
     */
    public static function admit(string $token, string $ip, ?int $now = null): ?string {
        $now = $now ?? compat::now();
        $parts = self::parse_token($token);
        if ($parts === null) {
            return 'error:tokeninvalid';
        }
        $lock = compat::get_lock(self::ip_key($ip));
        if ($lock === null) {
            return 'error:ratelimit';
        }
        try {
            if (self::is_token_used($parts['nonce'])) {
                return 'error:tokenused';
            }
            $error = self::check_rate($ip, $now);
            if ($error !== null) {
                return $error;
            }
            \cache::make('local_ltqa11y', 'tokens')->set('t' . $parts['nonce'], $now);
            self::record($ip, $now);
        } finally {
            $lock->release();
        }
        return null;
    }

    /**
     * Number of reports without login of the last hour.
     *
     * @param int|null $now Current time, the clock when null.
     * @return int
     */
    public static function count_site_reports(?int $now = null): int {
        global $DB;
        $now = $now ?? compat::now();
        return $DB->count_records_select(report::TABLE, 'timecreated > ? AND userid = 0', [$now - self::WINDOW]);
    }

    /**
     * Configured limit of reports without login of the whole site per hour; 0 switches it off.
     *
     * @return int
     */
    public static function site_limit(): int {
        return self::limit('ratelimitsite', self::DEFAULT_LIMIT_SITE);
    }

    /**
     * Whether the site limit is reached. Reports are still accepted then, with the arithmetic task and bundled
     * notifications.
     *
     * @param int|null $now Current time, the clock when null.
     * @return bool
     */
    public static function site_limit_reached(?int $now = null): bool {
        $limit = self::site_limit();
        return $limit > 0 && self::count_site_reports($now) >= $limit;
    }

    /**
     * How the persons responsible learn about a new report: single (one message per report), bundle (one message for
     * all further reports of the hour, sent once when the limit is passed) or none (the limit was passed before).
     * Reports of logged-in persons are always notified singly.
     *
     * @param \stdClass $report Stored report.
     * @param int|null $now Current time, the clock when null.
     * @return string
     */
    public static function notification_mode(\stdClass $report, ?int $now = null): string {
        $limit = self::site_limit();
        if (!empty($report->userid) || $limit <= 0) {
            return 'single';
        }
        $count = self::count_site_reports($now);
        if ($count <= $limit) {
            return 'single';
        }
        return $count === $limit + 1 ? 'bundle' : 'none';
    }

    /**
     * Whether a confirmation may be sent to an e-mail address without account: at most one per address within one day,
     * so that the form cannot be used to send mail to third parties (QA-Y0.1.0-002). The address is only stored as a
     * keyed hash in the cache.
     *
     * @param string $email Address.
     * @param int|null $now Current time, the clock when null.
     * @return bool True for the first confirmation of the day; the address is then marked.
     */
    public static function allow_confirmation_mail(string $email, ?int $now = null): bool {
        $now = $now ?? compat::now();
        $key = 'm' . substr(hash_hmac('sha256', 'mail|' . \core_text::strtolower(trim($email)), self::ensure_secret()), 0, 40);
        $cache = \cache::make('local_ltqa11y', 'mailguard');
        $last = (int) $cache->get($key);
        if ($last > $now - self::MAIL_WINDOW) {
            return false;
        }
        $cache->set($key, $now);
        return true;
    }

    /**
     * Error text for a refused report; the limit per network names the e-mail address of the published statement as
     * a further way.
     *
     * @param string $identifier String identifier of the error.
     * @return string
     */
    public static function error_text(string $identifier): string {
        if ($identifier !== 'error:ratelimit') {
            return get_string($identifier, 'local_ltqa11y');
        }
        $email = '';
        $record = statement::get_current(current_language());
        if ($record) {
            try {
                $email = statement::decode($record)['feedback']['email'];
            } catch (\moodle_exception $e) {
                $email = '';
            }
        }
        return $email !== '' ? get_string('error:ratelimitemail', 'local_ltqa11y', $email)
            : get_string('error:ratelimit', 'local_ltqa11y');
    }
}
