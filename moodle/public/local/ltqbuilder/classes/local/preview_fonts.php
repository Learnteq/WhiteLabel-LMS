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

/**
 * Fonts of the theme for the sandboxed preview (OP-7.B01, spike OP-5.T02 section 5 item 3).
 *
 * The preview document has an opaque origin. Browsers load web fonts in CORS mode, and the font script of the core
 * sends no Access-Control-Allow-Origin header, so the preview showed fallback fonts. The plugin serves the font
 * files of the theme itself, only with a valid preview token and with Access-Control-Allow-Origin: null, and adds a
 * style sheet that repeats the font faces of the theme with these addresses. Only files that a font face of the theme
 * declares with [[font:theme|...]] are served; names are checked like the core does and must stay inside a fonts
 * folder of the theme or one of its parents.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview_fonts {
    /** @var string Pattern of a font name, as in theme/font.php of the core. */
    public const NAME_PATTERN = '/^[a-z0-9_-]+(?:\/[a-z0-9_-]+)*\.(woff2|woff|ttf|otf)$/iD';

    /** @var array Media types per extension. */
    public const MIMETYPES = ['woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'otf' => 'font/otf'];

    /** @var int Largest source file that is searched for font faces, in bytes. */
    private const MAX_SOURCE = 2097152;

    /**
     * Folders of a theme and its parents, the theme first, then the parents from the immediate parent.
     *
     * @param \theme_config $theme Theme.
     * @return string[]
     */
    public static function theme_dirs(\theme_config $theme): array {
        $dirs = [$theme->dir];
        foreach ($theme->parents ?? [] as $parent) {
            $dir = \core_component::get_plugin_directory('theme', $parent);
            if ($dir !== null && is_dir($dir)) {
                $dirs[] = $dir;
            }
        }
        return $dirs;
    }

    /**
     * Font faces that the sources of the themes declare with fonts of the theme, in declaration order (parents first).
     *
     * @param string[] $dirs Theme folders, the theme first.
     * @return array Keys css (rules with [[font:theme|name]] placeholders) and fonts (declared names).
     */
    public static function font_faces(array $dirs): array {
        $rules = [];
        $fonts = [];
        foreach (array_reverse($dirs) as $dir) {
            foreach (self::sources($dir) as $file) {
                $content = (string) file_get_contents($file);
                if (strpos($content, '[[font:theme|') === false) {
                    continue;
                }
                if (!preg_match_all('/@font-face\s*\{[^{}]*\}/', $content, $matches)) {
                    continue;
                }
                foreach ($matches[0] as $rule) {
                    if (!preg_match_all('/\[\[font:theme\|([^\]]+)\]\]/', $rule, $names)) {
                        continue;
                    }
                    $valid = true;
                    foreach ($names[1] as $name) {
                        $valid = $valid && preg_match(self::NAME_PATTERN, $name);
                    }
                    $normalised = preg_replace('/\s+/', ' ', $rule);
                    if (!$valid || isset($rules[$normalised])) {
                        continue;
                    }
                    $rules[$normalised] = true;
                    foreach ($names[1] as $name) {
                        $fonts[$name] = true;
                    }
                }
            }
        }
        return ['css' => implode("\n", array_keys($rules)), 'fonts' => array_keys($fonts)];
    }

    /**
     * Source files of a theme folder that may declare font faces: SCSS below scss and CSS in style.
     *
     * @param string $dir Theme folder.
     * @return string[]
     */
    private static function sources(string $dir): array {
        $files = [];
        foreach (['scss' => 'scss', 'style' => 'css'] as $folder => $extension) {
            if (!is_dir($dir . '/' . $folder)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir . '/' . $folder, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === $extension && $file->getSize() <= self::MAX_SOURCE) {
                    $files[] = $file->getPathname();
                }
            }
        }
        sort($files);
        return $files;
    }

    /**
     * Font faces of a theme, cached per theme and theme revision.
     *
     * @param \theme_config $theme Theme.
     * @return array Keys css and fonts, see font_faces().
     */
    public static function theme_font_faces(\theme_config $theme): array {
        $cache = \cache::make('local_ltqbuilder', 'fontfaces');
        $key = preg_replace('/[^a-z0-9_]/', '', $theme->name) . '_' . max(0, (int) theme_get_revision());
        $faces = $cache->get($key);
        if (!is_array($faces)) {
            $faces = self::font_faces(self::theme_dirs($theme));
            $cache->set($key, $faces);
        }
        return $faces;
    }

    /**
     * Whether a theme declares fonts of its own.
     *
     * @param \theme_config $theme Theme.
     * @return bool
     */
    public static function has_fonts(\theme_config $theme): bool {
        return self::theme_font_faces($theme)['fonts'] !== [];
    }

    /**
     * Address of the style sheet with the font faces for a preview.
     *
     * @param string $token Preview token.
     * @return \moodle_url
     */
    public static function css_url(string $token): \moodle_url {
        return new \moodle_url('/local/ltqbuilder/font.php', ['token' => $token, 'css' => 1]);
    }

    /**
     * Address of a font file for a preview.
     *
     * @param string $token Preview token.
     * @param string $font Font name.
     * @return \moodle_url
     */
    public static function font_url(string $token, string $font): \moodle_url {
        return new \moodle_url('/local/ltqbuilder/font.php', ['token' => $token, 'font' => $font]);
    }

    /**
     * Style sheet with the font faces, pointing to the font endpoint with the token.
     *
     * @param array $faces Result of font_faces().
     * @param string $token Preview token.
     * @return string CSS.
     */
    public static function css(array $faces, string $token): string {
        return (string) preg_replace_callback(
            '/\[\[font:theme\|([^\]]+)\]\]/',
            fn(array $m): string => self::font_url($token, $m[1])->out(false),
            $faces['css']
        );
    }

    /**
     * Path of a font file, or null if the name is not a declared font of the theme or leaves the fonts folders.
     *
     * @param string[] $dirs Theme folders, the theme first.
     * @param array $faces Result of font_faces().
     * @param string $font Requested font name.
     * @return string|null
     */
    public static function resolve(array $dirs, array $faces, string $font): ?string {
        if (!preg_match(self::NAME_PATTERN, $font) || !in_array($font, $faces['fonts'], true)) {
            return null;
        }
        foreach ($dirs as $dir) {
            $base = realpath($dir . '/fonts');
            if ($base === false) {
                continue;
            }
            $path = realpath($base . '/' . $font);
            if ($path !== false && is_file($path) && str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * Media type of a font file.
     *
     * @param string $font Font name.
     * @return string
     */
    public static function mimetype(string $font): string {
        return self::MIMETYPES[strtolower(pathinfo($font, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    /**
     * Whether a request origin may load the fonts: the opaque origin of the sandboxed preview ("null"), the site
     * itself, or no origin (same-origin requests without CORS).
     *
     * @param string|null $origin Value of the Origin header, null if absent.
     * @return bool
     */
    public static function origin_allowed(?string $origin): bool {
        global $CFG;
        if ($origin === null || $origin === 'null') {
            return true;
        }
        $site = parse_url($CFG->wwwroot);
        $own = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
        return $origin === $own;
    }

    /**
     * Answer a request of the font endpoint (font.php).
     *
     * @param string $token Preview token.
     * @param bool $css Whether the style sheet with the font faces is asked for.
     * @param string $font Font name for a font file.
     * @param string|null $origin Value of the Origin header, null if absent.
     * @param string[]|null $dirs Theme folders, the theme first; null for the theme of the page.
     * @return array Keys status (HTTP status), headers (name => value), body (text or null) and file (path or null).
     */
    public static function handle(string $token, bool $css, string $font, ?string $origin, ?array $dirs = null): array {
        global $PAGE;
        $refuse = fn(int $status): array => ['status' => $status, 'headers' => [], 'body' => null, 'file' => null];
        if (!self::origin_allowed($origin)) {
            return $refuse(403);
        }
        $payload = preview_token::verify($token);
        $page = $payload ? \local_ltqbuilder\persistent\page::get_record(['id' => $payload['page']]) : null;
        if (!$payload || !$page || !preview_token::authorise($payload, $page) || !feature::enabled($page->get_context())) {
            return $refuse(404);
        }
        if ($dirs === null) {
            $PAGE->set_context($page->get_context());
            $dirs = self::theme_dirs($PAGE->theme);
            $faces = self::theme_font_faces($PAGE->theme);
        } else {
            $faces = self::font_faces($dirs);
        }
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=' . preview_token::LIFETIME,
            'Vary' => 'Origin',
        ];
        if ($css) {
            return ['status' => 200, 'headers' => $headers + ['Content-Type' => 'text/css; charset=utf-8'],
                'body' => self::css($faces, $token), 'file' => null];
        }
        $path = self::resolve($dirs, $faces, $font);
        if ($path === null) {
            return $refuse(404);
        }
        return ['status' => 200, 'headers' => $headers + [
            'Access-Control-Allow-Origin' => 'null',
            'Content-Type' => self::mimetype($font),
            'Content-Length' => (string) filesize($path),
        ], 'body' => null, 'file' => $path];
    }
}
