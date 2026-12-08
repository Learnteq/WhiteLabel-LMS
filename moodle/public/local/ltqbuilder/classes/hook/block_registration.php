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

namespace local_ltqbuilder\hook;

use local_ltqbuilder\block\base;

/**
 * Neutral hook through which plugins register block types for the builder (ADR-0015 decision 4, US-E28-009).
 *
 * This is the only way for other plugins, including optional packages, to contribute blocks. The builder does not
 * know these plugins (ADR-0004). Type names of other components start with the component name and an underscore,
 * for example local_ltqexample_quote.
 *
 * Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add_block_type(new \local_ltqexample\builder\quote());
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to register block types for the page builder.')]
#[\core\attribute\tags('local_ltqbuilder', 'builder')]
final class block_registration {
    /** @var string Pattern of a type name. */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /** @var base[] Registered block types indexed by name. */
    private array $types = [];

    /** @var string|null Component of the callback that is currently executed. */
    private ?string $component = null;

    /**
     * Set the component whose callback is executed next. Called by the register only.
     *
     * @param string|null $component Frankenstyle component name.
     * @return void
     */
    public function set_component(?string $component): void {
        $this->component = $component;
    }

    /**
     * Register a block type.
     *
     * Invalid registrations are skipped with a debugging message naming the component, they never throw.
     *
     * @param base $type Block type.
     * @return bool True if the type was accepted.
     */
    public function add_block_type(base $type): bool {
        $component = $this->component ?? $type->get_component();
        try {
            $name = $type->get_name();
            $reason = $this->reject_reason($type, $name, $component);
        } catch (\Throwable $e) {
            $name = get_class($type);
            $reason = $e->getMessage();
        }
        if ($reason !== null) {
            debugging("Block type '{$name}' of '{$component}' rejected: {$reason}", DEBUG_DEVELOPER);
            return false;
        }
        $this->types[$name] = $type;
        return true;
    }

    /**
     * Reason why a registration is rejected, or null if it is valid.
     *
     * @param base $type Block type.
     * @param string $name Type name.
     * @param string $component Component of the callback.
     * @return string|null
     */
    private function reject_reason(base $type, string $name, string $component): ?string {
        if (!preg_match(self::NAME_PATTERN, $name) || strlen($name) > 100) {
            return 'invalid name';
        }
        if ($component !== 'local_ltqbuilder' && !str_starts_with($name, $component . '_')) {
            return "the name must start with '{$component}_'";
        }
        if ($type->get_component() !== $component) {
            return 'the class does not belong to the component';
        }
        if (isset($this->types[$name])) {
            return 'the name is registered already';
        }
        if ($type->get_version() < 1) {
            return 'the version must be at least 1';
        }
        if (!in_array($type->get_category(), base::CATEGORIES, true)) {
            return 'unknown category';
        }
        $schema = $type->get_props_schema();
        if (($schema['type'] ?? null) !== 'object') {
            return 'the properties schema must describe an object';
        }
        new \local_ltqbuilder\local\schema\validator($schema);
        return null;
    }

    /**
     * Registered block types indexed by name.
     *
     * @return base[]
     */
    public function get_block_types(): array {
        return $this->types;
    }
}
