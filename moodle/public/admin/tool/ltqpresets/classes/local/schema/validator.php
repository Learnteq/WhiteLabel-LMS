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

namespace tool_ltqpresets\local\schema;

/**
 * Validator for the subset of JSON Schema 2020-12 that the preset schema uses.
 *
 * Instances are decoded with json_decode() without the associative flag, so objects are stdClass and arrays are
 * lists. Supported keywords: type, enum, const, required, properties, additionalProperties, items, minItems,
 * maxItems, uniqueItems, minLength, maxLength, pattern, minimum, maximum, format (uuid), $ref to local $defs.
 * Annotations ($schema, $id, $comment, title, description, default, examples, contentMediaType) are ignored; the
 * keyword contentMediaType is accepted for compatibility with the builder schemas. Any other keyword
 * is rejected as a coding error, so a schema can never rely on a keyword that is silently not checked.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class validator {
    /** @var string[] Keywords that are checked. */
    private const ASSERTIONS = [
        'type', 'enum', 'const', 'required', 'properties', 'additionalProperties', 'items', 'minItems', 'maxItems',
        'uniqueItems', 'minLength', 'maxLength', 'pattern', 'minimum', 'maximum', 'format', '$ref', '$defs',
    ];

    /** @var string[] Keywords that carry no assertion. */
    private const ANNOTATIONS = ['$schema', '$id', '$comment', 'title', 'description', 'default', 'examples',
        'contentMediaType'];

    /** @var string Pattern of a UUID (any version, lower or upper case); D keeps $ from matching before a final newline. */
    public const UUID_PATTERN = '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/D';

    /** @var string Delimiter of compiled patterns, a control character that schema patterns do not contain. */
    private const DELIMITER = "\x01";

    /** @var array Root schema, used to resolve $ref. */
    private array $root;

    /** @var array[] Errors of the last run, each with path, keyword and message. */
    private array $errors = [];

    /**
     * Constructor.
     *
     * @param array $schema Schema as associative array (decoded JSON).
     * @throws \coding_exception If the schema uses an unsupported keyword.
     */
    public function __construct(array $schema) {
        self::assert_supported($schema, '#');
        $this->root = $schema;
    }

    /**
     * Load a schema from a JSON file.
     *
     * @param string $file Absolute path.
     * @return self
     */
    public static function from_file(string $file): self {
        $schema = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        return new self($schema);
    }

    /**
     * Validate an instance.
     *
     * @param mixed $instance Decoded JSON (stdClass for objects).
     * @param string $path JSON pointer of the instance, used as prefix in error paths.
     * @return array[] Errors with keys path, keyword, message and params. Empty if valid.
     */
    public function validate(mixed $instance, string $path = ''): array {
        $this->errors = [];
        $this->check($this->root, $instance, $path);
        return $this->errors;
    }

    /**
     * Whether an instance is valid.
     *
     * @param mixed $instance Decoded JSON.
     * @return bool
     */
    public function is_valid(mixed $instance): bool {
        return $this->validate($instance) === [];
    }

    /**
     * Reject keywords this validator does not implement.
     *
     * @param mixed $schema Schema or sub-schema.
     * @param string $where Location for the message.
     * @return void
     * @throws \coding_exception
     */
    private static function assert_supported(mixed $schema, string $where): void {
        if (is_bool($schema)) {
            return;
        }
        if (!is_array($schema)) {
            throw new \coding_exception("Invalid schema at {$where}");
        }
        foreach ($schema as $keyword => $value) {
            if (in_array($keyword, self::ANNOTATIONS, true)) {
                continue;
            }
            if (!in_array($keyword, self::ASSERTIONS, true)) {
                throw new \coding_exception("Unsupported schema keyword '{$keyword}' at {$where}");
            }
            if ($keyword === 'properties' || $keyword === '$defs') {
                foreach ($value as $name => $sub) {
                    self::assert_supported($sub, "{$where}/{$keyword}/{$name}");
                }
            } else if ($keyword === 'items' || $keyword === 'additionalProperties') {
                self::assert_supported($value, "{$where}/{$keyword}");
            } else if ($keyword === '$ref' && !preg_match('~^#/\$defs/[A-Za-z0-9_]+$~D', (string) $value)) {
                throw new \coding_exception("Only local references to \$defs are supported at {$where}");
            } else if ($keyword === 'pattern' && self::match_pattern((string) $value, '') === null) {
                throw new \coding_exception("Invalid pattern at {$where}");
            }
        }
    }

    /**
     * Check an instance against a (sub-)schema and collect errors.
     *
     * @param array|bool $schema Schema.
     * @param mixed $value Instance.
     * @param string $path JSON pointer of the instance.
     * @return void
     */
    private function check(array|bool $schema, mixed $value, string $path): void {
        if ($schema === true) {
            return;
        }
        if ($schema === false) {
            $this->error($path, 'false', 'No value is allowed here.');
            return;
        }
        if (isset($schema['$ref'])) {
            $name = substr($schema['$ref'], strlen('#/$defs/'));
            if (!isset($this->root['$defs'][$name])) {
                throw new \coding_exception("Unresolved reference {$schema['$ref']}");
            }
            $this->check($this->root['$defs'][$name], $value, $path);
        }
        if (isset($schema['type']) && !$this->matches_type($schema['type'], $value)) {
            $types = implode(', ', (array) $schema['type']);
            $this->error($path, 'type', "Expected {$types}, got " . self::type_of($value) . '.', [
                'expected' => $types,
                'actual' => self::type_of($value),
            ]);
            return;
        }
        if (array_key_exists('enum', $schema) && !$this->in_enum($schema['enum'], $value)) {
            $allowed = implode(', ', array_map(fn($v) => json_encode($v), $schema['enum']));
            $this->error($path, 'enum', "Value must be one of {$allowed}.", ['allowed' => $allowed]);
        }
        if (array_key_exists('const', $schema) && !self::equal($schema['const'], $value)) {
            $this->error($path, 'const', 'Value must be ' . json_encode($schema['const']) . '.', [
                'allowed' => json_encode($schema['const']),
            ]);
        }
        if (is_string($value)) {
            $this->check_string($schema, $value, $path);
        } else if (is_int($value) || is_float($value)) {
            $this->check_number($schema, $value, $path);
        } else if (is_array($value)) {
            $this->check_array($schema, $value, $path);
        } else if ($value instanceof \stdClass) {
            $this->check_object($schema, $value, $path);
        }
    }

    /**
     * String keywords.
     *
     * @param array $schema Schema.
     * @param string $value Instance.
     * @param string $path JSON pointer.
     * @return void
     */
    private function check_string(array $schema, string $value, string $path): void {
        $length = \core_text::strlen($value);
        if (isset($schema['minLength']) && $length < $schema['minLength']) {
            $this->error($path, 'minLength', "Text must have at least {$schema['minLength']} characters.", [
                'limit' => $schema['minLength'],
            ]);
        }
        if (isset($schema['maxLength']) && $length > $schema['maxLength']) {
            $this->error($path, 'maxLength', "Text must have at most {$schema['maxLength']} characters.", [
                'limit' => $schema['maxLength'],
            ]);
        }
        if (isset($schema['pattern'])) {
            $match = self::match_pattern((string) $schema['pattern'], $value);
            if ($match === null) {
                // A pattern that does not compile is a defect of the schema; the value is refused.
                $this->error($path, 'pattern', "The pattern {$schema['pattern']} of the schema is invalid.", [
                    'pattern' => $schema['pattern'],
                ]);
            } else if (!$match) {
                $this->error($path, 'pattern', "Text does not match the pattern {$schema['pattern']}.", [
                    'pattern' => $schema['pattern'],
                ]);
            }
        }
        if (($schema['format'] ?? '') === 'uuid' && !preg_match(self::UUID_PATTERN, $value)) {
            $this->error($path, 'format', 'Value must be a UUID.', ['format' => 'uuid']);
        }
    }

    /**
     * Number keywords.
     *
     * @param array $schema Schema.
     * @param int|float $value Instance.
     * @param string $path JSON pointer.
     * @return void
     */
    private function check_number(array $schema, int|float $value, string $path): void {
        if (isset($schema['minimum']) && $value < $schema['minimum']) {
            $this->error($path, 'minimum', "Value must be at least {$schema['minimum']}.", ['limit' => $schema['minimum']]);
        }
        if (isset($schema['maximum']) && $value > $schema['maximum']) {
            $this->error($path, 'maximum', "Value must be at most {$schema['maximum']}.", ['limit' => $schema['maximum']]);
        }
    }

    /**
     * Array keywords.
     *
     * @param array $schema Schema.
     * @param array $value Instance.
     * @param string $path JSON pointer.
     * @return void
     */
    private function check_array(array $schema, array $value, string $path): void {
        $count = count($value);
        if (isset($schema['minItems']) && $count < $schema['minItems']) {
            $this->error($path, 'minItems', "At least {$schema['minItems']} entries are required.", [
                'limit' => $schema['minItems'],
            ]);
        }
        if (isset($schema['maxItems']) && $count > $schema['maxItems']) {
            $this->error($path, 'maxItems', "At most {$schema['maxItems']} entries are allowed.", [
                'limit' => $schema['maxItems'],
            ]);
        }
        if (!empty($schema['uniqueItems'])) {
            $seen = [];
            foreach ($value as $item) {
                $key = json_encode($item);
                if (isset($seen[$key])) {
                    $this->error($path, 'uniqueItems', 'Entries must be unique.');
                    break;
                }
                $seen[$key] = true;
            }
        }
        if (array_key_exists('items', $schema)) {
            foreach ($value as $index => $item) {
                $this->check($schema['items'], $item, $path . '/' . $index);
            }
        }
    }

    /**
     * Object keywords.
     *
     * @param array $schema Schema.
     * @param \stdClass $value Instance.
     * @param string $path JSON pointer.
     * @return void
     */
    private function check_object(array $schema, \stdClass $value, string $path): void {
        $properties = get_object_vars($value);
        foreach ($schema['required'] ?? [] as $name) {
            if (!array_key_exists($name, $properties)) {
                $this->error($path . '/' . self::escape($name), 'required', "The property {$name} is required.", [
                    'property' => $name,
                ]);
            }
        }
        $defined = $schema['properties'] ?? [];
        foreach ($properties as $name => $item) {
            $itempath = $path . '/' . self::escape((string) $name);
            if (array_key_exists($name, $defined)) {
                $this->check($defined[$name], $item, $itempath);
            } else if (array_key_exists('additionalProperties', $schema)) {
                if ($schema['additionalProperties'] === false) {
                    $this->error($itempath, 'additionalProperties', "The property {$name} is not allowed.", [
                        'property' => (string) $name,
                    ]);
                } else {
                    $this->check($schema['additionalProperties'], $item, $itempath);
                }
            }
        }
    }

    /**
     * Match a value against a schema pattern with the semantics of ECMA-262 that JSON Schema 2020-12 uses.
     *
     * The pattern is not anchored implicitly. The modifier D keeps $ from matching before a final newline, u treats
     * pattern and value as UTF-8. The delimiter is a control character, so slashes in the pattern need no escaping.
     *
     * @param string $pattern Pattern of the schema.
     * @param string $value Value.
     * @return bool|null Whether the value matches, null if the pattern does not compile or the value is no UTF-8.
     */
    private static function match_pattern(string $pattern, string $value): ?bool {
        if (str_contains($pattern, self::DELIMITER)) {
            return null;
        }
        $result = @preg_match(self::DELIMITER . $pattern . self::DELIMITER . 'uD', $value);
        return $result === false ? null : $result === 1;
    }

    /**
     * Whether a value matches one of the given JSON types.
     *
     * @param string|array $types Type name or list of names.
     * @param mixed $value Instance.
     * @return bool
     */
    private function matches_type(string|array $types, mixed $value): bool {
        foreach ((array) $types as $type) {
            $ok = match ($type) {
                'object' => $value instanceof \stdClass,
                'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                'number' => is_int($value) || is_float($value),
                'integer' => is_int($value) || (is_float($value) && is_finite($value) && floor($value) === $value),
                default => throw new \coding_exception("Unknown type {$type}"),
            };
            if ($ok) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a value is one of the enumerated values.
     *
     * @param array $enum Allowed values.
     * @param mixed $value Instance.
     * @return bool
     */
    private function in_enum(array $enum, mixed $value): bool {
        foreach ($enum as $allowed) {
            if (self::equal($allowed, $value)) {
                return true;
            }
        }
        return false;
    }

    /**
     * JSON equality of two values (1 and 1.0 are equal, objects compare by content).
     *
     * @param mixed $a First value.
     * @param mixed $b Second value.
     * @return bool
     */
    private static function equal(mixed $a, mixed $b): bool {
        if ((is_int($a) || is_float($a)) && (is_int($b) || is_float($b))) {
            return $a == $b;
        }
        return json_encode($a) === json_encode($b);
    }

    /**
     * JSON type name of a value, for messages.
     *
     * @param mixed $value Instance.
     * @return string
     */
    private static function type_of(mixed $value): string {
        return match (true) {
            $value instanceof \stdClass => 'object',
            is_array($value) => 'array',
            is_string($value) => 'string',
            is_bool($value) => 'boolean',
            $value === null => 'null',
            is_int($value) => 'integer',
            default => 'number',
        };
    }

    /**
     * Escape a property name for a JSON pointer (RFC 6901).
     *
     * @param string $name Property name.
     * @return string
     */
    private static function escape(string $name): string {
        return str_replace(['~', '/'], ['~0', '~1'], $name);
    }

    /**
     * Record an error.
     *
     * @param string $path JSON pointer.
     * @param string $keyword Failing keyword.
     * @param string $message English message for developers and logs.
     * @param array $params Parameters for localised messages, for example limit, allowed, expected or property.
     * @return void
     */
    private function error(string $path, string $keyword, string $message, array $params = []): void {
        $this->errors[] = [
            'path' => $path === '' ? '/' : $path,
            'keyword' => $keyword,
            'message' => $message,
            'params' => $params,
        ];
    }
}
