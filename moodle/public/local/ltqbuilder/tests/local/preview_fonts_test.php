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

use local_ltqbuilder\builder_setup;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the font endpoint of the preview (OP-7.B01): token, origin, only declared font files, path traversal.
 *
 * The fixture themes in tests/fixtures/fonttheme and fontparent stand in for a theme and its parent, so the tests do
 * not depend on the fonts of an installed theme.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(preview_fonts::class)]
final class preview_fonts_test extends \advanced_testcase {
    use builder_setup;

    /**
     * Folders of the fixture theme and its parent.
     *
     * @return string[]
     */
    private static function dirs(): array {
        return [__DIR__ . '/../fixtures/fonttheme', __DIR__ . '/../fixtures/fontparent'];
    }

    /**
     * A valid preview token of a new front page.
     *
     * @return string
     */
    private function token(): string {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks();
        $this->enable_builder();
        $page = $this->create_frontpage();
        return preview_token::create((int) $page->get('id'), (int) $page->get('draftrevid'), (int) get_admin()->id);
    }

    public function test_font_faces_of_theme_and_parent(): void {
        $faces = preview_fonts::font_faces(self::dirs());
        sort($faces['fonts']);
        $this->assertSame(['demo-sans.woff2', 'parent-serif.woff2', 'sub/demo-bold.woff2'], $faces['fonts']);
        // Parents first, so the theme can override them.
        $this->assertLessThan(strpos($faces['css'], 'Demo Sans'), strpos($faces['css'], 'Parent Serif'));
        $this->assertStringNotContainsString('version.php', $faces['css']);
        $this->assertStringNotContainsString('fa-solid', $faces['css']);
    }

    public function test_css_points_to_the_endpoint_with_the_token(): void {
        $css = preview_fonts::css(preview_fonts::font_faces(self::dirs()), 'abc.def');
        $this->assertStringContainsString('/local/ltqbuilder/font.php?token=abc.def&font=demo-sans.woff2', $css);
        $this->assertStringContainsString('font=sub%2Fdemo-bold.woff2', $css);
        $this->assertStringNotContainsString('[[font:', $css);
    }

    public function test_resolve_only_declared_font_files(): void {
        $dirs = self::dirs();
        $faces = preview_fonts::font_faces($dirs);
        $this->assertStringEndsWith('/fonttheme/fonts/demo-sans.woff2', preview_fonts::resolve($dirs, $faces, 'demo-sans.woff2'));
        $this->assertStringEndsWith(
            '/fonttheme/fonts/sub/demo-bold.woff2',
            preview_fonts::resolve($dirs, $faces, 'sub/demo-bold.woff2')
        );
        $this->assertStringEndsWith(
            '/fontparent/fonts/parent-serif.woff2',
            preview_fonts::resolve($dirs, $faces, 'parent-serif.woff2')
        );
        // A font file in the folder that no font face declares.
        $this->assertNull(preview_fonts::resolve($dirs, $faces, 'undeclared.woff2'));
        // Other files and path traversal.
        foreach (
            ['readme.txt', '../../version.php', '../fonttheme/fonts/demo-sans.woff2', '/etc/passwd',
                'sub/../demo-sans.woff2', 'demo-sans.woff2%00.php', 'sub\\demo-bold.woff2', ''] as $name
        ) {
            $this->assertNull(preview_fonts::resolve($dirs, $faces, $name), $name);
        }
    }

    public function test_resolve_refuses_links_out_of_the_fonts_folder(): void {
        if (!function_exists('symlink')) {
            $this->markTestSkipped('No symbolic links.');
        }
        $dir = make_request_directory();
        mkdir($dir . '/theme/fonts', 0777, true);
        mkdir($dir . '/theme/scss', 0777, true);
        file_put_contents($dir . '/secret.woff2', 'secret');
        file_put_contents($dir . '/theme/scss/fonts.scss', '@font-face { font-family: "X"; src: url("[[font:theme|x.woff2]]"); }');
        if (!@symlink($dir . '/secret.woff2', $dir . '/theme/fonts/x.woff2')) {
            $this->markTestSkipped('No symbolic links.');
        }
        $faces = preview_fonts::font_faces([$dir . '/theme']);
        $this->assertSame(['x.woff2'], $faces['fonts']);
        $this->assertNull(preview_fonts::resolve([$dir . '/theme'], $faces, 'x.woff2'));
    }

    public function test_origin(): void {
        $this->assertTrue(preview_fonts::origin_allowed('null'));
        $this->assertTrue(preview_fonts::origin_allowed(null));
        $site = parse_url((new \moodle_url('/'))->out(false));
        $own = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
        $this->assertTrue(preview_fonts::origin_allowed($own));
        $this->assertFalse(preview_fonts::origin_allowed('https://attacker.example'));
        $this->assertFalse(preview_fonts::origin_allowed($own . '.attacker.example'));
        $this->assertFalse(preview_fonts::origin_allowed(''));
    }

    public function test_mimetype(): void {
        $this->assertSame('font/woff2', preview_fonts::mimetype('a/b.woff2'));
        $this->assertSame('font/ttf', preview_fonts::mimetype('a.TTF'));
    }

    public function test_handle_font_with_token(): void {
        $token = $this->token();
        $response = preview_fonts::handle($token, false, 'demo-sans.woff2', 'null', self::dirs());
        $this->assertSame(200, $response['status']);
        $this->assertSame('null', $response['headers']['Access-Control-Allow-Origin']);
        $this->assertSame('font/woff2', $response['headers']['Content-Type']);
        $this->assertSame('nosniff', $response['headers']['X-Content-Type-Options']);
        $this->assertStringEndsWith('/demo-sans.woff2', $response['file']);

        $css = preview_fonts::handle($token, true, '', 'null', self::dirs());
        $this->assertSame(200, $css['status']);
        $this->assertStringStartsWith('text/css', $css['headers']['Content-Type']);
        $this->assertStringContainsString('token=' . $token, $css['body']);
    }

    public function test_handle_refuses(): void {
        $token = $this->token();
        // Other origin.
        $this->assertSame(403, preview_fonts::handle(
            $token,
            false,
            'demo-sans.woff2',
            'https://attacker.example',
            self::dirs()
        )['status']);
        // Missing, changed and expired tokens.
        $this->assertSame(404, preview_fonts::handle('', false, 'demo-sans.woff2', 'null', self::dirs())['status']);
        $this->assertSame(404, preview_fonts::handle($token . 'x', false, 'demo-sans.woff2', 'null', self::dirs())['status']);
        $payload = preview_token::verify($token);
        $expired = preview_token::create($payload['page'], $payload['revision'], $payload['user'], time() - 3600);
        $this->assertSame(404, preview_fonts::handle($expired, true, '', 'null', self::dirs())['status']);
        // Valid token, but no declared font file.
        foreach (['readme.txt', '../../version.php', 'undeclared.woff2'] as $name) {
            $response = preview_fonts::handle($token, false, $name, 'null', self::dirs());
            $this->assertSame(404, $response['status'], $name);
            $this->assertNull($response['file']);
            $this->assertArrayNotHasKey('Access-Control-Allow-Origin', $response['headers']);
        }
        // The person lost the right to edit.
        $user = $this->getDataGenerator()->create_user();
        $page = page_manager::find_page(\context_system::instance(), 'frontpage', '');
        $foreign = preview_token::create((int) $page->get('id'), (int) $page->get('draftrevid'), (int) $user->id);
        $this->assertSame(404, preview_fonts::handle($foreign, false, 'demo-sans.woff2', 'null', self::dirs())['status']);
        // Switched off.
        feature::set_enabled(false);
        $this->assertSame(404, preview_fonts::handle($token, false, 'demo-sans.woff2', 'null', self::dirs())['status']);
    }

    public function test_theme_font_faces_are_cached_per_theme(): void {
        $this->resetAfterTest();
        $theme = \theme_config::load('boost');
        $faces = preview_fonts::theme_font_faces($theme);
        $this->assertSame($faces, preview_fonts::theme_font_faces($theme));
        $this->assertSame($faces['fonts'] !== [], preview_fonts::has_fonts($theme));
        $this->assertSame([$theme->dir], array_slice(preview_fonts::theme_dirs($theme), 0, 1));
    }
}
