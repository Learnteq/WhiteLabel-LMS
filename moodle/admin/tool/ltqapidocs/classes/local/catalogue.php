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

namespace tool_ltqapidocs\local;

use core_external\external_api;

/**
 * Catalogue of the web service functions of the suite, read from the definitions of the core (US-E17-011).
 *
 * Source of every function is the table external_functions, which the core fills from db/services.php, and
 * external_api::external_function_info(), which loads the parameter and return descriptions of the class. Suite
 * metadata for the OpenAPI extensions come, in this order, from the keys ltqsince, ltqdeprecated, ltqfeature and
 * ltqpersonaldata of the function in db/services.php, from the class constants LTQ_SINCE, LTQ_DEPRECATED,
 * LTQ_FEATURE and LTQ_PERSONAL_DATA, and otherwise from the site: release of the plugin, feature key of the
 * component in the control console and privacy provider of the component.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalogue {
    /** @var string Components of the suite: plugins whose name starts with ltq. */
    public const COMPONENT_PATTERN = '/^[a-z]+_ltq[a-z0-9_]*$/';

    /** @var array Metadata of db/services.php per component, filled on demand. */
    private static array $servicefiles = [];

    /**
     * Whether a component belongs to the suite.
     *
     * @param string $component Frankenstyle component.
     * @return bool
     */
    public static function is_suite_component(string $component): bool {
        return (bool) preg_match(self::COMPONENT_PATTERN, $component);
    }

    /**
     * Records of the installed external functions of the suite, sorted by name.
     *
     * @param string $component Only this component, empty for all.
     * @return \stdClass[]
     */
    public static function records(string $component = ''): array {
        global $DB;
        if ($component !== '') {
            $records = $DB->get_records('external_functions', ['component' => $component], 'name');
        } else {
            $records = $DB->get_records_select(
                'external_functions',
                $DB->sql_like('component', ':pattern'),
                ['pattern' => '%\\_ltq%'],
                'name'
            );
        }
        $result = [];
        foreach ($records as $record) {
            if (self::is_suite_component((string) $record->component)) {
                $result[] = $record;
            }
        }
        return $result;
    }

    /**
     * Described functions of the suite.
     *
     * By default the services of a function are only the enabled built-in services of plugins (with a component): the
     * document is meant to be passed on, and the names of services that the administration created may carry internal
     * information. The page of the site and the command line with --include-custom-services show all services.
     *
     * @param \stdClass[]|null $records Records of external_functions, null for all installed functions of the suite.
     * @param bool $includecustom Whether services created by the administration and disabled services are listed.
     * @return \stdClass[]
     */
    public static function functions(?array $records = null, bool $includecustom = false): array {
        self::$servicefiles = [];
        $records = $records ?? self::records();
        $services = self::service_names($includecustom);
        $functions = [];
        foreach ($records as $record) {
            $functions[] = self::describe($record, $services[$record->name] ?? []);
        }
        usort($functions, fn($a, $b) => strcmp($a->name, $b->name));
        return $functions;
    }

    /**
     * Describe one function.
     *
     * @param \stdClass $record Record of external_functions.
     * @param string[] $services Short names of the services that contain the function.
     * @return \stdClass
     */
    public static function describe(\stdClass $record, array $services = []): \stdClass {
        $function = (object) [
            'name' => (string) $record->name,
            'component' => (string) $record->component,
            'classname' => ltrim((string) $record->classname, '\\'),
            'description' => '',
            'type' => '',
            'capabilities' => array_values(array_filter(array_map('trim', explode(',', (string) ($record->capabilities ?? ''))))),
            'ajax' => false,
            'loginrequired' => true,
            'services' => $services,
            'deprecated' => false,
            'deprecation' => null,
            'since' => '',
            'feature' => null,
            'featuredeclared' => false,
            'personaldata' => null,
            'parameters' => null,
            'returns' => null,
            'errors' => [],
            'hints' => [],
        ];
        try {
            $info = external_api::external_function_info(clone $record);
        } catch (\Throwable $e) {
            $function->errors[] = ['code' => describer::ISSUE_INVALID, 'path' => self::short_message($e)];
            return $function;
        }
        $function->description = trim((string) ($info->description ?? ''));
        $function->type = (string) ($info->type ?? '');
        $function->ajax = !empty($info->allowed_from_ajax);
        $function->loginrequired = !isset($info->loginrequired) || !empty($info->loginrequired);
        $function->deprecated = !empty($info->deprecated);
        $function->parameters = $info->parameters_desc;
        $function->returns = $info->returns_desc;

        $metadata = self::metadata($function->component, $function->name, $function->classname);
        $function->since = isset($metadata['since']) ? (string) $metadata['since'] : compat::plugin_release($function->component);
        if (array_key_exists('feature', $metadata)) {
            // Declared by the function itself (ltqfeature or LTQ_FEATURE): the function checks this key.
            $function->feature = $metadata['feature'];
            $function->featuredeclared = $metadata['feature'] !== null;
        } else {
            $function->feature = compat::component_feature($function->component);
            $keys = compat::component_features($function->component);
            if ($function->feature === null && count($keys) > 1) {
                $function->hints[] = ['code' => describer::HINT_AMBIGUOUSFEATURE, 'path' => implode(', ', $keys)];
            }
        }
        $function->personaldata = array_key_exists('personaldata', $metadata) ? (bool) $metadata['personaldata']
            : compat::component_personal_data($function->component);
        if ($function->deprecated) {
            $deprecation = is_array($metadata['deprecated'] ?? null) ? $metadata['deprecated'] : [];
            $function->deprecation = [
                'since' => (string) ($deprecation['since'] ?? ''),
                'replacedBy' => (string) ($deprecation['replacedby'] ?? ''),
                'removalNotBefore' => (string) ($deprecation['removal'] ?? ''),
            ];
            if ($function->deprecation['since'] === '' || $function->deprecation['replacedBy'] === '') {
                $function->hints[] = ['code' => describer::HINT_DEPRECATED, 'path' => ''];
            }
        } else if (!empty($metadata['deprecated'])) {
            $function->hints[] = ['code' => describer::HINT_DEPRECATEDMISMATCH, 'path' => ''];
        }
        if ($function->feature !== null && !compat::feature_declared($function->feature)) {
            $function->hints[] = ['code' => describer::HINT_FEATURE, 'path' => $function->feature];
        }

        if ($function->description === '') {
            $function->errors[] = ['code' => describer::ISSUE_NODESCRIPTION, 'path' => ''];
        }
        [$errors, $hints] = describer::check($function->parameters, $function->returns);
        $function->errors = array_merge($function->errors, $errors);
        $function->hints = array_merge($function->hints, $hints);
        return $function;
    }

    /**
     * Short message of an exception without server paths.
     *
     * @param \Throwable $e Exception.
     * @return string
     */
    private static function short_message(\Throwable $e): string {
        global $CFG;
        $message = str_replace($CFG->dirroot, '', $e->getMessage());
        return \core_text::substr(clean_param($message, PARAM_TEXT), 0, 200);
    }

    /**
     * Suite metadata of a function from db/services.php and from the constants of the class.
     *
     * @param string $component Component.
     * @param string $name Function name.
     * @param string $classname Implementing class.
     * @return array With the keys since, deprecated, feature and personaldata where declared.
     */
    public static function metadata(string $component, string $name, string $classname): array {
        $metadata = [];
        $constants = [
            'since' => 'LTQ_SINCE',
            'deprecated' => 'LTQ_DEPRECATED',
            'feature' => 'LTQ_FEATURE',
            'personaldata' => 'LTQ_PERSONAL_DATA',
        ];
        foreach ($constants as $key => $constant) {
            if ($classname !== '' && class_exists($classname) && defined($classname . '::' . $constant)) {
                $metadata[$key] = constant($classname . '::' . $constant);
            }
        }
        $definition = self::service_definition($component, $name);
        $fields = ['since' => 'ltqsince', 'deprecated' => 'ltqdeprecated', 'feature' => 'ltqfeature',
            'personaldata' => 'ltqpersonaldata'];
        foreach ($fields as $key => $field) {
            if (array_key_exists($field, $definition)) {
                $metadata[$key] = $definition[$field];
            }
        }
        return $metadata;
    }

    /**
     * Definition of a function in db/services.php of its component, as the core reads it.
     *
     * @param string $component Component.
     * @param string $name Function name.
     * @return array
     */
    private static function service_definition(string $component, string $name): array {
        if (!array_key_exists($component, self::$servicefiles)) {
            self::$servicefiles[$component] = [];
            $dir = \core_component::get_component_directory($component);
            if ($dir && file_exists($dir . '/db/services.php')) {
                $functions = [];
                include($dir . '/db/services.php');
                self::$servicefiles[$component] = is_array($functions) ? $functions : [];
            }
        }
        $definition = self::$servicefiles[$component][$name] ?? [];
        return is_array($definition) ? $definition : [];
    }

    /**
     * Short names of the services per function.
     *
     * @param bool $includecustom Whether services created by the administration and disabled services are listed.
     * @return array Function name to sorted list of service short names.
     */
    private static function service_names(bool $includecustom = false): array {
        global $DB;
        $sql = "SELECT sf.id, sf.functionname, s.shortname, s.name
                  FROM {external_services_functions} sf
                  JOIN {external_services} s ON s.id = sf.externalserviceid
                 WHERE " . $DB->sql_like('sf.functionname', ':pattern');
        $params = ['pattern' => '%\\_ltq%'];
        if (!$includecustom) {
            $sql .= " AND s.enabled = 1 AND s.component IS NOT NULL AND s.component <> :empty";
            $params['empty'] = '';
        }
        $names = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $names[$row->functionname][] = (string) ($row->shortname ?: $row->name);
        }
        foreach ($names as &$list) {
            $list = array_values(array_unique($list));
            sort($list, SORT_STRING);
        }
        return $names;
    }

    /**
     * Functions whose name, description or component contains a text, case-insensitive.
     *
     * @param \stdClass[] $functions Functions.
     * @param string $query Search text, empty for all.
     * @return \stdClass[]
     */
    public static function filter(array $functions, string $query): array {
        $query = \core_text::strtolower(trim($query));
        if ($query === '') {
            return $functions;
        }
        return array_values(array_filter($functions, function (\stdClass $function) use ($query): bool {
            $haystack = \core_text::strtolower($function->name . ' ' . $function->component . ' ' . $function->description);
            return str_contains($haystack, $query);
        }));
    }

    /**
     * Number of functions with at least one error (undocumented functions, AK1).
     *
     * @param \stdClass[] $functions Functions.
     * @return int
     */
    public static function count_undocumented(array $functions): int {
        return count(array_filter($functions, fn($function) => !empty($function->errors)));
    }

    /**
     * Readable message of an error or hint.
     *
     * @param array $issue Entry with code and path.
     * @return string
     */
    public static function issue_message(array $issue): string {
        return get_string('issue_' . $issue['code'], 'tool_ltqapidocs', $issue['path']);
    }
}
