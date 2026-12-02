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

namespace local_ltqassessment\local\presets;

/**
 * Assessment presets of the instance, stored as configuration of the plugin (07: no own tables, configuration in
 * config_plugins).
 *
 * A preset has an id, a name, a description, the activity type (assign or quiz) and the settings of that type. The
 * list is small (one entry per didactic pattern) and is read once per settings form.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class repository {
    /** @var string Configuration key of the list of presets. */
    public const CONFIG = 'presets';

    /** @var string[] Activity types with presets. */
    public const MODNAMES = ['assign', 'quiz'];

    /** @var int Highest number of points of a preset. */
    public const MAXGRADE_MAX = 10000;

    /** @var int Highest number of quiz attempts a preset can set; 0 means unlimited. */
    public const ATTEMPTS_MAX = 10;

    /**
     * Default settings per activity type. Every preset stores all keys of its type.
     *
     * @param string $modname Activity type.
     * @return array
     */
    public static function default_settings(string $modname): array {
        if ($modname === 'quiz') {
            return [
                'preferredbehaviour' => 'deferredfeedback',
                'attempts' => 0,
                'feedbackduring' => 0,
                'weightzero' => 0,
            ];
        }
        return [
            'gradetype' => 'point',
            'maxgrade' => 100,
            'scaleid' => 0,
            'gradingmethod' => '',
            'rubrictemplate' => 0,
            'feedbackcomments' => 1,
            'feedbackfiles' => 0,
            'blindmarking' => 0,
            'hidegrader' => 0,
            'markingworkflow' => 0,
            'markingallocation' => 0,
        ];
    }

    /**
     * All presets, ordered by name, optionally only those of one activity type.
     *
     * @param string|null $modname Activity type or null for all.
     * @return \stdClass[] Indexed by id.
     */
    public static function get_all(?string $modname = null): array {
        $raw = json_decode((string) get_config('local_ltqassessment', self::CONFIG), true);
        $result = [];
        foreach (is_array($raw) ? $raw : [] as $entry) {
            $preset = self::from_array(is_array($entry) ? $entry : []);
            if ($preset === null || ($modname !== null && $preset->modname !== $modname)) {
                continue;
            }
            $result[$preset->id] = $preset;
        }
        \core_collator::asort_objects_by_property($result, 'name', \core_collator::SORT_NATURAL);
        return $result;
    }

    /**
     * One preset.
     *
     * @param int $id Preset id.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        return self::get_all()[$id] ?? null;
    }

    /**
     * Create or update a preset. The settings are normalised; unknown keys are dropped.
     *
     * @param \stdClass $data Preset with name, description, modname, settings and, for an update, id.
     * @return \stdClass The stored preset.
     * @throws \invalid_parameter_exception With invalid data.
     */
    public static function save(\stdClass $data): \stdClass {
        $errors = self::validate($data);
        if ($errors) {
            throw new \invalid_parameter_exception(implode(' ', $errors));
        }
        $all = self::get_all();
        $id = (int) ($data->id ?? 0);
        if ($id && !isset($all[$id])) {
            throw new \invalid_parameter_exception('Unknown preset ' . $id . '.');
        }
        if (!$id) {
            $id = $all ? max(array_keys($all)) + 1 : 1;
        }
        $preset = (object) [
            'id' => $id,
            'name' => trim((string) $data->name),
            'description' => trim((string) ($data->description ?? '')),
            'modname' => (string) $data->modname,
            'settings' => self::normalise_settings((string) $data->modname, (array) ($data->settings ?? [])),
        ];
        $all[$id] = $preset;
        self::store($all);
        return $preset;
    }

    /**
     * Delete a preset. Activities that used it keep their settings.
     *
     * @param int $id Preset id.
     * @return bool Whether a preset was deleted.
     */
    public static function delete(int $id): bool {
        $all = self::get_all();
        if (!isset($all[$id])) {
            return false;
        }
        unset($all[$id]);
        self::store($all);
        return true;
    }

    /**
     * Check a preset before saving.
     *
     * @param \stdClass $data Preset data.
     * @return array Field name to error message.
     */
    public static function validate(\stdClass $data): array {
        $errors = [];
        $name = trim((string) ($data->name ?? ''));
        if ($name === '') {
            $errors['name'] = get_string('required');
        } else if (\core_text::strlen($name) > 255) {
            $errors['name'] = get_string('maximumchars', '', 255);
        }
        $modname = (string) ($data->modname ?? '');
        if (!in_array($modname, self::MODNAMES, true)) {
            $errors['modname'] = get_string('error_modname', 'local_ltqassessment');
            return $errors;
        }
        $settings = self::normalise_settings($modname, (array) ($data->settings ?? []));
        if ($modname === 'assign') {
            $raw = (array) ($data->settings ?? []);
            if (
                $settings['gradetype'] === 'point' && isset($raw['maxgrade'])
                    && ((float) $raw['maxgrade'] < 1 || (float) $raw['maxgrade'] > self::MAXGRADE_MAX)
            ) {
                $errors['maxgrade'] = get_string('error_maxgrade', 'local_ltqassessment', self::MAXGRADE_MAX);
            }
            if ($settings['gradetype'] === 'scale' && !$settings['scaleid']) {
                $errors['scaleid'] = get_string('error_scale', 'local_ltqassessment');
            }
        }
        return $errors;
    }

    /**
     * Bring settings into the stored form: all keys of the type, valid values, dependent options switched off.
     *
     * @param string $modname Activity type.
     * @param array $settings Settings as given.
     * @return array
     */
    public static function normalise_settings(string $modname, array $settings): array {
        $result = self::default_settings($modname);
        foreach ($result as $key => $default) {
            if (!array_key_exists($key, $settings)) {
                continue;
            }
            $result[$key] = is_int($default) ? (int) $settings[$key] : trim((string) $settings[$key]);
        }
        if ($modname === 'quiz') {
            if (!array_key_exists($result['preferredbehaviour'], \local_ltqassessment\local\compat::quiz_behaviours())) {
                $result['preferredbehaviour'] = 'deferredfeedback';
            }
            $result['attempts'] = max(0, min(self::ATTEMPTS_MAX, $result['attempts']));
            $result['feedbackduring'] = $result['feedbackduring'] ? 1 : 0;
            $result['weightzero'] = $result['weightzero'] ? 1 : 0;
            return $result;
        }
        if (!in_array($result['gradetype'], ['point', 'scale', 'none'], true)) {
            $result['gradetype'] = 'point';
        }
        $result['maxgrade'] = max(1, min(self::MAXGRADE_MAX, $result['maxgrade']));
        $scales = self::scale_options();
        if ($result['gradetype'] !== 'scale' || !isset($scales[$result['scaleid']])) {
            $result['scaleid'] = 0;
        }
        if (!in_array($result['gradingmethod'], ['', 'rubric', 'guide'], true) || $result['gradetype'] === 'none') {
            $result['gradingmethod'] = '';
        }
        if ($result['gradingmethod'] !== 'rubric') {
            $result['rubrictemplate'] = 0;
        }
        foreach (
            ['feedbackcomments', 'feedbackfiles', 'blindmarking', 'hidegrader', 'markingworkflow',
                'markingallocation'] as $key
        ) {
            $result[$key] = $result[$key] ? 1 : 0;
        }
        if (!$result['markingworkflow']) {
            $result['markingallocation'] = 0;
        }
        return $result;
    }

    /**
     * Standard scales of the instance, which a preset can use in every course.
     *
     * @return array Scale id to name.
     */
    public static function scale_options(): array {
        global $DB;
        $records = $DB->get_records_menu('scale', ['courseid' => 0], 'name', 'id, name');
        return array_map(fn($name) => format_string($name, true, ['context' => \context_system::instance()]), $records);
    }

    /**
     * Create the default presets of a new instance: three assignments with rubric templates (US-E06-003), an
     * anonymous exam assignment (US-E06-008) and a self-test (US-E06-005).
     *
     * @param int[] $templates Template key to definition id, from rubric_templates::install().
     * @return void
     */
    public static function install_defaults(array $templates): void {
        if (self::get_all()) {
            return;
        }
        foreach (['essay', 'presentation', 'project'] as $key) {
            self::save((object) [
                'name' => get_string('preset_' . $key, 'local_ltqassessment'),
                'description' => get_string('preset_' . $key . '_desc', 'local_ltqassessment'),
                'modname' => 'assign',
                'settings' => [
                    'gradetype' => 'point',
                    'maxgrade' => 100,
                    'gradingmethod' => 'rubric',
                    'rubrictemplate' => $templates[$key] ?? 0,
                    'feedbackcomments' => 1,
                    'feedbackfiles' => $key === 'presentation' ? 0 : 1,
                ],
            ]);
        }
        self::save((object) [
            'name' => get_string('preset_exam', 'local_ltqassessment'),
            'description' => get_string('preset_exam_desc', 'local_ltqassessment'),
            'modname' => 'assign',
            'settings' => [
                'gradetype' => 'point',
                'maxgrade' => 100,
                'feedbackcomments' => 1,
                'blindmarking' => 1,
                'hidegrader' => 1,
                'markingworkflow' => 1,
                'markingallocation' => 1,
            ],
        ]);
        self::save((object) [
            'name' => get_string('preset_selftest', 'local_ltqassessment'),
            'description' => get_string('preset_selftest_desc', 'local_ltqassessment'),
            'modname' => 'quiz',
            'settings' => [
                'preferredbehaviour' => 'immediatefeedback',
                'attempts' => 0,
                'feedbackduring' => 1,
                'weightzero' => 1,
            ],
        ]);
    }

    /**
     * Turn a stored entry into a preset, null for broken entries.
     *
     * @param array $entry Stored entry.
     * @return \stdClass|null
     */
    private static function from_array(array $entry): ?\stdClass {
        $id = (int) ($entry['id'] ?? 0);
        $modname = (string) ($entry['modname'] ?? '');
        if ($id <= 0 || !in_array($modname, self::MODNAMES, true)) {
            return null;
        }
        return (object) [
            'id' => $id,
            'name' => (string) ($entry['name'] ?? ''),
            'description' => (string) ($entry['description'] ?? ''),
            'modname' => $modname,
            'settings' => array_merge(self::default_settings($modname), (array) ($entry['settings'] ?? [])),
        ];
    }

    /**
     * Store the list of presets.
     *
     * @param \stdClass[] $presets Presets indexed by id.
     * @return void
     */
    private static function store(array $presets): void {
        ksort($presets);
        $list = array_map(fn($preset) => [
            'id' => (int) $preset->id,
            'name' => $preset->name,
            'description' => $preset->description,
            'modname' => $preset->modname,
            'settings' => $preset->settings,
        ], array_values($presets));
        set_config(self::CONFIG, json_encode($list, JSON_UNESCAPED_UNICODE), 'local_ltqassessment');
    }
}
