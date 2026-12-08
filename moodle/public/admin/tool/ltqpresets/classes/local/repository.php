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

use tool_ltqpresets\event\preset_deleted;
use tool_ltqpresets\event\preset_imported;

/**
 * Presets shipped with the plugin and presets imported into the site.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class repository {
    /**
     * Presets shipped in the folder presets of the plugin, indexed by identifier.
     *
     * @return preset[]
     */
    public static function shipped(): array {
        $result = [];
        foreach (glob(self::shipped_dir() . '/*.json') ?: [] as $file) {
            try {
                $preset = preset::from_file($file, preset::ORIGIN_SHIPPED);
            } catch (\moodle_exception $e) {
                debugging('Shipped preset ' . basename($file) . ' cannot be read: ' . $e->getMessage(), DEBUG_DEVELOPER);
                continue;
            }
            $result[$preset->get_id()] = $preset;
        }
        uasort($result, fn(preset $a, preset $b) => strcmp($a->get_id(), $b->get_id()));
        return $result;
    }

    /**
     * Presets imported into the site, indexed by identifier.
     *
     * @return preset[]
     */
    public static function imported(): array {
        global $DB;
        $result = [];
        foreach ($DB->get_records('tool_ltqpresets_preset', null, 'presetid') as $record) {
            try {
                $result[$record->presetid] = preset::from_json($record->content, preset::ORIGIN_IMPORTED);
            } catch (\moodle_exception $e) {
                debugging('Imported preset ' . $record->presetid . ' cannot be read: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        return $result;
    }

    /**
     * All presets, shipped first.
     *
     * @return preset[]
     */
    public static function all(): array {
        return self::shipped() + self::imported();
    }

    /**
     * Preset by identifier.
     *
     * @param string $id Identifier.
     * @return preset|null
     */
    public static function get(string $id): ?preset {
        return self::all()[$id] ?? null;
    }

    /**
     * Record of an imported preset.
     *
     * @param string $id Identifier.
     * @return \stdClass|null
     */
    public static function get_import_record(string $id): ?\stdClass {
        global $DB;
        return $DB->get_record('tool_ltqpresets_preset', ['presetid' => $id]) ?: null;
    }

    /**
     * Import a preset file. A preset with the same identifier is replaced.
     *
     * @param string $json Content of the file.
     * @param int $userid Person who imports.
     * @param string|null $signature Detached signature of the file, base64 encoded; required if the operator demands it.
     * @return array With keys preset, replaced (bool) and warnings (validation warnings).
     * @throws \moodle_exception For files that are too large, no JSON, invalid, unsigned or use a reserved identifier.
     */
    public static function import(string $json, int $userid, ?string $signature = null): array {
        global $DB;
        engine::require_manage();
        $error = signature::check($json, $signature);
        if ($error !== null) {
            throw new \moodle_exception('error_invalidpreset', 'tool_ltqpresets', '', $error);
        }
        $preset = preset::from_json($json, preset::ORIGIN_IMPORTED);
        $validation = preset_validator::validate($preset);
        if ($validation['errors']) {
            $messages = array_map(fn(array $error) => $error['message'], array_slice($validation['errors'], 0, 10));
            throw new \moodle_exception('error_invalidpreset', 'tool_ltqpresets', '', s(implode(' ', $messages)));
        }
        $id = $preset->get_id();
        if (array_key_exists($id, self::shipped())) {
            throw new \moodle_exception('error_idreserved', 'tool_ltqpresets', '', $id);
        }
        $now = time();
        $record = (object) [
            'presetid' => $id,
            'version' => $preset->get_version(),
            'name' => \core_text::substr($preset->get_name('en'), 0, 255),
            'content' => $preset->get_json(),
            'sha256' => $preset->get_sha256(),
            'userid' => $userid,
            'timemodified' => $now,
        ];
        $existing = self::get_import_record($id);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('tool_ltqpresets_preset', $record);
        } else {
            $record->timecreated = $now;
            $record->id = $DB->insert_record('tool_ltqpresets_preset', $record);
        }
        preset_imported::create([
            'context' => \context_system::instance(),
            'objectid' => $record->id,
            'other' => [
                'presetid' => $id,
                'presetversion' => $preset->get_version(),
                'sha256' => $preset->get_sha256(),
                'replaced' => (bool) $existing,
            ],
        ])->trigger();
        return ['preset' => $preset, 'replaced' => (bool) $existing, 'warnings' => $validation['warnings']];
    }

    /**
     * Delete an imported preset. Shipped presets cannot be deleted.
     *
     * @param string $id Identifier.
     * @return bool Whether a preset was deleted.
     */
    public static function delete(string $id): bool {
        global $DB;
        engine::require_manage();
        $record = self::get_import_record($id);
        if (!$record) {
            return false;
        }
        $DB->delete_records('tool_ltqpresets_preset', ['id' => $record->id]);
        preset_deleted::create([
            'context' => \context_system::instance(),
            'objectid' => $record->id,
            'other' => [
                'presetid' => $record->presetid,
                'presetversion' => $record->version,
                'sha256' => $record->sha256,
            ],
        ])->trigger();
        return true;
    }

    /**
     * Folder of the shipped presets.
     *
     * @return string
     */
    public static function shipped_dir(): string {
        return dirname(__DIR__, 2) . '/presets';
    }
}
