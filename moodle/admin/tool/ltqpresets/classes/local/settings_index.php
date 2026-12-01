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

namespace tool_ltqpresets\local;

/**
 * Index of the admin settings of the site, built from the admin tree.
 *
 * The admin settings API validates and writes values, logs them in the configuration log and calls the update
 * callbacks of a setting. Settings that are not part of the tree in the running version are unknown.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_index {
    /** @var array Settings indexed by `component/name`. */
    private array $settings = [];

    /**
     * Build the index from a freshly loaded admin tree.
     *
     * A fresh tree is needed because settings cache their choices, which can depend on other settings or on the
     * enabled plugins.
     */
    public function __construct() {
        compat::require_adminlib();
        $root = admin_get_root(true, true);
        $this->walk($root);
    }

    /**
     * Admin setting of a component, null if it does not exist in the tree.
     *
     * @param string $component Component, core for the main configuration.
     * @param string $name Setting name.
     * @return object|null
     */
    public function get(string $component, string $name): ?object {
        return $this->settings[$component . '/' . $name] ?? null;
    }

    /**
     * Visit a node of the admin tree.
     *
     * @param object $node Category, page or tab container.
     * @return void
     */
    private function walk(object $node): void {
        if (method_exists($node, 'get_children')) {
            foreach ($node->get_children() as $child) {
                $this->walk($child);
            }
        }
        if (method_exists($node, 'get_tabs')) {
            foreach ($node->get_tabs() as $tab) {
                $this->walk($tab);
            }
        }
        if (property_exists($node, 'settings') && (is_array($node->settings) || is_object($node->settings))) {
            foreach ($node->settings as $setting) {
                if (!is_object($setting) || !property_exists($setting, 'name') || !empty($setting->nosave)) {
                    continue;
                }
                $component = empty($setting->plugin) ? 'core' : (string) $setting->plugin;
                $this->settings[$component . '/' . $setting->name] = $setting;
            }
        }
    }

    /**
     * Stored value of a setting.
     *
     * @param object $setting Admin setting.
     * @return string|null Null if not set.
     */
    public static function read(object $setting): ?string {
        $value = $setting->config_read($setting->name);
        return $value === null || $value === false ? null : (string) $value;
    }

    /**
     * Whether the setting stores a comma separated list.
     *
     * @param object $setting Admin setting.
     * @return bool
     */
    public static function is_list(object $setting): bool {
        return is_a($setting, 'admin_setting_configmultiselect') || is_a($setting, 'admin_setting_configmulticheckbox');
    }

    /**
     * Normalised form of a stored value for comparisons; lists are sorted.
     *
     * @param object|null $setting Admin setting or null.
     * @param string|null $value Stored value.
     * @return string|null
     */
    public static function canonical(?object $setting, ?string $value): ?string {
        if ($value === null || $setting === null || !self::is_list($setting)) {
            return $value;
        }
        $items = array_filter(array_map('trim', explode(',', $value)), fn($item) => $item !== '');
        sort($items, SORT_STRING);
        return implode(',', array_unique($items));
    }

    /**
     * Items of a comma separated list value, without empty items.
     *
     * @param string|null $value Stored value.
     * @return string[]
     */
    public static function items(?string $value): array {
        if ($value === null) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $value)), fn($item) => $item !== ''));
    }

    /**
     * Items of a list value that the list setting does not offer in this Moodle version.
     *
     * @param object $setting Admin setting.
     * @param string $value Stored value the preset wants.
     * @return string[] Empty for settings that are no lists or offer all items.
     */
    public static function unoffered_items(object $setting, string $value): array {
        if (!self::is_list($setting) || !method_exists($setting, 'load_choices') || !$setting->load_choices()) {
            return [];
        }
        if (!is_array($setting->choices) || !$setting->choices) {
            return [];
        }
        $keys = array_map('strval', array_keys($setting->choices));
        return array_values(array_diff(self::items($value), $keys));
    }

    /**
     * List value without some items.
     *
     * @param string $value Stored value.
     * @param string[] $remove Items to remove.
     * @return string
     */
    public static function without_items(string $value, array $remove): string {
        return implode(',', array_values(array_diff(self::items($value), $remove)));
    }

    /**
     * Check a value against the admin setting without writing it.
     *
     * @param object $setting Admin setting.
     * @param string $value Stored value the preset wants.
     * @return string|null Null if valid, otherwise a message.
     */
    public static function validate(object $setting, string $value): ?string {
        if (is_a($setting, 'admin_setting_configcheckbox')) {
            if ($value !== (string) $setting->yes && $value !== (string) $setting->no) {
                return get_string('invalid_checkbox', 'tool_ltqpresets', (object) [
                    'yes' => $setting->yes,
                    'no' => $setting->no,
                ]);
            }
            return null;
        }
        if (self::is_list($setting) || is_a($setting, 'admin_setting_configselect')) {
            if (!method_exists($setting, 'load_choices') || !$setting->load_choices() || !is_array($setting->choices)) {
                return get_string('invalid_nochoices', 'tool_ltqpresets');
            }
            $keys = array_map('strval', array_keys($setting->choices));
            $items = self::is_list($setting) ? array_filter(explode(',', $value), fn($item) => $item !== '') : [$value];
            foreach ($items as $item) {
                if (!in_array($item, $keys, true)) {
                    return get_string('invalid_choice', 'tool_ltqpresets', (object) [
                        'value' => $item,
                        'allowed' => implode(', ', array_map(fn($key) => $key === '' ? '""' : $key, $keys)),
                    ]);
                }
            }
            return null;
        }
        if (is_a($setting, 'admin_setting_configduration')) {
            return preg_match('/^[0-9]+$/', $value) ? null : get_string('invalid_number', 'tool_ltqpresets');
        }
        if (is_callable([$setting, 'validate'])) {
            $result = $setting->validate($value);
            if ($result !== true) {
                return is_string($result) && $result !== '' ? $result : get_string('invalid_value', 'tool_ltqpresets');
            }
        }
        return null;
    }

    /**
     * Write a value through the admin setting, call its update callback and verify the stored result.
     *
     * @param object $setting Admin setting.
     * @param string $value Stored value the preset wants.
     * @return void
     * @throws \moodle_exception writefailed if the setting rejects the value or stores something else.
     */
    public static function write(object $setting, string $value): void {
        $original = $setting->get_setting();
        $error = $setting->write_setting(self::form_data($setting, $value));
        $address = (empty($setting->plugin) ? 'core' : $setting->plugin) . '/' . $setting->name;
        if ($error !== '' && $error !== null) {
            throw new \moodle_exception('error_writefailed', 'tool_ltqpresets', '', (object) [
                'setting' => $address,
                'error' => s(strip_tags((string) $error)),
            ]);
        }
        $setting->post_write_settings($original);
        if (self::canonical($setting, self::read($setting)) !== self::canonical($setting, $value)) {
            throw new \moodle_exception('error_writefailed', 'tool_ltqpresets', '', (object) [
                'setting' => $address,
                'error' => get_string('invalid_notstored', 'tool_ltqpresets'),
            ]);
        }
    }

    /**
     * Readable form of a stored value: the label of a choice, yes or no, or the value itself.
     *
     * @param object|null $setting Admin setting or null.
     * @param string|null $value Stored value.
     * @return string
     */
    public static function display(?object $setting, ?string $value): string {
        if ($value === null) {
            return get_string('value_notset', 'tool_ltqpresets');
        }
        if ($setting !== null && is_a($setting, 'admin_setting_configcheckbox')) {
            if ($value === (string) $setting->yes) {
                return get_string('yes');
            }
            if ($value === (string) $setting->no) {
                return get_string('no');
            }
        }
        if (
            $setting !== null && (self::is_list($setting) || is_a($setting, 'admin_setting_configselect'))
                && method_exists($setting, 'load_choices') && $setting->load_choices() && is_array($setting->choices)
        ) {
            $items = self::is_list($setting) ? array_filter(explode(',', $value), fn($item) => $item !== '') : [$value];
            if (!$items) {
                return get_string('value_empty', 'tool_ltqpresets');
            }
            $labels = [];
            foreach ($items as $item) {
                $label = $setting->choices[$item] ?? null;
                $labels[] = $label === null ? $item : trim(strip_tags((string) $label));
            }
            return implode(', ', $labels);
        }
        return $value === '' ? get_string('value_empty', 'tool_ltqpresets') : $value;
    }

    /**
     * Visible name of a setting, the address if unknown.
     *
     * @param object|null $setting Admin setting or null.
     * @param string $address Address `component/name`.
     * @return string
     */
    public static function label(?object $setting, string $address): string {
        if ($setting === null || !property_exists($setting, 'visiblename')) {
            return $address;
        }
        $label = trim(strip_tags((string) $setting->visiblename));
        return $label === '' ? $address : $label;
    }

    /**
     * Data in the shape the form of the setting submits.
     *
     * @param object $setting Admin setting.
     * @param string $value Stored value.
     * @return mixed
     */
    private static function form_data(object $setting, string $value): mixed {
        $items = array_values(array_filter(explode(',', $value), fn($item) => $item !== ''));
        if (is_a($setting, 'admin_setting_configmulticheckbox')) {
            return array_fill_keys($items, 1);
        }
        if (is_a($setting, 'admin_setting_configmultiselect')) {
            return $items;
        }
        if (is_a($setting, 'admin_setting_configduration')) {
            return ['v' => (int) $value, 'u' => 1];
        }
        return $value;
    }
}
