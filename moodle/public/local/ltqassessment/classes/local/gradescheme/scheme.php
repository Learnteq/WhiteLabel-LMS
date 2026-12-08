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

namespace local_ltqassessment\local\gradescheme;

/**
 * Grade scheme of the assistant: type, grade letters, categories with weights and the assignment of grade items.
 *
 * Types: natural (sum of points, default of the core), weighted (weighted categories; the course total uses the
 * weighted mean of the categories, every category the sum of its points) and passfail (sum of points with a pass mark
 * on the course total).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scheme {
    /** @var string Sum of points. */
    public const TYPE_NATURAL = 'natural';

    /** @var string Weighted categories. */
    public const TYPE_WEIGHTED = 'weighted';

    /** @var string Passed or failed. */
    public const TYPE_PASSFAIL = 'passfail';

    /** @var string[] All types. */
    public const TYPES = [self::TYPE_NATURAL, self::TYPE_WEIGHTED, self::TYPE_PASSFAIL];

    /** @var int Highest number of categories of the assistant. */
    public const MAX_CATEGORIES = 6;

    /** @var int Index of "no category": the item stays directly below the course total. */
    public const NO_CATEGORY = -1;

    /** @var float Tolerance of the sum of the weights. */
    public const WEIGHT_TOLERANCE = 0.001;

    /** @var string Type. */
    public string $type;

    /** @var string Grade letter scheme. */
    public string $letters;

    /** @var float Pass mark in percent. */
    public float $passpercent;

    /** @var array List of categories with name and weight. */
    public array $categories;

    /** @var array Item id to category index. */
    public array $assignment;

    /**
     * Create a scheme.
     *
     * @param string $type Type.
     * @param string $letters Grade letter scheme.
     * @param float $passpercent Pass mark in percent.
     * @param array $categories List of categories with name and weight.
     * @param array $assignment Item id to category index.
     */
    public function __construct(string $type, string $letters, float $passpercent, array $categories, array $assignment) {
        $this->type = $type;
        $this->letters = $letters;
        $this->passpercent = $passpercent;
        $this->categories = $categories;
        $this->assignment = $assignment;
    }

    /**
     * Scheme from an array, with values cleaned; empty category names are dropped and assignments renumbered.
     *
     * @param array $data Keys type, letters, passpercent, categories (name, weight) and assignment (item id to index).
     * @return self
     */
    public static function from_array(array $data): self {
        $type = in_array($data['type'] ?? '', self::TYPES, true) ? $data['type'] : self::TYPE_NATURAL;
        $lettersscheme = in_array($data['letters'] ?? '', letters::SCHEMES, true) ? $data['letters'] : letters::KEEP;
        $categories = [];
        $map = [];
        foreach (array_values((array) ($data['categories'] ?? [])) as $index => $category) {
            $category = (array) $category;
            $name = trim(clean_param((string) ($category['name'] ?? ''), PARAM_TEXT));
            if ($name === '' || count($categories) >= self::MAX_CATEGORIES) {
                continue;
            }
            $map[$index] = count($categories);
            $categories[] = ['name' => \core_text::substr($name, 0, 255), 'weight' => (float) ($category['weight'] ?? 0)];
        }
        $assignment = [];
        foreach ((array) ($data['assignment'] ?? []) as $itemid => $index) {
            $assignment[(int) $itemid] = $map[(int) $index] ?? self::NO_CATEGORY;
        }
        return new self($type, $lettersscheme, (float) ($data['passpercent'] ?? 50), $categories, $assignment);
    }

    /**
     * The scheme as array.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'type' => $this->type,
            'letters' => $this->letters,
            'passpercent' => $this->passpercent,
            'categories' => $this->categories,
            'assignment' => $this->assignment,
        ];
    }

    /**
     * Category index of an item.
     *
     * @param int $itemid Item id.
     * @return int Index or NO_CATEGORY.
     */
    public function category_of(int $itemid): int {
        $index = $this->assignment[$itemid] ?? self::NO_CATEGORY;
        return isset($this->categories[$index]) ? $index : self::NO_CATEGORY;
    }

    /**
     * Highest points per category, and of the items without category under the key NO_CATEGORY. Items with the weight
     * 0 (excluded) do not count.
     *
     * @param \stdClass[] $items Items of gradebook::get_items().
     * @return float[] Category index to points.
     */
    public function category_max(array $items): array {
        $result = array_fill(0, count($this->categories), 0.0);
        $result[self::NO_CATEGORY] = 0.0;
        foreach ($items as $item) {
            if (!empty($item->excluded)) {
                continue;
            }
            $result[$this->category_of((int) $item->id)] += (float) $item->max;
        }
        return $result;
    }

    /**
     * Sum of the weights.
     *
     * @return float
     */
    public function weight_sum(): float {
        return array_sum(array_map(fn($category) => (float) $category['weight'], $this->categories));
    }

    /**
     * Check the scheme against the items of the course (US-E06-015 AK3). The messages name the affected category or
     * activity.
     *
     * @param \stdClass[] $items Items of gradebook::get_items().
     * @param string|null $step Only the checks of one step of the assistant: schema, assignment or weights.
     * @return array Field name to message: category_N, item_ID, weight_N, passpercent or items.
     */
    public function validate(array $items, ?string $step = null): array {
        $errors = [];
        $all = $step === null;
        if ($all || $step === 'schema') {
            $seen = [];
            foreach ($this->categories as $index => $category) {
                $key = \core_text::strtolower($category['name']);
                if (isset($seen[$key])) {
                    $errors['category_' . $index] = get_string(
                        'error_categoryduplicate',
                        'local_ltqassessment',
                        $category['name']
                    );
                }
                $seen[$key] = true;
            }
            if ($this->type === self::TYPE_WEIGHTED && !$this->categories) {
                $errors['category_0'] = get_string('error_nocategories', 'local_ltqassessment');
            }
        }
        if ($all || $step === 'assignment') {
            if (!$items) {
                $errors['items'] = get_string('error_noitems', 'local_ltqassessment');
            }
            if ($this->type === self::TYPE_WEIGHTED) {
                foreach ($items as $item) {
                    if (empty($item->excluded) && $this->category_of((int) $item->id) === self::NO_CATEGORY) {
                        $errors['item_' . $item->id] = get_string(
                            'error_itemunassigned',
                            'local_ltqassessment',
                            $item->name
                        );
                    }
                }
            }
            $max = $this->category_max($items);
            foreach ($this->categories as $index => $category) {
                if ($max[$index] <= 0) {
                    $field = $step === 'assignment' ? 'items' : 'weight_' . $index;
                    $message = get_string('error_categoryempty', 'local_ltqassessment', $category['name']);
                    $errors[$field] = isset($errors[$field]) ? $errors[$field] . ' ' . $message : $message;
                }
            }
        }
        if ($all || $step === 'weights') {
            if ($this->type === self::TYPE_WEIGHTED && $this->categories) {
                foreach ($this->categories as $index => $category) {
                    if ($category['weight'] < 0 || $category['weight'] > 100) {
                        $errors['weight_' . $index] = get_string(
                            'error_weightrange',
                            'local_ltqassessment',
                            $category['name']
                        );
                    }
                }
                $sum = $this->weight_sum();
                if (abs($sum - 100) > self::WEIGHT_TOLERANCE) {
                    $last = count($this->categories) - 1;
                    $errors['weight_' . $last] = get_string('error_weightsum', 'local_ltqassessment', (object) [
                        'sum' => format_float($sum, -1),
                        'category' => $this->categories[$last]['name'],
                    ]);
                }
            }
            if ($this->type === self::TYPE_PASSFAIL || $this->letters === 'passfail') {
                if ($this->passpercent <= 0 || $this->passpercent > 100) {
                    $errors['passpercent'] = get_string('error_passpercent', 'local_ltqassessment');
                }
            }
        }
        if ($step === 'weights') {
            // A category without points blocks saving on the last step of the input as well (AK3).
            foreach ($this->category_max($items) as $index => $points) {
                if ($index !== self::NO_CATEGORY && $points <= 0 && !isset($errors['weight_' . $index])) {
                    $errors['weight_' . $index] = get_string(
                        'error_categoryempty',
                        'local_ltqassessment',
                        $this->categories[$index]['name']
                    );
                }
            }
        }
        return $errors;
    }
}
