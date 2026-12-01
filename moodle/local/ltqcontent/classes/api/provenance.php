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

namespace local_ltqcontent\api;

use local_ltqcontent\hook\provenance_values;

/**
 * List of values of the field "origin of the content" (ADR-0005, 03 section 3.4).
 *
 * The values manual, imported, template, machine and machine_edited are fixed. Plugins add further values through
 * the hook {@see provenance_values}; every callback runs in its own error boundary. The list knows no package and no
 * method of creation: the method is free text stored with the value.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provenance {
    /** @var string Created by people. */
    public const MANUAL = 'manual';

    /** @var string Taken over from a file, a package or another system. */
    public const IMPORTED = 'imported';

    /** @var string Created from a template or a starter site. */
    public const TEMPLATE = 'template';

    /** @var string Created by a machine and reviewed by people. */
    public const MACHINE = 'machine';

    /** @var string Created by a machine and then edited substantially by people. */
    public const MACHINE_EDITED = 'machine_edited';

    /** @var array|null Values of the current request. */
    private static ?array $cache = null;

    /**
     * The fixed values in the order of the documentation.
     *
     * @return array Value to definition.
     */
    private static function fixed(): array {
        $values = [];
        foreach (
            [
                [self::MANUAL, false, false],
                [self::IMPORTED, true, false],
                [self::TEMPLATE, false, false],
                [self::MACHINE, true, true],
                [self::MACHINE_EDITED, true, true],
            ] as [$value, $displayed, $requiresreview]
        ) {
            $values[$value] = [
                'value' => $value,
                'component' => 'local_ltqcontent',
                'title' => 'provenance_' . $value,
                'displayed' => $displayed,
                'requiresreview' => $requiresreview,
            ];
        }
        return $values;
    }

    /**
     * All registered values: the fixed ones first, then those of other plugins sorted by value.
     *
     * @return array Value to definition with the keys value, component, title, displayed and requiresreview.
     */
    public static function values(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $hook = new provenance_values();
        $manager = \core\di::get(\core\hook\manager::class);
        foreach ($manager->get_callbacks_for_hook(provenance_values::class) as $definition) {
            if (!empty($definition['disabled'])) {
                continue;
            }
            $component = (string) $definition['component'];
            if (!is_callable($definition['callback'])) {
                debugging("Origin value callback of '{$component}' is not callable.", DEBUG_DEVELOPER);
                continue;
            }
            $hook->set_component($component);
            try {
                call_user_func($definition['callback'], $hook);
            } catch (\Throwable $e) {
                debugging("Origin values of '{$component}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        $hook->set_component(null);
        $added = array_diff_key($hook->get_values(), self::fixed());
        ksort($added);
        self::$cache = self::fixed() + $added;
        return self::$cache;
    }

    /**
     * Forget the values of the current request, for example after a plugin was installed.
     *
     * @return void
     */
    public static function reset(): void {
        self::$cache = null;
    }

    /**
     * Whether a value is registered.
     *
     * @param string $value Value.
     * @return bool
     */
    public static function is_registered(string $value): bool {
        return isset(self::values()[$value]);
    }

    /**
     * Definition of a value, null if it is not registered (any more).
     *
     * @param string $value Value.
     * @return array|null
     */
    public static function get(string $value): ?array {
        return self::values()[$value] ?? null;
    }

    /**
     * Readable name of a value. A stored value whose plugin was removed is shown with its key.
     *
     * @param string $value Value.
     * @return string
     */
    public static function title(string $value): string {
        $definition = self::get($value);
        if ($definition !== null) {
            $manager = get_string_manager();
            if ($manager->string_exists($definition['title'], $definition['component'])) {
                return get_string($definition['title'], $definition['component']);
            }
        }
        return get_string('provenance_unknown', 'local_ltqcontent', $value);
    }

    /**
     * Options for a select element: empty choice and the readable names.
     *
     * @return array
     */
    public static function options(): array {
        $options = ['' => get_string('notset', 'local_ltqcontent')];
        foreach (array_keys(self::values()) as $value) {
            $options[$value] = self::title($value);
        }
        return $options;
    }

    /**
     * Whether a value needs a reviewing role and a review date.
     *
     * @param string $value Value.
     * @return bool
     */
    public static function requires_review(string $value): bool {
        return !empty(self::get($value)['requiresreview']);
    }

    /**
     * Whether the origin is shown to learners. Values that are no longer registered are shown, so that a marking
     * never disappears with the plugin that set it (ADR-0005).
     *
     * @param string $value Value.
     * @return bool
     */
    public static function is_displayed(string $value): bool {
        if ($value === '') {
            return false;
        }
        $definition = self::get($value);
        return $definition === null || !empty($definition['displayed']);
    }
}
