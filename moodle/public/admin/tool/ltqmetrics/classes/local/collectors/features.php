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

use tool_ltqmetrics\local\collector;
use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\family;

/**
 * Instance values of the feature flags of the control console (US-E22-001). Flag keys are names of functions, not
 * data about persons. The collector is only used when the console is installed.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class features extends collector {
    /** @var int Largest number of flags listed. */
    public const MAX_FLAGS = 200;

    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'features';
    }

    /**
     * Flags are cached by the console as well.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 60;
    }

    /**
     * Collect the flag values.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        $family = new family(
            'ltq_feature_enabled',
            'gauge',
            'Whether a feature flag of the control console is on (1) or off (0) for the whole instance.'
        );
        $flags = array_slice(compat::console_flags(), 0, self::MAX_FLAGS, true);
        foreach ($flags as $key => $enabled) {
            $family->add($enabled ? 1 : 0, ['feature' => (string) $key]);
        }
        return [$family];
    }
}
