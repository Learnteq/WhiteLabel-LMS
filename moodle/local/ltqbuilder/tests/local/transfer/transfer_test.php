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

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\persistent\page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/builder_setup.php');

/**
 * Tests of export and import of pages as ZIP packages (ADR-0015 decision 10, US-E20-004).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(importer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\pages_imported::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\page_deleted::class)]
final class transfer_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks('hooks.php');
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * Front page with an image and a block of the test plugin.
     *
     * @return page
     */
    private function page_with_media(): page {
        global $CFG;
        $doc = self::doc([
            self::block('hero', ['heading' => 'Learn with us']),
            self::block('image', ['file' => 'campus.png', 'alt' => 'Our campus', 'decorative' => false]),
            self::block('local_ltqfixture_quote', ['quote' => 'A quote', 'source' => 'Somebody'], 2),
        ]);
        $page = $this->create_frontpage($doc);
        get_file_storage()->create_file_from_pathname(['contextid' => \context_system::instance()->id,
            'component' => 'local_ltqbuilder', 'filearea' => media::FILEAREA, 'itemid' => (int) $page->get('id'), 'filepath' => '/',
            'filename' => 'campus.png'], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        page_manager::save_draft($page, $doc, (int) get_admin()->id);
        page_manager::release_lock($page, (int) get_admin()->id);
        return $page;
    }

    /**
     * Build a ZIP file.
     *
     * @param array $entries Path => content.
     * @param int $compression Compression method of ZipArchive.
     * @return string Path.
     */
    private static function zip(array $entries, int $compression = \ZipArchive::CM_DEFLATE): string {
        $path = make_request_directory() . '/package.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
            $zip->setCompressionName($name, $compression);
        }
        $zip->close();
        return $path;
    }

    /**
     * Entries of an exported package.
     *
     * @param string $path Path of the ZIP file.
     * @return array Path => content.
     */
    private static function entries(string $path): array {
        $zip = new \ZipArchive();
        $zip->open($path);
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();
        return $entries;
    }

    /**
     * Error message of a rejected package, or an empty string.
     *
     * @param string $path Path of the ZIP file.
     * @return string
     */
    private static function rejection(string $path): string {
        try {
            importer::read($path);
            return '';
        } catch (\moodle_exception $e) {
            return $e->errorcode . ': ' . $e->getMessage();
        }
    }

    public function test_export_contains_document_manifest_and_media(): void {
        $page = $this->page_with_media();
        $entries = self::entries(exporter::export($page));
        $this->assertEqualsCanonicalizing(['page.json', 'manifest.json', 'media/campus.png'], array_keys($entries));
        $manifest = json_decode($entries['manifest.json']);
        $this->assertSame('ltq-page-package', $manifest->format);
        $this->assertSame(document::SCHEMA_VERSION, $manifest->schemaVersion);
        $this->assertSame(1, $manifest->blockVersions->hero);
        $this->assertSame(2, $manifest->blockVersions->local_ltqfixture_quote);
        $this->assertSame('frontpage', $manifest->page->kind);
        $this->assertSame(sha1($entries['media/campus.png']), $manifest->media[0]->sha1);
        $doc = document::decode($entries['page.json']);
        $this->assertSame('Learn with us', $doc->sections[0]->columns[0]->blocks[0]->props->heading);
        $this->assertStringEndsWith('.zip', exporter::filename($page));
    }

    public function test_import_round_trip_keeps_unknown_block_types(): void {
        $page = $this->page_with_media();
        $path = exporter::export($page);
        $admin = (int) get_admin()->id;

        // Without the test plugin the quote type is unknown: it is kept, not deleted (R-CC-02).
        $this->use_hooks(null);
        $pageid = (int) $page->get('id');
        $sink = $this->redirectEvents();
        page_manager::delete_page($page, $admin);
        $events = $sink->get_events();
        $this->assertInstanceOf(\local_ltqbuilder\event\page_deleted::class, end($events));
        $this->assertSame($pageid, (int) end($events)->objectid);
        $sink->clear();
        $imported = importer::import($path, null, $admin);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqbuilder\event\pages_imported
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqbuilder\event\pages_imported::class);
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame((int) $imported->get('id'), (int) $events[0]->objectid);
        $this->assertSame(['pagecount' => 1, 'schemaversion' => document::SCHEMA_VERSION], $events[0]->other);
        $this->assertSame('frontpage', $imported->get('kind'));
        $doc = page_manager::load_document(page_manager::get_draft($imported));
        $types = array_map(fn($entry) => $entry['block']->type, document::blocks($doc));
        $this->assertSame(['hero', 'image', 'local_ltqfixture_quote'], $types);
        $this->assertSame('A quote', $doc->sections[0]->columns[0]->blocks[2]->props->quote);
        $image = $doc->sections[0]->columns[0]->blocks[1]->props;
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $image->contenthash, 'Imported media are stamped.');
        $media = new media(\context_system::instance(), (int) $imported->get('id'));
        $this->assertNotNull($media->get('campus.png', $image->contenthash));
        $this->assertNull(page_manager::get_lock($imported), 'The import does not keep a lock.');

        // A second import becomes a new draft revision of the page.
        $before = count(page_manager::get_revisions($imported));
        importer::import($path, $imported, $admin);
        $this->assertCount($before + 1, page_manager::get_revisions($imported));
        try {
            importer::import($path, null, $admin);
            $this->fail('The page exists already.');
        } catch (\moodle_exception $e) {
            $this->assertSame('pageexists', $e->errorcode);
        }
    }

    public function test_zip_slip_is_rejected(): void {
        $page = $this->page_with_media();
        $entries = self::entries(exporter::export($page));
        foreach (
            ['../evil.php', '/etc/passwd', 'media/../page.json', 'media/sub/campus.png', 'media\\campus.png',
                'media/..\\..\\evil.png', 'media/.htaccess', 'other.txt', 'Page.json', "media/a\x01b.png"] as $name
        ) {
            $path = self::zip($entries + [$name => 'x']);
            $this->assertStringContainsString('importinvalid', self::rejection($path), $name);
        }
        $this->assertSame('media', importer::classify('media/campus image.png'));
        $this->assertNull(importer::classify('media/'));
        $this->assertNull(importer::classify('./page.json'));
    }

    public function test_zip_bomb_and_limits_are_rejected(): void {
        $page = $this->page_with_media();
        $entries = self::entries(exporter::export($page));
        // Two megabytes of zeros compress far beyond the allowed ratio.
        $bomb = self::zip($entries + ['media/zeros.png' => str_repeat("\0", 2 * 1024 * 1024)]);
        $this->assertStringContainsString(get_string('importratio', 'local_ltqbuilder', 'media/zeros.png'), self::rejection($bomb));
        $many = [];
        for ($i = 0; $i <= importer::MAX_ENTRIES; $i++) {
            $many["media/f{$i}.png"] = 'x';
        }
        $this->assertStringContainsString(
            get_string('importtoomany', 'local_ltqbuilder', importer::MAX_ENTRIES),
            self::rejection(self::zip($entries + $many))
        );
        $large = self::zip(['page.json' => str_repeat(' ', document::MAX_BYTES + 1)] + $entries, \ZipArchive::CM_STORE);
        $this->assertStringContainsString('importinvalid', self::rejection($large));
    }

    /**
     * Write a wrong uncompressed size into the local header and the central directory of the first entry with the
     * given name, as an attacker can do.
     *
     * @param string $path Path of the ZIP file.
     * @param string $name Entry.
     * @param int $size Size to state.
     * @return void
     */
    private static function state_size(string $path, string $name, int $size): void {
        $data = file_get_contents($path);
        $packed = pack('V', $size);
        foreach (["PK\x03\x04" => [22, 26, 30], "PK\x01\x02" => [24, 28, 46]] as $signature => [$at, $namelength, $start]) {
            $offset = 0;
            while (($offset = strpos($data, $signature, $offset)) !== false) {
                $length = unpack('v', substr($data, $offset + $namelength, 2))[1];
                if (substr($data, $offset + $start, $length) === $name) {
                    $data = substr_replace($data, $packed, $offset + $at, 4);
                }
                $offset += 4;
            }
        }
        file_put_contents($path, $data);
    }

    public function test_stated_sizes_are_not_trusted(): void {
        $page = $this->page_with_media();
        $entries = self::entries(exporter::export($page));
        // Twenty megabytes of zeros that the archive states as 1000 bytes: before the fix, the ratio check (from
        // 1 MB stated size) and the total were bypassed and all 20 MB were written to disk.
        $path = self::zip($entries + ['media/a.png' => str_repeat("\0", 20 * 1024 * 1024)]);
        self::state_size($path, 'media/a.png', 1000);
        $zip = new \ZipArchive();
        $zip->open($path);
        $this->assertSame(1000, $zip->statName('media/a.png', \ZipArchive::FL_UNCHANGED)['size'], 'The archive lies.');
        $zip->close();
        $this->assertStringContainsString(get_string('importsize', 'local_ltqbuilder', 'media/a.png'), self::rejection($path));

        // A stated size above the content is rejected as well.
        $path = self::zip($entries);
        self::state_size($path, 'media/campus.png', strlen($entries['media/campus.png']) + 10);
        $this->assertStringContainsString(
            get_string('importsize', 'local_ltqbuilder', 'media/campus.png'),
            self::rejection($path)
        );
    }

    public function test_import_into_a_locked_page_leaves_the_media_unchanged(): void {
        global $CFG;
        $page = $this->page_with_media();
        $admin = (int) get_admin()->id;
        $context = \context_system::instance();
        // The package carries a different campus.png.
        $entries = self::entries(exporter::export($page));
        $other = file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png') . 'other';
        $entries['media/campus.png'] = $other;
        $manifest = json_decode($entries['manifest.json']);
        $manifest->media[0]->sha1 = sha1($other);
        $entries['manifest.json'] = json_encode($manifest);
        $path = self::zip($entries);
        $fs = get_file_storage();
        $hash = fn(): string => $fs->get_file(
            $context->id,
            'local_ltqbuilder',
            media::FILEAREA,
            (int) $page->get('id'),
            '/',
            'campus.png'
        )->get_contenthash();
        $before = $hash();
        $revisions = count(page_manager::get_revisions($page));

        $editor = $this->getDataGenerator()->create_user();
        page_manager::acquire_lock($page, (int) $editor->id);
        try {
            importer::import($path, $page, $admin);
            $this->fail('The page is locked by another person.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }
        $this->assertSame($before, $hash(), 'The working area is unchanged.');
        $this->assertCount($revisions, page_manager::get_revisions($page));
        $this->assertSame((int) $editor->id, (int) page_manager::get_lock($page)->get('userid'));
        page_manager::release_lock($page, (int) $editor->id);

        // Without the lock the file is replaced and the backup is gone.
        importer::import($path, $page, $admin);
        $this->assertSame(sha1($other), $hash());
        $this->assertCount(1, $fs->get_area_files(
            $context->id,
            'local_ltqbuilder',
            media::FILEAREA,
            (int) $page->get('id'),
            'id',
            false
        ));
        $this->assertNull(page_manager::get_lock($page));
    }

    public function test_import_after_a_parallel_save_leaves_the_media_unchanged(): void {
        global $CFG;
        $page = $this->page_with_media();
        $admin = (int) get_admin()->id;
        $context = \context_system::instance();
        $entries = self::entries(exporter::export($page));
        $other = file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png') . 'other';
        $entries['media/campus.png'] = $other;
        $manifest = json_decode($entries['manifest.json']);
        $manifest->media[0]->sha1 = sha1($other);
        $entries['manifest.json'] = json_encode($manifest);
        $path = self::zip($entries);
        $fs = get_file_storage();
        $before = $fs->get_file($context->id, 'local_ltqbuilder', media::FILEAREA, (int) $page->get('id'), '/', 'campus.png')
            ->get_contenthash();

        // The page object of the import is older than the draft: somebody saved in the meantime.
        $stale = new page((int) $page->get('id'));
        page_manager::save_draft($page, page_manager::load_document(page_manager::get_draft($page)), $admin);
        page_manager::release_lock($page, $admin);
        $stale->set('draftrevid', 1);
        try {
            importer::import($path, $stale, $admin);
            $this->fail('The draft changed.');
        } catch (\moodle_exception $e) {
            $this->assertSame('conflict', $e->errorcode);
        }
        $this->assertSame($before, $fs->get_file(
            $context->id,
            'local_ltqbuilder',
            media::FILEAREA,
            (int) $page->get('id'),
            '/',
            'campus.png'
        )->get_contenthash());
        $this->assertNull(page_manager::get_lock($page), 'The lock taken for the check is released.');
    }

    public function test_content_and_manifest_are_checked(): void {
        $page = $this->page_with_media();
        $entries = self::entries(exporter::export($page));
        $this->assertSame('', self::rejection(self::zip($entries)), 'The exported package is valid.');

        $fake = $entries;
        $fake['media/campus.png'] = '<?php echo "evil";';
        $this->assertStringContainsString(
            get_string('importmediachecksum', 'local_ltqbuilder', 'campus.png'),
            self::rejection(self::zip($fake))
        );

        $manifest = json_decode($entries['manifest.json']);
        $manifest->media[0]->file = 'campus.php';
        $manifest->media[0]->sha1 = sha1('<?php echo 1;');
        $script = ['page.json' => $entries['page.json'], 'manifest.json' => json_encode($manifest),
            'media/campus.php' => '<?php echo 1;'];
        $this->assertStringContainsString(
            get_string('importmediatype', 'local_ltqbuilder', 'campus.php'),
            self::rejection(self::zip($script))
        );

        $missing = $entries;
        unset($missing['media/campus.png']);
        $this->assertStringContainsString(
            get_string('importmediamissing', 'local_ltqbuilder', 'campus.png'),
            self::rejection(self::zip($missing))
        );

        $nomanifest = $entries;
        unset($nomanifest['manifest.json']);
        $this->assertStringContainsString(get_string('importmissing', 'local_ltqbuilder'), self::rejection(self::zip($nomanifest)));

        $badmanifest = $entries;
        $badmanifest['manifest.json'] = json_encode(['format' => 'something else']);
        $this->assertStringContainsString('manifest.json', self::rejection(self::zip($badmanifest)));

        $this->assertStringContainsString(
            get_string('importnotzip', 'local_ltqbuilder'),
            self::rejection(make_request_directory() . '/missing.zip')
        );

        // The document is validated against the schema on import.
        $invalid = $entries;
        $doc = document::decode($entries['page.json']);
        $doc->sections[0]->columns[0]->blocks[0]->props->heading = '';
        $invalid['page.json'] = document::encode($doc);
        page_manager::delete_page($page, (int) get_admin()->id);
        $this->expectException(\local_ltqbuilder\local\document\invalid_document_exception::class);
        importer::import(self::zip($invalid), null, (int) get_admin()->id);
    }

    public function test_media_content_check(): void {
        global $CFG;
        $dir = make_request_directory();
        $cases = [
            'ok.png' => [file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png'), true],
            'ok.vtt' => ["WEBVTT\n\n", true],
            'ok.webm' => ["\x1A\x45\xDF\xA3rest", true],
            'ok.mp4' => ["\0\0\0\x18ftypmp42", true],
            'bad.png' => ['GIF89a', false],
            'bad.vtt' => ['<script>', false],
            'bad.svg' => ['<svg/>', false],
        ];
        foreach ($cases as $name => [$content, $valid]) {
            file_put_contents("$dir/$name", $content);
            try {
                importer::check_media($name, "$dir/$name");
                $this->assertTrue($valid, $name);
            } catch (\moodle_exception $e) {
                $this->assertFalse($valid, $name);
            }
        }
    }
}
