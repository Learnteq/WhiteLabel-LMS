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

namespace local_ltqbuilder\local\document;

use local_ltqbuilder\local\registry;
use local_ltqbuilder\local\schema\validator;

/**
 * Page documents in the format ltq-page (ADR-0015 decision 2, ADR-0024 decision 5).
 *
 * Reading: same major version directly, older major versions through the migration chain, newer major versions
 * are rejected. Block properties are migrated step by step to the current version of their type. Unknown block
 * types are kept unchanged and left out when rendering. Writing always uses the current schema version.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class document {
    /** @var string Current schema version of ltq-page. */
    public const SCHEMA_VERSION = '1.0.0';

    /** @var string Schema file of the current version, relative to the plugin. */
    public const SCHEMA_FILE = '/schema/ltq-page-1.0.0.schema.json';

    /** @var int Maximum size of a document in bytes. */
    public const MAX_BYTES = 512000;

    /** @var validator|null Validator of the page schema, per request. */
    private static ?validator $validator = null;

    /**
     * Decode a JSON document.
     *
     * @param string $json JSON text.
     * @return \stdClass
     * @throws \moodle_exception invalidjson
     */
    public static function decode(string $json): \stdClass {
        if (strlen($json) > self::MAX_BYTES) {
            throw new \moodle_exception('documenttoolarge', 'local_ltqbuilder', '', self::MAX_BYTES);
        }
        try {
            $doc = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \moodle_exception('invalidjson', 'local_ltqbuilder', '', $e->getMessage());
        }
        if (!$doc instanceof \stdClass) {
            throw new \moodle_exception('invalidjson', 'local_ltqbuilder', '', 'not an object');
        }
        return $doc;
    }

    /**
     * Encode a document as JSON.
     *
     * @param \stdClass $doc Document.
     * @param bool $pretty Whether to indent the output.
     * @return string
     */
    public static function encode(\stdClass $doc, bool $pretty = false): string {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        if ($pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }
        return json_encode($doc, $flags);
    }

    /**
     * SHA-256 checksum of the encoded document.
     *
     * @param \stdClass $doc Document.
     * @return string
     */
    public static function checksum(\stdClass $doc): string {
        return hash('sha256', self::encode($doc));
    }

    /**
     * Deep copy of a document.
     *
     * @param \stdClass $doc Document.
     * @return \stdClass
     */
    public static function copy(\stdClass $doc): \stdClass {
        return self::decode(self::encode($doc));
    }

    /**
     * Validator of the page schema.
     *
     * @return validator
     */
    public static function page_validator(): validator {
        global $CFG;
        if (self::$validator === null) {
            self::$validator = validator::from_file($CFG->dirroot . '/local/ltqbuilder' . self::SCHEMA_FILE);
        }
        return self::$validator;
    }

    /**
     * Major version of a SemVer string, or null if the string is no version.
     *
     * @param mixed $version Version.
     * @return int|null
     */
    public static function major(mixed $version): ?int {
        if (!is_string($version) || !preg_match('/^(\d+)\.(\d+)\.(\d+)$/', $version, $m)) {
            return null;
        }
        return (int) $m[1];
    }

    /**
     * Bring a stored or submitted document to the current schema version and the current block versions.
     *
     * Unknown block types stay unchanged. Properties of blocks whose version is newer than the installed type
     * stay unchanged as well; the validation reports them.
     *
     * @param \stdClass $doc Document, changed in place.
     * @return bool True if anything was migrated.
     * @throws \moodle_exception schemaversionunsupported
     */
    public static function migrate(\stdClass $doc): bool {
        $changed = false;
        $major = self::major($doc->schemaVersion ?? null);
        if ($major === null || $major > self::major(self::SCHEMA_VERSION)) {
            $version = s((string) ($doc->schemaVersion ?? ''));
            throw new \moodle_exception('schemaversionunsupported', 'local_ltqbuilder', '', $version);
        }
        foreach (migrations::page_steps($major) as $step) {
            $step($doc);
            $changed = true;
        }
        if ($changed) {
            $doc->schemaVersion = self::SCHEMA_VERSION;
        }
        foreach (self::blocks($doc) as $entry) {
            $block = $entry['block'];
            $type = registry::get((string) ($block->type ?? ''));
            if ($type === null || !is_int($block->version ?? null) || !($block->props ?? null) instanceof \stdClass) {
                continue;
            }
            if ($block->version < $type->get_version()) {
                $block->props = registry::migrate_props($type, $block->version, $block->props);
                $block->version = $type->get_version();
                $changed = true;
            }
        }
        return $changed;
    }

    /**
     * All blocks in document order with their position.
     *
     * Robust against invalid documents: entries that are not objects are skipped.
     *
     * @param \stdClass $doc Document.
     * @return array[] Entries with keys section, column, index (positions from 0), sectionobj, block, pointer.
     */
    public static function blocks(\stdClass $doc): array {
        $result = [];
        foreach (self::list($doc->sections ?? null) as $s => $section) {
            if (!$section instanceof \stdClass) {
                continue;
            }
            foreach (self::list($section->columns ?? null) as $c => $column) {
                if (!$column instanceof \stdClass) {
                    continue;
                }
                foreach (self::list($column->blocks ?? null) as $i => $block) {
                    if ($block instanceof \stdClass) {
                        $result[] = [
                            'section' => $s,
                            'column' => $c,
                            'index' => $i,
                            'sectionobj' => $section,
                            'block' => $block,
                            'pointer' => "/sections/{$s}/columns/{$c}/blocks/{$i}",
                        ];
                    }
                }
            }
        }
        return $result;
    }

    /**
     * A value as list, empty if it is no list.
     *
     * @param mixed $value Value.
     * @return array
     */
    private static function list(mixed $value): array {
        return is_array($value) && array_is_list($value) ? $value : [];
    }

    /**
     * Validate a document against the page schema, the schemas of the block types and their own checks.
     *
     * @param \stdClass $doc Document in the current version (after migrate()).
     * @return array[] Errors with keys path, message. Unknown block types are no error.
     */
    public static function validate(\stdClass $doc): array {
        $errors = array_map(fn($e) => ['path' => $e['path'], 'message' => $e['message']], self::page_validator()->validate($doc));
        if ($errors) {
            return $errors;
        }
        $ids = [];
        foreach ($doc->sections as $s => $section) {
            if (isset($ids[$section->id])) {
                $errors[] = ['path' => "/sections/{$s}/id", 'message' => 'The id is used more than once.'];
            }
            $ids[$section->id] = true;
        }
        foreach (self::blocks($doc) as $entry) {
            $block = $entry['block'];
            if (isset($ids[$block->id])) {
                $errors[] = ['path' => $entry['pointer'] . '/id', 'message' => 'The id is used more than once.'];
            }
            $ids[$block->id] = true;
            $type = registry::get($block->type);
            if ($type === null) {
                continue;
            }
            if ($block->version !== $type->get_version()) {
                $errors[] = ['path' => $entry['pointer'] . '/version',
                    'message' => "Version {$block->version} of the block type {$block->type} is not supported."];
                continue;
            }
            $propsvalidator = new validator($type->get_props_schema());
            foreach ($propsvalidator->validate($block->props, $entry['pointer'] . '/props') as $e) {
                $errors[] = ['path' => $e['path'], 'message' => $e['message']];
            }
            foreach ($type->validate($block->props) as $e) {
                $errors[] = ['path' => $entry['pointer'] . '/props' . $e['path'], 'message' => $e['message']];
            }
        }
        return $errors;
    }

    /**
     * Clean the rich text of all blocks of known types.
     *
     * @param \stdClass $doc Document, changed in place.
     * @param \context $context Context of the page.
     * @return void
     */
    public static function sanitise(\stdClass $doc, \context $context): void {
        foreach (self::blocks($doc) as $entry) {
            $type = registry::get($entry['block']->type);
            if ($type !== null) {
                $entry['block']->props = $type->sanitise($entry['block']->props, $context);
            }
        }
    }

    /**
     * Version 4 UUID (RFC 9562).
     *
     * @return string
     */
    public static function uuid(): string {
        return \core\uuid::generate();
    }

    /**
     * Empty front page, the template for new front pages.
     *
     * @param string $title Page title.
     * @param string $lang Language.
     * @return \stdClass
     */
    public static function empty_frontpage(string $title, string $lang): \stdClass {
        $title = \core_text::substr(trim($title) === '' ? 'Home' : trim($title), 0, 120);
        return self::decode(self::encode((object) [
            'schemaVersion' => self::SCHEMA_VERSION,
            'meta' => (object) ['title' => $title, 'lang' => $lang, 'headingStart' => 2],
            'sections' => [
                (object) [
                    'id' => self::uuid(),
                    'label' => $title,
                    'landmark' => true,
                    'layout' => 'contained',
                    'background' => 'surface',
                    'spacing' => 'm',
                    'columns' => [
                        (object) [
                            'span' => 12,
                            'blocks' => [
                                (object) [
                                    'id' => self::uuid(),
                                    'type' => 'hero',
                                    'version' => 1,
                                    'props' => (object) ['heading' => $title, 'tone' => 'brand-subtle'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]));
    }

    /**
     * Login page with a welcome text and the mandatory login block (US-E13-006, rule R10), the template for new
     * login pages. The login form of the core provides the first-level heading, so the page starts at level 2.
     *
     * @param string $welcome Welcome text.
     * @param string $lang Language.
     * @return \stdClass
     */
    public static function empty_loginpage(string $welcome, string $lang): \stdClass {
        return self::decode(self::encode((object) [
            'schemaVersion' => self::SCHEMA_VERSION,
            'meta' => (object) ['title' => 'Login', 'lang' => $lang, 'headingStart' => 2],
            'sections' => [
                (object) [
                    'id' => self::uuid(),
                    'layout' => 'contained',
                    'background' => 'surface',
                    'spacing' => 'none',
                    'columns' => [
                        (object) [
                            'span' => 12,
                            'blocks' => [
                                (object) [
                                    'id' => self::uuid(),
                                    'type' => 'text',
                                    'version' => 1,
                                    'props' => (object) ['html' => '<p>' . s($welcome) . '</p>'],
                                ],
                                (object) ['id' => self::uuid(), 'type' => 'loginform', 'version' => 1, 'props' => new \stdClass()],
                            ],
                        ],
                    ],
                ],
            ],
        ]));
    }
}
