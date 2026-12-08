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

namespace local_ltqbuilder\local\document;

use local_ltqbuilder\builder_setup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/builder_setup.php');

/**
 * Tests of page documents: schema, block schemas, migration on read, cleaning.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(document::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(migrations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(invalid_document_exception::class)]
final class document_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->use_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        \local_ltqbuilder\local\registry::reset();
        parent::tearDown();
    }

    public function test_valid_documents(): void {
        $this->assertSame([], document::validate(self::valid_doc()));
        $this->assertSame([], document::validate(document::empty_frontpage('Home', 'de')));
        $quote = self::block('local_ltqfixture_quote', ['quote' => 'Q', 'source' => 'S'], 2);
        $this->assertSame([], document::validate(self::doc([$quote])));
    }

    /**
     * Invalid documents and the pointer of the first error.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'missing meta' => ['{"schemaVersion":"1.0.0","sections":[]}', '/meta'],
            'unknown top level property' => [
                '{"schemaVersion":"1.0.0","meta":{"title":"T","lang":"en"},"sections":[],"x":1}',
                '/x',
            ],
            'free colour value' => [null, '/sections/0/background'],
            'section id no uuid' => [null, '/sections/0/id'],
            'too many columns' => [null, '/sections/0/columns'],
        ];
    }

    /**
     * Documents that do not follow the page schema are rejected with a JSON pointer.
     *
     * @param string|null $json Document, null to build it from the valid document.
     * @param string $pointer Expected pointer of the first error.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_invalid_documents(?string $json, string $pointer): void {
        if ($json === null) {
            $doc = self::valid_doc();
            match ($pointer) {
                '/sections/0/background' => $doc->sections[0]->background = '#ff0000',
                '/sections/0/id' => $doc->sections[0]->id = 'section-1',
                '/sections/0/columns' => $doc->sections[0]->columns = array_fill(0, 5, $doc->sections[0]->columns[0]),
            };
        } else {
            $doc = document::decode($json);
        }
        $errors = document::validate($doc);
        $this->assertNotEmpty($errors);
        $this->assertSame($pointer, $errors[0]['path']);
    }

    public function test_block_props_are_validated_against_the_type(): void {
        $doc = self::doc([self::block('image', ['file' => 'a.webp'])]);
        $errors = document::validate($doc);
        $this->assertSame('/sections/0/columns/0/blocks/0/props/decorative', $errors[0]['path']);

        $doc = self::doc([self::block('button', ['label' => 'Go', 'url' => 'javascript:alert(1)'], 2)]);
        $this->assertSame('/sections/0/columns/0/blocks/0/props/url', document::validate($doc)[0]['path']);

        $doc = self::doc([self::block('courselist', ['source' => 'category'])]);
        $this->assertSame('/sections/0/columns/0/blocks/0/props/categoryid', document::validate($doc)[0]['path']);
    }

    public function test_duplicate_ids_are_rejected(): void {
        $block = self::block('heading', ['text' => 'A', 'level' => 2]);
        $doc = self::doc([$block, clone $block]);
        $this->assertSame('/sections/0/columns/0/blocks/1/id', document::validate($doc)[0]['path']);
    }

    public function test_unknown_block_types_are_kept(): void {
        $doc = self::doc([self::block('local_gone_widget', ['anything' => true])]);
        $this->assertSame([], document::validate($doc));
        $this->assertFalse(document::migrate($doc));
        $this->assertSame('local_gone_widget', $doc->sections[0]->columns[0]->blocks[0]->type);
    }

    public function test_block_migration_on_read(): void {
        $doc = self::doc([
            self::block('button', ['text' => 'Browse the catalogue', 'href' => '/course/', 'target' => '_blank'], 1),
            self::block('local_ltqfixture_quote', ['text' => 'Learning never ends -- A teacher'], 1),
        ]);
        $this->assertNotEmpty(document::validate($doc));
        $this->assertTrue(document::migrate($doc));
        $button = $doc->sections[0]->columns[0]->blocks[0];
        $this->assertSame(2, $button->version);
        $this->assertEquals((object) ['label' => 'Browse the catalogue', 'url' => '/course/', 'variant' => 'primary',
            'newwindow' => true], $button->props);
        $quote = $doc->sections[0]->columns[0]->blocks[1];
        $this->assertSame(2, $quote->version);
        $this->assertSame('A teacher', $quote->props->source);
        $this->assertSame([], document::validate($doc));
        $this->assertFalse(document::migrate($doc), 'A migrated document needs no further migration.');
    }

    public function test_newer_block_version_is_reported(): void {
        $doc = self::doc([self::block('heading', ['text' => 'A', 'level' => 2], 7)]);
        $this->assertFalse(document::migrate($doc), 'A newer version stays unchanged.');
        $errors = document::validate($doc);
        $this->assertSame('/sections/0/columns/0/blocks/0/version', $errors[0]['path']);
    }

    public function test_schema_versions(): void {
        $doc = self::valid_doc();
        $doc->schemaVersion = '1.4.2';
        $this->assertFalse(document::migrate($doc), 'A newer minor version is read directly.');
        foreach (['2.0.0', 'one'] as $version) {
            $doc->schemaVersion = $version;
            try {
                document::migrate($doc);
                $this->fail('Version ' . $version . ' must be rejected.');
            } catch (\moodle_exception $e) {
                $this->assertSame('schemaversionunsupported', $e->errorcode);
            }
        }
        $this->expectException(\moodle_exception::class);
        migrations::page_steps(0);
    }

    public function test_decode_and_encode(): void {
        $doc = self::valid_doc();
        $copy = document::decode(document::encode($doc, true));
        $this->assertEquals($doc, $copy);
        $this->assertSame(document::checksum($doc), document::checksum($copy));
        $this->assertSame(64, strlen(document::checksum($doc)));
        $empty = self::doc([self::block('local_ltqfixture_loginform', [])]);
        $this->assertStringContainsString('"props":{}', document::encode($empty), 'Empty objects stay objects.');
        foreach (['[]', '{"a":', '"text"'] as $json) {
            try {
                document::decode($json);
                $this->fail('Invalid JSON accepted: ' . $json);
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidjson', $e->errorcode);
            }
        }
    }

    public function test_sanitise_cleans_rich_text(): void {
        $doc = self::doc([self::block('text', ['html' => '<p style="color:red" onclick="steal()">Hi <b>there</b></p>'
            . '<script>alert(1)</script><img src="x.png" alt="x"><iframe src="https://example.org"></iframe>'])]);
        document::sanitise($doc, \context_system::instance());
        $html = $doc->sections[0]->columns[0]->blocks[0]->props->html;
        $this->assertSame('<p>Hi <b>there</b></p>', $html);
    }

    public function test_invalid_document_exception_carries_errors(): void {
        $e = new invalid_document_exception([['path' => '/meta', 'message' => 'Missing'], ['path' => '/x', 'message' => 'No']]);
        $this->assertCount(2, $e->errors);
        $this->assertSame('documentinvalid', $e->errorcode);
        $this->assertStringContainsString('/meta', $e->getMessage());
    }
}
