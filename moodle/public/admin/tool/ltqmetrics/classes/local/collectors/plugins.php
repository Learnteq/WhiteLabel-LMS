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
 * Installed versions of the plugins of the suite and of all other additional plugins (US-E23-006).
 *
 * Listed are the plugins of the suite (plugin name starting with "ltq", label source="suite") and every other plugin
 * that is not a standard plugin of the core (label source="addon"), for example plugins bundled with the distribution
 * or added by a self-hosting customer. Together with ltq_build_info this lets the version matrix list every instance
 * with a given plugin version, for example when a vulnerability of that version becomes known. Standard plugins of
 * the core carry the version of the core in ltq_build_info.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plugins extends collector {
    /** @var int Largest number of plugins listed; further plugins are counted in ltq_plugin_info_truncated. */
    public const MAX_PLUGINS = 200;

    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'plugins';
    }

    /**
     * Versions change with deployments only.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Collect the plugin versions.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        $family = new family(
            'ltq_plugin_info',
            'gauge',
            'Installed version and release of each plugin of the suite and each additional plugin; always 1.'
        );
        $inventory = compat::plugin_inventory();
        // Plugins of the suite first, so that they are never cut off; then additional plugins by name.
        uksort($inventory, fn(string $a, string $b) => [$inventory[$a]['source'] !== 'suite', $a]
            <=> [$inventory[$b]['source'] !== 'suite', $b]);
        $listed = array_slice($inventory, 0, self::MAX_PLUGINS, true);
        foreach ($listed as $component => $plugin) {
            $release = trim(preg_replace('/\s+/u', ' ', (string) $plugin['release']) ?? '');
            $family->add(1, [
                'component' => (string) $component,
                'version' => (string) $plugin['version'],
                'release' => \core_text::substr($release, 0, 64),
                'source' => (string) $plugin['source'],
            ]);
        }
        $truncated = new family(
            'ltq_plugin_info_truncated',
            'gauge',
            'Number of installed plugins left out of ltq_plugin_info because of its limit of 200 series.'
        );
        $truncated->add(count($inventory) - count($listed));
        return [$family, $truncated];
    }
}
