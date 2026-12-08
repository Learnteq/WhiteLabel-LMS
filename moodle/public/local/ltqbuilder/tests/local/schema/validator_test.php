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

namespace local_ltqbuilder\local\schema;

/**
 * Tests of the JSON Schema validator.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(validator::class)]
final class validator_test extends \basic_testcase {
    /**
     * Decode JSON as the builder does (objects as stdClass).
     *
     * @param string $json JSON.
     * @return mixed
     */
    private static function json(string $json): mixed {
        return json_decode($json, false, 64, JSON_THROW_ON_ERROR);
    }

    /**
     * Keywords of the subset with a valid and an invalid instance each.
     *
     * @return array
     */
    public static function keyword_provider(): array {
        return [
            'type object' => [['type' => 'object'], '{}', '[]', 'type'],
            'type array' => [['type' => 'array'], '[1]', '{"a":1}', 'type'],
            'type integer accepts 2.0' => [['type' => 'integer'], '2.0', '2.5', 'type'],
            'type number' => [['type' => 'number'], '2.5', '"2"', 'type'],
            'type string' => [['type' => 'string'], '"a"', '1', 'type'],
            'type boolean' => [['type' => 'boolean'], 'false', '0', 'type'],
            'type list' => [['type' => ['string', 'null']], 'null', 'true', 'type'],
            'enum' => [['enum' => ['a', 1]], '1.0', '"b"', 'enum'],
            'const' => [['const' => 'x'], '"x"', '"y"', 'const'],
            'required' => [['type' => 'object', 'required' => ['a']], '{"a":0}', '{"b":0}', 'required'],
            'additionalProperties false' => [
                ['type' => 'object', 'properties' => ['a' => true], 'additionalProperties' => false], '{"a":1}', '{"a":1,"b":2}',
                'additionalProperties',
            ],
            'additionalProperties schema' => [
                ['type' => 'object', 'additionalProperties' => ['type' => 'integer']], '{"a":1}', '{"a":"1"}', 'type',
            ],
            'properties' => [['properties' => ['a' => ['type' => 'string']]], '{"a":"x"}', '{"a":1}', 'type'],
            'items' => [['items' => ['type' => 'integer']], '[1,2]', '[1,"2"]', 'type'],
            'minItems' => [['minItems' => 2], '[1,2]', '[1]', 'minItems'],
            'maxItems' => [['maxItems' => 1], '[1]', '[1,2]', 'maxItems'],
            'uniqueItems' => [['uniqueItems' => true], '[1,2]', '[1,1]', 'uniqueItems'],
            'minLength counts characters' => [['minLength' => 2], '"äö"', '"ä"', 'minLength'],
            'maxLength' => [['maxLength' => 2], '"ab"', '"abc"', 'maxLength'],
            'pattern' => [['pattern' => '^[a-z]+$'], '"abc"', '"ab1"', 'pattern'],
            'pattern with slash' => [['pattern' => '^/x$'], '"/x"', '"x"', 'pattern'],
            'pattern with escaped slash' => [['pattern' => '^a\\/b$'], '"a/b"', '"ab"', 'pattern'],
            'pattern end before final newline' => [['pattern' => '^[a-z]+$'], '"abc"', '"abc\\n"', 'pattern'],
            'pattern not anchored' => [['pattern' => '[0-9]'], '"a1b"', '"ab"', 'pattern'],
            'minimum' => [['minimum' => 1], '1', '0', 'minimum'],
            'maximum' => [['maximum' => 1], '1', '2', 'maximum'],
            'format uuid' => [['format' => 'uuid'], '"6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11"', '"6f1c0a52"', 'format'],
            'format uuid with final newline' => [
                ['format' => 'uuid'],
                '"6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11"',
                '"6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11\\n"',
                'format',
            ],
            'false schema' => [['properties' => ['a' => false]], '{}', '{"a":1}', 'false'],
        ];
    }

    /**
     * Every supported keyword accepts a valid and rejects an invalid instance.
     *
     * @param array $schema Schema.
     * @param string $valid Valid instance as JSON.
     * @param string $invalid Invalid instance as JSON.
     * @param string $keyword Keyword reported for the invalid instance.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('keyword_provider')]
    public function test_keywords(array $schema, string $valid, string $invalid, string $keyword): void {
        $validator = new validator($schema);
        $this->assertSame([], $validator->validate(self::json($valid)));
        $errors = $validator->validate(self::json($invalid));
        $this->assertNotEmpty($errors);
        $this->assertSame($keyword, $errors[0]['keyword']);
    }

    public function test_ref_and_pointer(): void {
        $validator = new validator([
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'properties' => ['list' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/item']]],
            '$defs' => ['item' => ['type' => 'object', 'required' => ['a/b'], 'properties' => ['a/b' => ['type' => 'string']]]],
        ]);
        $this->assertTrue($validator->is_valid(self::json('{"list":[{"a/b":"x"}]}')));
        $errors = $validator->validate(self::json('{"list":[{"a/b":"x"},{"a/b":1}]}'), '/root');
        $this->assertCount(1, $errors);
        $this->assertSame('/root/list/1/a~1b', $errors[0]['path']);
    }

    public function test_invalid_pattern_is_rejected(): void {
        $this->expectException(\coding_exception::class);
        new validator(['type' => 'string', 'pattern' => '([a-z']);
    }

    public function test_pattern_with_delimiter_character_is_rejected(): void {
        $this->expectException(\coding_exception::class);
        new validator(['type' => 'string', 'pattern' => "a\x01b"]);
    }

    public function test_unsupported_keyword_is_rejected(): void {
        $this->expectException(\coding_exception::class);
        $this->expectExceptionMessage('oneOf');
        new validator(['properties' => ['a' => ['oneOf' => [['type' => 'string']]]]]);
    }

    public function test_remote_ref_is_rejected(): void {
        $this->expectException(\coding_exception::class);
        new validator(['$ref' => 'https://example.org/schema.json']);
    }

    public function test_page_schema_file_uses_supported_keywords_only(): void {
        global $CFG;
        $validator = validator::from_file($CFG->dirroot . '/local/ltqbuilder/schema/ltq-page-1.0.0.schema.json');
        $this->assertFalse($validator->is_valid(self::json('{}')));
    }
}
