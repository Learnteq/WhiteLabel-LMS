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

namespace tool_ltqpresets\hook;

/**
 * Hook through which plugins name functions that a preset may only switch off, never on.
 *
 * The engine of the presets does not know other packages of the suite. A package with functions that must stay off
 * until they are booked or approved registers its components or feature keys here, for example in db/hooks.php:
 *
 *     $hook->add_offonly('local_example', 'Booked separately.');
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to name components and feature keys that configuration presets may only switch off.')]
#[\core\attribute\tags('tool_ltqpresets', 'feature')]
final class offonly_registration {
    /** @var string[] Registered components and feature keys. */
    private array $entries = [];

    /**
     * Register a component or a feature key that presets may only switch off.
     *
     * A component covers all its feature keys and the plugin itself. Invalid names are ignored with a debugging
     * message.
     *
     * @param string $componentorkey Frankenstyle component or feature key `<component>:<subfeature>`.
     * @return void
     */
    public function add_offonly(string $componentorkey): void {
        if (!preg_match('/^[a-z][a-z0-9]*_[a-z][a-z0-9_]*[a-z0-9](:[a-z][a-z0-9]{0,29})?$/', $componentorkey)) {
            debugging("Invalid component or feature key '{$componentorkey}' for presets.", DEBUG_DEVELOPER);
            return;
        }
        $this->entries[$componentorkey] = $componentorkey;
    }

    /**
     * Registered components and feature keys.
     *
     * @return string[]
     */
    public function get_entries(): array {
        return array_values($this->entries);
    }
}
