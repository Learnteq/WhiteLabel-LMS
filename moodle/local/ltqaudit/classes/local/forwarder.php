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
 * Forwarding of the security log to the central logging of the platform (07, section 8.6, interface S5).
 *
 * Each entry is written as one line in the format ltq-seclog 1.0.0 (JSON Lines). The default target is stderr of the
 * PHP process, from where Fluent Bit takes the line to Loki (04, section 12). Self-hosted sites choose the PHP error
 * log, syslog (facility auth) or no forwarding; the table stays the source in every case. Forwarding never blocks the
 * request: a failed write is reported once per request in the PHP error log (report_failure()), further failures of
 * the same request are only counted there. Only numeric ids of the instance are written, no names.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class forwarder {
    /** @var string Version of the format ltq-seclog. */
    public const SCHEMA_VERSION = '1.0.0';

    /** @var string Target: stderr of the PHP process (platform default). */
    public const TARGET_STDERR = 'stderr';

    /** @var string Target: PHP error log (error_log()). */
    public const TARGET_ERRORLOG = 'errorlog';

    /** @var string Target: syslog with the identity ltq-seclog. */
    public const TARGET_SYSLOG = 'syslog';

    /** @var string Target: no forwarding. */
    public const TARGET_NONE = 'none';

    /** @var string[] All targets. */
    public const TARGETS = [self::TARGET_STDERR, self::TARGET_ERRORLOG, self::TARGET_SYSLOG, self::TARGET_NONE];

    /** @var string[]|null Lines collected in unit tests instead of writing them. */
    private static ?array $testsink = null;

    /** @var bool Whether the sink of the unit tests behaves like a target that fails. */
    private static bool $testfail = false;

    /** @var bool Whether a failed forwarding was reported in this request already. */
    private static bool $failurereported = false;

    /**
     * Collect the forwarded lines in unit tests. Without a sink nothing is forwarded in unit tests, so that the test
     * output stays clean.
     *
     * @param bool $enable True to start collecting (and empty the sink), false to stop.
     * @param bool $fail True to let every write fail, like an unwritable target.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function capture_for_testing(bool $enable, bool $fail = false): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('forwarder::capture_for_testing() is only available in unit tests.');
        }
        self::$testsink = $enable ? [] : null;
        self::$testfail = $enable && $fail;
        self::$failurereported = false;
    }

    /**
     * Lines collected in unit tests.
     *
     * @return string[]
     */
    public static function get_captured(): array {
        return self::$testsink ?? [];
    }

    /**
     * Configured target, stderr if the setting is missing or unknown.
     *
     * @return string
     */
    public static function target(): string {
        $target = (string) get_config('local_ltqaudit', 'forward');
        return in_array($target, self::TARGETS, true) ? $target : self::TARGET_STDERR;
    }

    /**
     * Line in the format ltq-seclog 1.0.0 for a stored entry.
     *
     * @param \stdClass $entry Record of local_ltqaudit_seclog.
     * @return string JSON without line break.
     */
    public static function format(\stdClass $entry): string {
        $line = [
            'schemaVersion' => self::SCHEMA_VERSION,
            'ts' => gmdate('Y-m-d\TH:i:s\Z', (int) $entry->timecreated),
            'instance' => compat::instance_id(),
            'event' => (string) $entry->eventname,
            'category' => (string) $entry->category,
            'actor' => (int) $entry->actorid,
            'related' => (int) $entry->relateduserid,
            'context' => (int) $entry->contextid,
            'ip' => (string) $entry->ip === '' ? null : (string) $entry->ip,
            'requestId' => compat::request_id(),
        ];
        return json_encode($line, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Forward an entry to the configured target. Never throws. A failed write is reported in the PHP error log, once
     * per request (forwarding_failed()).
     *
     * @param \stdClass $entry Record of local_ltqaudit_seclog.
     * @return bool True if the line was handed over.
     */
    public static function forward(\stdClass $entry): bool {
        $target = self::TARGET_STDERR;
        try {
            $target = self::target();
            if ($target === self::TARGET_NONE) {
                return false;
            }
            if (defined('BEHAT_TEST') && BEHAT_TEST) {
                // The Behat runner creates test data on the command line; the site under test forwards as usual.
                return false;
            }
            $line = self::format($entry);
            if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
                if (self::$testsink === null) {
                    return false;
                }
                if (self::$testfail) {
                    self::forwarding_failed($target, 'write failed');
                    return false;
                }
                self::$testsink[] = $target . ' ' . $line;
                return true;
            }
            if (!self::write($target, $line)) {
                self::forwarding_failed($target, 'write failed');
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            self::forwarding_failed($target, $e->getMessage());
            return false;
        }
    }

    /**
     * Report a failed forwarding once per request, so that a broken target does not flood the error log. The entry
     * itself is stored in the table in any case.
     *
     * @param string $target Target.
     * @param string $reason Reason without personal data.
     * @return void
     */
    private static function forwarding_failed(string $target, string $reason): void {
        if (self::$failurereported) {
            return;
        }
        self::$failurereported = true;
        self::report_failure('forwarding to ' . $target . ' failed: ' . $reason
            . ' (the entry is stored; further failures of this request are not reported)');
    }

    /**
     * Report a failure of the security log in the PHP error log, so that operators see lost entries also without
     * developer debugging. Never throws.
     *
     * @param string $message Message without personal data.
     * @return void
     */
    public static function report_failure(string $message): void {
        self::to_operators('failure', $message);
    }

    /**
     * Write an operational notice to the PHP error log (for example before the uninstallation deletes the log). Never
     * throws.
     *
     * @param string $message Message without personal data.
     * @return void
     */
    public static function notice(string $message): void {
        self::to_operators('notice', $message);
    }

    /**
     * Write a message for operators to the PHP error log, in unit tests to the sink.
     *
     * @param string $kind failure or notice.
     * @param string $message Message without personal data.
     * @return void
     */
    private static function to_operators(string $kind, string $message): void {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
            if (self::$testsink !== null) {
                self::$testsink[] = $kind . ' ' . $message;
            }
            return;
        }
        self::to_error_log('local_ltqaudit: ' . $message);
    }

    /**
     * Write a line to the PHP error log.
     *
     * @param string $line Line.
     * @return bool
     */
    private static function to_error_log(string $line): bool {
        // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- The PHP error log is a forwarding target.
        return error_log($line);
    }

    /**
     * Write a line to a target.
     *
     * @param string $target Target.
     * @param string $line Line.
     * @return bool
     */
    private static function write(string $target, string $line): bool {
        switch ($target) {
            case self::TARGET_ERRORLOG:
                return self::to_error_log($line);
            case self::TARGET_SYSLOG:
                if (!function_exists('openlog') || !function_exists('syslog')) {
                    return false;
                }
                openlog('ltq-seclog', LOG_ODELAY | LOG_PID, LOG_AUTH);
                $result = syslog(LOG_NOTICE, $line);
                closelog();
                return $result;
            default:
                $stream = @fopen('php://stderr', 'ab');
                if ($stream === false) {
                    return false;
                }
                $written = @fwrite($stream, $line . "\n");
                @fclose($stream);
                return $written !== false;
        }
    }
}
