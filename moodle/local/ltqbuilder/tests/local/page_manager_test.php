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
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\document\invalid_document_exception;
use local_ltqbuilder\persistent\lock;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of pages, revisions, locks and the publication workflow.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(revision::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(lock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\page_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\revision_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\page_published::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\page_unpublished::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\revision_restored::class)]
final class page_manager_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * A document with an image without alternative text.
     *
     * @return \stdClass
     */
    private static function doc_with_error(): \stdClass {
        $doc = self::valid_doc();
        $doc->sections[0]->columns[0]->blocks[] = self::block('image', ['file' => 'campus.webp', 'decorative' => false]);
        return $doc;
    }

    public function test_create_page_triggers_events(): void {
        $sink = $this->redirectEvents();
        $page = $this->create_frontpage();
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame(36, strlen($page->get('uuid')));
        $this->assertSame('frontpage', $page->get('kind'));
        $draft = page_manager::get_draft($page);
        $this->assertSame(revision::DRAFT, $draft->get('status'));
        $this->assertSame(document::SCHEMA_VERSION, $draft->get('schemaversion'));
        $this->assertSame(hash('sha256', $draft->get('document')), $draft->get('checksum'));
        $this->assertNull(page_manager::get_published($page));
        $this->assertInstanceOf(\local_ltqbuilder\event\page_created::class, $events[0]);
        $this->assertInstanceOf(\local_ltqbuilder\event\revision_created::class, $events[1]);
        $this->assertSame($page->get('uuid'), $events[0]->other['pageuuid']);
        $this->assertSame((int) $draft->get('id'), $events[1]->other['revisionid']);
        $this->assertSame(
            page::get_record(['id' => $page->get('id')])->get('id'),
            page_manager::find_page(\context_system::instance(), 'frontpage', 'de')->get('id'),
            'A page for all languages applies.'
        );
        $this->assertNull(page_manager::find_page(\context_system::instance(), 'frontpage', null, true));
    }

    public function test_page_key_is_unique(): void {
        $this->create_frontpage();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pageexists', 'local_ltqbuilder'));
        $this->create_frontpage();
    }

    public function test_invalid_document_is_not_stored(): void {
        $page = $this->create_frontpage();
        $doc = self::valid_doc();
        $doc->meta->title = '';
        try {
            page_manager::save_draft($page, $doc, (int) get_admin()->id);
            $this->fail('Invalid document stored.');
        } catch (invalid_document_exception $e) {
            $this->assertSame('/meta/title', $e->errors[0]['path']);
        }
        $this->assertSame(1, revision::count_records(['pageid' => $page->get('id')]));
        try {
            page_manager::save_draft($page, '{"broken"', (int) get_admin()->id);
            $this->fail('Invalid JSON stored.');
        } catch (invalid_document_exception $e) {
            $this->assertSame('/', $e->errors[0]['path']);
        }
    }

    public function test_revisions_are_immutable(): void {
        $page = $this->create_frontpage();
        $first = page_manager::get_draft($page);
        $doc = self::valid_doc();
        $doc->meta->title = 'Changed';
        $second = page_manager::save_draft($page, $doc, (int) get_admin()->id, (int) $first->get('id'));
        $this->assertNotEquals($first->get('id'), $second->get('id'));
        $this->assertSame((int) $second->get('id'), (int) page::get_record(['id' => $page->get('id')])->get('draftrevid'));
        $first->read();
        $this->assertStringNotContainsString('Changed', $first->get('document'));
        $first->set('document', '{}');
        $this->expectException(\coding_exception::class);
        $first->update();
    }

    public function test_conflict_is_detected(): void {
        $page = $this->create_frontpage();
        $base = (int) $page->get('draftrevid');
        page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id, $base);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('conflict', 'local_ltqbuilder'));
        page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id, $base);
    }

    public function test_lock_with_expiry(): void {
        $page = $this->create_frontpage();
        $editor = $this->getDataGenerator()->create_user(['firstname' => 'Jonas', 'lastname' => 'Weber']);
        $other = $this->getDataGenerator()->create_user();
        $now = time();
        $lock = page_manager::acquire_lock($page, (int) $editor->id, $now);
        $this->assertSame($now + page_manager::LOCK_DURATION, (int) $lock->get('timeexpires'));
        try {
            page_manager::save_draft($page, self::valid_doc(), (int) $other->id);
            $this->fail('Saving despite the lock of another person.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
            $this->assertStringContainsString('Jonas Weber', $e->getMessage());
        }
        // Activity extends the lock.
        $later = page_manager::acquire_lock($page, (int) $editor->id, $now + 600);
        $this->assertSame($now + 600 + page_manager::LOCK_DURATION, (int) $later->get('timeexpires'));
        // An expired lock can be taken over.
        $taken = page_manager::acquire_lock($page, (int) $other->id, $now + 600 + page_manager::LOCK_DURATION + 1);
        $this->assertSame((int) $other->id, (int) $taken->get('userid'));
        $this->assertSame(1, lock::count_records(['pageid' => $page->get('id')]));
        $this->assertFalse(page_manager::release_lock($page, (int) $editor->id));
        $this->assertTrue(page_manager::release_lock($page, (int) $other->id));
        $this->assertNull(page_manager::get_lock($page));
    }

    /**
     * Two people, an expired lock and a stale page object: no lost update (QA-B0.1.0-010).
     */
    public function test_two_people_with_expired_lock(): void {
        $page = $this->create_frontpage();
        $base = (int) $page->get('draftrevid');
        $staleforanna = page::get_record(['id' => $page->get('id')]);
        $stalesave = page::get_record(['id' => $page->get('id')]);
        $anna = $this->getDataGenerator()->create_user(['firstname' => 'Anna', 'lastname' => 'Alt']);
        $ben = $this->getDataGenerator()->create_user(['firstname' => 'Ben', 'lastname' => 'Neu']);
        page_manager::acquire_lock($page, (int) $anna->id, time() - 2 * page_manager::LOCK_DURATION);

        // Ben takes the expired lock over and saves.
        $doc = self::valid_doc();
        $doc->meta->title = 'Ben';
        $saved = page_manager::save_draft($page, $doc, (int) $ben->id, $base);

        // Anna's lock is gone: she can neither release Ben's lock nor save.
        $this->assertFalse(page_manager::release_lock($staleforanna, (int) $anna->id));
        $this->assertSame((int) $ben->id, (int) page_manager::get_lock($page)->get('userid'));
        try {
            page_manager::save_draft($staleforanna, self::valid_doc(), (int) $anna->id, $base);
            $this->fail('Saved despite the lock of another person.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }

        // After Ben released the lock, Anna's stale page object still cannot overwrite his revision.
        page_manager::release_lock($page, (int) $ben->id);
        try {
            page_manager::save_draft($stalesave, self::valid_doc(), (int) $anna->id, (int) $stalesave->get('draftrevid'));
            $this->fail('Lost update: saved on a stale base revision.');
        } catch (\moodle_exception $e) {
            $this->assertSame('conflict', $e->errorcode);
        }
        $this->assertSame((int) $saved->get('id'), (int) page::get_record(['id' => $page->get('id')])->get('draftrevid'));
        $this->assertSame((int) $saved->get('id'), (int) $stalesave->get('draftrevid'), 'The page was read again.');
    }

    /**
     * Restoring on a stale page object keeps the latest draft pointer consistent.
     */
    public function test_restore_reads_the_page_again(): void {
        $page = $this->create_frontpage();
        $first = (int) $page->get('draftrevid');
        $stale = page::get_record(['id' => $page->get('id')]);
        $second = page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id, $first);
        page_manager::release_lock($page, (int) get_admin()->id);
        $restored = page_manager::restore($stale, $first, (int) get_admin()->id);
        $this->assertSame((int) $restored->get('id'), (int) page::get_record(['id' => $page->get('id')])->get('draftrevid'));
        $this->assertGreaterThan((int) $second->get('id'), (int) $restored->get('id'));
    }

    /**
     * Only the revision the person checked is published (QA-B0.1.0-009).
     */
    public function test_publish_names_the_checked_revision(): void {
        $page = $this->create_frontpage();
        $checked = (int) $page->get('draftrevid');
        $newer = page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id, $checked);
        page_manager::release_lock($page, (int) get_admin()->id);
        try {
            page_manager::publish($page, (int) get_admin()->id, $checked);
            $this->fail('Published a revision that was not checked.');
        } catch (\moodle_exception $e) {
            $this->assertSame('conflict', $e->errorcode);
        }
        $this->assertEmpty(page::get_record(['id' => $page->get('id')])->get('publishedrevid'));
        $published = page_manager::publish($page, (int) get_admin()->id, (int) $newer->get('id'));
        $this->assertSame((int) $newer->get('id'), (int) $published->get('id'));
    }

    /**
     * Checking a page does not change its revisions (QA-B0.1.0-015).
     */
    public function test_check_does_not_change_the_revision(): void {
        global $DB;
        $page = $this->create_frontpage();
        $draft = page_manager::get_draft($page);
        $DB->set_field(revision::TABLE, 'checkresult', null, ['id' => $draft->get('id')]);
        $DB->set_field(revision::TABLE, 'timemodified', 1000, ['id' => $draft->get('id')]);
        $before = $DB->get_record(revision::TABLE, ['id' => $draft->get('id')]);
        $this->setUser($this->getDataGenerator()->create_user());
        page_manager::check($page);
        $this->assertEquals($before, $DB->get_record(revision::TABLE, ['id' => $draft->get('id')]));
        $this->setAdminUser();
        $published = page_manager::publish($page, (int) get_admin()->id, (int) $draft->get('id'));
        $this->assertNotNull($published->get('checkresult'), 'Publishing stores the result it relied on.');
    }

    public function test_expired_locks_are_deleted(): void {
        $page = $this->create_frontpage();
        $user = $this->getDataGenerator()->create_user();
        page_manager::acquire_lock($page, (int) $user->id, time() - 2 * page_manager::LOCK_DURATION);
        $this->assertNull(page_manager::get_lock($page));
        $this->assertSame(1, page_manager::delete_expired_locks());
        $this->assertSame(0, lock::count_records());
    }

    public function test_publish_is_blocked_by_errors(): void {
        $page = $this->create_frontpage(self::doc_with_error());
        try {
            page_manager::publish($page, (int) get_admin()->id);
            $this->fail('Published despite errors.');
        } catch (\moodle_exception $e) {
            $this->assertSame('publishblocked', $e->errorcode);
        }
        $page->read();
        $this->assertEmpty($page->get('publishedrevid'));
        $checked = \local_ltqbuilder\local\checks\result::from_json(page_manager::get_draft($page)->get('checkresult'));
        $this->assertSame(1, $checked->count_errors());
    }

    public function test_publish_and_republish(): void {
        $page = $this->create_frontpage();
        $sink = $this->redirectEvents();
        $first = page_manager::publish($page, (int) get_admin()->id);
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame(revision::PUBLISHED, $first->get('status'));
        $this->assertInstanceOf(\local_ltqbuilder\event\page_published::class, end($events));
        $again = page_manager::publish($page, (int) get_admin()->id);
        $this->assertSame($first->get('id'), $again->get('id'), 'Publishing twice is a no-op.');

        $second = page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id);
        $page->read();
        $this->assertSame((int) $first->get('id'), (int) $page->get('publishedrevid'), 'A draft does not change the live page.');
        page_manager::publish($page, (int) get_admin()->id);
        $first->read();
        $this->assertSame(revision::ARCHIVED, $first->get('status'));
        $this->assertSame((int) $second->get('id'), (int) page::get_record(['id' => $page->get('id')])->get('publishedrevid'));
    }

    public function test_publish_respects_the_lock_of_another_person(): void {
        $page = $this->create_frontpage();
        $other = $this->getDataGenerator()->create_user();
        page_manager::acquire_lock($page, (int) $other->id);
        $this->expectException(\moodle_exception::class);
        page_manager::publish($page, (int) get_admin()->id);
    }

    public function test_withdraw_triggers_event(): void {
        $page = $this->create_frontpage();
        page_manager::publish($page, (int) get_admin()->id);
        $sink = $this->redirectEvents();
        page_manager::withdraw($page, (int) get_admin()->id);
        // Nothing is published any more: the second call changes nothing and triggers no event.
        page_manager::withdraw($page, (int) get_admin()->id);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\local_ltqbuilder\event\page_unpublished::class, $events[0]);
        $this->assert_other_matches_schema($events, \local_ltqbuilder\event\page_unpublished::class);
        $this->assertSame((int) $page->get('id'), (int) $events[0]->objectid);
        $this->assertSame($page->get('uuid'), $events[0]->other['pageuuid']);
        $this->assertSame((int) get_admin()->id, (int) $events[0]->userid);
        $this->assertSame(\context_system::instance()->id, $events[0]->contextid);
    }

    public function test_restore_creates_a_new_revision(): void {
        $page = $this->create_frontpage();
        $first = page_manager::get_draft($page);
        $doc = self::valid_doc();
        $doc->meta->title = 'Second';
        page_manager::save_draft($page, $doc, (int) get_admin()->id);
        $count = revision::count_records(['pageid' => $page->get('id')]);
        $sink = $this->redirectEvents();
        $restored = page_manager::restore($page, (int) $first->get('id'), (int) get_admin()->id);
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame($count + 1, revision::count_records(['pageid' => $page->get('id')]));
        $this->assertSame((int) $first->get('id'), (int) $restored->get('restoredfrom'));
        $this->assertSame($first->get('checksum'), $restored->get('checksum'));
        $this->assertSame((int) $restored->get('id'), (int) page::get_record(['id' => $page->get('id')])->get('draftrevid'));
        $event = $events[0];
        $this->assertInstanceOf(\local_ltqbuilder\event\revision_restored::class, $event);
        $this->assertSame((int) $first->get('id'), $event->other['restoredfrom']);
        $this->assertNotEmpty($event->get_description());
        $this->assertInstanceOf(\moodle_url::class, $event->get_url());
        $this->expectException(\moodle_exception::class);
        page_manager::restore($page, 999999, (int) get_admin()->id);
    }

    public function test_diff_on_block_level(): void {
        $doc = self::valid_doc();
        $page = $this->create_frontpage($doc);
        $from = page_manager::get_draft($page);
        $blocks = &$doc->sections[0]->columns[0]->blocks;
        $removed = array_pop($blocks);
        $blocks[0]->props->heading = 'Changed heading';
        $blocks[] = self::block('heading', ['text' => 'New', 'level' => 2]);
        $to = page_manager::save_draft($page, $doc, (int) get_admin()->id);
        $diff = page_manager::diff($from, $to);
        $this->assertSame('heading', $diff['added'][0]['type']);
        $this->assertSame($removed->id, $diff['removed'][0]['id']);
        $this->assertSame(['props.heading'], $diff['changed'][0]['fields']);
        $this->assertSame(1, $diff['unchanged']);
        $same = page_manager::diff($to, $to);
        $this->assertSame([], $same['added'] + $same['removed'] + $same['changed']);
    }

    public function test_retention(): void {
        global $DB;
        $page = $this->create_frontpage();
        $admin = (int) get_admin()->id;
        $now = time();
        $old = page_manager::publish($page, $admin);
        page_manager::save_draft($page, self::valid_doc(), $admin);
        $recent = page_manager::publish($page, $admin);
        for ($i = 0; $i < 55; $i++) {
            page_manager::save_draft($page, self::valid_doc(), $admin);
        }
        $live = page_manager::publish($page, $admin);
        $page->read();
        // The first published revision was archived 100 days ago, the second one 10 days ago.
        $DB->set_field(revision::TABLE, 'timemodified', $now - 100 * DAYSECS, ['id' => $old->get('id')]);
        $DB->set_field(revision::TABLE, 'timemodified', $now - 10 * DAYSECS, ['id' => $recent->get('id')]);
        $total = revision::count_records(['pageid' => $page->get('id')]);
        $this->assertSame(57, $total);
        $deleted = page_manager::apply_retention($page, $now);
        $this->assertSame(6, $deleted);
        $this->assertFalse(revision::record_exists($old->get('id')));
        $this->assertTrue(revision::record_exists($recent->get('id')), 'Published during the last 90 days.');
        $this->assertTrue(revision::record_exists($live->get('id')));
        $this->assertSame(0, page_manager::apply_retention($page, $now));
    }

    public function test_system_revision_after_migration(): void {
        global $DB;
        $page = $this->create_frontpage();
        $published = page_manager::publish($page, (int) get_admin()->id);
        // Store an old button version as it was written by an earlier release.
        $doc = json_decode($published->get('document'));
        $doc->sections[0]->columns[0]->blocks[2] = self::block('button', ['text' => 'Browse all courses', 'href' => '/course/'], 1);
        $json = document::encode($doc);
        $DB->update_record(revision::TABLE, (object) ['id' => $published->get('id'), 'document' => $json,
            'checksum' => hash('sha256', $json)]);
        $published->read();
        $loaded = page_manager::load_document($published);
        $this->assertSame(2, $loaded->sections[0]->columns[0]->blocks[2]->version, 'Migrated on read.');
        $stored = revision::get_record(['id' => $published->get('id')]);
        $this->assertSame($json, $stored->get('document'), 'Stored revision unchanged.');

        $this->assertSame(1, \local_ltqbuilder\task\migrate_documents::migrate_page($page));
        $page->read();
        $system = page_manager::get_published($page);
        $this->assertNotEquals($published->get('id'), $system->get('id'));
        $this->assertSame(0, (int) $system->get('userid'));
        $this->assertSame((int) $published->get('id'), (int) $system->get('restoredfrom'));
        $this->assertSame((int) $system->get('id'), (int) $page->get('draftrevid'));
        $published->read();
        $this->assertSame(revision::ARCHIVED, $published->get('status'));
        $this->assertSame(0, \local_ltqbuilder\task\migrate_documents::migrate_page($page));
    }
}
