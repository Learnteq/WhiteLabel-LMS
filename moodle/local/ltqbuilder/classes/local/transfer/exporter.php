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

use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

/**
 * Export of a builder page as ZIP package (ADR-0015 decision 10, US-E20-004).
 *
 * The package holds page.json (the document in the format ltq-page), manifest.json (format ltq-page-package with
 * schema version, block versions, origin and a list of the media with SHA-1) and the media the document shows in
 * the folder media/. Blocks of types that are not installed are exported unchanged.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exporter {
    /** @var string Format of the manifest. */
    public const FORMAT = 'ltq-page-package';

    /** @var string Version of the package format. */
    public const FORMAT_VERSION = '1.0.0';

    /** @var string Schema of the manifest, relative to the plugin. */
    public const SCHEMA_FILE = '/schema/ltq-export-1.0.0.schema.json';

    /**
     * Export a revision of a page, the latest if none is given.
     *
     * @param page $page Page.
     * @param revision|null $revision Revision.
     * @return string Path of the ZIP file in a directory of the request.
     * @throws \moodle_exception invalidrevision
     */
    public static function export(page $page, ?revision $revision = null): string {
        $revision = $revision ?? page_manager::get_draft($page);
        if ($revision === null) {
            throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
        }
        $doc = page_manager::load_document($revision);
        $versions = [];
        foreach (document::blocks($doc) as $entry) {
            $versions[(string) $entry['block']->type] = (int) $entry['block']->version;
        }
        ksort($versions);
        $dir = make_request_directory();
        $fs = get_file_storage();
        $context = $page->get_context();
        $files = [];
        foreach (media::references($doc) as $key) {
            [$hash, $filename] = explode('/', $key, 2);
            if (isset($files[$filename])) {
                continue;
            }
            $file = $fs->get_file(
                $context->id,
                'local_ltqbuilder',
                media::REVISIONAREA,
                (int) $page->get('id'),
                '/' . $hash . '/',
                $filename
            );
            if (!$file) {
                continue;
            }
            $path = $dir . '/media-' . count($files);
            $file->copy_content_to($path);
            $files[$filename] = ['path' => $path, 'file' => $filename, 'sha1' => $hash, 'size' => (int) $file->get_filesize(),
                'mimetype' => $file->get_mimetype()];
        }
        ksort($files);
        $manifest = [
            'format' => self::FORMAT,
            'formatVersion' => self::FORMAT_VERSION,
            'schemaVersion' => (string) $doc->schemaVersion,
            'blockVersions' => (object) $versions,
            'page' => [
                'kind' => (string) $page->get('kind'),
                'slug' => (string) $page->get('slug'),
                'lang' => (string) $page->get('lang'),
                'uuid' => (string) $page->get('uuid'),
                'title' => (string) ($doc->meta->title ?? ''),
            ],
            'provenance' => (string) ($page->get('provenance') ?? 'human'),
            'exportedAt' => gmdate('Y-m-d\TH:i:s\Z'),
            'generator' => 'local_ltqbuilder ' . get_config('local_ltqbuilder', 'version'),
            'media' => array_values(array_map(fn($item) => array_diff_key($item, ['path' => true]), $files)),
        ];
        $zippath = $dir . '/page.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zippath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \moodle_exception('exportfailed', 'local_ltqbuilder');
        }
        $zip->addFromString('page.json', document::encode($doc, true));
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE));
        foreach ($files as $item) {
            $zip->addFile($item['path'], 'media/' . $item['file']);
        }
        if (!$zip->close()) {
            throw new \moodle_exception('exportfailed', 'local_ltqbuilder');
        }
        return $zippath;
    }

    /**
     * File name of the package of a page.
     *
     * @param page $page Page.
     * @return string
     */
    public static function filename(page $page): string {
        $parts = ['ltq-page', (string) $page->get('kind')];
        if ((string) $page->get('slug') !== '') {
            $parts[] = (string) $page->get('slug');
        }
        $parts[] = gmdate('Ymd');
        return clean_filename(implode('-', $parts) . '.zip');
    }
}
