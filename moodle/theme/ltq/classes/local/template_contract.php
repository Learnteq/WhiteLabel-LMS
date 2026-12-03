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
        'core_courseformat/local/content/cm/completion' => 'templates/core_courseformat/local/content/cm/completion.mustache',
        'core_courseformat/local/content/cm/availability' =>
            'templates/core_courseformat/local/content/cm/availability.mustache',
        'core_course/activity_navigation' => 'templates/core_course/activity_navigation.mustache',
        'core/skip_links' => 'templates/core/skip_links.mustache',
        'block_myoverview/view-cards' => 'templates/block_myoverview/view-cards.mustache',
        'core_courseformat/local/linearnavigation/footer_content' =>
            'templates/core_courseformat/local/linearnavigation/footer_content.mustache',
    ];

    /**
     * @var string[] Overrides whose core template exists only on some branches (feature detection by the file):
     * the linear navigation of the core exists from 5.3. On the other branches the override is not used.
     */
    public const BRANCH_OVERRIDES = [
        'core_courseformat/local/linearnavigation/footer_content',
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
     * @var array<string, string> Core templates that an override includes or that include an override, with their file
     * below the web root. They are watched like the overridden templates, so a change of the core around an override
     * is noticed; they may be missing on a branch (core_courseformat/local/content/cm/restricted exists from 5.2).
     * block_myoverview/progress-bar is replaced by a copy in the override of block_myoverview/view-cards.
     */
    public const USED_PARTIALS = [
        'core_course/completion_manual' => 'course/templates/completion_manual.mustache',
        'core_courseformat/local/content/availability' => 'course/format/templates/local/content/availability.mustache',
        'core_courseformat/local/content/cm/restricted' => 'course/format/templates/local/content/cm/restricted.mustache',
        'core_course/coursecards' => 'course/templates/coursecards.mustache',
        'block_myoverview/progress-bar' => 'blocks/myoverview/templates/progress-bar.mustache',
    ];

    /** @var array<string, string> Directories of core subsystems below the web root, where they differ from lib. */
    private const SUBSYSTEM_DIRS = [
        'core_course' => 'course',
        'core_courseformat' => 'course/format',
    ];

    /** @var array<string, string> Directories of plugin types below the web root, where they differ from the type. */
    private const PLUGINTYPE_DIRS = [
        'block' => 'blocks',
    ];

    /**
     * All watched templates: overridden templates, replaced partials and used partials.
     *
     * @return string[]
     */
    public static function watched(): array {
        return array_merge(
            array_keys(self::OVERRIDES),
            array_keys(self::REPLACED_PARTIALS),
            array_keys(self::USED_PARTIALS)
        );
    }

    /**
     * Whether a watched template may be missing on a branch.
     *
     * @param string $template Watched template.
     * @return bool
     */
    public static function may_be_missing(string $template): bool {
        return isset(self::REPLACED_PARTIALS[$template]) || isset(self::USED_PARTIALS[$template])
            || in_array($template, self::BRANCH_OVERRIDES, true);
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
     * @return string[] Sorted names; partials are prefixed with ">", parent templates with "<" and blocks with "$".
     */
    public static function extract(string $mustache): array {
        $source = preg_replace('/\{\{!.*?\}\}/s', '', $mustache);
        preg_match_all('/\{\{\{?\s*([#^\/&>$<]?)\s*([^}\s]+)\s*\}?\}\}/', $source, $matches, PREG_SET_ORDER);
        $names = [];
        foreach ($matches as [, $sigil, $name]) {
            if ($sigil === '/' || in_array($name, self::HELPERS, true)) {
                continue;
            }
            $names[] = in_array($sigil, ['>', '<', '$'], true) ? $sigil . $name : $name;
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
        $partial = self::REPLACED_PARTIALS[$template] ?? self::USED_PARTIALS[$template] ?? null;
        if ($partial !== null) {
            return rtrim($root ?? $CFG->dirroot, '/') . '/' . $partial;
        }
        [$component, $name] = explode('/', $template, 2);
        if ($root === null) {
            $dir = \core_component::get_component_directory($component);
            return $dir . '/templates/' . $name . '.mustache';
        }
        if ($component === 'core') {
            $dir = 'lib';
        } else if (isset(self::SUBSYSTEM_DIRS[$component])) {
            $dir = self::SUBSYSTEM_DIRS[$component];
        } else {
            [$type, $plugin] = explode('_', $component, 2);
            $dir = (self::PLUGINTYPE_DIRS[$type] ?? $type) . '/' . $plugin;
        }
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
