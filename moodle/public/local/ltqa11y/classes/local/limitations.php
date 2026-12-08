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

namespace local_ltqa11y\local;

use local_ltqa11y\hook\known_limitations;

/**
 * Known limitations of the accessibility for the suggestion in the editor of the statement (US-E18-005 AK1, AK2).
 *
 * Plugins report their limitations through the hook known_limitations. This plugin reports the known deviations of
 * the suite and of the core that the automated tests of the suite found (register of open items, OP-7.R03, OP-7.T09,
 * OP-7.L04), each only when the concerned component is active and the theme of the site and the release of the core
 * are those in which the finding occurs (feature detection in compat, QA-Y0.1.0-010). The result is a suggestion; the
 * admin checks every entry before the publication.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class limitations {
    /**
     * Known deviations of the suite and the core: string key, component, condition.
     *
     * @return array
     */
    private static function builtin_entries(): array {
        $boost = compat::site_theme() === 'boost';
        // The course index comes first: it applies to every Boost site in 5.1 to 5.3, so the order does not depend on the version.
        return [
            ['key' => 'courseindex', 'component' => 'core_courseformat', 'active' => $boost],
            [
                'key' => 'mfaerror',
                'component' => 'tool_mfa',
                'active' => $boost && compat::mfa_enabled() && compat::core_has_authentication_registry(),
            ],
            [
                'key' => 'choicetarget',
                'component' => 'mod_choice',
                'active' => $boost && compat::component_installed('mod_choice') && !compat::core_has_import_map(),
            ],
            [
                'key' => 'ltqdarkalert',
                'component' => 'theme_ltq',
                'active' => compat::site_theme() === 'ltq' && compat::component_installed('theme_ltq'),
            ],
        ];
    }

    /**
     * Callback of the own hook: add the known deviations of the suite and the core.
     *
     * @param known_limitations $hook Hook.
     * @return void
     */
    public static function add_builtin(known_limitations $hook): void {
        $sm = get_string_manager();
        $lang = $hook->get_lang();
        foreach (self::builtin_entries() as $entry) {
            if (!$entry['active']) {
                continue;
            }
            $prefix = 'limitation:' . $entry['key'] . ':';
            $hook->add_limitation(
                $entry['component'],
                $sm->get_string($prefix . 'title', 'local_ltqa11y', null, $lang),
                $sm->get_string($prefix . 'description', 'local_ltqa11y', null, $lang),
                'noncompliance',
                $sm->get_string($prefix . 'alternative', 'local_ltqa11y', null, $lang),
            );
        }
    }

    /**
     * Collect the known limitations of all plugins in a language.
     *
     * @param string $lang Language of the statement.
     * @return array
     */
    public static function collect(string $lang): array {
        $hook = new known_limitations($lang);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_limitations();
    }
}
