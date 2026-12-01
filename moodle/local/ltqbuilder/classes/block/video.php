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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;

/**
 * Block B12 Video: a video file of the media of the page in the player of the browser.
 *
 * Only files of the File API are shown, no external services. The video never starts by itself, the player has
 * controls that work with the keyboard. Captions are WebVTT files of the media of the page; a video without captions
 * must be marked as without speech (rule R05). An optional link leads to the transcript.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class video extends base {
    /** @var string[] Media types of video files the block plays. */
    public const MIMETYPES = ['video/mp4', 'video/webm'];

    #[\Override]
    public function get_name(): string {
        return 'video';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'media';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/media';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R01', 'R04', 'R05', 'R07'];
    }

    #[\Override]
    public function get_props_schema(): array {
        $track = [
            'type' => 'object',
            'required' => ['file', 'srclang', 'label'],
            'additionalProperties' => false,
            'properties' => self::file_properties('text/vtt') + [
                'srclang' => ['type' => 'string', 'pattern' => '^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$'],
                'label' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 60],
            ],
        ];
        return [
            'type' => 'object',
            'required' => ['title', 'file'],
            'additionalProperties' => false,
            'properties' => [
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
            ] + self::file_properties('video/*') + [
                'poster' => self::image_schema(),
                'captions' => ['type' => 'array', 'maxItems' => 6, 'items' => $track],
                'nospeech' => ['type' => 'boolean'],
                'transcript' => self::url_schema(),
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        $langs = [];
        foreach ($props->captions ?? [] as $i => $track) {
            if (isset($langs[$track->srclang])) {
                return [['path' => "/captions/{$i}/srclang", 'message' => 'Every language may have one caption file only.']];
            }
            $langs[$track->srclang] = true;
        }
        return [];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        $video = self::export_file($props, $context);
        $tracks = [];
        foreach ($props->captions ?? [] as $track) {
            $file = self::export_file($track, $context);
            if ($file !== null) {
                $tracks[] = ['url' => $file['url'], 'srclang' => $track->srclang, 'label' => $track->label,
                    'default' => $tracks === []];
            }
        }
        if ($video !== null && !in_array($video['mimetype'], self::MIMETYPES, true)) {
            $video = null;
        }
        return [
            'title' => $props->title,
            'video' => $video,
            'poster' => self::export_image($props->poster ?? null, $context),
            'tracks' => $tracks,
            'transcript' => isset($props->transcript) ? self::export_url($props->transcript) : '',
            'id' => 'ltq-video-' . substr(sha1($props->file . $props->title), 0, 10),
        ];
    }

    #[\Override]
    public function get_files(\stdClass $props): array {
        $files = [['field' => '']];
        if (isset($props->poster)) {
            $files[] = ['field' => '/poster'];
        }
        foreach ($props->captions ?? [] as $i => $track) {
            $files[] = ['field' => "/captions/{$i}"];
        }
        return $files;
    }

    #[\Override]
    public function get_images(\stdClass $props): array {
        if (!isset($props->poster)) {
            return [];
        }
        return [[
            'field' => '/poster',
            'file' => (string) $props->poster->file,
            'alt' => (string) ($props->poster->alt ?? ''),
            'decorative' => (bool) $props->poster->decorative,
            'hero' => false,
        ]];
    }

    #[\Override]
    public function get_media(\stdClass $props): array {
        return [[
            'field' => '/captions',
            'kind' => 'video',
            'captions' => !empty($props->captions),
            'nospeech' => !empty($props->nospeech),
            'transcript' => isset($props->transcript),
        ]];
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        if (!isset($props->transcript)) {
            return [];
        }
        return [[
            'field' => '/transcript',
            'text' => get_string('videotranscript', 'local_ltqbuilder', $props->title),
            'url' => $props->transcript,
            'newwindow' => false,
        ]];
    }
}
