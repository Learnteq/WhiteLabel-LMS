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

namespace local_ltqbuilder\local\starter;

use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\schema\validator;

/**
 * A starter site package shipped with the plugin (Phase 5 section 7, US-E12-007).
 *
 * A package is a folder starter/<key>/ with manifest.json following the schema ltq-starter, the page documents,
 * the media and a license file. Page documents refer to categories and courses of the package with references
 * such as "category:faculties" (written with a leading at sign) where the schema expects an id; resolve() replaces
 * them with ids of the site or of the preview.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package {
    /** @var string Folder of the packages, relative to the plugin. */
    public const FOLDER = '/starter';

    /** @var string Schema of the manifest, relative to the plugin. */
    public const SCHEMA_FILE = '/schema/ltq-starter-1.0.0.schema.json';

    /** @var string Pattern of a reference to an object of the package. */
    public const REFERENCE = '/^@(category|course):([a-z][a-z0-9_]{0,49})$/D';

    /** @var package[]|null Packages of the request indexed by key. */
    private static ?array $packages = null;

    /**
     * Constructor.
     *
     * @param string $path Folder of the package.
     * @param \stdClass $manifest Validated manifest.
     */
    private function __construct(
        /** @var string Folder of the package. */
        public readonly string $path,
        /** @var \stdClass Validated manifest. */
        public readonly \stdClass $manifest,
    ) {
    }

    /**
     * All packages of the plugin, sorted by number and key. Invalid packages are left out with a debugging message.
     *
     * @return package[] Indexed by key.
     */
    public static function all(): array {
        global $CFG;
        if (self::$packages === null) {
            self::$packages = [];
            $folders = glob($CFG->dirroot . '/local/ltqbuilder' . self::FOLDER . '/*', GLOB_ONLYDIR) ?: [];
            sort($folders);
            foreach ($folders as $folder) {
                try {
                    $package = self::load($folder);
                    self::$packages[$package->get_key()] = $package;
                } catch (\moodle_exception $e) {
                    debugging('Starter site package ' . basename($folder) . ' is invalid: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }
        }
        return self::$packages;
    }

    /**
     * One package.
     *
     * @param string $key Key.
     * @return package
     * @throws \moodle_exception starternotfound
     */
    public static function get(string $key): package {
        $packages = self::all();
        if (!isset($packages[$key])) {
            throw new \moodle_exception('starternotfound', 'local_ltqbuilder');
        }
        return $packages[$key];
    }

    /**
     * Forget the loaded packages, for tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$packages = null;
    }

    /**
     * Load and validate a package folder.
     *
     * @param string $folder Folder.
     * @return package
     * @throws \moodle_exception starterinvalid
     */
    public static function load(string $folder): package {
        global $CFG;
        $file = $folder . '/manifest.json';
        if (!is_readable($file)) {
            throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', 'manifest.json is missing');
        }
        $manifest = json_decode((string) file_get_contents($file));
        if (!$manifest instanceof \stdClass) {
            throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', 'manifest.json is no JSON object');
        }
        $validator = validator::from_file($CFG->dirroot . '/local/ltqbuilder' . self::SCHEMA_FILE);
        $errors = $validator->validate($manifest);
        if ($errors) {
            $message = $errors[0]['path'] . ': ' . $errors[0]['message'];
            throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', $message);
        }
        $package = new package($folder, $manifest);
        $package->check_consistency();
        return $package;
    }

    /**
     * Checks beyond the schema: unique keys, known parents and categories, files that exist.
     *
     * @return void
     * @throws \moodle_exception starterinvalid
     */
    private function check_consistency(): void {
        $fail = fn(string $message) => throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', $message);
        if (basename($this->path) !== $this->manifest->key) {
            $fail('The folder must be named after the key.');
        }
        $categories = [];
        foreach ($this->manifest->categories as $category) {
            if (isset($categories[$category->key])) {
                $fail("Category {$category->key} is declared twice.");
            }
            if (isset($category->parent) && !isset($categories[$category->parent])) {
                $fail("The parent of category {$category->key} must be declared before it.");
            }
            $categories[$category->key] = true;
        }
        $courses = [];
        foreach ($this->manifest->courses as $course) {
            if (isset($courses[$course->key]) || !isset($categories[$course->category])) {
                $fail("Course {$course->key} is declared twice or has an unknown category.");
            }
            $courses[$course->key] = true;
        }
        foreach (['license' => $this->manifest->license->file] as $file) {
            if (!is_readable($this->path . '/' . $file)) {
                $fail("File {$file} is missing.");
            }
        }
        foreach ($this->manifest->media as $media) {
            if (!is_readable($this->path . '/media/' . $media->file)) {
                $fail("Media file {$media->file} is missing.");
            }
        }
        $kinds = [];
        foreach ($this->manifest->pages as $page) {
            $id = $page->kind . '/' . ($page->slug ?? '');
            $readable = is_readable($this->path . '/' . $page->files->en) && is_readable($this->path . '/' . $page->files->de);
            if (isset($kinds[$id]) || !$readable) {
                $fail("Page {$page->key} is declared twice or its file is missing.");
            }
            if (($page->kind === 'landing') !== isset($page->slug)) {
                $fail("Page {$page->key}: landing pages need a path, other pages have none.");
            }
            $kinds[$id] = true;
        }
    }

    /**
     * Key of the package.
     *
     * @return string
     */
    public function get_key(): string {
        return $this->manifest->key;
    }

    /**
     * Version of the package.
     *
     * @return string
     */
    public function get_version(): string {
        return $this->manifest->version;
    }

    /**
     * Text of the manifest in the current language: German for German languages, English otherwise.
     *
     * @param \stdClass|null $text Text object with en and de.
     * @return string
     */
    public static function text(?\stdClass $text): string {
        if ($text === null) {
            return '';
        }
        return str_starts_with(current_language(), 'de') ? $text->de : $text->en;
    }

    /**
     * Page entry of the manifest.
     *
     * @param string $key Key of the page.
     * @return \stdClass
     * @throws \moodle_exception starterinvalid
     */
    public function get_page_entry(string $key): \stdClass {
        foreach ($this->manifest->pages as $page) {
            if ($page->key === $key) {
                return $page;
            }
        }
        throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', "Unknown page {$key}.");
    }

    /**
     * Language of the page documents for the current language: German for German languages, English otherwise.
     *
     * @return string en or de.
     */
    public static function document_language(): string {
        return str_starts_with(current_language(), 'de') ? 'de' : 'en';
    }

    /**
     * Raw document of a page, with references to objects of the package.
     *
     * @param string $key Key of the page.
     * @param string|null $lang Language of the document (en or de), null for the current language.
     * @return \stdClass
     */
    public function get_raw_document(string $key, ?string $lang = null): \stdClass {
        $entry = $this->get_page_entry($key);
        $file = $entry->files->{$lang ?? self::document_language()};
        return document::decode((string) file_get_contents($this->path . '/' . $file));
    }

    /**
     * Document of a page with all references replaced.
     *
     * @param string $key Key of the page.
     * @param array $ids Ids by reference, for example ['category:faculties' => 12].
     * @param string|null $lang Language of the document (en or de), null for the current language.
     * @return \stdClass
     * @throws \moodle_exception starterinvalid if a reference is unknown.
     */
    public function get_document(string $key, array $ids, ?string $lang = null): \stdClass {
        $doc = $this->get_raw_document($key, $lang);
        return self::resolve($doc, $ids);
    }

    /**
     * Replace references to objects of the package by ids.
     *
     * @param mixed $value Document or part of it.
     * @param array $ids Ids by reference without the @ sign.
     * @return mixed
     * @throws \moodle_exception starterinvalid if a reference is unknown.
     */
    public static function resolve(mixed $value, array $ids): mixed {
        if (is_string($value) && preg_match(self::REFERENCE, $value, $m)) {
            $reference = $m[1] . ':' . $m[2];
            if (!isset($ids[$reference])) {
                throw new \moodle_exception('starterinvalid', 'local_ltqbuilder', '', "Unknown reference {$value}.");
            }
            return (int) $ids[$reference];
        }
        if ($value instanceof \stdClass) {
            foreach (get_object_vars($value) as $name => $item) {
                $value->{$name} = self::resolve($item, $ids);
            }
        } else if (is_array($value)) {
            foreach ($value as $i => $item) {
                $value[$i] = self::resolve($item, $ids);
            }
        }
        return $value;
    }

    /**
     * Ids of the preview: every category of the package gets a number from 1, every course a number from 2, in the
     * order of the manifest. The preview reads all data from the package, never from the site, so the numbers cannot collide.
     *
     * @return array Ids by reference.
     */
    public function preview_ids(): array {
        $ids = [];
        foreach ($this->manifest->categories as $i => $category) {
            $ids['category:' . $category->key] = $i + 1;
        }
        foreach ($this->manifest->courses as $i => $course) {
            // Course ids start after the id of the site course.
            $ids['course:' . $course->key] = $i + SITEID + 1;
        }
        return $ids;
    }

    /**
     * Path of a media file of the package, or null if the manifest does not list it.
     *
     * @param string $filename File name.
     * @return string|null
     */
    public function media_path(string $filename): ?string {
        foreach ($this->manifest->media as $media) {
            if ($media->file === $filename) {
                return $this->path . '/media/' . $media->file;
            }
        }
        return null;
    }
}
