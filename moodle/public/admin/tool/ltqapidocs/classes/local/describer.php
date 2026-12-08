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

use core_external\external_description;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Translation of the descriptions of the External API of the core into JSON Schema 2020-12 (the dialect of OpenAPI
 * 3.1), into table rows for the admin page, and the check for missing descriptions (US-E17-011 AK1).
 *
 * Rules of the check: the function needs a description in db/services.php, and every parameter and every returned
 * value needs a description. A named list or object without a description, whose content has none either, is only
 * a hint, because its fields are described.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class describer {
    /** @var string Problem: the function has no description. */
    public const ISSUE_NODESCRIPTION = 'nodescription';

    /** @var string Problem: a parameter or returned value has no description. */
    public const ISSUE_VALUE = 'valuenodesc';

    /** @var string Problem: the definition cannot be read by the core. */
    public const ISSUE_INVALID = 'invalid';

    /** @var string Hint: a named list or object has no description. */
    public const HINT_STRUCTURE = 'structnodesc';

    /** @var string Hint: deprecated in the core, but without since or replacement in the metadata. */
    public const HINT_DEPRECATED = 'deprecatednoinfo';

    /** @var string Hint: metadata say deprecated, but the core does not. */
    public const HINT_DEPRECATEDMISMATCH = 'deprecatedmismatch';

    /** @var string Hint: the declared feature key is unknown to the control console. */
    public const HINT_FEATURE = 'unknownfeature';

    /** @var string Hint: the component declares several feature keys and the function does not name its key. */
    public const HINT_AMBIGUOUSFEATURE = 'ambiguousfeature';

    /**
     * JSON type of a PARAM_* type of the core.
     *
     * @param string $param PARAM_* value, for example int.
     * @return string
     */
    public static function json_type(string $param): string {
        switch ($param) {
            case PARAM_INT:
                return 'integer';
            case PARAM_FLOAT:
            case PARAM_LOCALISEDFLOAT:
                return 'number';
            case PARAM_BOOL:
                return 'boolean';
        }
        return 'string';
    }

    /**
     * JSON Schema of a description.
     *
     * @param external_description $description Description of the core.
     * @param bool $response True for returned values (null may be returned), false for parameters.
     * @return array
     */
    public static function schema(external_description $description, bool $response): array {
        $schema = [];
        if ($description instanceof external_value) {
            $type = self::json_type((string) $description->type);
            $schema['type'] = $response && $description->allownull ? [$type, 'null'] : $type;
        } else if ($description instanceof external_single_structure) {
            $schema['type'] = 'object';
            $properties = [];
            $required = [];
            foreach ($description->keys as $key => $child) {
                $properties[(string) $key] = self::schema($child, $response);
                if (self::is_required($child, $response)) {
                    $required[] = (string) $key;
                }
            }
            $schema['properties'] = $properties ?: new \stdClass();
            if ($required) {
                $schema['required'] = $required;
            }
            $schema['additionalProperties'] = false;
        } else if ($description instanceof external_multiple_structure) {
            $schema['type'] = 'array';
            $schema['items'] = self::schema($description->content, $response);
        }
        $desc = trim((string) $description->desc);
        if ($desc !== '') {
            $schema['description'] = $desc;
        }
        if ($description instanceof external_value) {
            if ($description->required == VALUE_DEFAULT && $description->default !== null) {
                $schema['default'] = self::typed($description->default, $schema['type']);
            }
            $schema['x-ltq-param-type'] = (string) $description->type;
        }
        return $schema;
    }

    /**
     * Whether a key must be present: in parameters only VALUE_REQUIRED, in returned values everything except
     * VALUE_OPTIONAL (the core adds defaults).
     *
     * @param external_description $description Description.
     * @param bool $response Returned values.
     * @return bool
     */
    public static function is_required(external_description $description, bool $response): bool {
        if ($response) {
            return $description->required != VALUE_OPTIONAL;
        }
        return $description->required == VALUE_REQUIRED;
    }

    /**
     * Default value with the JSON type of the schema.
     *
     * @param mixed $value Default of the core.
     * @param string|array $type JSON type or types.
     * @return mixed
     */
    private static function typed($value, $type) {
        $type = is_array($type) ? $type[0] : $type;
        if (!is_scalar($value)) {
            return $value;
        }
        switch ($type) {
            case 'integer':
                return (int) $value;
            case 'number':
                return (float) $value;
            case 'boolean':
                return (bool) $value;
        }
        return (string) $value;
    }

    /**
     * Rows of the table of parameters or returned values for the admin page: one row per key, nested keys with their
     * path, for example items[].id.
     *
     * @param external_description|null $description Root description, null for no return value.
     * @param bool $response Returned values.
     * @return array List of rows with name, depth, type, required, default and description.
     */
    public static function rows(?external_description $description, bool $response): array {
        $rows = [];
        if ($description === null) {
            return $rows;
        }
        if ($description instanceof external_single_structure) {
            foreach ($description->keys as $key => $child) {
                self::add_rows($rows, (string) $key, $child, 0, $response);
            }
        } else {
            self::add_rows($rows, $description instanceof external_multiple_structure ? '[]' : '-', $description, 0, $response);
        }
        return $rows;
    }

    /**
     * Add the row of one key and of its children.
     *
     * @param array $rows Rows so far.
     * @param string $name Path of the key.
     * @param external_description $description Description.
     * @param int $depth Nesting depth.
     * @param bool $response Returned values.
     * @return void
     */
    private static function add_rows(
        array &$rows,
        string $name,
        external_description $description,
        int $depth,
        bool $response
    ): void {
        $default = '';
        if ($description instanceof external_value && $description->required == VALUE_DEFAULT && $description->default !== null) {
            $value = $description->default;
            $default = is_bool($value) ? ($value ? 'true' : 'false') : (is_scalar($value) ? (string) $value : json_encode($value));
        }
        $rows[] = [
            'name' => $name,
            'depth' => $depth,
            'type' => self::type_label($description),
            'required' => self::required_label($description, $response),
            'default' => $default,
            'description' => trim((string) $description->desc),
        ];
        if ($description instanceof external_single_structure) {
            foreach ($description->keys as $key => $child) {
                self::add_rows($rows, $name . '.' . $key, $child, $depth + 1, $response);
            }
        } else if ($description instanceof external_multiple_structure) {
            $content = $description->content;
            if ($content instanceof external_single_structure) {
                foreach ($content->keys as $key => $child) {
                    self::add_rows($rows, $name . '[].' . $key, $child, $depth + 1, $response);
                }
            } else if ($content instanceof external_multiple_structure) {
                self::add_rows($rows, $name . '[]', $content, $depth + 1, $response);
            }
        }
    }

    /**
     * Readable type, for example integer, string (alphanumext), object or list of integer.
     *
     * @param external_description $description Description.
     * @return string
     */
    public static function type_label(external_description $description): string {
        if ($description instanceof external_value) {
            $type = self::json_type((string) $description->type);
            return $type === 'string' ? 'string (' . $description->type . ')' : $type;
        }
        if ($description instanceof external_single_structure) {
            return 'object';
        }
        if ($description instanceof external_multiple_structure) {
            $content = $description->content;
            $inner = $content instanceof external_value ? self::json_type((string) $content->type) : self::type_label($content);
            return get_string('listof', 'tool_ltqapidocs', $inner);
        }
        return '';
    }

    /**
     * Readable presence of a key.
     *
     * @param external_description $description Description.
     * @param bool $response Returned values.
     * @return string
     */
    private static function required_label(external_description $description, bool $response): string {
        if ($response) {
            $key = $description->required == VALUE_OPTIONAL ? 'presence_optional' : 'presence_always';
            return get_string($key, 'tool_ltqapidocs');
        }
        if ($description->required == VALUE_REQUIRED) {
            return get_string('presence_required', 'tool_ltqapidocs');
        }
        return get_string('presence_optional', 'tool_ltqapidocs');
    }

    /**
     * Missing descriptions of the parameters and returned values.
     *
     * @param external_description|null $parameters Parameters.
     * @param external_description|null $returns Returned values.
     * @return array Two lists: errors and hints, each entry with code and path.
     */
    public static function check(?external_description $parameters, ?external_description $returns): array {
        $errors = [];
        $hints = [];
        foreach (['parameters' => $parameters, 'returns' => $returns] as $section => $description) {
            if ($description === null) {
                continue;
            }
            if ($description instanceof external_single_structure) {
                foreach ($description->keys as $key => $child) {
                    self::walk($child, $section . ': ' . $key, true, '', $errors, $hints);
                }
            } else {
                self::walk($description, $section, false, '', $errors, $hints);
            }
        }
        return [$errors, $hints];
    }

    /**
     * Check one key and its children.
     *
     * @param external_description $description Description.
     * @param string $path Path for the message.
     * @param bool $named Whether the description belongs to a named key.
     * @param string $listdesc Description of the enclosing list, which also describes a value in it.
     * @param array $errors Errors so far.
     * @param array $hints Hints so far.
     * @return void
     */
    private static function walk(
        external_description $description,
        string $path,
        bool $named,
        string $listdesc,
        array &$errors,
        array &$hints
    ): void {
        $desc = trim((string) $description->desc);
        if ($description instanceof external_multiple_structure) {
            if ($named && $desc === '' && trim((string) $description->content->desc) === '') {
                $hints[] = ['code' => self::HINT_STRUCTURE, 'path' => $path];
            }
            self::walk($description->content, $path . '[]', false, $desc, $errors, $hints);
            return;
        }
        if ($description instanceof external_single_structure) {
            if ($named && $desc === '') {
                $hints[] = ['code' => self::HINT_STRUCTURE, 'path' => $path];
            }
            foreach ($description->keys as $key => $child) {
                self::walk($child, $path . '.' . $key, true, '', $errors, $hints);
            }
            return;
        }
        if ($desc === '' && $listdesc === '') {
            $errors[] = ['code' => self::ISSUE_VALUE, 'path' => $path];
        }
    }
}
