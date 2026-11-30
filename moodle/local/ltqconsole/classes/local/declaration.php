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

namespace local_ltqconsole\local;

/**
 * Immutable declaration of one feature key.
 *
 * Declarations are not stored in the database. They are collected through the hook
 * {@see \local_ltqconsole\hook\feature_registration} whenever they are needed.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class declaration {
    /** @var string Pattern of a valid feature key. */
    public const KEY_PATTERN = '/^([a-z][a-z0-9]*_[a-z][a-z0-9_]*[a-z0-9])(:[a-z][a-z0-9]{0,29})?$/';

    /** @var int[] Context levels on which flags may be stored. */
    public const LEVELS = [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE];

    /** @var callable|null Callback returning the number of stored records, used for the deactivation dialog. */
    private $datacounter;

    /**
     * Constructor.
     *
     * @param string $key Feature key, `<component>` or `<component>:<subfeature>`.
     * @param string $component Frankenstyle component that declared the key.
     * @param bool $default Default state if no level stores a value.
     * @param int[] $levels Context levels on which the key may be switched.
     * @param string[] $dependencies Keys that must be enabled for this key to be enabled.
     * @param string $title Language string identifier of the title in the declaring component.
     * @param string $description Language string identifier of the description in the declaring component.
     * @param bool $requiresapproval Whether the key is a personal evaluation that needs a documented approval (ADR-0007).
     * @param callable|null $datacounter Callback with signature `function(\context $context): int`.
     */
    public function __construct(
        /** @var string Feature key. */
        public readonly string $key,
        /** @var string Declaring component. */
        public readonly string $component,
        /** @var bool Default state. */
        public readonly bool $default,
        /** @var int[] Allowed context levels. */
        public readonly array $levels,
        /** @var string[] Keys this key depends on. */
        public readonly array $dependencies,
        /** @var string Title string identifier. */
        public readonly string $title,
        /** @var string Description string identifier. */
        public readonly string $description,
        /** @var bool Whether a documented approval is required. */
        public readonly bool $requiresapproval,
        ?callable $datacounter = null,
    ) {
        $this->datacounter = $datacounter;
    }

    /**
     * Whether the key may be switched on the given context level.
     *
     * @param int $contextlevel Context level constant.
     * @return bool
     */
    public function allows_level(int $contextlevel): bool {
        return in_array($contextlevel, $this->levels, true);
    }

    /**
     * Whether a data counter callback was declared.
     *
     * @return bool
     */
    public function has_datacounter(): bool {
        return $this->datacounter !== null;
    }

    /**
     * Number of stored records affected in the given context, or null if unknown.
     *
     * Errors of the callback are caught and reported as debugging message.
     *
     * @param \context $context Context the count refers to.
     * @return int|null
     */
    public function count_data(\context $context): ?int {
        if ($this->datacounter === null) {
            return null;
        }
        try {
            return max(0, (int) call_user_func($this->datacounter, $context));
        } catch (\Throwable $e) {
            debugging("Data counter of feature '{$this->key}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
    }

    /**
     * Localised title, falls back to the key.
     *
     * @return string
     */
    public function get_title(): string {
        return $this->get_text($this->title) ?? $this->key;
    }

    /**
     * Localised description, falls back to an empty string.
     *
     * @return string
     */
    public function get_description(): string {
        return $this->get_text($this->description) ?? '';
    }

    /**
     * Localised string of the declaring component if it exists.
     *
     * @param string $identifier String identifier.
     * @return string|null
     */
    private function get_text(string $identifier): ?string {
        if ($identifier === '' || !get_string_manager()->string_exists($identifier, $this->component)) {
            return null;
        }
        return get_string($identifier, $this->component);
    }

    /**
     * Name of a context level as used in events and web services.
     *
     * @param int $contextlevel Context level constant.
     * @return string One of system, category, course or other.
     */
    public static function level_name(int $contextlevel): string {
        return match ($contextlevel) {
            CONTEXT_SYSTEM => 'system',
            CONTEXT_COURSECAT => 'category',
            CONTEXT_COURSE => 'course',
            default => 'other',
        };
    }
}
