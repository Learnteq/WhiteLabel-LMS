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

use theme_ltq\local\tokens\brand;
use theme_ltq\local\tokens\color;

/**
 * Tests of the background image of the login page (US-E01-001 AK1, US-E15-004 AK1 and AK2).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(login_background::class)]
final class login_background_test extends \advanced_testcase {
    /**
     * Store a PNG of the given size as uploaded image and run the callback of the setting.
     *
     * @param int $width Width.
     * @param int $height Height.
     * @return void
     */
    private function upload(int $width, int $height): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/ltq/lib.php');
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_ltq',
            'filearea' => login_background::SOURCE_AREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'photo.png',
        ], $content);
        set_config('loginbackground', '/photo.png', 'theme_ltq');
        theme_ltq_loginbackground_updated();
    }

    /**
     * Generated files, keyed by file name.
     *
     * @return \stored_file[]
     */
    private function sized(): array {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'theme_ltq',
            login_background::SIZED_AREA,
            0,
            'filename',
            false
        );
        $result = [];
        foreach ($files as $file) {
            $result[$file->get_filename()] = $file;
        }
        return $result;
    }

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        if (!function_exists('imagewebp')) {
            $this->markTestSkipped('GD without WebP support.');
        }
    }

    /**
     * The upload is delivered as WebP in three widths, without enlarging (US-E15-004 AK1).
     */
    public function test_three_webp_sizes(): void {
        $this->upload(1600, 900);
        $files = $this->sized();
        $widths = [];
        foreach ($files as $name => $file) {
            $this->assertSame('image/webp', $file->get_mimetype());
            $widths[$name] = $file->get_imageinfo()['width'];
        }
        $this->assertEquals(['login-768.webp' => 768, 'login-1280.webp' => 1280, 'login-1920.webp' => 1600], $widths);
    }

    /**
     * A photo stored sideways with EXIF orientation 6 is upright afterwards; no temporary file remains.
     */
    public function test_exif_orientation(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/ltq/lib.php');
        if (!function_exists('exif_read_data')) {
            $this->markTestSkipped('PHP without the exif extension.');
        }
        // Red left half: turned 90 degrees clockwise it is the top half.
        $image = imagecreatetruecolor(1600, 900);
        imagefilledrectangle($image, 0, 0, 799, 899, 0xff0000);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        // Big-endian TIFF: IFD0 with Orientation and the pointer to the Exif IFD, which holds the image size.
        $tiff = "MM\x00\x2a" . pack('N', 8)
            . pack('n', 2) . pack('nnNnn', 0x0112, 3, 1, 6, 0) . pack('nnNN', 0x8769, 4, 1, 38) . pack('N', 0)
            . pack('n', 2) . pack('nnNN', 0xa002, 4, 1, 1600) . pack('nnNN', 0xa003, 4, 1, 900) . pack('N', 0);
        $app1 = "Exif\x00\x00" . $tiff;
        get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_ltq',
            'filearea' => login_background::SOURCE_AREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'photo.jpg',
        ], substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpeg, 2));
        theme_ltq_loginbackground_updated();

        $files = $this->sized();
        $this->assertEqualsCanonicalizing(['login-768.webp', 'login-1280.webp', 'login-1920.webp'], array_keys($files));
        $info = $files['login-1920.webp']->get_imageinfo();
        $this->assertSame([900, 1600], [$info['width'], $info['height']]);
        $result = imagecreatefromstring($files['login-1920.webp']->get_content());
        $this->assertGreaterThan(200, imagecolorsforindex($result, imagecolorat($result, 450, 400))['red']);
        $this->assertLessThan(60, imagecolorsforindex($result, imagecolorat($result, 450, 1200))['red']);
    }

    /**
     * A copy left over by an aborted conversion is removed; it never lies in the served file area (QA-TH0.5.0-003).
     */
    public function test_leftover_work_file_removed(): void {
        $this->assertNotSame(login_background::SIZED_AREA, login_background::WORK_AREA);
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $fs->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'theme_ltq',
            'filearea' => login_background::WORK_AREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'oriented.jpg',
        ], 'left over');

        $this->assertTrue(login_background::update());
        $this->assertTrue($fs->is_area_empty($contextid, 'theme_ltq', login_background::WORK_AREA));
    }

    /**
     * After a failed conversion, saving the same file under the same name again tries again.
     */
    public function test_failed_conversion_is_retried(): void {
        global $CFG, $USER;
        require_once($CFG->libdir . '/adminlib.php');
        require_once($CFG->dirroot . '/theme/ltq/lib.php');
        $this->setAdminUser();
        $setting = new \admin_setting_configstoredfile(
            'theme_ltq/loginbackground',
            'Background',
            '',
            login_background::SOURCE_AREA,
            0,
            ['maxfiles' => 1, 'accepted_types' => ['.jpg']]
        );
        $setting->set_updatedcallback('theme_ltq_loginbackground_updated');

        foreach (['first upload', 'same file again'] as $attempt) {
            $draftid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => 'photo.jpg',
            ], str_repeat('no image ', 100));
            $original = $setting->get_setting();
            $this->assertSame('', $setting->write_setting($draftid));
            $this->assertTrue($setting->post_write_settings($original), $attempt);
            $this->assertCount(1, \core\notification::fetch(), $attempt);
        }
    }

    /**
     * Without an image the panel stays as before; removing the image removes the files.
     */
    public function test_removed_image(): void {
        $theme = \theme_config::load('ltq');
        $this->assertSame('', login_background::css($theme));

        $this->upload(800, 600);
        get_file_storage()->delete_area_files(
            \context_system::instance()->id,
            'theme_ltq',
            login_background::SOURCE_AREA
        );
        theme_ltq_loginbackground_updated();
        $this->assertSame([], $this->sized());
    }

    /**
     * One image per breakpoint from 992 px on, on an opaque text surface, and the CSS compiles.
     */
    public function test_css(): void {
        $this->upload(2000, 1000);
        $theme = \theme_config::load('ltq');
        $theme->settings->loginbackground = '/photo.png';
        $css = login_background::css($theme);
        foreach (login_background::SIZES as $viewport => $width) {
            $this->assertMatchesRegularExpression(
                "~@media \\(min-width: {$viewport}px\\)[^@]*url\\(\"[^\"]*loginbackgroundsized[^\"]*login-{$width}\\.webp\"\\)~",
                $css
            );
        }
        $this->assertStringContainsString('background-color: var(--ltq-g-color-primary-950);', $css);
        $this->assertStringContainsString($css, scss::extra($theme));

        $compiler = new \core_scss();
        $compiled = $compiler->compile(scss::extra($theme));
        $this->assertStringContainsString('login-1920.webp', $compiled);
    }

    /**
     * White panel text on the surface reaches 4.5:1 for any brand colour, whatever the image shows (AK2).
     *
     * @param string $brandcolour Brand colour.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('brand_colours')]
    public function test_text_surface_contrast(string $brandcolour): void {
        $steps = (new brand())->compute($brandcolour)['steps'];
        $this->assertGreaterThanOrEqual(4.5, color::contrast('#ffffff', $steps['950']));
    }

    /**
     * Brand colours from very light to very dark.
     *
     * @return array[]
     */
    public static function brand_colours(): array {
        return [['#ffffff'], ['#ffee00'], ['#f06418'], ['#4164ed'], ['#0b5cad'], ['#00ffaa'], ['#000000']];
    }
}
