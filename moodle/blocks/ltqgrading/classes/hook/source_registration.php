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

namespace block_ltqgrading\hook;

use block_ltqgrading\local\source\source;

/**
 * Hook through which plugins register sources of open grading for further activity modules (neutral extension point).
 *
 * A source extends the class block_ltqgrading\local\source\source and counts the open grading of one activity
 * module for a list of course modules in one query. The block registers its own sources for assignments, quizzes and
 * forums the same way. Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add_source(new \mod_example\local\ltqgrading_source());
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to register sources of open grading for the block Grading.')]
#[\core\attribute\tags('block_ltqgrading', 'grading')]
final class source_registration {
    /** @var source[] Collected sources indexed by module name. */
    private array $sources = [];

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
     * Register a source for one activity module.
     *
     * A second source for the same module is skipped with a debugging message; registration never throws.
     *
     * @param source $source Source.
     * @return bool True if the source was accepted.
     */
    public function add_source(source $source): bool {
        $modname = $source->get_modname();
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $modname)) {
            debugging("Invalid module name '{$modname}' of a grading source.", DEBUG_DEVELOPER);
            return false;
        }
        if (isset($this->sources[$modname])) {
            debugging("A grading source for the module '{$modname}' is registered more than once.", DEBUG_DEVELOPER);
            return false;
        }
        $source->set_component((string) $this->component);
        $this->sources[$modname] = $source;
        return true;
    }

    /**
     * Sources collected so far, indexed by module name.
     *
     * @return source[]
     */
    public function get_sources(): array {
        return $this->sources;
    }
}
