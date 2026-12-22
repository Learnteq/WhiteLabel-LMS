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

namespace local_ltqbuilder\local\transfer;

use local_ltqbuilder\event\pages_imported;
use local_ltqbuilder\form\document_form;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\schema\validator;
use local_ltqbuilder\persistent\page;

/**
 * Import of a page package (ZIP) as new page or as new draft revision of an existing page (ADR-0015 decision 10,
 * US-E20-004).
 *
 * The package is never extracted with the paths it names. Only the entries page.json, manifest.json and media/<name>
 * are accepted; any other path, such as ../, absolute paths, backslashes or subfolders, rejects the whole package
 * (zip slip). Sizes are limited per entry and in total, the compression ratio is limited, and every entry is read
 * with a byte limit that does not trust the sizes in the archive (zip bomb). The manifest is validated against its
 * schema, every media file must be listed there with matching SHA-1, an allowed type and matching content. The
 * document is validated against the page schema and the schemas of the block types; blocks of types that are not
 * installed stay unchanged in the document.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class importer {
    /** @var int Maximum number of entries in the archive. */
    public const MAX_ENTRIES = 60;

    /** @var int Maximum size of manifest.json in bytes. */
    public const MAX_MANIFEST = 65536;

    /** @var int Maximum size of all entries together in bytes. */
    public const MAX_TOTAL = 104857600;

    /** @var int Maximum compression ratio of an entry larger than RATIO_FROM bytes. */
    public const MAX_RATIO = 100;

    /** @var int Size from which the compression ratio is checked. */
    public const RATIO_FROM = 1048576;

    /** @var string Path in the working area that keeps replaced files until the import is saved. */
    public const BACKUP_PATH = '/importbackup/';

    /**
     * Read and check a package.
     *
     * @param string $zippath Path of the ZIP file.
     * @return array Keys manifest (stdClass), doc (stdClass, as in the package) and media (file name => path of a
     *     checked copy in a directory of the request).
     * @throws \moodle_exception importinvalid with the reason
     */
    public static function read(string $zippath): array {
        global $CFG;
        $zip = new \ZipArchive();
        if (!is_readable($zippath) || $zip->open($zippath, \ZipArchive::RDONLY) !== true) {
            self::fail('importnotzip');
        }
        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                self::fail('importtoomany', self::MAX_ENTRIES);
            }
            $dir = make_request_directory();
            $contents = [];
            $media = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i, \ZipArchive::FL_UNCHANGED);
                if ($stat === false) {
                    self::fail('importnotzip');
                }
                $name = (string) $stat['name'];
                if ($name === 'media/') {
                    continue;
                }
                $kind = self::classify($name);
                if ($kind === null) {
                    self::fail('importpath', s($name));
                }
                $limit = match ($kind) {
                    'page' => document::MAX_BYTES,
                    'manifest' => self::MAX_MANIFEST,
                    default => document_form::MEDIA_MAXBYTES,
                };
                $size = (int) $stat['size'];
                if ($size > $limit) {
                    self::fail('importtoolarge', s($name));
                }
                $compressed = max(1, (int) $stat['comp_size']);
                if ($size > self::RATIO_FROM && $size / $compressed > self::MAX_RATIO) {
                    self::fail('importratio', s($name));
                }
                if ($total + $size > self::MAX_TOTAL) {
                    self::fail('importtoolarge', s($name));
                }
                $key = $kind === 'media' ? substr($name, 6) : $kind;
                if (isset($contents[$key]) || isset($media[$key])) {
                    self::fail('importduplicate', s($name));
                }
                $target = $kind === 'media' ? $dir . '/media-' . count($media) : null;
                $data = self::read_entry($zip, $i, $size, $compressed, self::MAX_TOTAL - $total, $target, $name);
                $total += $kind === 'media' ? (int) filesize($target) : strlen($data);
                if ($kind === 'media') {
                    $media[$key] = $target;
                } else {
                    $contents[$kind] = $data;
                }
            }
        } finally {
            $zip->close();
        }
        if (!isset($contents['manifest'], $contents['page'])) {
            self::fail('importmissing');
        }
        $manifest = json_decode($contents['manifest']);
        if (!$manifest instanceof \stdClass) {
            self::fail('importmanifest', 'manifest.json is no JSON object');
        }
        $errors = validator::from_file($CFG->dirroot . '/local/ltqbuilder' . exporter::SCHEMA_FILE)->validate($manifest);
        if ($errors) {
            self::fail('importmanifest', s($errors[0]['path'] . ': ' . $errors[0]['message']));
        }
        $listed = [];
        foreach ($manifest->media as $item) {
            $listed[$item->file] = $item;
        }
        foreach ($media as $filename => $path) {
            if (!isset($listed[$filename]) || sha1_file($path) !== $listed[$filename]->sha1) {
                self::fail('importmediachecksum', s($filename));
            }
            self::check_media($filename, $path);
        }
        foreach (array_keys($listed) as $filename) {
            if (!isset($media[$filename])) {
                self::fail('importmediamissing', s($filename));
            }
        }
        $doc = document::decode($contents['page']);
        return ['manifest' => $manifest, 'doc' => $doc, 'media' => $media];
    }

    /**
     * Import a package as a new page (target null) or as a new draft revision of a page.
     *
     * For an existing page the lock and the draft are checked before the working area of the media changes. Replaced
     * files are kept under a backup path until the draft is saved; if anything fails, the new files are removed, the
     * replaced files come back and a page created by the import is deleted again.
     *
     * @param string $zippath Path of the ZIP file.
     * @param page|null $target Page that receives the revision, null to create the page the manifest names.
     * @param int $userid Person who imports.
     * @return page
     * @throws \moodle_exception importinvalid, documentinvalid, pageexists, locked, conflict
     */
    public static function import(string $zippath, ?page $target, int $userid): page {
        $data = self::read($zippath);
        $context = $target ? $target->get_context() : \context_system::instance();
        $doc = page_manager::prepare($data['doc'], $context);
        if ($target === null) {
            $info = $data['manifest']->page;
            $page = page_manager::create_page($context, $info->kind, $info->lang, $doc, $userid, $info->slug);
            $held = null;
        } else {
            $page = $target;
            $held = page_manager::get_lock($page);
            try {
                page_manager::require_saveable($page, $userid, (int) $page->get('draftrevid'));
            } catch (\moodle_exception $e) {
                if ($held === null && $e->errorcode !== 'locked') {
                    page_manager::release_lock($page, $userid);
                }
                throw $e;
            }
        }
        $fs = get_file_storage();
        $added = [];
        $replaced = [];
        try {
            foreach ($data['media'] as $filename => $path) {
                $existing = $fs->get_file(
                    $context->id,
                    'local_ltqbuilder',
                    media::FILEAREA,
                    (int) $page->get('id'),
                    '/',
                    $filename
                );
                if ($existing && $existing->get_contenthash() === sha1_file($path)) {
                    continue;
                }
                if ($existing) {
                    $stale = $fs->get_file(
                        $context->id,
                        'local_ltqbuilder',
                        media::FILEAREA,
                        (int) $page->get('id'),
                        self::BACKUP_PATH,
                        $filename
                    );
                    if ($stale) {
                        $stale->delete();
                    }
                    $existing->rename(self::BACKUP_PATH, $filename);
                    $replaced[] = $existing;
                }
                $added[] = $fs->create_file_from_pathname([
                    'contextid' => $context->id,
                    'component' => 'local_ltqbuilder',
                    'filearea' => media::FILEAREA,
                    'itemid' => (int) $page->get('id'),
                    'filepath' => '/',
                    'filename' => $filename,
                    'userid' => $userid,
                ], $path);
            }
            page_manager::save_draft($page, $doc, $userid);
        } catch (\Throwable $e) {
            foreach ($added as $file) {
                $file->delete();
            }
            foreach ($replaced as $file) {
                $file->rename('/', $file->get_filename());
            }
            if ($target === null) {
                page_manager::delete_page($page, $userid);
            } else if ($held === null) {
                page_manager::release_lock($page, $userid);
            }
            throw $e;
        }
        foreach ($replaced as $file) {
            $file->delete();
        }
        if ($held === null) {
            page_manager::release_lock($page, $userid);
        }
        pages_imported::create([
            'context' => $context,
            'objectid' => $page->get('id'),
            'other' => ['pagecount' => 1, 'schemaversion' => document::SCHEMA_VERSION],
        ])->trigger();
        return $page;
    }

    /**
     * Kind of an entry by its exact path, or null if the path is not allowed.
     *
     * @param string $name Path in the archive.
     * @return string|null page, manifest or media.
     */
    public static function classify(string $name): ?string {
        if ($name === 'page.json') {
            return 'page';
        }
        if ($name === 'manifest.json') {
            return 'manifest';
        }
        if (!preg_match('~^media/([^/\\\\\x00-\x1f]{1,255})$~uD', $name, $m)) {
            return null;
        }
        $filename = $m[1];
        if (
            $filename !== clean_param($filename, PARAM_FILE) || str_starts_with($filename, '.')
                || str_contains($filename, '..') || trim($filename) !== $filename
        ) {
            return null;
        }
        return 'media';
    }

    /**
     * Read an entry into memory or into a file. The bytes actually read are limited, independent of the sizes the
     * archive declares: never more than the declared size, never more than the remaining budget of the package and,
     * from RATIO_FROM bytes on, never more than MAX_RATIO times the compressed size.
     *
     * @param \ZipArchive $zip Archive.
     * @param int $index Index of the entry.
     * @param int $declared Uncompressed size the archive declares, already checked against the limit of the kind.
     * @param int $compressed Compressed size the archive declares, at least 1.
     * @param int $budget Bytes the package may still contain.
     * @param string|null $target File to write to, null to return the content.
     * @param string $name Path in the archive, for messages.
     * @return string Content, empty when written to a file.
     * @throws \moodle_exception importinvalid
     */
    private static function read_entry(
        \ZipArchive $zip,
        int $index,
        int $declared,
        int $compressed,
        int $budget,
        ?string $target,
        string $name
    ): string {
        $stream = $zip->getStream($zip->getNameIndex($index, \ZipArchive::FL_UNCHANGED));
        if ($stream === false) {
            self::fail('importnotzip');
        }
        $out = $target !== null ? fopen($target, 'wb') : null;
        $data = '';
        $read = 0;
        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false) {
                    self::fail('importnotzip');
                }
                $read += strlen($chunk);
                if ($read > $declared) {
                    self::fail('importsize', s($name));
                }
                if ($read > $budget) {
                    self::fail('importtoolarge', s($name));
                }
                if ($read > self::RATIO_FROM && $read / $compressed > self::MAX_RATIO) {
                    self::fail('importratio', s($name));
                }
                if ($out !== null) {
                    fwrite($out, $chunk);
                } else {
                    $data .= $chunk;
                }
            }
        } finally {
            fclose($stream);
            if ($out !== null) {
                fclose($out);
            }
        }
        if ($read !== $declared) {
            self::fail('importsize', s($name));
        }
        return $data;
    }

    /**
     * Check type and content of a media file.
     *
     * @param string $filename File name.
     * @param string $path Path of the extracted copy.
     * @return void
     * @throws \moodle_exception importmediatype
     */
    public static function check_media(string $filename, string $path): void {
        $extension = '.' . strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($extension, document_form::MEDIA_TYPES, true)) {
            self::fail('importmediatype', s($filename));
        }
        $head = (string) file_get_contents($path, false, null, 0, 64);
        $valid = match ($extension) {
            '.jpg', '.jpeg' => str_starts_with($head, "\xFF\xD8\xFF"),
            '.png' => str_starts_with($head, "\x89PNG\r\n\x1A\n"),
            '.gif' => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            '.webp' => str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP',
            '.avif' => substr($head, 4, 4) === 'ftyp' && in_array(substr($head, 8, 4), ['avif', 'avis'], true),
            '.mp4' => substr($head, 4, 4) === 'ftyp',
            '.webm' => str_starts_with($head, "\x1A\x45\xDF\xA3"),
            '.vtt' => (bool) preg_match('/^(\xEF\xBB\xBF)?WEBVTT(\s|$)/', $head),
            default => false,
        };
        if (!$valid) {
            self::fail('importmediatype', s($filename));
        }
    }

    /**
     * Reject the package.
     *
     * @param string $reason String identifier of the reason.
     * @param mixed $a Value for the reason.
     * @return never
     * @throws \moodle_exception importinvalid
     */
    private static function fail(string $reason, mixed $a = null): never {
        throw new \moodle_exception('importinvalid', 'local_ltqbuilder', '', get_string($reason, 'local_ltqbuilder', $a));
    }
}
