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

namespace theme_ltq\local\tokens;

/**
 * Generates the token stylesheets of the theme from the design tokens.
 *
 * Output (checked in, regenerated with cli/build_tokens.php):
 * - scss/ltq/_tokens.scss: all three layers as --ltq-* custom properties, light on :root, dark on
 *   [data-bs-theme="dark"], plus the bridge to Bootstrap (--bs-*).
 * - scss/ltq/_bridge-mds.scss: bridge to the Moodle Design System (--mds-*), included only where
 *   the core renders with it (feature detection in \theme_ltq\local\compat).
 *
 * The output is plain CSS (custom properties only) so it can also serve as precompiled fallback.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class generator {
    /** @var string Selector of the dark mode, as set by the core colour mode and the compatibility layer. */
    public const DARK_SELECTOR = '[data-bs-theme="dark"]';

    /** @var string[] Bridge to Bootstrap 5.3, ADR-0014 decision 3. */
    public const BRIDGE_BOOTSTRAP = [
        '--bs-body-bg' => 'surface-page',
        '--bs-body-color' => 'text-default',
        '--bs-emphasis-color' => 'text-heading',
        '--bs-heading-color' => 'text-heading',
        '--bs-secondary-color' => 'text-muted',
        '--bs-secondary-bg' => 'surface-sunken',
        '--bs-tertiary-color' => 'text-muted',
        '--bs-tertiary-bg' => 'surface-sunken',
        '--bs-link-color' => 'text-link',
        '--bs-link-hover-color' => 'text-link-hover',
        '--bs-border-color' => 'border-default',
        '--bs-border-color-translucent' => 'border-subtle',
        '--bs-primary' => 'action-primary-bg',
        '--bs-success' => 'feedback-success-solid',
        '--bs-warning' => 'feedback-warning-solid',
        '--bs-danger' => 'feedback-danger-solid',
        '--bs-info' => 'feedback-info-solid',
        '--bs-primary-text-emphasis' => 'text-link',
        '--bs-primary-bg-subtle' => 'surface-selected',
        '--bs-primary-border-subtle' => 'border-selected',
        '--bs-secondary-text-emphasis' => 'text-default',
        '--bs-secondary-bg-subtle' => 'surface-sunken',
        '--bs-secondary-border-subtle' => 'border-default',
        '--bs-success-text-emphasis' => 'feedback-success-text',
        '--bs-success-bg-subtle' => 'feedback-success-bg',
        '--bs-success-border-subtle' => 'feedback-success-border',
        '--bs-warning-text-emphasis' => 'feedback-warning-text',
        '--bs-warning-bg-subtle' => 'feedback-warning-bg',
        '--bs-warning-border-subtle' => 'feedback-warning-border',
        '--bs-danger-text-emphasis' => 'feedback-danger-text',
        '--bs-danger-bg-subtle' => 'feedback-danger-bg',
        '--bs-danger-border-subtle' => 'feedback-danger-border',
        '--bs-info-text-emphasis' => 'feedback-info-text',
        '--bs-info-bg-subtle' => 'feedback-info-bg',
        '--bs-info-border-subtle' => 'feedback-info-border',
        '--bs-focus-ring-color' => 'focus-ring',
        '--bs-form-invalid-color' => 'feedback-danger-text',
        '--bs-form-invalid-border-color' => 'field-invalid',
        '--bs-form-valid-color' => 'feedback-success-text',
        '--bs-form-valid-border-color' => 'feedback-success-border',
        '--bs-highlight-bg' => 'mark-bg',
        '--bs-highlight-color' => 'mark-fg',
    ];

    /** @var string[] Non-colour part of the Bootstrap bridge, mode independent. */
    public const BRIDGE_BOOTSTRAP_STATIC = [
        '--bs-border-radius' => '--ltq-radius-control',
        '--bs-border-radius-sm' => '--ltq-radius-small',
        '--bs-border-radius-lg' => '--ltq-radius-container',
        '--bs-border-radius-xl' => '--ltq-radius-overlay',
        '--bs-border-radius-pill' => '--ltq-radius-pill',
        '--bs-focus-ring-width' => '--ltq-border-focus-width',
        '--bs-body-font-family' => '--ltq-font-family-body',
        '--bs-font-sans-serif' => '--ltq-font-family-body',
        '--bs-font-monospace' => '--ltq-font-family-mono',
        '--bs-body-line-height' => '--ltq-font-line-height-body',
        '--bs-box-shadow-sm' => '--ltq-elevation-raised',
        '--bs-box-shadow' => '--ltq-elevation-floating',
        '--bs-box-shadow-lg' => '--ltq-elevation-overlay',
    ];

    /** @var string[] Channel values --bs-<name>-rgb and the semantic colour they come from. */
    public const BRIDGE_RGB = [
        'primary' => 'action.primary.bg',
        'success' => 'feedback.success.solid',
        'warning' => 'feedback.warning.solid',
        'danger' => 'feedback.danger.solid',
        'info' => 'feedback.info.solid',
        'body-bg' => 'surface.page',
        'body-color' => 'text.default',
        'emphasis-color' => 'text.heading',
        'link-color' => 'text.link',
        'link-hover-color' => 'text.link-hover',
        'secondary-color' => 'text.muted',
        'secondary-bg' => 'surface.sunken',
        'tertiary-bg' => 'surface.sunken',
    ];

    /**
     * @var array<string, string[]> Grey scale of Boost (--bs-white, --bs-gray-*) per mode.
     *
     * Boost paints surfaces, borders and secondary text through these properties, so mapping them to the neutral
     * scale lets Boost follow the tokens in both modes. The dark values mirror the remapping of the core dark palette.
     */
    public const BRIDGE_GRAYS = [
        'light' => [
            '--bs-white' => '--ltq-g-color-neutral-0',
            '--bs-gray-100' => '--ltq-g-color-neutral-100',
            '--bs-gray-200' => '--ltq-g-color-neutral-150',
            '--bs-gray-300' => '--ltq-g-color-neutral-200',
            '--bs-gray-400' => '--ltq-g-color-neutral-300',
            '--bs-gray-500' => '--ltq-g-color-neutral-500',
            '--bs-gray-600' => '--ltq-g-color-neutral-600',
            '--bs-gray-700' => '--ltq-g-color-neutral-700',
            '--bs-gray-800' => '--ltq-g-color-neutral-800',
            '--bs-gray-900' => '--ltq-g-color-neutral-900',
        ],
        'dark' => [
            '--bs-white' => '--ltq-color-surface-default',
            '--bs-gray-100' => '--ltq-color-surface-page',
            '--bs-gray-200' => '--ltq-color-surface-sunken',
            '--bs-gray-300' => '--ltq-g-color-neutral-700',
            '--bs-gray-400' => '--ltq-g-color-neutral-600',
            '--bs-gray-500' => '--ltq-g-color-neutral-500',
            '--bs-gray-600' => '--ltq-g-color-neutral-400',
            '--bs-gray-700' => '--ltq-g-color-neutral-300',
            '--bs-gray-800' => '--ltq-g-color-neutral-200',
            '--bs-gray-900' => '--ltq-g-color-neutral-100',
            '--bs-black' => '--ltq-g-color-neutral-100',
        ],
    ];

    /**
     * @var string[] Bridge to the semantic layer of the Moodle Design System (--mds-*), ADR-0014 decision 3.
     *
     * Keys are the core token names (theme_boost, lib/bundles/design-system), values our semantic colour tokens.
     */
    public const BRIDGE_MDS = [
        '--mds-text-default' => 'text-default',
        '--mds-text-emphasis' => 'text-heading',
        '--mds-text-muted' => 'text-muted',
        '--mds-text-subtle' => 'text-muted',
        '--mds-text-inverse' => 'text-inverse',
        '--mds-text-danger' => 'feedback-danger-text',
        '--mds-text-danger-disabled' => 'text-disabled',
        '--mds-text-link-primary-default' => 'text-link',
        '--mds-text-link-primary-hover' => 'text-link-hover',
        '--mds-text-link-primary-disabled' => 'text-disabled',
        '--mds-text-feedback-primary' => 'text-link',
        '--mds-text-feedback-secondary' => 'text-default',
        '--mds-text-feedback-success' => 'feedback-success-text',
        '--mds-text-feedback-warning' => 'feedback-warning-text',
        '--mds-text-feedback-danger' => 'feedback-danger-text',
        '--mds-text-feedback-info' => 'feedback-info-text',
        '--mds-bg-surface-default' => 'surface-default',
        '--mds-bg-surface-subtle' => 'surface-sunken',
        '--mds-bg-surface-strong' => 'surface-active',
        '--mds-bg-interactive-primary-default' => 'action-primary-bg',
        '--mds-bg-interactive-primary-default-light' => 'surface-selected',
        '--mds-bg-interactive-primary-hover' => 'action-primary-bg-hover',
        '--mds-bg-interactive-primary-active' => 'action-primary-bg-active',
        '--mds-bg-interactive-primary-disabled' => 'surface-sunken',
        '--mds-bg-interactive-secondary-default' => 'action-secondary-bg',
        '--mds-bg-interactive-secondary-hover' => 'action-secondary-bg-hover',
        '--mds-bg-interactive-secondary-active' => 'action-secondary-bg-active',
        '--mds-bg-interactive-secondary-disabled' => 'surface-sunken',
        '--mds-bg-interactive-danger-default' => 'action-danger-bg',
        '--mds-bg-interactive-danger-default-light' => 'feedback-danger-bg',
        '--mds-bg-interactive-danger-hover' => 'action-danger-bg-hover',
        '--mds-bg-interactive-danger-active' => 'action-danger-bg-active',
        '--mds-bg-interactive-danger-disabled' => 'surface-sunken',
        '--mds-bg-nav-pill-hover' => 'surface-hover',
        '--mds-bg-nav-pill-pressed' => 'surface-active',
        '--mds-bg-nav-pill-selected' => 'surface-selected',
        '--mds-bg-feedback-primary-default' => 'action-primary-bg',
        '--mds-bg-feedback-primary-light' => 'surface-selected',
        '--mds-bg-feedback-primary-subtle' => 'surface-selected',
        '--mds-bg-feedback-secondary-default' => 'surface-active',
        '--mds-bg-feedback-secondary-dark' => 'surface-inverse',
        '--mds-bg-feedback-secondary-subtle' => 'surface-sunken',
        '--mds-bg-feedback-success-default' => 'feedback-success-solid',
        '--mds-bg-feedback-success-light' => 'feedback-success-bg',
        '--mds-bg-feedback-success-subtle' => 'feedback-success-bg',
        '--mds-bg-feedback-warning-default' => 'feedback-warning-solid',
        '--mds-bg-feedback-warning-light' => 'feedback-warning-bg',
        '--mds-bg-feedback-warning-subtle' => 'feedback-warning-bg',
        '--mds-bg-feedback-danger-default' => 'feedback-danger-solid',
        '--mds-bg-feedback-danger-light' => 'feedback-danger-bg',
        '--mds-bg-feedback-danger-subtle' => 'feedback-danger-bg',
        '--mds-bg-feedback-info-default' => 'feedback-info-solid',
        '--mds-bg-feedback-info-light' => 'feedback-info-bg',
        '--mds-bg-feedback-info-subtle' => 'feedback-info-bg',
        '--mds-bg-switch-track-default' => 'border-control',
        '--mds-bg-switch-track-hover' => 'border-strong',
        '--mds-bg-switch-track-disabled' => 'surface-active',
        '--mds-bg-switch-thumb-default' => 'surface-default',
        '--mds-bg-switch-thumb-hover' => 'surface-default',
        '--mds-bg-switch-thumb-disabled' => 'surface-sunken',
        '--mds-border-default' => 'border-default',
        '--mds-border-subtle' => 'border-subtle',
        '--mds-border-translucent' => 'border-subtle',
        '--mds-border-interactive-primary-default' => 'action-primary-bg',
        '--mds-border-interactive-primary-hover' => 'action-primary-bg-hover',
        '--mds-border-interactive-primary-active' => 'action-primary-bg-active',
        '--mds-border-interactive-primary-disabled' => 'border-default',
        '--mds-border-interactive-secondary-default' => 'action-secondary-border',
        '--mds-border-interactive-secondary-hover' => 'border-strong',
        '--mds-border-interactive-secondary-active' => 'border-strong',
        '--mds-border-interactive-secondary-disabled' => 'border-default',
        '--mds-border-interactive-danger-default' => 'action-danger-bg',
        '--mds-border-interactive-danger-hover' => 'action-danger-bg-hover',
        '--mds-border-interactive-danger-active' => 'action-danger-bg-active',
        '--mds-border-interactive-danger-disabled' => 'border-default',
        '--mds-border-feedback-primary' => 'border-selected',
        '--mds-border-feedback-secondary' => 'border-default',
        '--mds-border-feedback-success' => 'feedback-success-border',
        '--mds-border-feedback-warning' => 'feedback-warning-border',
        '--mds-border-feedback-danger' => 'feedback-danger-border',
        '--mds-border-feedback-info' => 'feedback-info-border',
        '--mds-focus-default' => 'focus-ring',
        '--mds-focus-danger' => 'feedback-danger-solid',
    ];

    /** @var model Token model. */
    private model $model;

    /**
     * Constructor.
     *
     * @param model $model Token model.
     */
    public function __construct(model $model) {
        $this->model = $model;
    }

    /**
     * File header of a generated stylesheet.
     *
     * @param string $purpose Purpose of the file.
     * @return string
     */
    private static function header(string $purpose): string {
        return "// This file is part of Moodle - http://moodle.org/\n"
            . "//\n"
            . "// Moodle is free software: you can redistribute it and/or modify\n"
            . "// it under the terms of the GNU General Public License as published by\n"
            . "// the Free Software Foundation, either version 3 of the License, or\n"
            . "// (at your option) any later version.\n"
            . "//\n"
            . "// Moodle is distributed in the hope that it will be useful,\n"
            . "// but WITHOUT ANY WARRANTY; without even the implied warranty of\n"
            . "// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the\n"
            . "// GNU General Public License for more details.\n"
            . "//\n"
            . "// You should have received a copy of the GNU General Public License\n"
            . "// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.\n"
            . "\n"
            . "// {$purpose}\n"
            . "// Generated from tokens/ltq.tokens.json by cli/build_tokens.php. Do not edit by hand.\n"
            . "//\n"
            . "// @package    theme_ltq\n"
            . "// @copyright  2026 Learnteq UG (haftungsbeschränkt)\n"
            . "// @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later\n"
            . "// SPDX-License-Identifier: GPL-3.0-or-later\n\n";
    }

    /**
     * Format a CSS rule.
     *
     * @param string $selector Selector.
     * @param string[] $lines Declarations.
     * @return string
     */
    public static function block(string $selector, array $lines): string {
        return $selector . " {\n" . implode('', array_map(fn($l) => "    {$l}\n", $lines)) . "}\n";
    }

    /**
     * Channel values of the Bootstrap bridge for a mode.
     *
     * @param model $model Token model.
     * @param array $set Token set.
     * @param string $mode Mode.
     * @return string[]
     */
    public static function bridge_rgb(model $model, array $set, string $mode): array {
        $lines = [];
        foreach (self::BRIDGE_RGB as $name => $p) {
            $hex = substr($model->hex_of($set, 'semantic.color.' . $p, $mode), 0, 7);
            $lines[] = "--bs-{$name}-rgb: " . color::rgb_triplet($hex) . ';';
        }
        return $lines;
    }

    /**
     * Declarations of the Bootstrap bridge that refer to tokens.
     *
     * @param string $mode Mode, for the grey scale.
     * @return string[]
     */
    public static function bridge_vars(string $mode = 'light'): array {
        $lines = [];
        foreach (self::BRIDGE_GRAYS[$mode] as $bs => $ltq) {
            $lines[] = "{$bs}: var({$ltq});";
        }
        foreach (self::BRIDGE_BOOTSTRAP as $bs => $semantic) {
            $lines[] = "{$bs}: var(--ltq-color-{$semantic});";
        }
        foreach (self::BRIDGE_BOOTSTRAP_STATIC as $bs => $ltq) {
            $lines[] = "{$bs}: var({$ltq});";
        }
        return $lines;
    }

    /**
     * Declarations of the semantic tokens that differ in a mode.
     *
     * @param array $set Token set.
     * @param string $mode Mode.
     * @return string[]
     */
    private function mode_lines(array $set, string $mode): array {
        $lines = [];
        foreach ($set as $p => $t) {
            if (model::layer($p) !== 'semantic' || !isset($t['modes'][$mode])) {
                continue;
            }
            $lines[] = model::css_name($p) . ': ' . model::css_value($t, $p, $t['modes'][$mode]) . ';';
        }
        return $lines;
    }

    /**
     * Content of scss/ltq/_tokens.scss.
     *
     * @return string
     */
    public function tokens_scss(): string {
        $set = $this->model->get_tokens();
        $layers = ['global' => [], 'semantic' => [], 'component' => []];
        foreach ($set as $p => $t) {
            $layers[model::layer($p)][] = model::css_name($p) . ': ' . model::css_value($t, $p, $t['value']) . ';';
        }
        $root = array_merge(
            ['color-scheme: light;'],
            $layers['global'],
            $layers['semantic'],
            $layers['component'],
            self::bridge_vars(),
            self::bridge_rgb($this->model, $set, 'light')
        );
        $dark = array_merge(
            ['color-scheme: dark;'],
            $this->mode_lines($set, 'dark'),
            self::bridge_vars('dark'),
            self::bridge_rgb($this->model, $set, 'dark')
        );
        return self::header('Design tokens as CSS custom properties: global, semantic (light and dark), component, '
                . 'bridge to Bootstrap.')
            . self::block(':root', $root) . "\n"
            . self::block(self::DARK_SELECTOR, $dark);
    }

    /**
     * Content of scss/ltq/_bridge-mds.scss.
     *
     * @return string
     */
    public function mds_scss(): string {
        $lines = [];
        foreach (self::BRIDGE_MDS as $mds => $semantic) {
            $lines[] = "{$mds}: var(--ltq-color-{$semantic});";
        }
        return self::header('Bridge from the semantic tokens to the Moodle Design System (--mds-*).')
            . self::block(":root,\n" . self::DARK_SELECTOR, $lines);
    }

    /**
     * All generated files, relative to the theme directory.
     *
     * @return array<string, string> Relative path => content.
     */
    public function files(): array {
        return [
            'scss/ltq/_tokens.scss' => $this->tokens_scss(),
            'scss/ltq/_bridge-mds.scss' => $this->mds_scss(),
        ];
    }
}
