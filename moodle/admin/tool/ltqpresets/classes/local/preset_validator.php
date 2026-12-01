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

use tool_ltqpresets\local\schema\validator;

/**
 * Validation of a preset against the schema and the rules of the engine.
 *
 * Errors make a preset unusable: schema violations, an unsupported schema version, secrets, security critical
 * settings, functions switched on that may only be switched off, and duplicate entries. Warnings do not stop a run:
 * settings, plugins and theme settings outside the allowlist are reported and skipped, unknown properties are
 * ignored and reported (ADR-0024, point 5).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset_validator {
    /** @var string[][] Known properties per object, for the report of unknown properties. */
    private const KNOWN = [
        'root' => ['$schema', 'schemaVersion', 'preset', 'source', 'dependencies', 'settings', 'plugins', 'features', 'theme'],
        'preset' => ['id', 'name', 'description', 'version', 'minEngineVersion', 'i18n'],
        'source' => ['moodleRelease', 'engineRelease', 'exportedAt'],
        'dependencies' => ['component', 'optional', 'minVersion'],
        'settings' => ['component', 'name', 'value', 'reason'],
        'plugins' => ['component', 'enabled', 'reason'],
        'features' => ['key', 'state', 'level', 'idnumber', 'reason'],
        'theme' => ['name', 'value', 'reason'],
    ];

    /** @var validator|null Schema validator, loaded once. */
    private static ?validator $schema = null;

    /** @var array[] Errors of the current run. */
    private array $errors = [];

    /** @var array[] Warnings of the current run. */
    private array $warnings = [];

    /**
     * Validate a preset.
     *
     * @param preset $preset Preset.
     * @return array With keys errors and warnings, each a list of arrays with path, code and message.
     */
    public static function validate(preset $preset): array {
        $instance = new self();
        $instance->run($preset);
        return ['errors' => $instance->errors, 'warnings' => $instance->warnings];
    }

    /**
     * Whether a preset has no errors.
     *
     * @param preset $preset Preset.
     * @return bool
     */
    public static function is_valid(preset $preset): bool {
        return self::validate($preset)['errors'] === [];
    }

    /**
     * Run all checks.
     *
     * @param preset $preset Preset.
     * @return void
     */
    private function run(preset $preset): void {
        global $CFG;
        if (self::$schema === null) {
            self::$schema = validator::from_file($CFG->dirroot . '/admin/tool/ltqpresets' . preset::SCHEMA_FILE);
        }
        $data = $preset->get_data();
        foreach (self::$schema->validate($data) as $error) {
            $this->error($error['path'], 'schema_' . strtolower($error['keyword']), (object) ([
                'path' => $error['path'],
                'detail' => $error['message'],
            ] + array_map('strval', $error['params'] ?? [])));
        }
        $this->check_texts($data);

        $version = $preset->get_schema_version();
        if ($version !== '' && explode('.', $version)[0] !== explode('.', preset::SCHEMA_VERSION)[0]) {
            $this->error('/schemaVersion', 'schemaversionunsupported', $version);
        }
        $minengine = $data->preset->minEngineVersion ?? null;
        if (is_string($minengine) && self::compare_semver($minengine, compat::engine_release()) > 0) {
            $this->error('/preset/minEngineVersion', 'engineversion', (object) [
                'required' => $minengine,
                'current' => compat::engine_release(),
            ]);
        }

        $this->check_unknown($data, 'root', '');
        if (($data->preset ?? null) instanceof \stdClass) {
            $this->check_unknown($data->preset, 'preset', '/preset');
        }
        if (($data->source ?? null) instanceof \stdClass) {
            $this->check_unknown($data->source, 'source', '/source');
        }
        foreach (['dependencies', ...preset::SECTIONS] as $section) {
            $entries = $data->{$section} ?? [];
            if (!is_array($entries)) {
                continue;
            }
            foreach ($entries as $index => $entry) {
                if ($entry instanceof \stdClass) {
                    $this->check_unknown($entry, $section, "/{$section}/{$index}");
                }
            }
        }

        $this->check_settings($data->settings ?? []);
        $this->check_theme($data->theme ?? []);
        $this->check_plugins($data->plugins ?? []);
        $this->check_features($data->features ?? []);
    }

    /**
     * Texts of a preset are plain text: names, descriptions and reasons must not contain HTML tags.
     *
     * The pages escape every text; the rule keeps markup out of logs and other consumers of the file.
     *
     * @param \stdClass $data Document.
     * @return void
     */
    private function check_texts(\stdClass $data): void {
        $texts = [];
        $metadata = $data->preset ?? null;
        if ($metadata instanceof \stdClass) {
            foreach (['name', 'description'] as $field) {
                $texts['/preset/' . $field] = $metadata->{$field} ?? null;
            }
            if (($metadata->i18n ?? null) instanceof \stdClass) {
                foreach (get_object_vars($metadata->i18n) as $lang => $translation) {
                    if ($translation instanceof \stdClass) {
                        foreach (['name', 'description'] as $field) {
                            $texts["/preset/i18n/{$lang}/{$field}"] = $translation->{$field} ?? null;
                        }
                    }
                }
            }
        }
        foreach (preset::SECTIONS as $section) {
            $entries = $data->{$section} ?? [];
            if (!is_array($entries)) {
                continue;
            }
            foreach ($entries as $index => $entry) {
                $reason = $entry instanceof \stdClass ? ($entry->reason ?? null) : null;
                if (is_string($reason)) {
                    $texts["/{$section}/{$index}/reason"] = $reason;
                } else if ($reason instanceof \stdClass) {
                    foreach (get_object_vars($reason) as $lang => $text) {
                        $texts["/{$section}/{$index}/reason/{$lang}"] = $text;
                    }
                }
            }
        }
        foreach ($texts as $path => $text) {
            // A tag starts with < directly followed by a letter, !, / or ?; "a < b" is plain text.
            if (is_string($text) && preg_match('~<[a-z!/?]~i', $text)) {
                $this->error($path, 'htmlnotallowed', $path);
            }
        }
    }

    /**
     * Rules for core and plugin settings.
     *
     * @param mixed $entries Entries of the section.
     * @return void
     */
    private function check_settings(mixed $entries): void {
        if (!is_array($entries)) {
            return;
        }
        $seen = [];
        foreach ($entries as $index => $entry) {
            if (!$entry instanceof \stdClass || !is_string($entry->component ?? null) || !is_string($entry->name ?? null)) {
                continue;
            }
            $path = "/settings/{$index}";
            $address = $entry->component . '/' . $entry->name;
            if (isset($seen[$address])) {
                $this->error($path, 'duplicate', $address);
            }
            $seen[$address] = true;
            if ($entry->component === allowlist::THEME_COMPONENT) {
                $this->error($path, 'themeinsettings', $address);
                continue;
            }
            $this->check_setting(
                $path,
                $entry->component,
                $entry->name,
                $entry->value ?? null,
                allowlist::allows_setting($entry->component, $entry->name)
            );
            $allowed = allowlist::allowed_values($entry->component, $entry->name);
            if (
                $allowed !== null && is_scalar($entry->value ?? null)
                    && !in_array(engine::normalise_value($entry->value), $allowed, true)
            ) {
                $this->error($path . '/value', 'valuenotallowed', (object) [
                    'setting' => $address,
                    'allowed' => implode(', ', array_map(fn($v) => $v === '' ? '""' : $v, $allowed)),
                ]);
            }
        }
    }

    /**
     * Rules for settings of theme_ltq.
     *
     * @param mixed $entries Entries of the section.
     * @return void
     */
    private function check_theme(mixed $entries): void {
        if (!is_array($entries)) {
            return;
        }
        $seen = [];
        foreach ($entries as $index => $entry) {
            if (!$entry instanceof \stdClass || !is_string($entry->name ?? null)) {
                continue;
            }
            $path = "/theme/{$index}";
            if (isset($seen[$entry->name])) {
                $this->error($path, 'duplicate', allowlist::THEME_COMPONENT . '/' . $entry->name);
            }
            $seen[$entry->name] = true;
            $this->check_setting(
                $path,
                allowlist::THEME_COMPONENT,
                $entry->name,
                $entry->value ?? null,
                allowlist::allows_theme_setting($entry->name)
            );
        }
    }

    /**
     * Common rules for one setting.
     *
     * @param string $path JSON pointer of the entry.
     * @param string $component Component.
     * @param string $name Setting name.
     * @param mixed $value Value.
     * @param bool $allowed Whether the setting is on the allowlist.
     * @return void
     */
    private function check_setting(string $path, string $component, string $name, mixed $value, bool $allowed): void {
        $address = $component . '/' . $name;
        if (secrets::is_secret_setting($component, $name)) {
            $this->error($path, 'secret', $address);
            return;
        }
        if (secrets::is_critical_setting($component, $name)) {
            $this->error($path, 'critical', $address);
            return;
        }
        if (is_string($value) && secrets::looks_like_secret($value)) {
            $this->error($path . '/value', 'secretvalue', $address);
            return;
        }
        if (!$allowed) {
            $this->warning($path, 'notallowed', $address);
        }
    }

    /**
     * Rules for plugin switches.
     *
     * @param mixed $entries Entries of the section.
     * @return void
     */
    private function check_plugins(mixed $entries): void {
        if (!is_array($entries)) {
            return;
        }
        $seen = [];
        foreach ($entries as $index => $entry) {
            if (!$entry instanceof \stdClass || !is_string($entry->component ?? null)) {
                continue;
            }
            $path = "/plugins/{$index}";
            if (isset($seen[$entry->component])) {
                $this->error($path, 'duplicate', $entry->component);
            }
            $seen[$entry->component] = true;
            if (($entry->enabled ?? false) === true && restrictions::plugin_is_offonly($entry->component)) {
                $this->error($path . '/enabled', 'offonly', $entry->component);
                continue;
            }
            if (!allowlist::allows_plugin($entry->component)) {
                $this->warning($path, 'notallowed', $entry->component);
            }
        }
    }

    /**
     * Rules for feature flags.
     *
     * @param mixed $entries Entries of the section.
     * @return void
     */
    private function check_features(mixed $entries): void {
        if (!is_array($entries)) {
            return;
        }
        $seen = [];
        foreach ($entries as $index => $entry) {
            if (!$entry instanceof \stdClass || !is_string($entry->key ?? null)) {
                continue;
            }
            $path = "/features/{$index}";
            $level = is_string($entry->level ?? null) ? $entry->level : 'system';
            $idnumber = is_string($entry->idnumber ?? null) ? $entry->idnumber : '';
            if ($level === 'system' && $idnumber !== '') {
                $this->error($path . '/idnumber', 'idnumbernotallowed', $entry->key);
            } else if ($level !== 'system' && $idnumber === '') {
                $this->error($path . '/idnumber', 'idnumberrequired', $entry->key);
            }
            $target = engine::feature_target($entry->key, $level, $idnumber);
            if (isset($seen[$target])) {
                $this->error($path, 'duplicate', $target);
            }
            $seen[$target] = true;
            if (($entry->state ?? '') === 'on' && restrictions::feature_is_offonly($entry->key)) {
                $this->error($path . '/state', 'offonly', $entry->key);
            }
        }
    }

    /**
     * Report properties that the format does not know.
     *
     * @param \stdClass $object Object of the document.
     * @param string $type Key of KNOWN.
     * @param string $path JSON pointer of the object.
     * @return void
     */
    private function check_unknown(\stdClass $object, string $type, string $path): void {
        foreach (array_keys(get_object_vars($object)) as $property) {
            if (!in_array($property, self::KNOWN[$type], true)) {
                $this->warning($path . '/' . $property, 'unknownproperty', $property);
            }
        }
    }

    /**
     * Compare two semantic versions of the form major.minor.patch.
     *
     * @param string $a First version.
     * @param string $b Second version.
     * @return int Negative, zero or positive like strcmp.
     */
    public static function compare_semver(string $a, string $b): int {
        $pa = array_map('intval', explode('.', $a)) + [0, 0, 0];
        $pb = array_map('intval', explode('.', $b)) + [0, 0, 0];
        for ($i = 0; $i < 3; $i++) {
            if ($pa[$i] !== $pb[$i]) {
                return $pa[$i] <=> $pb[$i];
            }
        }
        return 0;
    }

    /**
     * Record an error.
     *
     * @param string $path JSON pointer.
     * @param string $code Error code, also the suffix of the language string.
     * @param mixed $a Parameter of the language string.
     * @return void
     */
    private function error(string $path, string $code, mixed $a): void {
        $this->errors[] = ['path' => $path === '' ? '/' : $path, 'code' => $code, 'message' => self::message($code, $a)];
    }

    /**
     * Record a warning.
     *
     * @param string $path JSON pointer.
     * @param string $code Warning code, also the suffix of the language string.
     * @param mixed $a Parameter of the language string.
     * @return void
     */
    private function warning(string $path, string $code, mixed $a): void {
        $this->warnings[] = ['path' => $path === '' ? '/' : $path, 'code' => $code, 'message' => self::message($code, $a)];
    }

    /**
     * Localised message of a code.
     *
     * @param string $code Code.
     * @param mixed $a Parameter.
     * @return string
     */
    private static function message(string $code, mixed $a): string {
        $identifier = 'validation_' . $code;
        if (!get_string_manager()->string_exists($identifier, 'tool_ltqpresets')) {
            $identifier = 'validation_schema';
        }
        return get_string($identifier, 'tool_ltqpresets', $a);
    }
}
