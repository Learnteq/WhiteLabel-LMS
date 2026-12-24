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

namespace theme_ltq\local;

/**
 * Background image of the login page (US-E01-001 AK1, US-E15-004 AK1 and AK2).
 *
 * The uploaded image is converted to WebP in three widths when it is saved. It is shown in the brand panel only,
 * which exists from 992 px on. The text of the panel stands on an opaque surface of the darkest brand tone, so its
 * contrast does not depend on the image.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login_background {
    /** @var string File area of the uploaded image; it is not served. */
    public const SOURCE_AREA = 'loginbackground';

    /** @var string File area of the generated WebP files. */
    public const SIZED_AREA = 'loginbackgroundsized';

    /** @var string File area of the upright copy while a turned photo is converted; it is not served. */
    public const WORK_AREA = 'loginbackgroundwork';

    /** @var array<int, int> Image width per minimum viewport width, smallest viewport first. */
    public const SIZES = [992 => 768, 1200 => 1280, 1400 => 1920];

    /** @var int Byte budget of the images up to 1280 px; the quality is lowered step by step to reach it. */
    private const BUDGET = 150 * 1024;

    /** @var int[] WebP qualities, best first. */
    private const QUALITIES = [80, 65, 50];

    /** @var int Largest accepted source image in pixels, to stay within the memory limit. */
    private const MAX_PIXELS = 40000000;

    /**
     * File name of the image of a width.
     *
     * @param int $width Width in pixels.
     * @return string
     */
    public static function filename(int $width): string {
        return "login-{$width}.webp";
    }

    /**
     * Generate the WebP files from the uploaded image, or remove them when there is no image.
     *
     * Either all sizes exist afterwards or none. Images smaller than a width are not enlarged.
     *
     * @return bool False if there is an image that could not be converted.
     */
    public static function update(): bool {
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $fs->delete_area_files($contextid, 'theme_ltq', self::SIZED_AREA);
        // Left over if an earlier conversion was aborted by a fatal error.
        $fs->delete_area_files($contextid, 'theme_ltq', self::WORK_AREA);
        $files = $fs->get_area_files($contextid, 'theme_ltq', self::SOURCE_AREA, 0, 'filename', false);
        $source = reset($files);
        if (!$source) {
            return true;
        }
        try {
            $info = $source->get_imageinfo();
            if (!$info || !function_exists('imagewebp') || $info['width'] * $info['height'] > self::MAX_PIXELS) {
                return false;
            }
            raise_memory_limit(MEMORY_HUGE);
            // GD ignores the EXIF orientation and the WebP files carry no EXIF, so turn the pixels first.
            // The core method returns no image without the exif extension or without anything to turn.
            [$image] = $source->rotate_image();
            if ($image) {
                ob_start();
                imagejpeg($image, null, 95);
                $source = $fs->create_file_from_string([
                    'contextid' => $contextid,
                    'component' => 'theme_ltq',
                    'filearea' => self::WORK_AREA,
                    'itemid' => 0,
                    'filepath' => '/',
                    'filename' => 'oriented.jpg',
                ], ob_get_clean());
                $info = $source->get_imageinfo();
            }
            foreach (self::SIZES as $width) {
                $record = [
                    'contextid' => $contextid,
                    'component' => 'theme_ltq',
                    'filearea' => self::SIZED_AREA,
                    'itemid' => 0,
                    'filepath' => '/',
                    'filename' => self::filename($width),
                    'mimetype' => 'image/webp',
                ];
                foreach (self::QUALITIES as $quality) {
                    $target = min($width, $info['width']);
                    $file = $fs->convert_image($record, $source, $target, null, true, $quality);
                    if ($width > 1280 || $file->get_filesize() <= self::BUDGET || $quality === min(self::QUALITIES)) {
                        break;
                    }
                    $file->delete();
                }
            }
            $fs->delete_area_files($contextid, 'theme_ltq', self::WORK_AREA);
        } catch (\Throwable $e) {
            $fs->delete_area_files($contextid, 'theme_ltq', self::SIZED_AREA);
            $fs->delete_area_files($contextid, 'theme_ltq', self::WORK_AREA);
            debugging('The login background could not be converted: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
        return true;
    }

    /**
     * CSS of the brand panel with the image, or an empty string without an image.
     *
     * @param \theme_config $theme Theme config.
     * @return string
     */
    public static function css(\theme_config $theme): string {
        if (empty($theme->settings->loginbackground)) {
            return '';
        }
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $css = '';
        foreach (self::SIZES as $viewport => $width) {
            $filename = self::filename($width);
            if (!$fs->file_exists($contextid, 'theme_ltq', self::SIZED_AREA, 0, '/', $filename)) {
                return '';
            }
            $url = \moodle_url::make_pluginfile_url(
                $contextid,
                'theme_ltq',
                self::SIZED_AREA,
                theme_get_revision(),
                '/',
                $filename
            )->out(false);
            $css .= "@media (min-width: {$viewport}px) {\n"
                . "    .ltq-login .ltq-login__panel {\n        background-image: url(\"{$url}\");\n    }\n}\n";
        }
        return ".ltq-login .ltq-login__panel {\n    background-position: center;\n    background-size: cover;\n}\n"
            . ".ltq-login .ltq-login__panel-content {\n    padding: var(--ltq-space-lg);\n"
            . "    border-radius: var(--ltq-radius-container);\n"
            . "    background-color: var(--ltq-g-color-primary-950);\n    color: var(--ltq-g-color-neutral-0);\n}\n"
            // Headings in the login instructions would otherwise keep the dark heading colour of the light mode.
            . ".ltq-login .ltq-login__panel-content :is(h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6) {\n"
            . "    color: inherit;\n}\n"
            . $css
            . "@media (forced-colors: active) {\n    .ltq-login .ltq-login__panel {\n        background-image: none;\n    }\n}\n";
    }
}
