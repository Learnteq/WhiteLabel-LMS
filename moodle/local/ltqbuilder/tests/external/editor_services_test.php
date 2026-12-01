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

namespace local_ltqbuilder\external;

use core_external\external_api;
use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\preview_document;
use local_ltqbuilder\local\preview_token;
use local_ltqbuilder\local\registry;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');
require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the web services the visual editor adds or changes (Increment 4, OP-7.B03).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_revisions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compare_revisions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(check_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_preview_url::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(acquire_lock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_block_types::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preview_document::class)]
final class editor_services_test extends \externallib_advanced_testcase {
    use builder_setup;

    /** @var \local_ltqbuilder\persistent\page Front page. */
    private $page;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks();
        $this->enable_builder();
        $this->page = $this->create_frontpage();
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * A user with a role in the system context that has the given builder capabilities.
     *
     * @param string[] $capabilities Capabilities without prefix.
     * @param string $firstname First name.
     * @return \stdClass
     */
    private function person(array $capabilities, string $firstname = 'Mira'): \stdClass {
        $user = $this->getDataGenerator()->create_user(['firstname' => $firstname, 'lastname' => 'Author']);
        $roleid = $this->getDataGenerator()->create_role();
        $context = \context_system::instance();
        foreach ($capabilities as $capability) {
            assign_capability('local/ltqbuilder:' . $capability, CAP_ALLOW, $roleid, $context->id);
        }
        role_assign($roleid, $user->id, $context->id);
        return $user;
    }

    /**
     * Call a web service through the external API and clean the result.
     *
     * @param string $class Class name in this namespace.
     * @param array $args Arguments.
     * @return array
     */
    private static function call(string $class, array $args): array {
        $class = __NAMESPACE__ . '\\' . $class;
        $result = $class::execute(...$args);
        return external_api::clean_returnvalue($class::execute_returns(), $result);
    }

    public function test_block_types_name_properties_and_rich_text(): void {
        $types = array_column(self::call('get_block_types', [0])['types'], null, 'name');
        $hero = json_decode($types['hero']['labels'], true);
        $this->assertSame(get_string('prop:heading', 'local_ltqbuilder'), $hero['prop:heading']);
        $this->assertSame(get_string('value:scrim', 'local_ltqbuilder'), $hero['value:scrim']);
        $this->assertSame(['html'], $types['text']['richtext']);
        $this->assertSame([], $types['hero']['richtext']);
        // Names without a string keep the property name.
        $quote = json_decode($types['local_ltqfixture_quote']['labels'], true);
        $this->assertNotEmpty($quote);
    }

    public function test_check_unsaved_document_without_storing(): void {
        $pageid = (int) $this->page->get('id');
        $count = count(page_manager::get_revisions($this->page));
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('heading', ['text' => 'Skipped', 'level' => 4]);
        $result = self::call('check_page', [$pageid, document::encode($doc)]);
        $this->assertSame([], $result['documenterrors']);
        $this->assertContains('R03', array_column($result['check']['findings'], 'rule'));
        $this->assertGreaterThan(0, $result['check']['errors']);
        $this->assertCount($count, page_manager::get_revisions($this->page));

        // Schema errors are returned with their pointers, not thrown.
        $doc->sections[0]->columns[0]->blocks[] = self::block('heading', ['text' => '', 'level' => 2]);
        $result = self::call('check_page', [$pageid, document::encode($doc)]);
        $this->assertNotEmpty($result['documenterrors']);
        $this->assertStringContainsString('/props/text', $result['documenterrors'][0]['path']);
        $this->assertSame(0, $result['check']['errors']);

        // Without a document the latest revision is checked as before.
        $this->assertSame([], self::call('check_page', [$pageid])['documenterrors']);
    }

    public function test_preview_of_unsaved_document_and_viewer(): void {
        global $USER;
        $pageid = (int) $this->page->get('id');
        $doc = self::valid_doc();
        $doc->meta->title = 'Unsaved title';
        $result = self::call('get_preview_url', [$pageid, 0, document::encode($doc), 'role:student']);
        parse_str(parse_url($result['url'], PHP_URL_QUERY), $query);
        $payload = preview_token::verify($query['token']);
        $this->assertSame('role:student', $payload['viewas']);
        $this->assertSame(['loggedin' => true, 'roles' => ['student']], preview_document::viewer($payload));
        $stored = preview_document::load($payload);
        $this->assertSame('Unsaved title', $stored->meta->title);
        $this->assertSame((int) $USER->id, $payload['user']);
        $this->assertSame(['guest', 'loggedin'], array_column($result['viewers'], 'value'));

        // The stored document belongs to page and person of the token.
        $key = $payload['draft'];
        $this->assertNull(preview_document::load(['draft' => $key, 'page' => $pageid + 1, 'user' => $payload['user']]));
        $this->assertNull(preview_document::load(['draft' => $key, 'page' => $pageid, 'user' => $payload['user'] + 1]));
        $this->assertNull(preview_document::load(['draft' => '../x', 'page' => $pageid, 'user' => $payload['user']]));

        // Invalid viewers and documents are refused.
        try {
            self::call('get_preview_url', [$pageid, 0, '', 'role:Bad Role']);
            $this->fail('Invalid viewer accepted.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('viewas', $e->getMessage());
        }
        $this->expectException(\local_ltqbuilder\local\document\invalid_document_exception::class);
        self::call('get_preview_url', [$pageid, 0, '{"schemaVersion":"1.0.0"}', 'guest']);
    }

    /**
     * The live preview keeps one cache entry per page and person with the newest versions, however often the
     * editor asks for a preview (QA-B0.2.0-009).
     */
    public function test_preview_documents_are_bounded_per_page_and_person(): void {
        global $USER;
        $pageid = (int) $this->page->get('id');
        $doc = self::valid_doc();
        $versions = [];
        for ($i = 0; $i < 20; $i++) {
            $doc->meta->title = 'Title ' . $i;
            $versions[] = preview_document::store($this->page, (int) $USER->id, $doc);
        }
        $entry = \cache::make('local_ltqbuilder', 'previewdocs')->get(preview_document::cache_key($pageid, (int) $USER->id));
        $this->assertCount(preview_document::KEEP, $entry['versions']);
        $payload = fn(string $version): array => ['draft' => $version, 'page' => $pageid, 'user' => (int) $USER->id];
        $this->assertNull(preview_document::load($payload($versions[0])), 'Old versions are replaced.');
        $this->assertSame('Title 19', preview_document::load($payload($versions[19]))->meta->title);
        $this->assertSame('Title 17', preview_document::load($payload($versions[17]))->meta->title);
        // Another person has an entry of their own.
        $other = $this->getDataGenerator()->create_user();
        $version = preview_document::store($this->page, (int) $other->id, $doc);
        $this->assertNull(preview_document::load(['draft' => $version, 'page' => $pageid, 'user' => (int) $USER->id]));
        $this->assertSame('Title 19', preview_document::load($payload($versions[19]))->meta->title);
    }

    /**
     * The preview document is sandboxed by its own headers, also when opened directly (QA-B0.2.0-007).
     */
    public function test_preview_headers_sandbox_the_document(): void {
        global $CFG;
        $headers = preview_document::http_headers();
        $this->assertContains("Content-Security-Policy: sandbox allow-scripts; frame-ancestors 'self'", $headers);
        $csp = implode("\n", preg_grep('/^Content-Security-Policy:/', $headers));
        $this->assertStringNotContainsString('allow-same-origin', $csp);
        $this->assertStringContainsString('preview_document::http_headers()', file_get_contents($CFG->dirroot
            . '/local/ltqbuilder/preview.php'));
    }

    public function test_viewers_name_roles_of_the_document(): void {
        $doc = self::valid_doc();
        $block = self::block('heading', ['text' => 'Teachers only', 'level' => 2]);
        $block->visibility = (object) ['roles' => ['editingteacher', 'unknownrole']];
        $doc->sections[0]->columns[0]->blocks[] = $block;
        $values = array_column(preview_document::viewers($doc), 'value');
        $this->assertSame(['guest', 'loggedin', 'role:editingteacher', 'role:unknownrole'], $values);
    }

    public function test_preview_render_respects_viewer(): void {
        $doc = self::valid_doc();
        $hidden = self::block('heading', ['text' => 'Only for teachers', 'level' => 2]);
        $hidden->visibility = (object) ['roles' => ['editingteacher']];
        $guests = self::block('heading', ['text' => 'Only for guests', 'level' => 2]);
        $guests->visibility = (object) ['audience' => 'guests'];
        $doc->sections[0]->columns[0]->blocks[] = $hidden;
        $doc->sections[0]->columns[0]->blocks[] = $guests;
        $prepared = page_manager::prepare($doc, $this->page->get_context());
        $render = fn(array $viewer) => \local_ltqbuilder\local\render\page_html::render_document(
            $this->page,
            $prepared,
            'token',
            $viewer
        );
        $guest = $render(['loggedin' => false, 'roles' => []]);
        $this->assertStringContainsString('Only for guests', $guest);
        $this->assertStringNotContainsString('Only for teachers', $guest);
        $teacher = $render(['loggedin' => true, 'roles' => ['editingteacher']]);
        $this->assertStringContainsString('Only for teachers', $teacher);
        $this->assertStringNotContainsString('Only for guests', $teacher);
    }

    public function test_takeover_needs_managepages(): void {
        $pageid = (int) $this->page->get('id');
        $mira = $this->person(['edit']);
        $jonas = $this->person(['edit'], 'Jonas');
        $sandra = $this->person(['edit', 'managepages'], 'Sandra');
        $this->setUser($mira);
        self::call('acquire_lock', [$pageid]);

        $this->setUser($jonas);
        $page = self::call('get_page', [$pageid]);
        $this->assertSame('Mira Author', $page['lockedbyname']);
        $this->assertGreaterThan(0, $page['locksince']);
        $this->assertFalse($page['canmanage']);
        try {
            self::call('acquire_lock', [$pageid, true]);
            $this->fail('Takeover without managepages.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        try {
            self::call('acquire_lock', [$pageid, false]);
            $this->fail('Lock of another person acquired.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }

        $this->setUser($sandra);
        $this->assertTrue(self::call('get_page', [$pageid])['canmanage']);
        self::call('acquire_lock', [$pageid, true]);
        $this->assertSame((int) $sandra->id, (int) page_manager::get_lock($this->page)->get('userid'));

        // Mira can no longer save.
        $this->setUser($mira);
        $this->expectException(\moodle_exception::class);
        self::call('save_draft', [$pageid, document::encode(self::valid_doc()), (int) $this->page->get('draftrevid')]);
    }

    public function test_revisions_and_comparison(): void {
        $pageid = (int) $this->page->get('id');
        $first = (int) $this->page->get('draftrevid');
        $doc = page_manager::load_document(page_manager::get_draft($this->page));
        $doc->sections[0]->columns[0]->blocks[0]->props->heading = 'New <b>heading</b> & more';
        $doc->sections[0]->columns[0]->blocks[] = self::block('heading', ['text' => 'Added', 'level' => 2]);
        page_manager::acquire_lock($this->page, (int) get_admin()->id);
        $second = (int) page_manager::save_draft($this->page, $doc, (int) get_admin()->id, $first)->get('id');

        $list = self::call('get_revisions', [$pageid]);
        $this->assertSame([$second, $first], array_column($list['revisions'], 'id'));
        $this->assertSame(fullname(get_admin()), $list['revisions'][0]['person']);
        $this->assertSame(get_string('status:draft', 'local_ltqbuilder'), $list['revisions'][0]['statusname']);
        $this->assertTrue($list['canrestore']);
        $this->assertSame($second, $list['draftrevisionid']);

        $diff = self::call('compare_revisions', [$pageid, $first, $second]);
        $kinds = array_column($diff['entries'], 'kind');
        $this->assertContains('added', $kinds);
        $this->assertContains('changed', $kinds);
        $changed = $diff['entries'][array_search('changed', $kinds)];
        $field = array_column($changed['fields'], null, 'name')['props.heading'];
        $this->assertSame(get_string('prop:heading', 'local_ltqbuilder'), $field['label']);
        $this->assertSame('New heading & more', $field['new']);
        $this->assertSame(get_string('block:hero', 'local_ltqbuilder'), $changed['typename']);
        $this->assertContains('removed', array_column(
            self::call('compare_revisions', [$pageid, $second, $first])['entries'],
            'kind'
        ));

        // Revisions of another page are refused.
        $this->expectException(\moodle_exception::class);
        self::call('compare_revisions', [$pageid, $first, 999999]);
    }

    public function test_media_list(): void {
        $pageid = (int) $this->page->get('id');
        $context = \context_system::instance();
        get_file_storage()->create_file_from_string(
            ['contextid' => $context->id, 'component' => 'local_ltqbuilder',
            'filearea' => 'media', 'itemid' => $pageid, 'filepath' => '/', 'filename' => 'team.png'],
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
        $files = self::call('get_media', [$pageid])['files'];
        $this->assertCount(1, $files);
        $this->assertSame('team.png', $files[0]['filename']);
        $this->assertSame(1, $files[0]['width']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $files[0]['contenthash']);
        $this->assertStringContainsString('/local_ltqbuilder/media/' . $pageid . '/team.png', $files[0]['url']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        self::call('get_media', [$pageid]);
    }
}
