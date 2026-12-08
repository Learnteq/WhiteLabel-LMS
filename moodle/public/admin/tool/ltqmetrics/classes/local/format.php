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

namespace tool_ltqmetrics\local;

/**
 * Prometheus text exposition format 0.0.4: writer and strict checker.
 *
 * The writer emits one HELP and one TYPE line per family, followed by its samples. Samples carry no timestamps.
 * The checker is stricter than the Prometheus parser: it also rejects duplicate series, families that are split,
 * comment lines in unexpected places and names or label values that the writer would never produce.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class format {
    /** @var string Content type of the exposition format. */
    public const CONTENT_TYPE = 'text/plain; version=0.0.4; charset=utf-8';

    /** @var string Pattern of a metric name. */
    public const NAME_PATTERN = '/^[a-zA-Z_:][a-zA-Z0-9_:]*$/D';

    /** @var string Pattern of a label name; names starting with two underscores are reserved by Prometheus. */
    public const LABEL_PATTERN = '/^(?!__)[a-zA-Z_][a-zA-Z0-9_]*$/D';

    /** @var string[] Metric types the writer supports. */
    public const TYPES = ['counter', 'gauge', 'untyped'];

    /**
     * Whether a string is a valid metric name.
     *
     * @param string $name Name.
     * @return bool
     */
    public static function is_valid_name(string $name): bool {
        return (bool) preg_match(self::NAME_PATTERN, $name);
    }

    /**
     * Whether a string is a valid label name.
     *
     * @param string $name Name.
     * @return bool
     */
    public static function is_valid_label_name(string $name): bool {
        return (bool) preg_match(self::LABEL_PATTERN, $name);
    }

    /**
     * Escape the text of a HELP line: backslash and line feed.
     *
     * @param string $text Text.
     * @return string
     */
    public static function escape_help(string $text): string {
        return str_replace(['\\', "\n"], ['\\\\', '\\n'], $text);
    }

    /**
     * Escape a label value: backslash, double quote and line feed.
     *
     * @param string $value Value.
     * @return string
     */
    public static function escape_label_value(string $value): string {
        return str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value);
    }

    /**
     * Format a sample value.
     *
     * Integral values are written without decimals, other values with up to 15 significant digits.
     *
     * @param int|float $value Value.
     * @return string
     */
    public static function format_value(int|float $value): string {
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_nan($value)) {
            return 'NaN';
        }
        if (is_infinite($value)) {
            return $value > 0 ? '+Inf' : '-Inf';
        }
        if (floor($value) === $value && abs($value) < 9007199254740992) {
            return sprintf('%d', $value);
        }
        return sprintf('%.15g', $value);
    }

    /**
     * Render the label set of a sample.
     *
     * @param array $labels Label name to value, in the order of output.
     * @return string Empty string or `{name="value",...}`.
     */
    public static function render_labels(array $labels): string {
        if (!$labels) {
            return '';
        }
        $parts = [];
        foreach ($labels as $name => $value) {
            $parts[] = $name . '="' . self::escape_label_value((string) $value) . '"';
        }
        return '{' . implode(',', $parts) . '}';
    }

    /**
     * Render metric families as exposition text.
     *
     * @param family[] $families Families in the order of output.
     * @return string Text ending with a line feed, or an empty string without families.
     */
    public static function render(array $families): string {
        $lines = [];
        foreach ($families as $family) {
            $lines[] = '# HELP ' . $family->name . ' ' . self::escape_help($family->help);
            $lines[] = '# TYPE ' . $family->name . ' ' . $family->type;
            foreach ($family->get_samples() as $sample) {
                $lines[] = $family->name . self::render_labels($sample['labels']) . ' ' . self::format_value($sample['value']);
            }
        }
        return $lines ? implode("\n", $lines) . "\n" : '';
    }

    /**
     * Check exposition text strictly.
     *
     * @param string $text Text to check.
     * @return string[] Problems found, each with the line number; empty if the text is valid.
     */
    public static function validate(string $text): array {
        $errors = [];
        if ($text === '') {
            return $errors;
        }
        if (!mb_check_encoding($text, 'UTF-8')) {
            return ['The text is not valid UTF-8.'];
        }
        if (!str_ends_with($text, "\n")) {
            $errors[] = 'The text does not end with a line feed.';
        }
        $types = [];
        $helps = [];
        $closed = [];
        $current = null;
        $series = [];
        foreach (explode("\n", rtrim($text, "\n")) as $index => $line) {
            $number = $index + 1;
            if ($line === '') {
                $errors[] = "Line {$number}: empty line.";
                continue;
            }
            if (preg_match('/^# (HELP|TYPE) ([^ ]+)(?: (.*))?$/D', $line, $matches)) {
                $name = $matches[2];
                $rest = $matches[3] ?? '';
                if (!self::is_valid_name($name)) {
                    $errors[] = "Line {$number}: invalid metric name '{$name}'.";
                    continue;
                }
                if ($current !== $name) {
                    if (isset($closed[$name])) {
                        $errors[] = "Line {$number}: family '{$name}' is split.";
                    }
                    if ($current !== null) {
                        $closed[$current] = true;
                    }
                    $current = $name;
                }
                if ($matches[1] === 'TYPE') {
                    if (isset($types[$name])) {
                        $errors[] = "Line {$number}: second TYPE line for '{$name}'.";
                    } else if (isset($series[$name])) {
                        $errors[] = "Line {$number}: TYPE line for '{$name}' after its samples.";
                    }
                    if (!in_array($rest, ['counter', 'gauge', 'untyped', 'summary', 'histogram'], true)) {
                        $errors[] = "Line {$number}: unknown type '{$rest}'.";
                    }
                    $types[$name] = $rest;
                } else {
                    if (isset($helps[$name])) {
                        $errors[] = "Line {$number}: second HELP line for '{$name}'.";
                    }
                    if (str_contains(preg_replace('/\\\\[\\\\n]/', '', $rest), '\\')) {
                        $errors[] = "Line {$number}: invalid escape sequence in HELP text.";
                    }
                    $helps[$name] = true;
                }
                continue;
            }
            if (str_starts_with($line, '#')) {
                $errors[] = "Line {$number}: unexpected comment.";
                continue;
            }
            $sample = self::parse_sample($line);
            if (is_string($sample)) {
                $errors[] = "Line {$number}: {$sample}";
                continue;
            }
            [$name, $labels] = $sample;
            if ($current !== $name) {
                if (isset($closed[$name]) || isset($series[$name])) {
                    $errors[] = "Line {$number}: family '{$name}' is split.";
                }
                if ($current !== null) {
                    $closed[$current] = true;
                }
                $current = $name;
            }
            if (!isset($types[$name])) {
                $errors[] = "Line {$number}: sample of '{$name}' without TYPE line.";
            }
            ksort($labels);
            $key = json_encode($labels);
            if (isset($series[$name][$key])) {
                $errors[] = "Line {$number}: duplicate series of '{$name}'.";
            }
            $series[$name][$key] = true;
            if (($types[$name] ?? '') === 'counter' && !str_ends_with($name, '_total')) {
                $errors[] = "Line {$number}: counter '{$name}' does not end with _total.";
            }
        }
        return $errors;
    }

    /**
     * Parse one sample line.
     *
     * @param string $line Line.
     * @return array|string Name and labels, or a description of the problem.
     */
    private static function parse_sample(string $line): array|string {
        if (!preg_match('/^([a-zA-Z_:][a-zA-Z0-9_:]*)(.*)$/sD', $line, $matches)) {
            return 'invalid metric name.';
        }
        $name = $matches[1];
        $rest = $matches[2];
        $labels = [];
        if (str_starts_with($rest, '{')) {
            $position = 1;
            $length = strlen($rest);
            while (true) {
                if ($position < $length && $rest[$position] === '}') {
                    $position++;
                    break;
                }
                if (!preg_match('/\G([a-zA-Z_][a-zA-Z0-9_]*)="/', $rest, $label, 0, $position)) {
                    return 'invalid label name or missing quote.';
                }
                $labelname = $label[1];
                if (str_starts_with($labelname, '__')) {
                    return "reserved label name '{$labelname}'.";
                }
                if (array_key_exists($labelname, $labels)) {
                    return "label '{$labelname}' appears twice.";
                }
                $position += strlen($label[0]);
                $value = '';
                while (true) {
                    if ($position >= $length) {
                        return 'unterminated label value.';
                    }
                    $char = $rest[$position];
                    if ($char === '"') {
                        $position++;
                        break;
                    }
                    if ($char === "\n") {
                        return 'line feed in label value.';
                    }
                    if ($char === '\\') {
                        $next = $rest[$position + 1] ?? '';
                        if (!in_array($next, ['\\', '"', 'n'], true)) {
                            return 'invalid escape sequence in label value.';
                        }
                        $value .= $next === 'n' ? "\n" : $next;
                        $position += 2;
                        continue;
                    }
                    $value .= $char;
                    $position++;
                }
                $labels[$labelname] = $value;
                if ($position < $length && $rest[$position] === ',') {
                    $position++;
                    continue;
                }
                if ($position < $length && $rest[$position] === '}') {
                    $position++;
                    break;
                }
                return 'expected comma or closing brace.';
            }
            $rest = substr($rest, $position);
        }
        if (!preg_match('/^ (\S+)(?: (-?[0-9]+))?$/D', $rest, $value)) {
            return 'invalid value part.';
        }
        if (!self::is_valid_value($value[1])) {
            return "invalid value '{$value[1]}'.";
        }
        return [$name, $labels];
    }

    /**
     * Whether a string is a valid sample value.
     *
     * @param string $value Value as written.
     * @return bool
     */
    private static function is_valid_value(string $value): bool {
        if (in_array($value, ['NaN', '+Inf', '-Inf'], true)) {
            return true;
        }
        return (bool) preg_match('/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?$/D', $value);
    }
}
