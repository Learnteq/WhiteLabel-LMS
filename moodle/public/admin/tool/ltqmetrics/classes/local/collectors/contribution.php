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

namespace tool_ltqmetrics\local\collectors;

use tool_ltqmetrics\hook\metrics_collection;
use tool_ltqmetrics\local\collector;

/**
 * Metrics that one plugin contributes through the hook {@see metrics_collection}.
 *
 * Every plugin with a callback gets its own collector, so that its failure only removes its own metrics.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contribution extends collector {
    /** @var string[] Reasons of the rejected samples of the last run. */
    private array $rejected = [];

    /**
     * Create the collector.
     *
     * @param string $component Component that registered the callbacks.
     * @param array $callbacks Callbacks of the component.
     */
    public function __construct(
        /** @var string Component of the contributor. */
        public readonly string $component,
        /** @var array Callbacks of the component. */
        private readonly array $callbacks,
    ) {
    }

    /**
     * Name of the collector: "hook:" and the component.
     *
     * @return string
     */
    public function get_name(): string {
        return 'hook:' . $this->component;
    }

    /**
     * Contributions are cached for one minute.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 60;
    }

    /**
     * Run the callbacks of the component.
     *
     * @param int $now Current time.
     * @return \tool_ltqmetrics\local\family[]
     * @throws \Throwable Whatever a callback throws; the registry catches it.
     */
    public function collect(int $now): array {
        $this->rejected = [];
        $hook = new metrics_collection($now, $this->component);
        foreach ($this->callbacks as $callback) {
            if (!is_callable($callback)) {
                throw new \coding_exception("Metrics callback of '{$this->component}' is not callable.");
            }
            call_user_func($callback, $hook);
        }
        $this->rejected = $hook->get_rejected();
        return $hook->get_families();
    }

    /**
     * Number of rejected samples of the last run.
     *
     * @return int
     */
    public function get_rejected(): int {
        return count($this->rejected);
    }

    /**
     * Reasons of the rejected samples of the last run.
     *
     * @return string[]
     */
    public function get_warnings(): array {
        return $this->rejected;
    }
}
