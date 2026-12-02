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

namespace tiny_ltqa11yhint;

use context;
use editor_tiny\editor;
use editor_tiny\plugin;
use editor_tiny\plugin_with_buttons;
use editor_tiny\plugin_with_configuration;
use editor_tiny\plugin_with_menuitems;
use tiny_ltqa11yhint\local\compat;
use tiny_ltqa11yhint\local\hook_callbacks;
use tiny_ltqa11yhint\local\preferences;
use tiny_ltqa11yhint\local\rules;

/**
 * Accessibility check while writing: plugin information for the editor.
 *
 * The editor loads the plugin only if the feature key is on in the context of the editor and the person holds the
 * capability tiny/ltqa11yhint:use. When the key is off, no JavaScript of the plugin reaches the page.
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plugininfo extends plugin implements plugin_with_buttons, plugin_with_configuration, plugin_with_menuitems {
    /** @var string Name of the button and the menu item. */
    public const BUTTON = 'tiny_ltqa11yhint';

    /**
     * Whether the plugin is enabled in the context of the editor: feature key on and capability held.
     *
     * @param context $context The context that the editor is used within.
     * @param array $options The options passed in when requesting the editor.
     * @param array $fpoptions The filepicker options passed in when requesting the editor.
     * @param editor|null $editor The editor instance in which the plugin is initialised.
     * @return bool
     */
    public static function is_enabled(
        context $context,
        array $options,
        array $fpoptions,
        ?editor $editor = null
    ): bool {
        if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
            return false;
        }
        return parent::is_enabled($context, $options, $fpoptions, $editor);
    }

    /**
     * The button of the toolbar.
     *
     * @return string[]
     */
    public static function get_available_buttons(): array {
        return [self::BUTTON];
    }

    /**
     * The menu item in the menu "Tools".
     *
     * @return string[]
     */
    public static function get_available_menuitems(): array {
        return [self::BUTTON];
    }

    /**
     * Configuration handed to the editor: active rules, whether automatic hints apply, the context for the hint after
     * saving and whether the core accessibility checker is offered as well.
     *
     * @param context $context The context that the editor is used within.
     * @param array $options The options passed in when requesting the editor.
     * @param array $fpoptions The filepicker options passed in when requesting the editor.
     * @param editor|null $editor The editor instance in which the plugin is initialised.
     * @return array
     */
    public static function get_plugin_configuration_for_context(
        context $context,
        array $options,
        array $fpoptions,
        ?editor $editor = null
    ): array {
        $savehint = compat::feature_enabled(hook_callbacks::FEATURE_SAVEHINT, $context);
        return [
            'rules' => rules::enabled(),
            'savehint' => $savehint,
            'dismissed' => preferences::is_dismissed(),
            'contextid' => (int) $context->id,
            'corechecker' => compat::core_checker_available(),
        ];
    }
}
