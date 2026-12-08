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

/**
 * A preset file in the format ltq-preset, parsed but not yet validated.
 *
 * Size and nesting depth are limited before the content is parsed (threat P5). Validation against the schema and the
 * rules of the engine is the duty of {@see preset_validator}.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset {
    /** @var int Largest accepted file in bytes. */
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** @var int Deepest accepted nesting of the JSON document. */
    public const MAX_DEPTH = 16;

    /** @var string Current version of the format, used for exports. */
    public const SCHEMA_VERSION = '1.0.0';

    /** @var string Path of the schema relative to the plugin directory. */
    public const SCHEMA_FILE = '/schema/ltq-preset-1.0.0.schema.json';

    /** @var string Origin of a preset shipped with the plugin. */
    public const ORIGIN_SHIPPED = 'shipped';

    /** @var string Origin of a preset imported into the site. */
    public const ORIGIN_IMPORTED = 'imported';

    /** @var string Origin of a file given on the command line or created by an export. */
    public const ORIGIN_FILE = 'file';

    /** @var string[] Sections with entries. */
    public const SECTIONS = ['settings', 'plugins', 'features', 'theme'];

    /**
     * Constructor.
     *
     * @param \stdClass $data Decoded document.
     * @param string $raw Original JSON text.
     * @param string $origin One of the ORIGIN constants.
     */
    private function __construct(
        /** @var \stdClass Decoded document. */
        private readonly \stdClass $data,
        /** @var string Original JSON text. */
        private readonly string $raw,
        /** @var string Origin of the preset. */
        public readonly string $origin,
    ) {
    }

    /**
     * Parse a JSON document.
     *
     * @param string $json JSON text.
     * @param string $origin One of the ORIGIN constants.
     * @return self
     * @throws \moodle_exception filetoolarge, invalidjson, notanobject.
     */
    public static function from_json(string $json, string $origin = self::ORIGIN_FILE): self {
        if (strlen($json) > self::MAX_BYTES) {
            throw new \moodle_exception('error_filetoolarge', 'tool_ltqpresets', '', display_size(self::MAX_BYTES));
        }
        // A byte order mark is not valid JSON but common in files saved by editors.
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }
        try {
            $data = json_decode($json, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \moodle_exception('error_invalidjson', 'tool_ltqpresets', '', s($e->getMessage()));
        }
        if (!$data instanceof \stdClass) {
            throw new \moodle_exception('error_notanobject', 'tool_ltqpresets');
        }
        return new self($data, $json, $origin);
    }

    /**
     * Read a preset file.
     *
     * @param string $path Absolute path.
     * @param string $origin One of the ORIGIN constants.
     * @return self
     * @throws \moodle_exception filenotfound and the errors of {@see from_json()}.
     */
    public static function from_file(string $path, string $origin = self::ORIGIN_FILE): self {
        if (!is_file($path) || !is_readable($path)) {
            throw new \moodle_exception('error_filenotfound', 'tool_ltqpresets', '', s($path));
        }
        $size = filesize($path);
        if ($size === false || $size > self::MAX_BYTES) {
            throw new \moodle_exception('error_filetoolarge', 'tool_ltqpresets', '', display_size(self::MAX_BYTES));
        }
        return self::from_json((string) file_get_contents($path), $origin);
    }

    /**
     * Decoded document.
     *
     * @return \stdClass
     */
    public function get_data(): \stdClass {
        return $this->data;
    }

    /**
     * Original JSON text.
     *
     * @return string
     */
    public function get_json(): string {
        return $this->raw;
    }

    /**
     * SHA-256 checksum of the original text.
     *
     * @return string
     */
    public function get_sha256(): string {
        return hash('sha256', $this->raw);
    }

    /**
     * Identifier of the preset, empty if missing.
     *
     * @return string
     */
    public function get_id(): string {
        $id = $this->data->preset->id ?? '';
        return is_string($id) ? $id : '';
    }

    /**
     * Version of the preset, empty if missing.
     *
     * @return string
     */
    public function get_version(): string {
        $version = $this->data->preset->version ?? '';
        return is_string($version) ? $version : '';
    }

    /**
     * Schema version of the file, empty if missing.
     *
     * @return string
     */
    public function get_schema_version(): string {
        $version = $this->data->schemaVersion ?? '';
        return is_string($version) ? $version : '';
    }

    /**
     * Name in the current language, falling back to the default name and the identifier.
     *
     * @param string|null $lang Language code, the current language if null.
     * @return string
     */
    public function get_name(?string $lang = null): string {
        $name = $this->translated('name', $lang);
        return $name !== '' ? $name : $this->get_id();
    }

    /**
     * Description in the current language.
     *
     * @param string|null $lang Language code, the current language if null.
     * @return string
     */
    public function get_description(?string $lang = null): string {
        return $this->translated('description', $lang);
    }

    /**
     * Entries of a section. Entries that are not objects are left out; the validator reports them.
     *
     * @param string $section One of SECTIONS.
     * @return \stdClass[]
     */
    public function get_entries(string $section): array {
        $entries = $this->data->{$section} ?? [];
        if (!is_array($entries)) {
            return [];
        }
        return array_values(array_filter($entries, fn($entry) => $entry instanceof \stdClass));
    }

    /**
     * Declared dependencies.
     *
     * @return \stdClass[]
     */
    public function get_dependencies(): array {
        $entries = $this->data->dependencies ?? [];
        if (!is_array($entries)) {
            return [];
        }
        return array_values(array_filter($entries, fn($entry) => $entry instanceof \stdClass
            && isset($entry->component) && is_string($entry->component)));
    }

    /**
     * Text of a localised object in the current language.
     *
     * @param mixed $texts Object with language codes as keys, or a string.
     * @param string|null $lang Language code, the current language if null.
     * @return string Empty if no text exists.
     */
    public static function localise(mixed $texts, ?string $lang = null): string {
        if (is_string($texts)) {
            return $texts;
        }
        if (!$texts instanceof \stdClass) {
            return '';
        }
        foreach (self::language_chain($lang) as $code) {
            if (isset($texts->{$code}) && is_string($texts->{$code}) && $texts->{$code} !== '') {
                return $texts->{$code};
            }
        }
        foreach (get_object_vars($texts) as $text) {
            if (is_string($text) && $text !== '') {
                return $text;
            }
        }
        return '';
    }

    /**
     * Metadata text in the current language: translation, then the default text.
     *
     * @param string $field name or description.
     * @param string|null $lang Language code, the current language if null.
     * @return string
     */
    private function translated(string $field, ?string $lang): string {
        $metadata = $this->data->preset ?? null;
        if (!$metadata instanceof \stdClass) {
            return '';
        }
        $i18n = $metadata->i18n ?? null;
        if ($i18n instanceof \stdClass) {
            foreach (self::language_chain($lang) as $code) {
                $translation = $i18n->{$code} ?? null;
                if (
                    $translation instanceof \stdClass && isset($translation->{$field}) && is_string($translation->{$field})
                        && $translation->{$field} !== ''
                ) {
                    return $translation->{$field};
                }
            }
        }
        $text = $metadata->{$field} ?? '';
        return is_string($text) ? $text : '';
    }

    /**
     * Language codes to try: the language, its parent languages, then English.
     *
     * @param string|null $lang Language code, the current language if null.
     * @return string[]
     */
    private static function language_chain(?string $lang): array {
        $lang = $lang ?? current_language();
        $chain = [$lang];
        // Variants such as de_du fall back to de.
        if (str_contains($lang, '_')) {
            $chain[] = explode('_', $lang, 2)[0];
        }
        $chain[] = 'en';
        return array_values(array_unique($chain));
    }
}
