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

namespace theme_ltq\local;

/**
 * Contracts of the template overrides against the core templates (ADR-0014 decision 1).
 *
 * For every override the context variables and partials of the core template are recorded per supported branch
 * (tests/fixtures/template_contracts.json), as well as for the partials of Boost that an override replaces. The
 * contract test compares the core templates of the running site with these records; all of them have to match the
 * same branch. When the core changes a template, the test fails and the override has to be reviewed.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_contract {
    /** @var string[] Mustache helpers of Moodle, which are no context variables. */
    private const HELPERS = ['str', 'pix', 'js', 'quote', 'cleanstr', 'uniqid', 'userdate', 'shortentext', 'flex', 'react'];

    /** @var array<string, string> Overridden templates and the template file of the theme. */
    public const OVERRIDES = [
        'theme_boost/navbar' => 'templates/theme_boost/navbar.mustache',
        'theme_boost/login' => 'templates/theme_boost/login.mustache',
        'theme_boost/footer' => 'templates/theme_boost/footer.mustache',
        'core/full_header' => 'templates/core/full_header.mustache',
        'theme_boost/admin_setting_tabs' => 'templates/theme_boost/admin_setting_tabs.mustache',
    ];

    /**
     * @var array<string, string> Partials of Boost that an override replaces without overriding them, with their file
     * below the web root. They are watched like the overridden templates; they may be missing on a branch
     * (core/login_layout and core/login_panel exist from 5.2).
     */
    public const REPLACED_PARTIALS = [
        'core/login_layout' => 'theme/boost/templates/core/login_layout.mustache',
        'core/login_panel' => 'theme/boost/templates/core/login_panel.mustache',
    ];

    /**
     * All watched templates: overridden templates and replaced partials.
     *
     * @return string[]
     */
    public static function watched(): array {
        return array_merge(array_keys(self::OVERRIDES), array_keys(self::REPLACED_PARTIALS));
    }

    /**
     * Path of the fixture with the recorded contracts.
     *
     * @return string
     */
    public static function fixture_file(): string {
        return dirname(__DIR__, 2) . '/tests/fixtures/template_contracts.json';
    }

    /**
     * Context variables and partials used by a template.
     *
     * @param string $mustache Template source.
     * @return string[] Sorted names; partials are prefixed with ">".
     */
    public static function extract(string $mustache): array {
        $source = preg_replace('/\{\{!.*?\}\}/s', '', $mustache);
        preg_match_all('/\{\{\{?\s*([#^\/&>]?)\s*([^}\s]+)\s*\}?\}\}/', $source, $matches, PREG_SET_ORDER);
        $names = [];
        foreach ($matches as [, $sigil, $name]) {
            if ($sigil === '/' || in_array($name, self::HELPERS, true)) {
                continue;
            }
            $names[] = $sigil === '>' ? '>' . $name : $name;
        }
        $names = array_values(array_unique($names));
        sort($names);
        return $names;
    }

    /**
     * File of a core template in a Moodle code base.
     *
     * @param string $template Template name, for example theme_boost/navbar.
     * @param string|null $root Root of the web code (public directory); the running site by default.
     * @return string
     */
    public static function core_file(string $template, ?string $root = null): string {
        global $CFG;
        if (isset(self::REPLACED_PARTIALS[$template])) {
            return rtrim($root ?? $CFG->dirroot, '/') . '/' . self::REPLACED_PARTIALS[$template];
        }
        [$component, $name] = explode('/', $template, 2);
        if ($root === null) {
            $dir = \core_component::get_component_directory($component);
            return $dir . '/templates/' . $name . '.mustache';
        }
        $dir = $component === 'core' ? 'lib' : str_replace('_', '/', $component);
        return rtrim($root, '/') . '/' . $dir . '/templates/' . $name . '.mustache';
    }

    /**
     * Record the contracts of all overrides from a core code base.
     *
     * @param string $root Root of the web code (public directory) of that branch.
     * @return array<string, string[]> Template => variables and partials.
     */
    public static function record(string $root): array {
        $records = [];
        foreach (self::watched() as $template) {
            $file = self::core_file($template, $root);
            $records[$template] = is_readable($file) ? self::extract(file_get_contents($file)) : [];
        }
        return $records;
    }
}
