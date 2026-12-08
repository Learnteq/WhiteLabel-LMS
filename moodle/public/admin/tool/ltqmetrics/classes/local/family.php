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
 * One metric family: name, type, help text and samples.
 *
 * All samples of a family carry the same label names in the same order. The family can be turned into an array
 * and back, so that it can be kept in the application cache.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class family {
    /** @var array List of samples, each with the keys labels (name to string value) and value (int or float). */
    private array $samples = [];

    /** @var string[]|null Label names of the first sample, all later samples must use the same names. */
    private ?array $labelnames = null;

    /** @var array Keys of the label sets that exist already, to reject duplicate series. */
    private array $keys = [];

    /**
     * Create a family.
     *
     * @param string $name Metric name.
     * @param string $type One of {@see format::TYPES}.
     * @param string $help Help text, one line.
     * @throws \coding_exception If name, type or help text are invalid.
     */
    public function __construct(
        /** @var string Metric name. */
        public readonly string $name,
        /** @var string Metric type. */
        public readonly string $type,
        /** @var string Help text. */
        public readonly string $help,
    ) {
        if (!format::is_valid_name($name)) {
            throw new \coding_exception("Invalid metric name '{$name}'.");
        }
        if (!in_array($type, format::TYPES, true)) {
            throw new \coding_exception("Invalid metric type '{$type}'.");
        }
        if ($type === 'counter' && !str_ends_with($name, '_total')) {
            throw new \coding_exception("Counter '{$name}' must end with _total.");
        }
        if (trim($help) === '' || str_contains($help, "\n")) {
            throw new \coding_exception("Metric '{$name}' needs a help text of one line.");
        }
    }

    /**
     * Add a sample.
     *
     * @param int|float $value Value.
     * @param array $labels Label name to value.
     * @return void
     * @throws \coding_exception If the labels are invalid, differ from earlier samples or repeat a series.
     */
    public function add(int|float $value, array $labels = []): void {
        $names = [];
        $clean = [];
        foreach ($labels as $name => $labelvalue) {
            $name = (string) $name;
            if (!format::is_valid_label_name($name)) {
                throw new \coding_exception("Invalid label name '{$name}' in metric '{$this->name}'.");
            }
            if (!is_scalar($labelvalue)) {
                throw new \coding_exception("Label '{$name}' of metric '{$this->name}' is not a scalar value.");
            }
            $labelvalue = (string) $labelvalue;
            if (!mb_check_encoding($labelvalue, 'UTF-8')) {
                throw new \coding_exception("Label '{$name}' of metric '{$this->name}' is not valid UTF-8.");
            }
            $names[] = $name;
            $clean[$name] = $labelvalue;
        }
        if ($this->labelnames === null) {
            $this->labelnames = $names;
        } else if ($names !== $this->labelnames) {
            throw new \coding_exception("Samples of metric '{$this->name}' use different label names.");
        }
        $key = json_encode($clean);
        if (isset($this->keys[$key])) {
            throw new \coding_exception("Duplicate series in metric '{$this->name}'.");
        }
        $this->keys[$key] = true;
        $this->samples[] = ['labels' => $clean, 'value' => $value];
    }

    /**
     * Samples in the order they were added.
     *
     * @return array List of arrays with the keys labels and value.
     */
    public function get_samples(): array {
        return $this->samples;
    }

    /**
     * Number of series.
     *
     * @return int
     */
    public function count(): int {
        return count($this->samples);
    }

    /**
     * Array form for the cache.
     *
     * @return array
     */
    public function to_array(): array {
        return ['name' => $this->name, 'type' => $this->type, 'help' => $this->help, 'samples' => $this->samples];
    }

    /**
     * Restore a family from its array form.
     *
     * @param array $data Array from {@see self::to_array()}.
     * @return self
     */
    public static function from_array(array $data): self {
        $family = new self((string) $data['name'], (string) $data['type'], (string) $data['help']);
        foreach ($data['samples'] ?? [] as $sample) {
            $family->add($sample['value'], $sample['labels']);
        }
        return $family;
    }
}
