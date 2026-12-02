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

use tool_ltqapidocs\tests\fixtures\deprecated_function;
use tool_ltqapidocs\tests\fixtures\undocumented_function;

use function tool_ltqapidocs\tests\fixtures\tool_ltqapidocs_fixture_record;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fixture_functions.php');

/**
 * Tests of the OpenAPI 3.1 document, the extensions and the translation of the core descriptions (US-E17-011 AK1, AK3).
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(openapi::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(describer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class openapi_test extends \advanced_testcase {
    /**
     * Reset the overrides.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Resolve a local reference of the document.
     *
     * @param array $document Document.
     * @param string $ref Reference, for example #/components/schemas/x.
     * @return array
     */
    private function resolve(array $document, string $ref): array {
        $this->assertStringStartsWith('#/', $ref);
        $node = $document;
        foreach (explode('/', substr($ref, 2)) as $part) {
            $part = str_replace(['~1', '~0'], ['/', '~'], $part);
            $this->assertArrayHasKey($part, $node, $ref);
            $node = $node[$part];
        }
        return $node;
    }

    /**
     * The document has the required structure of OpenAPI 3.1: version, info with title, version and licence, servers,
     * paths with one POST operation per function, resolvable references and the security scheme of the token.
     */
    public function test_document_structure(): void {
        global $CFG;
        $this->resetAfterTest();
        $functions = catalogue::functions();
        $document = json_decode(openapi::to_json(openapi::build($functions)), true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error());

        $this->assertSame('3.1.0', $document['openapi']);
        $this->assertNotSame('', $document['info']['title']);
        $this->assertSame(compat::plugin_release('tool_ltqapidocs'), $document['info']['version']);
        $this->assertSame('Apache-2.0', $document['info']['license']['identifier']);
        $this->assertSame(rtrim($CFG->wwwroot, '/'), $document['servers'][0]['url']);
        $this->assertSame([['wstoken' => []]], $document['security']);
        $this->assertSame('apiKey', $document['components']['securitySchemes']['wstoken']['type']);
        $this->assertSame('wstoken', $document['components']['securitySchemes']['wstoken']['name']);

        $this->assertCount(count($functions), $document['paths']);
        $operationids = [];
        $tags = array_column($document['tags'], 'name');
        foreach ($functions as $function) {
            $key = '/webservice/rest/server.php#' . $function->name;
            $this->assertArrayHasKey($key, $document['paths']);
            $this->assertSame(['post'], array_keys($document['paths'][$key]));
            $operation = $document['paths'][$key]['post'];
            $operationids[] = $operation['operationId'];
            $this->assertSame($function->name, $operation['operationId']);
            $this->assertNotSame('', $operation['summary']);
            $this->assertNotSame('', $operation['description']);
            $this->assertSame([$function->component], $operation['tags']);
            $this->assertContains($function->component, $tags);
            foreach (['x-ltq-since', 'x-ltq-deprecated', 'x-ltq-feature', 'x-ltq-personal-data'] as $extension) {
                $this->assertArrayHasKey($extension, $operation);
            }
            $this->assertArrayHasKey('200', $operation['responses']);
            $this->assertArrayHasKey('403', $operation['responses']);
            $this->assertTrue($operation['requestBody']['required']);
            $content = $operation['requestBody']['content']['application/x-www-form-urlencoded'];
            $request = $this->resolve($document, $content['schema']['$ref']);
            $this->assertSame($function->name, $request['properties']['wsfunction']['const']);
            $this->assertContains('wsfunction', $request['required']);
            foreach ($content['encoding'] ?? [] as $property => $encoding) {
                $this->assertArrayHasKey($property, $request['properties']);
                $this->assertSame('deepObject', $encoding['style']);
            }
            foreach ($operation['responses']['200']['content']['application/json']['schema']['oneOf'] as $schema) {
                $this->assertNotEmpty($this->resolve($document, $schema['$ref']));
            }
        }
        $this->assertSame(count($operationids), count(array_unique($operationids)));
        $sortedtags = $tags;
        sort($sortedtags, SORT_STRING);
        $this->assertSame($sortedtags, $tags);
    }

    /**
     * The extensions of the own function come from db/services.php; those of other components from the release, the
     * control console and the privacy provider.
     */
    public function test_extensions(): void {
        $this->resetAfterTest();
        $document = openapi::build(catalogue::functions(catalogue::records('tool_ltqapidocs')));
        $operation = $document['paths']['/webservice/rest/server.php#tool_ltqapidocs_get_openapi']['post'];
        $this->assertSame('0.1.0', $operation['x-ltq-since']);
        $this->assertFalse($operation['x-ltq-deprecated']);
        $this->assertArrayNotHasKey('deprecated', $operation);
        $this->assertSame('tool_ltqapidocs', $operation['x-ltq-feature']);
        $this->assertFalse($operation['x-ltq-personal-data']);
        $this->assertSame('read', $operation['x-ltq-type']);
        $this->assertSame(['tool/ltqapidocs:view'], $operation['x-ltq-capabilities']);
        $this->assertTrue($operation['x-ltq-ajax']);
        $this->assertTrue($operation['x-ltq-login-required']);
        $this->assertSame([], $operation['x-ltq-services']);

        $records = [tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_bare', undocumented_function::class)];
        compat::override_for_testing(['componentfeature:tool_ltqapidocs' => 'tool_ltqapidocs:sub']);
        [$bare] = catalogue::functions($records);
        $this->assertSame('tool_ltqapidocs:sub', $bare->feature);
        $this->assertFalse($bare->featuredeclared);
        $this->assertContains(['code' => describer::HINT_FEATURE, 'path' => 'tool_ltqapidocs:sub'], $bare->hints);
        compat::override_for_testing(null);
        $this->assertFalse(compat::component_personal_data('tool_ltqapidocs'));
        $this->assertNull(compat::component_personal_data('tool_doesnotexist'));
        $this->assertNull(compat::component_feature('local_ltqconsole'));

        // A second plugin of the suite with declared keys: only where it is installed (the CI entry with 5.3 and
        // PostgreSQL installs all plugins of the suite; the other entries only this plugin).
        if (\core_component::get_component_directory('tool_ltqexport') !== null) {
            compat::override_for_testing([
                'release:tool_ltqexport' => '9.9.9',
                'componentfeature:tool_ltqexport' => 'tool_ltqexport:sub',
                'personaldata:tool_ltqexport' => true,
            ]);
            $functions = catalogue::functions(catalogue::records('tool_ltqexport'));
            $this->assertNotEmpty($functions);
            foreach ($functions as $function) {
                $this->assertSame('9.9.9', $function->since);
                // The functions of tool_ltqexport declare their key (ltqfeature): it wins over the key of the component.
                $this->assertSame('tool_ltqexport', $function->feature);
                $this->assertTrue($function->featuredeclared);
                $this->assertTrue($function->personaldata);
                $this->assertNotContains(describer::HINT_FEATURE, array_column($function->hints, 'code'));
            }
            compat::override_for_testing(null);
            $this->assertSame('tool_ltqexport', compat::component_feature('tool_ltqexport'));
            $this->assertTrue(compat::component_personal_data('tool_ltqexport'));
        }
    }

    /**
     * With several feature keys of a component, the key of a function that does not name it is not guessed: null and
     * a hint. Only a function that declares its key promises the error featuredisabled.
     */
    public function test_ambiguous_feature(): void {
        $this->resetAfterTest();
        $records = [tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_bare', undocumented_function::class)];
        compat::override_for_testing(['componentfeatures:tool_ltqapidocs' => ['tool_ltqapidocs', 'tool_ltqapidocs:other']]);
        [$bare] = catalogue::functions($records);
        $this->assertNull($bare->feature);
        $this->assertContains(
            ['code' => describer::HINT_AMBIGUOUSFEATURE, 'path' => 'tool_ltqapidocs, tool_ltqapidocs:other'],
            $bare->hints
        );
        $operation = openapi::build([$bare])['paths']['/webservice/rest/server.php#tool_ltqapidocs_fixture_bare']['post'];
        $this->assertNull($operation['x-ltq-feature']);
        $this->assertStringNotContainsString('featuredisabled', $operation['description']);

        compat::override_for_testing(['componentfeatures:tool_ltqapidocs' => ['tool_ltqapidocs']]);
        [$bare] = catalogue::functions($records);
        $this->assertSame('tool_ltqapidocs', $bare->feature);
        $operation = openapi::build([$bare])['paths']['/webservice/rest/server.php#tool_ltqapidocs_fixture_bare']['post'];
        $this->assertStringContainsString('does not declare how it behaves', $operation['description']);
        $this->assertStringNotContainsString('featuredisabled', $operation['description']);
        $this->assertNotContains(describer::HINT_AMBIGUOUSFEATURE, array_column($bare->hints, 'code'));

        compat::override_for_testing(null);
        [$own] = catalogue::functions(catalogue::records('tool_ltqapidocs'));
        $this->assertTrue($own->featuredeclared);
        $operation = openapi::build([$own])['paths']['/webservice/rest/server.php#tool_ltqapidocs_get_openapi']['post'];
        $this->assertStringContainsString('answers with the error code featuredisabled', $operation['description']);
    }

    /**
     * A function deprecated in the core is marked as deprecated, with since, replacement and earliest removal from the
     * suite metadata (AK3); without metadata it gets a hint.
     */
    public function test_deprecated(): void {
        $this->resetAfterTest();
        $records = [
            tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_old', deprecated_function::class),
            tool_ltqapidocs_fixture_record('tool_ltqapidocs_fixture_bare', undocumented_function::class),
        ];
        $functions = catalogue::functions($records);
        [$bare, $old] = $functions;
        $this->assertTrue($old->deprecated);
        $this->assertSame(
            ['since' => '0.2.0', 'replacedBy' => 'tool_ltqapidocs_fixture_v2', 'removalNotBefore' => '2.0.0'],
            $old->deprecation
        );
        $this->assertSame('0.1.0', $old->since);
        $this->assertTrue($old->personaldata);
        $this->assertSame(['tool/ltqapidocs:view', 'moodle/site:config'], $old->capabilities);
        $this->assertNotContains(describer::HINT_DEPRECATED, array_column($old->hints, 'code'));
        $this->assertContains(describer::HINT_DEPRECATED, array_column($bare->hints, 'code'));

        $document = openapi::build($functions);
        $operation = $document['paths']['/webservice/rest/server.php#tool_ltqapidocs_fixture_old']['post'];
        $this->assertTrue($operation['deprecated']);
        $this->assertSame($old->deprecation, $operation['x-ltq-deprecated']);
        $this->assertStringContainsString(
            'Deprecated since 0.2.0, use tool_ltqapidocs_fixture_v2, not removed before 2.0.0.',
            $operation['description']
        );
        $this->assertSame(
            ['type' => 'null', 'description' => 'No return value.'],
            $document['components']['schemas']['tool_ltqapidocs_fixture_bare_returns']
        );
    }

    /**
     * Parameters and return values become JSON Schema with types, defaults, required keys, closed objects, lists and,
     * only for return values, null.
     */
    public function test_schema_mapping(): void {
        $this->resetAfterTest();
        $function = catalogue::describe(tool_ltqapidocs_fixture_record(
            'tool_ltqapidocs_fixture_old',
            deprecated_function::class
        ));
        $document = openapi::build([$function]);
        $request = $document['components']['schemas']['tool_ltqapidocs_fixture_old_request'];
        $this->assertSame(['wsfunction', 'courseid'], $request['required']);
        $this->assertFalse($request['additionalProperties']);
        $this->assertSame(
            ['type' => 'integer', 'description' => 'Course id', 'x-ltq-param-type' => 'int'],
            $request['properties']['courseid']
        );
        $this->assertSame(false, $request['properties']['withusers']['default']);
        $this->assertSame('boolean', $request['properties']['withusers']['type']);
        $this->assertSame('object', $request['properties']['filter']['type']);
        $this->assertArrayNotHasKey('required', $request['properties']['filter']);
        $this->assertSame('array', $request['properties']['ids']['type']);
        $this->assertSame('integer', $request['properties']['ids']['items']['type']);
        $operation = $document['paths']['/webservice/rest/server.php#tool_ltqapidocs_fixture_old']['post'];
        $encoding = $operation['requestBody']['content']['application/x-www-form-urlencoded']['encoding'];
        $this->assertSame(['filter', 'ids'], array_keys($encoding));

        $returns = $document['components']['schemas']['tool_ltqapidocs_fixture_old_returns'];
        $this->assertSame(['total', 'users'], $returns['required']);
        $this->assertSame(['integer', 'null'], $returns['properties']['total']['type']);
        $user = $returns['properties']['users']['items'];
        $this->assertSame(['id'], $user['required']);
        $this->assertSame(['number', 'null'], $user['properties']['grade']['type']);
        $this->assertFalse($user['additionalProperties']);

        $rows = describer::rows($function->parameters, false);
        $this->assertSame(['courseid', 'withusers', 'filter', 'filter.name', 'ids'], array_column($rows, 'name'));
        $this->assertSame('false', $rows[1]['default']);
        $this->assertSame(1, $rows[3]['depth']);
        $this->assertSame('list of integer', $rows[4]['type']);
        $this->assertSame(
            ['total', 'users', 'users[].id', 'users[].grade'],
            array_column(describer::rows($function->returns, true), 'name')
        );
        $this->assertSame([], describer::rows(null, true));
    }

    /**
     * Missing descriptions are errors (undocumented function), a list or object without description only a hint; a
     * value in a described list needs no description of its own.
     */
    public function test_check(): void {
        $this->resetAfterTest();
        $bare = catalogue::describe(tool_ltqapidocs_fixture_record(
            'tool_ltqapidocs_fixture_bare',
            undocumented_function::class
        ));
        $this->assertSame([
            ['code' => describer::ISSUE_NODESCRIPTION, 'path' => ''],
            ['code' => describer::ISSUE_VALUE, 'path' => 'parameters: id'],
        ], $bare->errors);
        $this->assertContains(['code' => describer::HINT_STRUCTURE, 'path' => 'parameters: items'], $bare->hints);
        $this->assertSame(1, catalogue::count_undocumented([$bare]));
        $this->assertSame('Value without description: parameters: id', catalogue::issue_message($bare->errors[1]));

        $old = catalogue::describe(tool_ltqapidocs_fixture_record(
            'tool_ltqapidocs_fixture_old',
            deprecated_function::class
        ));
        $this->assertSame([['code' => describer::ISSUE_NODESCRIPTION, 'path' => '']], $old->errors);

        $broken = catalogue::describe(tool_ltqapidocs_fixture_record(
            'tool_ltqapidocs_fixture_broken',
            '\\tool_ltqapidocs\\tests\\fixtures\\missing_class'
        ));
        $this->assertSame(describer::ISSUE_INVALID, $broken->errors[0]['code']);
        $this->assertStringNotContainsString(
            \core_component::get_component_directory('tool_ltqapidocs'),
            $broken->errors[0]['path']
        );
        $document = openapi::build([$broken]);
        $this->assertSame([], (array) $document['paths']);
        $this->assertSame('tool_ltqapidocs', $document['tags'][0]['name']);
    }

    /**
     * Same code and site give the same bytes; the suite version from the platform becomes the document version.
     */
    public function test_deterministic_and_version(): void {
        $this->resetAfterTest();
        $first = openapi::to_json(openapi::build(catalogue::functions()));
        $this->assertSame($first, openapi::to_json(openapi::build(catalogue::functions())));
        set_config('suiteversion', '2027.1', 'tool_ltqmetrics');
        $this->assertSame('2027.1', openapi::build([])['info']['version']);
        set_config('suiteversion', '<b>', 'tool_ltqmetrics');
        $this->assertSame(compat::plugin_release('tool_ltqapidocs'), openapi::build([])['info']['version']);
    }

    /**
     * The search finds functions by name, component and description, case-insensitive.
     */
    public function test_filter(): void {
        $this->resetAfterTest();
        $functions = catalogue::functions();
        $this->assertSame($functions, catalogue::filter($functions, ''));
        $found = catalogue::filter($functions, 'OPENAPI');
        $this->assertContains('tool_ltqapidocs_get_openapi', array_column($found, 'name'));
        $this->assertSame([], catalogue::filter($functions, 'no function has this text'));
        $this->assertTrue(catalogue::is_suite_component('local_ltqconsole'));
        $this->assertTrue(catalogue::is_suite_component('theme_ltq'));
        $this->assertFalse(catalogue::is_suite_component('core_course'));
        $this->assertFalse(catalogue::is_suite_component('mod_forum'));
    }
}
