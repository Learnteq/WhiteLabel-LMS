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

namespace tool_ltqmetrics\hook;

use tool_ltqmetrics\local\family;
use tool_ltqmetrics\local\format;
use tool_ltqmetrics\local\registry;

/**
 * Hook through which plugins of the suite contribute their own metrics to the endpoint.
 *
 * Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->gauge('ltq_limit_usage_ratio', 'Usage of a package limit.', 0.42, ['limit' => 'users']);
 *
 * Rules, checked for every sample: names start with "ltq_" and are not used by this plugin, the names reserved for the
 * platform plugin only come from that plugin; counters end with "_total"; at most {@see self::MAX_LABELS} labels whose
 * names do not point to persons or single records ({@see self::DENIED_LABELS}, {@see self::DENIED_LABEL_PATTERN});
 * label values are short texts without white space that look neither like an e-mail address, an IP address nor a
 * numeric identifier; values are finite numbers; at most {@see self::MAX_SERIES} series per contributor. Invalid
 * samples are rejected and counted, their reasons are shown in the status of the contributor; nothing is printed,
 * because output would break the answer of the endpoint. An exception in a callback only removes the metrics of that
 * contributor.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins of the suite to contribute aggregated metrics to the Prometheus endpoint.')]
#[\core\attribute\tags('tool_ltqmetrics', 'metrics')]
final class metrics_collection {
    /** @var int Largest number of series per contributor. */
    public const MAX_SERIES = 200;

    /** @var int Largest number of labels per sample. */
    public const MAX_LABELS = 5;

    /** @var int Largest length of a label value in characters. */
    public const MAX_LABEL_VALUE_LENGTH = 100;

    /** @var int Largest length of a metric name. */
    public const MAX_NAME_LENGTH = 100;

    /** @var string[] Label names that point to persons or single records and are therefore refused. */
    public const DENIED_LABELS = [
        'address', 'city', 'course', 'courseid', 'coursename', 'email', 'firstname', 'fullname', 'id', 'idnumber',
        'ip', 'ipaddress', 'lastname', 'mail', 'name', 'password', 'person', 'phone', 'session', 'shortname',
        'token', 'user', 'userid', 'username',
    ];

    /**
     * @var string Pattern of label names that point to persons or single records, also as part of a longer name
     *     (user_id, learner, email_address, course_name, full_name, client_ip, ...).
     */
    public const DENIED_LABEL_PATTERN = '/(user|person|learner|student|teacher|pupil|participant|member|author|owner|'
        . 'mail|name|course|phone|session|token|password|address|account|login|cohort|group)|(^|_)(ip|id|uid|idnumber)($|_)/';

    /** @var family[] Collected families indexed by name. */
    private array $families = [];

    /** @var int Number of accepted series. */
    private int $series = 0;

    /** @var string[] Reasons of rejected samples. */
    private array $rejected = [];

    /**
     * Create the hook.
     *
     * @param int $now Current time, for contributors that compute ages.
     * @param string $component Component whose callbacks receive this instance; set by the endpoint.
     */
    public function __construct(
        /** @var int Current time. */
        public readonly int $now,
        /** @var string Component of the contributor. */
        public readonly string $component = '',
    ) {
    }

    /**
     * Add a sample of a gauge.
     *
     * @param string $name Metric name, starting with "ltq_".
     * @param string $help Help text, one line.
     * @param int|float $value Value.
     * @param array $labels Label name to value.
     * @return bool Whether the sample was accepted.
     */
    public function gauge(string $name, string $help, int|float $value, array $labels = []): bool {
        return $this->add('gauge', $name, $help, $value, $labels);
    }

    /**
     * Add a sample of a counter.
     *
     * @param string $name Metric name, starting with "ltq_" and ending with "_total".
     * @param string $help Help text, one line.
     * @param int|float $value Value, not negative.
     * @param array $labels Label name to value.
     * @return bool Whether the sample was accepted.
     */
    public function counter(string $name, string $help, int|float $value, array $labels = []): bool {
        if ($value < 0) {
            return $this->reject("Counter '{$name}' has a negative value.");
        }
        return $this->add('counter', $name, $help, $value, $labels);
    }

    /**
     * Collected families.
     *
     * @return family[]
     */
    public function get_families(): array {
        return array_values($this->families);
    }

    /**
     * Reasons of rejected samples.
     *
     * @return string[]
     */
    public function get_rejected(): array {
        return $this->rejected;
    }

    /**
     * Check and add a sample.
     *
     * @param string $type Metric type.
     * @param string $name Metric name.
     * @param string $help Help text.
     * @param int|float $value Value.
     * @param array $labels Labels.
     * @return bool
     */
    private function add(string $type, string $name, string $help, int|float $value, array $labels): bool {
        $problem = self::check_name($type, $name, $this->component) ?? self::check_help($help) ?? self::check_value($value)
            ?? self::check_labels($labels);
        if ($problem !== null) {
            return $this->reject("Metric '{$name}': {$problem}");
        }
        if ($this->series >= self::MAX_SERIES) {
            return $this->reject("Metric '{$name}': more than " . self::MAX_SERIES . ' series.');
        }
        $family = $this->families[$name] ?? null;
        if ($family !== null && ($family->type !== $type || $family->help !== trim($help))) {
            return $this->reject("Metric '{$name}': type or help text differ from the first sample.");
        }
        try {
            $family = $family ?? new family($name, $type, trim($help));
            $family->add($value, array_map('strval', $labels));
        } catch (\coding_exception $e) {
            return $this->reject("Metric '{$name}': " . $e->getMessage());
        }
        $this->families[$name] = $family;
        $this->series++;
        return true;
    }

    /**
     * Record a rejected sample. The reason is kept for the status of the contributor and not printed.
     *
     * @param string $reason Reason.
     * @return bool Always false.
     */
    private function reject(string $reason): bool {
        $this->rejected[] = $reason;
        return false;
    }

    /**
     * Problem with a metric name, null if it is valid.
     *
     * @param string $type Metric type.
     * @param string $name Metric name.
     * @param string $component Component of the contributor.
     * @return string|null
     */
    private static function check_name(string $type, string $name, string $component): ?string {
        if (!preg_match('/^ltq_[a-z][a-z0-9_]*$/D', $name) || strlen($name) > self::MAX_NAME_LENGTH) {
            return 'the name must start with ltq_ and use lower case letters, digits and underscores.';
        }
        if (str_starts_with($name, 'ltq_metrics_') || in_array($name, registry::reserved_names(), true)) {
            return 'the name is reserved.';
        }
        if (in_array($name, registry::PLATFORM_NAMES, true) && $component !== registry::PLATFORM_COMPONENT) {
            return 'the name is reserved for ' . registry::PLATFORM_COMPONENT . '.';
        }
        if ($type === 'counter' && !str_ends_with($name, '_total')) {
            return 'counters must end with _total.';
        }
        if ($type !== 'counter' && str_ends_with($name, '_total')) {
            return 'only counters may end with _total.';
        }
        return null;
    }

    /**
     * Problem with a help text, null if it is valid.
     *
     * @param string $help Help text.
     * @return string|null
     */
    private static function check_help(string $help): ?string {
        $help = trim($help);
        if ($help === '' || \core_text::strlen($help) > 200 || preg_match('/[\x00-\x1f\x7f]/', $help)) {
            return 'the help text must be one line of 1 to 200 characters.';
        }
        return null;
    }

    /**
     * Problem with a value, null if it is valid.
     *
     * @param int|float $value Value.
     * @return string|null
     */
    private static function check_value(int|float $value): ?string {
        if (is_float($value) && !is_finite($value)) {
            return 'the value must be a finite number.';
        }
        return null;
    }

    /**
     * Problem with labels, null if they are valid.
     *
     * @param array $labels Label name to value.
     * @return string|null
     */
    private static function check_labels(array $labels): ?string {
        if (count($labels) > self::MAX_LABELS) {
            return 'more than ' . self::MAX_LABELS . ' labels.';
        }
        foreach ($labels as $name => $value) {
            $name = (string) $name;
            if (!preg_match('/^[a-z][a-z0-9_]{0,49}$/D', $name) || !format::is_valid_label_name($name)) {
                return "invalid label name '{$name}'.";
            }
            if (in_array($name, self::DENIED_LABELS, true) || preg_match(self::DENIED_LABEL_PATTERN, $name)) {
                return "the label name '{$name}' points to persons or single records.";
            }
            if (!is_string($value) && !is_int($value)) {
                return "the label '{$name}' must be a string or an integer.";
            }
            $value = (string) $value;
            if (!mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                return "the label '{$name}' contains control characters or invalid UTF-8.";
            }
            if (preg_match('/\s/u', $value)) {
                // Names of persons and titles of courses contain spaces; values of technical labels do not.
                return "the label '{$name}' contains white space.";
            }
            if (\core_text::strlen($value) > self::MAX_LABEL_VALUE_LENGTH) {
                return "the label '{$name}' is longer than " . self::MAX_LABEL_VALUE_LENGTH . ' characters.';
            }
            if (str_contains($value, '@') || filter_var($value, FILTER_VALIDATE_IP) !== false) {
                return "the label '{$name}' looks like an e-mail or IP address.";
            }
            if (preg_match('/^[0-9]{3,}$/D', $value)) {
                return "the label '{$name}' looks like a numeric identifier.";
            }
        }
        return null;
    }
}
