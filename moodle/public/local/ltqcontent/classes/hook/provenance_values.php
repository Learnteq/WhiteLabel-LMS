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

namespace local_ltqcontent\hook;

/**
 * Hook through which plugins contribute further values to the list "origin of the content" (ADR-0005, EP-08).
 *
 * The five values of the documentation are fixed and always present. A plugin may add values for its own kind of
 * origin; the value itself is content, so it stays stored when that plugin is removed and is then shown with its
 * key. Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add_value('converted', 'provenance_converted', displayed: true);
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add values to the list of origins of content.')]
#[\core\attribute\tags('local_ltqcontent', 'metadata')]
final class provenance_values {
    /** @var string Pattern of a value: lower case letters, digits and underscores, starting with a letter. */
    public const VALUE_PATTERN = '/^[a-z][a-z0-9_]{1,49}$/';

    /** @var array Collected values, indexed by value. */
    private array $values = [];

    /** @var string|null Component of the callback that is currently executed. */
    private ?string $component = null;

    /**
     * Set the component whose callback is executed next. Called by the registry only.
     *
     * @param string|null $component Frankenstyle component name.
     * @return void
     */
    public function set_component(?string $component): void {
        $this->component = $component;
    }

    /**
     * Add a value to the list.
     *
     * Invalid or duplicate values are skipped with a debugging message, they never throw.
     *
     * @param string $value Stored value, for example converted.
     * @param string $title Identifier of the language string with the readable name in the calling component.
     * @param bool $displayed Whether the origin is shown to learners on the page of the content.
     * @param bool $requiresreview Whether a reviewing role and a review date must be stated with the value.
     * @return bool True if the value was accepted.
     */
    public function add_value(string $value, string $title, bool $displayed = false, bool $requiresreview = false): bool {
        if (!preg_match(self::VALUE_PATTERN, $value)) {
            debugging("Invalid origin value '{$value}'.", DEBUG_DEVELOPER);
            return false;
        }
        if (isset($this->values[$value])) {
            debugging("Origin value '{$value}' is added more than once.", DEBUG_DEVELOPER);
            return false;
        }
        if ($this->component === null || $title === '') {
            debugging("Origin value '{$value}' needs a component and a title.", DEBUG_DEVELOPER);
            return false;
        }
        $this->values[$value] = [
            'value' => $value,
            'component' => $this->component,
            'title' => $title,
            'displayed' => $displayed,
            'requiresreview' => $requiresreview,
        ];
        return true;
    }

    /**
     * Values collected so far, indexed by value.
     *
     * @return array
     */
    public function get_values(): array {
        return $this->values;
    }
}
