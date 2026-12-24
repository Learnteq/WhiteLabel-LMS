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
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');
require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the web services (Phase 5 data model, section 6.2).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_block_types::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(acquire_lock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(release_lock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_draft::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(check_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(publish_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(restore_revision::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_preview_url::class)]
final class external_test extends \externallib_advanced_testcase {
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
     * @param string[] $capabilities Capabilities without prefix, for example edit.
     * @return \stdClass
     */
    private function editor(array $capabilities): \stdClass {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Mira', 'lastname' => 'Author']);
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

    public function test_get_block_types(): void {
        $result = self::call('get_block_types', [0]);
        $names = array_column($result['types'], 'name');
        $this->assertContains('hero', $names);
        $this->assertContains('local_ltqfixture_quote', $names);
        $hero = $result['types'][array_search('hero', $names)];
        $this->assertSame('head', $hero['category']);
        $this->assertSame('object', json_decode($hero['schema'], true)['type']);
        $this->assertContains('R06', $hero['rules']);
        $this->assertSame([], $hero['provides']);
        $login = $result['types'][array_search('loginform', $names)];
        $this->assertSame(['loginform'], $login['provides'], 'The editor keeps the mandatory login block (R10).');
        $faq = $result['types'][array_search('faq', $names)];
        $this->assertSame(get_string('prop:faq/items', 'local_ltqbuilder'), json_decode($faq['labels'], true)['prop:items']);
    }

    public function test_get_page(): void {
        $result = self::call('get_page', [(int) $this->page->get('id')]);
        $this->assertSame('frontpage', $result['kind']);
        $this->assertSame((int) $this->page->get('draftrevid'), $result['revision']['id']);
        $this->assertSame('Test page', document::decode($result['document'])->meta->title);
        $this->assertTrue($result['canpublish']);
        $this->assertSame(0, $result['lockedby']);
    }

    public function test_save_with_lock_check_and_publish(): void {
        $editor = $this->editor(['edit']);
        $this->setUser($editor);
        $pageid = (int) $this->page->get('id');
        $lock = self::call('acquire_lock', [$pageid]);
        $this->assertGreaterThan(time(), $lock['timeexpires']);

        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('image', ['file' => 'a.webp', 'decorative' => false]);
        $saved = self::call('save_draft', [$pageid, document::encode($doc), (int) $this->page->get('draftrevid')]);
        $this->assertSame(1, $saved['check']['errors']);
        $this->assertSame('R01', $saved['check']['findings'][0]['rule']);
        $this->assertStringEndsWith('/props/alt', $saved['check']['findings'][0]['pointer']);

        $checked = self::call('check_page', [$pageid]);
        $this->assertSame($saved['revision']['id'], $checked['revisionid']);

        // Only edit: publishing is refused with required_capability_exception (US-E13-008 AK1).
        try {
            self::call('publish_page', [$pageid, $saved['revision']['id']]);
            $this->fail('Published without local/ltqbuilder:publish.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqbuilder:publish', 'local_ltqbuilder'), $e->getMessage());
        }
        try {
            self::call('restore_revision', [$pageid, $saved['revision']['id']]);
            $this->fail('Restored without local/ltqbuilder:publish.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqbuilder:publish', 'local_ltqbuilder'), $e->getMessage());
        }

        // Another person cannot save while the lock is held.
        $this->setUser($this->editor(['edit', 'publish']));
        try {
            self::call('save_draft', [$pageid, document::encode(self::valid_doc()), 0]);
            $this->fail('Saved despite the lock.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
            $this->assertStringContainsString('Mira Author', $e->getMessage());
        }
        try {
            self::call('publish_page', [$pageid, $saved['revision']['id']]);
            $this->fail('Published despite the lock.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }

        $this->setUser($editor);
        $this->assertTrue(self::call('release_lock', [$pageid])['released']);
        $this->assertFalse(self::call('release_lock', [$pageid])['released']);
    }

    public function test_publish_and_restore(): void {
        $pageid = (int) $this->page->get('id');
        $first = (int) $this->page->get('draftrevid');
        $published = self::call('publish_page', [$pageid, $first]);
        $this->assertSame('published', $published['revision']['status']);
        $restored = self::call('restore_revision', [$pageid, $first]);
        $this->assertSame('draft', $restored['revision']['status']);
        $this->assertNotSame($first, $restored['revision']['id']);
    }

    public function test_publish_blocked_by_errors(): void {
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('image', ['file' => 'a.webp', 'decorative' => false]);
        $revision = page_manager::save_draft($this->page, $doc, (int) get_admin()->id);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('publishblocked', 'local_ltqbuilder', 1));
        self::call('publish_page', [(int) $this->page->get('id'), (int) $revision->get('id')]);
    }

    /**
     * Publishing names the checked revision: a revision saved after the check is not published (QA-B0.1.0-009).
     */
    public function test_publish_refuses_revision_saved_after_the_check(): void {
        $pageid = (int) $this->page->get('id');
        $checked = self::call('check_page', [$pageid])['revisionid'];
        $editor = $this->editor(['edit']);
        $this->setUser($editor);
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('heading', ['text' => 'Unseen change', 'level' => 2]);
        $newer = self::call('save_draft', [$pageid, document::encode($doc), $checked])['revision']['id'];
        self::call('release_lock', [$pageid]);
        $this->setAdminUser();
        try {
            self::call('publish_page', [$pageid, $checked]);
            $this->fail('A revision saved after the check was published.');
        } catch (\moodle_exception $e) {
            $this->assertSame('conflict', $e->errorcode);
        }
        $this->assertSame(0, (int) page_manager::get_page($pageid)->get('publishedrevid'));
        $this->assertSame($newer, self::call('publish_page', [$pageid, $newer])['revision']['id']);
    }

    /**
     * The base revision is mandatory and checked (QA-B0.1.0-010).
     */
    public function test_save_requires_the_base_revision(): void {
        $pageid = (int) $this->page->get('id');
        try {
            external_api::validate_parameters(
                save_draft::execute_parameters(),
                ['pageid' => $pageid, 'document' => document::encode(self::valid_doc())]
            );
            $this->fail('The base revision is optional.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('baserevisionid', $e->debuginfo);
        }
        foreach ([0, (int) $this->page->get('draftrevid') + 1000] as $base) {
            try {
                self::call('save_draft', [$pageid, document::encode(self::valid_doc()), $base]);
                $this->fail("Saved with base revision {$base}.");
            } catch (\moodle_exception $e) {
                $this->assertSame('conflict', $e->errorcode);
            }
        }
    }

    /**
     * A block type with a trailing newline is refused by the schema; a page with an unknown block type can be
     * checked and saved through the web services (QA-B0.1.0-008).
     */
    public function test_check_with_unknown_and_invalid_block_types(): void {
        $pageid = (int) $this->page->get('id');
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block("foo\n", ['x' => 1]);
        try {
            self::call('save_draft', [$pageid, document::encode($doc), (int) $this->page->get('draftrevid')]);
            $this->fail('A block type with a trailing newline was accepted.');
        } catch (\local_ltqbuilder\local\document\invalid_document_exception $e) {
            $this->assertStringEndsWith('/type', $e->errors[0]['path']);
        }
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('local_gone_widget', ['x' => 1]);
        $saved = self::call('save_draft', [$pageid, document::encode($doc), (int) $this->page->get('draftrevid')]);
        $unknown = array_values(array_filter($saved['check']['findings'], fn($f) => $f['rule'] === 'UNAVAILABLE'));
        $this->assertSame('local_gone_widget', $unknown[0]['blocktype']);
        $checked = self::call('check_page', [$pageid]);
        $this->assertSame($saved['revision']['id'], $checked['revisionid']);
        $this->assertSame(0, $checked['check']['errors']);
    }

    /**
     * Messages of the checks are plain text, escaped once on output (QA-B0.1.0-014).
     */
    public function test_check_messages_are_plain_text(): void {
        $pageid = (int) $this->page->get('id');
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('button', ['label' => 'Click "here" & more', 'url' => '/x',
            'variant' => 'primary'], 2);
        $doc->sections[0]->columns[0]->blocks[] = self::block('button', ['label' => 'Click "here" & more', 'url' => '/y',
            'variant' => 'primary'], 2);
        self::call('save_draft', [$pageid, document::encode($doc), (int) $this->page->get('draftrevid')]);
        $messages = array_column(self::call('check_page', [$pageid])['check']['findings'], 'message');
        $expected = get_string('check:r04_ambiguous', 'local_ltqbuilder', (object) ['text' => 'Click "here" & more']);
        $this->assertContains($expected, $messages);
        $this->assertStringNotContainsString('&quot;', implode(' ', $messages));
        $this->assertStringNotContainsString('&amp;', implode(' ', $messages));
    }

    public function test_save_invalid_document(): void {
        $this->expectException(\local_ltqbuilder\local\document\invalid_document_exception::class);
        self::call('save_draft', [(int) $this->page->get('id'), '{"schemaVersion":"1.0.0"}', 0]);
    }

    public function test_preview_url(): void {
        $result = self::call('get_preview_url', [(int) $this->page->get('id'), 0]);
        $this->assertStringContainsString('/local/ltqbuilder/preview.php?token=', $result['url']);
        parse_str(parse_url($result['url'], PHP_URL_QUERY), $query);
        $payload = \local_ltqbuilder\local\preview_token::verify($query['token']);
        $this->assertSame((int) $this->page->get('draftrevid'), $payload['revision']);
        $this->expectException(\moodle_exception::class);
        self::call('get_preview_url', [(int) $this->page->get('id'), 999999]);
    }

    public function test_without_capability(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        self::call('get_page', [(int) $this->page->get('id')]);
    }

    public function test_feature_disabled(): void {
        feature::set_enabled(false);
        $this->reset_registers();
        try {
            self::call('get_page', [(int) $this->page->get('id')]);
            $this->fail('Web service ran with the feature switched off.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        self::call('get_block_types', [0]);
    }

    public function test_feature_disabled_before_record_is_loaded(): void {
        feature::set_enabled(false);
        $this->reset_registers();
        $calls = [
            ['acquire_lock', [999999]],
            ['check_page', [999999]],
            ['compare_revisions', [999999, 1, 1]],
            ['get_block_types', [999999999]],
            ['get_media', [999999]],
            ['get_page', [999999]],
            ['get_preview_url', [999999]],
            ['get_revisions', [999999]],
            ['publish_page', [999999, 1]],
            ['release_lock', [999999]],
            ['restore_revision', [999999, 1]],
            ['save_draft', [999999, '{}', 0]],
        ];
        foreach ($calls as [$function, $args]) {
            try {
                self::call($function, $args);
                $this->fail("$function ran with the feature switched off.");
            } catch (\moodle_exception $e) {
                $this->assertSame('featuredisabled', $e->errorcode, $function);
            }
        }
    }

    public function test_services_are_declared(): void {
        global $CFG;
        $functions = [];
        require($CFG->dirroot . '/local/ltqbuilder/db/services.php');
        $this->assertCount(12, $functions);
        foreach ($functions as $name => $function) {
            $this->assertTrue($function['ajax'], $name);
            $this->assertStringStartsWith('local/ltqbuilder:', $function['capabilities']);
            $this->assertTrue(class_exists($function['classname']), $name);
        }
        $this->assertSame('local/ltqbuilder:publish', $functions['local_ltqbuilder_publish_page']['capabilities']);
    }
}
