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

namespace local_ltqbuilder\local;

use local_ltqbuilder\local\document\document;

/**
 * Media of a page in the File API (component local_ltqbuilder, item id = page id).
 *
 * Two file areas keep revisions immutable (Phase 5 section 5.2, QA-B0.1.0-011):
 *
 * - media is the working area of the editor. People upload, replace and delete files there. Nothing is shown from
 *   this area, so a change in it never changes a saved revision or the published page.
 * - revisionmedia holds immutable copies. When a document is saved, every image reference is stamped with the
 *   content hash (SHA-1) of the file in the working area and a copy is stored under the path /contenthash/ with the
 *   same file name. Revisions show these copies only. Copies carry no author. The clean-up task removes copies
 *   that no remaining revision of the page references.
 *
 * The document references files by name and content hash. Addresses are created here, never stored in the document.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class media {
    /** @var string Working area of the editor. */
    public const FILEAREA = 'media';

    /** @var string Immutable copies referenced by revisions. */
    public const REVISIONAREA = 'revisionmedia';

    /** @var string Pattern of a content hash. */
    public const HASH_PATTERN = '/^[0-9a-f]{40}$/D';

    /** @var array Facts about loaded copies indexed by contenthash/filename. */
    private array $files = [];

    /**
     * Constructor.
     *
     * @param \context $context Context of the page.
     * @param int $pageid Page id.
     * @param string|null $token Preview token added to the addresses as parameter ltqtoken (the core uses the parameter
     *     preview of pluginfile.php for thumbnails), null for published pages.
     */
    public function __construct(
        /** @var \context Context of the page. */
        private readonly \context $context,
        /** @var int Page id. */
        private readonly int $pageid,
        /** @var string|null Preview token. */
        private readonly ?string $token = null,
    ) {
    }

    /**
     * Facts about the immutable copy of a file, or null if there is none.
     *
     * @param string $filename File name.
     * @param string|null $contenthash Content hash stamped in the document, null if the file was missing on saving.
     * @return array|null Keys size, mimetype, width, height, contenthash.
     */
    public function get(string $filename, ?string $contenthash): ?array {
        if ($contenthash === null || !preg_match(self::HASH_PATTERN, $contenthash)) {
            return null;
        }
        $key = $contenthash . '/' . $filename;
        if (!array_key_exists($key, $this->files)) {
            $file = get_file_storage()->get_file(
                $this->context->id,
                'local_ltqbuilder',
                self::REVISIONAREA,
                $this->pageid,
                '/' . $contenthash . '/',
                $filename
            );
            $this->files[$key] = $file ? self::facts($file) : null;
        }
        return $this->files[$key];
    }

    /**
     * Files of the working area for the media selection of the editor, sorted by name.
     *
     * @return array[] Entries with filename, size, mimetype, width, height, contenthash and url (working area).
     */
    public function list_working(): array {
        $files = get_file_storage()->get_area_files(
            $this->context->id,
            'local_ltqbuilder',
            self::FILEAREA,
            $this->pageid,
            'filename',
            false
        );
        $result = [];
        foreach ($files as $file) {
            $url = \moodle_url::make_pluginfile_url(
                $this->context->id,
                'local_ltqbuilder',
                self::FILEAREA,
                $this->pageid,
                $file->get_filepath(),
                $file->get_filename()
            );
            $result[] = ['filename' => $file->get_filename(), 'url' => $url->out(false)] + self::facts($file);
        }
        return $result;
    }

    /**
     * Address of the immutable copy of a file.
     *
     * @param string $filename File name.
     * @param string $contenthash Content hash.
     * @return string
     */
    public function url(string $filename, string $contenthash): string {
        $url = \moodle_url::make_pluginfile_url(
            $this->context->id,
            'local_ltqbuilder',
            self::REVISIONAREA,
            $this->pageid,
            '/' . $contenthash . '/',
            $filename
        );
        if ($this->token !== null) {
            $url->param('ltqtoken', $this->token);
        }
        return $url->out(false);
    }

    /**
     * Stamp the file references of a document (images, videos, caption files) with the content hash of the files in the
     * working area and store
     * immutable copies. References to files that are missing in the working area keep their hash only if the copy
     * exists (restored or unchanged documents); otherwise the hash is removed and the checks report the file as
     * missing.
     *
     * @param \stdClass $doc Document in the current version, validated; changed in place.
     * @return void
     */
    public function stamp(\stdClass $doc): void {
        $fs = get_file_storage();
        foreach (document::blocks($doc) as $entry) {
            $type = registry::get((string) $entry['block']->type);
            if ($type === null || $entry['block']->version !== $type->get_version()) {
                continue;
            }
            foreach ($type->get_files($entry['block']->props) as $image) {
                $reference = self::resolve($entry['block']->props, (string) $image['field']);
                if (!$reference instanceof \stdClass || !isset($reference->file)) {
                    continue;
                }
                $filename = (string) $reference->file;
                $working = $fs->get_file($this->context->id, 'local_ltqbuilder', self::FILEAREA, $this->pageid, '/', $filename);
                if ($working && !$working->is_directory()) {
                    $reference->contenthash = $working->get_contenthash();
                    $this->store_copy($working);
                } else if (isset($reference->contenthash) && $this->get($filename, (string) $reference->contenthash) !== null) {
                    continue;
                } else {
                    unset($reference->contenthash);
                }
            }
        }
    }

    /**
     * Store the immutable copy of a file of the working area unless it exists.
     *
     * @param \stored_file $working File of the working area.
     * @return void
     */
    private function store_copy(\stored_file $working): void {
        $fs = get_file_storage();
        $path = '/' . $working->get_contenthash() . '/';
        $filename = $working->get_filename();
        if ($fs->file_exists($this->context->id, 'local_ltqbuilder', self::REVISIONAREA, $this->pageid, $path, $filename)) {
            return;
        }
        $fs->create_file_from_storedfile([
            'contextid' => $this->context->id,
            'component' => 'local_ltqbuilder',
            'filearea' => self::REVISIONAREA,
            'itemid' => $this->pageid,
            'filepath' => $path,
            'userid' => null,
            'author' => null,
        ], $working);
        unset($this->files[$working->get_contenthash() . '/' . $working->get_filename()]);
    }

    /**
     * Delete the immutable copies that none of the given documents references.
     *
     * @param \stdClass[] $docs Documents of all remaining revisions of the page.
     * @return int Number of deleted copies.
     */
    public function delete_unreferenced(array $docs): int {
        $keep = [];
        foreach ($docs as $doc) {
            foreach (self::references($doc) as $key) {
                $keep[$key] = true;
            }
        }
        $count = 0;
        $files = get_file_storage()->get_area_files(
            $this->context->id,
            'local_ltqbuilder',
            self::REVISIONAREA,
            $this->pageid,
            'id',
            false
        );
        foreach ($files as $file) {
            $key = trim($file->get_filepath(), '/') . '/' . $file->get_filename();
            if (!isset($keep[$key])) {
                $file->delete();
                $count++;
            }
        }
        $this->files = [];
        return $count;
    }

    /**
     * Copies a document references, as contenthash/filename.
     *
     * The whole document is searched for image references (objects with file and contenthash), independent of the
     * registered block types and their versions, so copies of blocks whose plugin is missing are kept as well.
     *
     * @param \stdClass $doc Document.
     * @return string[]
     */
    public static function references(\stdClass $doc): array {
        $keys = [];
        $walk = function (mixed $value) use (&$walk, &$keys): void {
            if ($value instanceof \stdClass) {
                $hash = $value->contenthash ?? null;
                $file = $value->file ?? null;
                if (is_string($hash) && is_string($file) && preg_match(self::HASH_PATTERN, $hash)) {
                    $keys[$hash . '/' . $file] = true;
                }
                $value = get_object_vars($value);
            }
            if (is_array($value)) {
                foreach ($value as $item) {
                    $walk($item);
                }
            }
        };
        $walk($doc);
        return array_keys($keys);
    }

    /**
     * Content hash of an image reference in the properties of a block.
     *
     * @param \stdClass $props Properties.
     * @param string $field JSON pointer of the image reference relative to the properties, as get_images() returns it.
     * @return string|null
     */
    public static function image_hash(\stdClass $props, string $field): ?string {
        $reference = self::resolve($props, $field);
        $hash = $reference instanceof \stdClass ? ($reference->contenthash ?? null) : null;
        return is_string($hash) && preg_match(self::HASH_PATTERN, $hash) ? $hash : null;
    }

    /**
     * Value at a JSON pointer.
     *
     * @param mixed $value Root value.
     * @param string $pointer JSON pointer, empty for the root.
     * @return mixed Value or null.
     */
    private static function resolve(mixed $value, string $pointer): mixed {
        if ($pointer === '') {
            return $value;
        }
        foreach (explode('/', substr($pointer, 1)) as $segment) {
            $segment = str_replace(['~1', '~0'], ['/', '~'], $segment);
            if ($value instanceof \stdClass && property_exists($value, $segment)) {
                $value = $value->{$segment};
            } else if (is_array($value) && array_key_exists((int) $segment, $value) && ctype_digit($segment)) {
                $value = $value[(int) $segment];
            } else {
                return null;
            }
        }
        return $value;
    }

    /**
     * Facts about a stored file.
     *
     * @param \stored_file $file File.
     * @return array
     */
    private static function facts(\stored_file $file): array {
        $info = $file->is_valid_image() ? $file->get_imageinfo() : false;
        return [
            'size' => (int) $file->get_filesize(),
            'mimetype' => $file->get_mimetype(),
            'width' => $info ? (int) $info['width'] : 0,
            'height' => $info ? (int) $info['height'] : 0,
            'contenthash' => $file->get_contenthash(),
        ];
    }
}
