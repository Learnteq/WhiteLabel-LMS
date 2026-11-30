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

namespace local_ltqconsole\hook;

use local_ltqconsole\local\declaration;

/**
 * Hook through which plugins declare their feature keys for the control console.
 *
 * Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add_feature('local_ltqreports:aggregation', default: true,
 *         levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
 *         title: 'feature_aggregation', description: 'feature_aggregation_desc');
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to declare feature keys for the control console of the suite.')]
#[\core\attribute\tags('local_ltqconsole', 'feature')]
final class feature_registration {
    /** @var declaration[] Collected declarations indexed by key. */
    private array $declarations = [];

    /** @var string|null Component of the callback that is currently executed. */
    private ?string $component = null;

    /**
     * Set the component whose callback is executed next. Called by the feature service only.
     *
     * @param string|null $component Frankenstyle component name.
     * @return void
     */
    public function set_component(?string $component): void {
        $this->component = $component;
    }

    /**
     * Declare one feature key.
     *
     * Invalid declarations are skipped with a debugging message, they never throw.
     *
     * @param string $key Feature key, `<component>` or `<component>:<subfeature>`.
     * @param bool $default Default state when no level stores a value.
     * @param int[] $levels Context levels on which the key can be switched (CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE).
     * @param string[] $dependencies Keys that must be enabled as well.
     * @param string $title Language string identifier of the title in the declaring component.
     * @param string $description Language string identifier of the description in the declaring component.
     * @param bool $requiresapproval Personal evaluation that needs a documented approval (ADR-0007).
     * @param callable|null $datacounter Callback `function(\context $context): int` counting stored records.
     * @return bool True if the declaration was accepted.
     */
    public function add_feature(
        string $key,
        bool $default = false,
        array $levels = [CONTEXT_SYSTEM],
        array $dependencies = [],
        string $title = '',
        string $description = '',
        bool $requiresapproval = false,
        ?callable $datacounter = null,
    ): bool {
        if (!preg_match(declaration::KEY_PATTERN, $key, $matches)) {
            debugging("Invalid feature key '{$key}'.", DEBUG_DEVELOPER);
            return false;
        }
        $component = $matches[1];
        if ($this->component !== null && $component !== $this->component) {
            debugging("Feature key '{$key}' does not belong to component '{$this->component}'.", DEBUG_DEVELOPER);
            return false;
        }
        if (isset($this->declarations[$key])) {
            debugging("Feature key '{$key}' is declared more than once.", DEBUG_DEVELOPER);
            return false;
        }
        $levels = array_values(array_unique(array_map('intval', $levels)));
        if (!$levels || array_diff($levels, declaration::LEVELS)) {
            debugging("Feature key '{$key}' declares invalid levels.", DEBUG_DEVELOPER);
            return false;
        }
        if (!in_array(CONTEXT_SYSTEM, $levels, true)) {
            debugging("Feature key '{$key}' must allow the instance level.", DEBUG_DEVELOPER);
            return false;
        }
        foreach ($dependencies as $dependency) {
            if (!is_string($dependency) || !preg_match(declaration::KEY_PATTERN, $dependency) || $dependency === $key) {
                debugging("Feature key '{$key}' declares an invalid dependency.", DEBUG_DEVELOPER);
                return false;
            }
        }
        if ($requiresapproval && $default) {
            debugging("Feature key '{$key}' requires an approval and must be off by default.", DEBUG_DEVELOPER);
            $default = false;
        }
        $this->declarations[$key] = new declaration(
            key: $key,
            component: $component,
            default: $default,
            levels: $levels,
            dependencies: array_values(array_unique($dependencies)),
            title: $title,
            description: $description,
            requiresapproval: $requiresapproval,
            datacounter: $datacounter,
        );
        return true;
    }

    /**
     * Declarations collected so far, indexed by key.
     *
     * @return declaration[]
     */
    public function get_declarations(): array {
        return $this->declarations;
    }
}
