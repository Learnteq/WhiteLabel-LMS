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

namespace block_ltqgrading\local;

use block_ltqgrading\hook\source_registration;
use block_ltqgrading\local\source\source;

/**
 * Registry of the sources of open grading, collected through the hook source_registration.
 *
 * Every callback runs in its own error boundary. Sources of activity modules that are not installed or disabled are
 * left out.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sources {
    /** @var source[]|null Sources of the current request, indexed by module name. */
    private static ?array $cache = null;

    /**
     * All usable sources, indexed by module name.
     *
     * @return source[]
     */
    public static function all(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $hook = new source_registration();
        foreach (compat::hook_callbacks(source_registration::class) as $definition) {
            $component = (string) ($definition['component'] ?? '');
            if (!is_callable($definition['callback'] ?? null)) {
                debugging("Grading source callback of '{$component}' is not callable.", DEBUG_DEVELOPER);
                continue;
            }
            $hook->set_component($component);
            try {
                call_user_func($definition['callback'], $hook);
            } catch (\Throwable $e) {
                debugging("Grading sources of '{$component}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        $hook->set_component(null);
        $enabled = \core_plugin_manager::instance()->get_enabled_plugins('mod') ?? [];
        $sources = [];
        foreach ($hook->get_sources() as $modname => $source) {
            if (isset($enabled[$modname])) {
                $sources[$modname] = $source;
            }
        }
        ksort($sources);
        self::$cache = $sources;
        return self::$cache;
    }

    /**
     * Source of a module, null if none is registered.
     *
     * @param string $modname Module name.
     * @return source|null
     */
    public static function get(string $modname): ?source {
        return self::all()[$modname] ?? null;
    }

    /**
     * Forget the sources of the current request, for example in tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$cache = null;
    }
}
