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


namespace local_ltqreports\local;

/**
 * Report templates: JSON files in the directory reporttemplates of the plugin (07 section 4.8).
 *
 * A template names a report source of the core and the columns, conditions and filters of a report. It contains no
 * texts: name and description are language strings template_<key> and template_<key>_desc.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class templates {
    /** @var string Directory of the template files inside the plugin. */
    public const DIRECTORY = 'reporttemplates';

    /** @var array[]|null Templates read in this request. */
    private static ?array $cache = null;

    /**
     * All templates, in the order of the field "order" of the files.
     *
     * @return array[] Template definitions indexed by key.
     */
    public static function all(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $templates = [];
        $directory = \core_component::get_component_directory('local_ltqreports') . '/' . self::DIRECTORY;
        foreach (glob($directory . '/*.json') ?: [] as $file) {
            $template = self::normalise(json_decode(file_get_contents($file), true), basename($file, '.json'));
            if ($template !== null) {
                $templates[$template['key']] = $template;
            }
        }
        uasort($templates, static fn(array $a, array $b): int => [$a['order'], $a['key']] <=> [$b['order'], $b['key']]);
        self::$cache = $templates;
        return $templates;
    }

    /**
     * One template.
     *
     * @param string $key Key of the template.
     * @return array|null Definition, null when there is no such template.
     */
    public static function get(string $key): ?array {
        return self::all()[$key] ?? null;
    }

    /**
     * Check a definition and fill in what is optional.
     *
     * @param mixed $data Content of a template file.
     * @param string $key Key, the name of the file.
     * @return array|null Definition, null when the file is not a template.
     */
    public static function normalise(mixed $data, string $key): ?array {
        if (!is_array($data) || empty($data['source']) || empty($data['columns']) || !is_array($data['columns'])) {
            debugging('local_ltqreports: template ' . $key . ' is not readable', DEBUG_DEVELOPER);
            return null;
        }
        $columns = [];
        foreach ($data['columns'] as $column) {
            $columns[] = [
                'id' => (string) $column['id'],
                'aggregation' => isset($column['aggregation']) ? (string) $column['aggregation'] : null,
                'heading' => isset($column['heading']) ? (string) $column['heading'] : null,
                'sort' => isset($column['sort']) ? (string) $column['sort'] : null,
            ];
        }
        return [
            'key' => $key,
            'version' => (int) ($data['version'] ?? 1),
            'order' => (int) ($data['order'] ?? 0),
            'source' => ltrim((string) $data['source'], '\\'),
            'columns' => $columns,
            'conditions' => array_map('strval', $data['conditions'] ?? []),
            'conditionvalues' => (array) ($data['conditionvalues'] ?? []),
            'filters' => array_map('strval', $data['filters'] ?? []),
        ];
    }

    /**
     * Name of a template in the language of the current person.
     *
     * @param array $template Definition.
     * @return string
     */
    public static function name(array $template): string {
        return get_string('template_' . $template['key'], 'local_ltqreports');
    }

    /**
     * Description of a template in the language of the current person.
     *
     * @param array $template Definition.
     * @return string
     */
    public static function description(array $template): string {
        return get_string('template_' . $template['key'] . '_desc', 'local_ltqreports');
    }

    /**
     * Forget the templates read so far (unit tests).
     *
     * @return void
     */
    public static function reset(): void {
        self::$cache = null;
    }
}
