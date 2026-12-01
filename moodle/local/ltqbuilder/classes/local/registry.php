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

namespace local_ltqbuilder\local;

use local_ltqbuilder\block\base;
use local_ltqbuilder\hook\block_registration;

/**
 * Register of the block types, collected through the hook {@see block_registration} once per request.
 *
 * Every registration callback runs inside its own error boundary: a failing plugin loses its block types, all
 * other types stay available.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var base[]|null Block types of the current request indexed by name. */
    private static ?array $types = null;

    /**
     * All registered block types, sorted by category and name.
     *
     * @return base[]
     */
    public static function get_types(): array {
        if (self::$types === null) {
            self::$types = self::collect();
        }
        return self::$types;
    }

    /**
     * One block type or null if the type is not registered (for example after its plugin was uninstalled).
     *
     * @param string $name Type name.
     * @return base|null
     */
    public static function get(string $name): ?base {
        return self::get_types()[$name] ?? null;
    }

    /**
     * Signature of the register (names and versions), part of the cache key of rendered pages.
     *
     * @return string
     */
    public static function signature(): string {
        $parts = [];
        foreach (self::get_types() as $name => $type) {
            $parts[] = $name . ':' . $type->get_version();
        }
        return substr(sha1(implode(',', $parts)), 0, 12);
    }

    /**
     * Forget the collected types, after a change of the hook callbacks and in tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$types = null;
    }

    /**
     * Migrate properties step by step to the current version of the type.
     *
     * @param base $type Block type.
     * @param int $version Version of the given properties.
     * @param \stdClass $props Properties.
     * @return \stdClass Properties in the current version.
     * @throws \moodle_exception blockversionunsupported if the version is newer than the installed type.
     */
    public static function migrate_props(base $type, int $version, \stdClass $props): \stdClass {
        if ($version > $type->get_version()) {
            throw new \moodle_exception('blockversionunsupported', 'local_ltqbuilder', '', (object) [
                'type' => $type->get_name(),
                'version' => $version,
                'current' => $type->get_version(),
            ]);
        }
        for ($from = $version; $from < $type->get_version(); $from++) {
            $props = $type->migrate($from, clone $props);
        }
        return $props;
    }

    /**
     * Collect the block types through the hook.
     *
     * @return base[]
     */
    private static function collect(): array {
        $hook = new block_registration();
        $manager = \core\di::get(\core\hook\manager::class);
        foreach ($manager->get_callbacks_for_hook(block_registration::class) as $definition) {
            if (!empty($definition['disabled'])) {
                continue;
            }
            $component = (string) $definition['component'];
            $callback = $definition['callback'];
            if (!is_callable($callback)) {
                debugging("Block registration callback of '{$component}' is not callable.", DEBUG_DEVELOPER);
                continue;
            }
            $hook->set_component($component);
            try {
                call_user_func($callback, $hook);
            } catch (\Throwable $e) {
                debugging("Block registration of '{$component}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        $hook->set_component(null);
        $types = $hook->get_block_types();
        uasort($types, function (base $a, base $b): int {
            $order = array_flip(base::CATEGORIES);
            return [$order[$a->get_category()], $a->get_name()] <=> [$order[$b->get_category()], $b->get_name()];
        });
        return $types;
    }
}
