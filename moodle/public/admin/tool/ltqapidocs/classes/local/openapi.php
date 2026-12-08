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

use core_external\external_multiple_structure;
use core_external\external_single_structure;

/**
 * OpenAPI 3.1 document of the web services of the suite (07, section 6.3; US-E17-011 AK1, AK3).
 *
 * Every function is one POST operation of the REST protocol of the core. Because the REST server takes the function
 * from the field wsfunction, the path key of an operation is the address of the server with the function name as
 * fragment (/webservice/rest/server.php#name): the fragment is never sent, the request body carries wsfunction as a
 * constant. Extensions: x-ltq-since, x-ltq-deprecated, x-ltq-feature and x-ltq-personal-data, plus the component,
 * type, capabilities, AJAX use, login and services of the core definition. The document is deterministic: the same
 * code and the same site give the same bytes.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class openapi {
    /** @var string Version of OpenAPI. */
    public const VERSION = '3.1.0';

    /** @var string Address of the REST server relative to the site. */
    public const REST_PATH = '/webservice/rest/server.php';

    /** @var string Licence of the generated description (OP-5, ADR-0024 decision 5). */
    public const LICENSE = 'Apache-2.0';

    /**
     * Build the document.
     *
     * @param \stdClass[] $functions Functions from catalogue::functions().
     * @return array
     */
    public static function build(array $functions): array {
        global $CFG;
        $paths = [];
        $schemas = [
            'MoodleException' => self::exception_schema(),
        ];
        $tags = [];
        foreach ($functions as $function) {
            if (!isset($tags[$function->component])) {
                $tags[$function->component] = [
                    'name' => $function->component,
                    'description' => self::component_name($function->component),
                ];
            }
            if ($function->parameters === null) {
                continue;
            }
            $schemas[$function->name . '_request'] = self::request_schema($function);
            $schemas[$function->name . '_returns'] = $function->returns === null
                ? ['type' => 'null', 'description' => 'No return value.']
                : describer::schema($function->returns, true);
            $paths[self::REST_PATH . '#' . $function->name] = ['post' => self::operation($function)];
        }
        ksort($paths, SORT_STRING);
        ksort($schemas, SORT_STRING);
        ksort($tags, SORT_STRING);
        $release = compat::plugin_release('tool_ltqapidocs');
        $suite = compat::suite_version();
        return [
            'openapi' => self::VERSION,
            'info' => [
                'title' => 'Learnteq suite web services',
                'version' => $suite !== '' ? $suite : $release,
                'summary' => 'Web service functions of the plugins of the suite on this site.',
                'description' => self::info_description(),
                'license' => ['name' => 'Apache License 2.0', 'identifier' => self::LICENSE],
                'x-ltq-generator' => 'tool_ltqapidocs ' . $release,
                'x-ltq-moodle-release' => self::moodle_release(),
            ],
            'servers' => [[
                'url' => rtrim((string) $CFG->wwwroot, '/'),
                'description' => 'This site',
            ]],
            'security' => [['wstoken' => []]],
            'tags' => array_values($tags),
            'paths' => $paths ?: new \stdClass(),
            'components' => [
                'schemas' => $schemas,
                'securitySchemes' => [
                    'wstoken' => [
                        'type' => 'apiKey',
                        'in' => 'query',
                        'name' => 'wstoken',
                        'description' => 'Token of a web service user for a service that contains the function. A call '
                            . 'of a function outside the service of the token is refused by the core with the error code '
                            . 'accessexception.',
                    ],
                ],
            ],
        ];
    }

    /**
     * JSON text of the document.
     *
     * @param array $document Document.
     * @return string
     */
    public static function to_json(array $document): string {
        return json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }

    /**
     * Operation of one function.
     *
     * @param \stdClass $function Function.
     * @return array
     */
    private static function operation(\stdClass $function): array {
        $request = $function->name . '_request';
        $encoding = [];
        foreach ($function->parameters->keys as $key => $child) {
            if ($child instanceof external_single_structure || $child instanceof external_multiple_structure) {
                $encoding[(string) $key] = ['style' => 'deepObject', 'explode' => true];
            }
        }
        $content = ['schema' => ['$ref' => '#/components/schemas/' . $request]];
        if ($encoding) {
            ksort($encoding, SORT_STRING);
            $content['encoding'] = $encoding;
        }
        $operation = [
            'operationId' => $function->name,
            'summary' => self::summary($function),
            'description' => self::operation_description($function),
            'tags' => [$function->component],
        ];
        if ($function->deprecated) {
            $operation['deprecated'] = true;
        }
        $operation += [
            'requestBody' => [
                'required' => true,
                'content' => ['application/x-www-form-urlencoded' => $content],
            ],
            'responses' => [
                '200' => [
                    'description' => 'Return value of the function, or an error object of the core. The REST server '
                        . 'answers errors with status 200 as well.',
                    'content' => ['application/json' => ['schema' => ['oneOf' => [
                        ['$ref' => '#/components/schemas/' . $function->name . '_returns'],
                        ['$ref' => '#/components/schemas/MoodleException'],
                    ]]]],
                ],
                '403' => [
                    'description' => 'Web services or the REST protocol are switched off on this site.',
                ],
            ],
            'x-ltq-since' => $function->since,
            'x-ltq-deprecated' => $function->deprecated ? $function->deprecation : false,
            'x-ltq-feature' => $function->feature,
            'x-ltq-personal-data' => $function->personaldata,
            'x-ltq-component' => $function->component,
            'x-ltq-type' => $function->type,
            'x-ltq-capabilities' => $function->capabilities,
            'x-ltq-ajax' => $function->ajax,
            'x-ltq-login-required' => $function->loginrequired,
            'x-ltq-services' => $function->services,
        ];
        return $operation;
    }

    /**
     * Schema of the form fields of the REST request: wsfunction, moodlewsrestformat and the parameters.
     *
     * @param \stdClass $function Function.
     * @return array
     */
    private static function request_schema(\stdClass $function): array {
        $properties = [
            'wsfunction' => ['type' => 'string', 'const' => $function->name, 'description' => 'Name of the function.'],
            'moodlewsrestformat' => [
                'type' => 'string',
                'enum' => ['json', 'xml'],
                'default' => 'xml',
                'description' => 'Format of the answer; this description documents json.',
            ],
        ];
        $required = ['wsfunction'];
        foreach ($function->parameters->keys as $key => $child) {
            $properties[(string) $key] = describer::schema($child, false);
            if (describer::is_required($child, false)) {
                $required[] = (string) $key;
            }
        }
        return [
            'type' => 'object',
            'description' => 'Form fields of a call of ' . $function->name . '.',
            'properties' => $properties,
            'required' => $required,
            'additionalProperties' => false,
        ];
    }

    /**
     * Error object of the core.
     *
     * @return array
     */
    private static function exception_schema(): array {
        return [
            'type' => 'object',
            'description' => 'Error of the core, for example featuredisabled of a switched off module, '
                . 'required_capability_exception, invalid_parameter_exception or accessexception.',
            'properties' => [
                'exception' => ['type' => 'string', 'description' => 'Class of the exception.'],
                'errorcode' => ['type' => 'string', 'description' => 'Fixed error code, for example featuredisabled.'],
                'message' => ['type' => 'string', 'description' => 'Localised message.'],
                'debuginfo' => ['type' => 'string', 'description' => 'Details, only with developer debugging.'],
            ],
            'required' => ['exception', 'errorcode', 'message'],
        ];
    }

    /**
     * First sentence of the description, or the name.
     *
     * @param \stdClass $function Function.
     * @return string
     */
    private static function summary(\stdClass $function): string {
        $text = $function->description;
        if ($text === '') {
            return $function->name;
        }
        $sentence = preg_split('/(?<=\.)\s/', $text, 2)[0];
        return \core_text::strlen($sentence) > 120 ? \core_text::substr($sentence, 0, 117) . '...' : $sentence;
    }

    /**
     * Description of an operation with the rules of the core definition.
     *
     * @param \stdClass $function Function.
     * @return string
     */
    private static function operation_description(\stdClass $function): string {
        $lines = [$function->description !== '' ? $function->description : 'No description.'];
        $lines[] = '';
        $lines[] = 'Capabilities: ' . ($function->capabilities ? implode(', ', $function->capabilities) : 'none declared') . '.';
        if ($function->feature !== null && !empty($function->featuredeclared)) {
            $lines[] = 'Feature key: ' . $function->feature . '. When it is switched off, the function answers with the '
                . 'error code featuredisabled.';
        } else if ($function->feature !== null) {
            $lines[] = 'Feature key of the component: ' . $function->feature . '. The function does not declare how it '
                . 'behaves when the key is switched off.';
        }
        if ($function->deprecated) {
            $deprecation = $function->deprecation;
            $text = 'Deprecated';
            if ($deprecation['since'] !== '') {
                $text .= ' since ' . $deprecation['since'];
            }
            if ($deprecation['replacedBy'] !== '') {
                $text .= ', use ' . $deprecation['replacedBy'];
            }
            if ($deprecation['removalNotBefore'] !== '') {
                $text .= ', not removed before ' . $deprecation['removalNotBefore'];
            }
            $lines[] = $text . '.';
        }
        return implode("\n", $lines);
    }

    /**
     * General description of the document.
     *
     * @return string
     */
    private static function info_description(): string {
        return implode("\n", [
            'Generated from the definitions of the External API of the core (db/services.php, execute_parameters() and '
                . 'execute_returns()).',
            '',
            'Call: POST to /webservice/rest/server.php with wstoken, wsfunction and moodlewsrestformat=json; nested '
                . 'parameters use the notation name[key] and name[0]. Functions with x-ltq-ajax can also be called by the '
                . 'pages of the site with the session.',
            '',
            'Versioning (ADR-0024): compatible changes keep the function; an incompatible change creates a new function '
                . 'with the suffix _v2, and the old one stays available for at least one LTS cycle with deprecated and '
                . 'x-ltq-deprecated (since, replacedBy, removalNotBefore).',
            '',
            'Extensions: x-ltq-since (release that introduced the function), x-ltq-deprecated, x-ltq-feature (feature key '
                . 'of the control console; the description of the operation says whether the function declares the error '
                . 'featuredisabled when the key is off; null when the component declares several keys and the function '
                . 'names none), x-ltq-personal-data (whether the component declares personal data in its privacy '
                . 'provider, unless the function declares it itself).',
        ]);
    }

    /**
     * English name of a component for the tag description, so that the document does not depend on the language.
     *
     * @param string $component Component.
     * @return string
     */
    private static function component_name(string $component): string {
        $manager = get_string_manager();
        if (!$manager->string_exists('pluginname', $component)) {
            return $component;
        }
        return $manager->get_string('pluginname', $component, null, 'en');
    }

    /**
     * Release of Moodle without the build.
     *
     * @return string
     */
    private static function moodle_release(): string {
        global $CFG;
        $release = trim((string) ($CFG->release ?? ''));
        return preg_match('/^[0-9][0-9.]*[0-9A-Za-z+-]*/', $release, $matches) ? $matches[0] : $release;
    }
}
