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

namespace local_ltqbuilder\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\revision;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the privacy provider.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    use builder_setup;

    /** @var \stdClass Author of the page. */
    private \stdClass $author;

    /** @var \stdClass Second author who holds the lock. */
    private \stdClass $second;

    /** @var \local_ltqbuilder\persistent\page Page. */
    private $page;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->use_hooks(null);
        $this->author = $this->getDataGenerator()->create_user();
        $this->second = $this->getDataGenerator()->create_user();
        $this->setUser($this->author);
        $this->page = $this->create_frontpage();
        page_manager::publish($this->page, (int) $this->author->id);
        page_manager::release_lock($this->page, (int) $this->author->id);
        $this->setUser($this->second);
        page_manager::acquire_lock($this->page, (int) $this->second->id);
        $DB->insert_record('local_ltqbuilder_starter', (object) ['starterkey' => 'corporate', 'version' => '1.0.0',
            'manifest' => '{}', 'installedat' => time(), 'usermodified' => $this->second->id, 'timecreated' => time(),
            'timemodified' => time()]);
        get_file_storage()->create_file_from_string(['contextid' => \context_system::instance()->id,
            'component' => 'local_ltqbuilder', 'filearea' => 'media', 'itemid' => $this->page->get('id'), 'filepath' => '/',
            'filename' => 'campus.webp', 'userid' => $this->author->id, 'author' => fullname($this->author)], 'image');
        get_file_storage()->create_file_from_string(['contextid' => \context_system::instance()->id,
            'component' => 'local_ltqbuilder', 'filearea' => 'media', 'itemid' => $this->page->get('id'), 'filepath' => '/',
            'filename' => 'library.webp', 'userid' => $this->second->id, 'author' => fullname($this->second)], 'image');
    }

    /**
     * Files of the working area media with uploader and author.
     *
     * @return array File name => [userid, author].
     */
    private function file_authors(): array {
        global $DB;
        $records = $DB->get_records_select('files', "component = 'local_ltqbuilder' AND filearea = 'media' AND filename <> '.'");
        $result = [];
        foreach ($records as $record) {
            $result[$record->filename] = [$record->userid === null ? null : (int) $record->userid, $record->author];
        }
        ksort($result);
        return $result;
    }

    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_ltqbuilder'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertEqualsCanonicalizing(['local_ltqbuilder_page', 'local_ltqbuilder_revision', 'local_ltqbuilder_lock',
            'local_ltqbuilder_starter', 'core_files', 'core_cache'], $names);
        foreach ($items as $item) {
            foreach (array_keys($item->get_privacy_fields() ?? []) as $field) {
                $this->assertTrue(get_string_manager()->string_exists($item->get_privacy_fields()[$field], 'local_ltqbuilder'));
            }
        }
    }

    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $this->assertEquals([$system->id], provider::get_contexts_for_userid((int) $this->author->id)->get_contextids());
        $this->assertEquals([$system->id], array_values(array_unique(
            provider::get_contexts_for_userid((int) $this->second->id)->get_contextids()
        )));
        $this->assertSame([], provider::get_contexts_for_userid((int) $this->getDataGenerator()->create_user()->id)
            ->get_contextids());
        $userlist = new userlist($system, 'local_ltqbuilder');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(
            [(int) $this->author->id, (int) $this->second->id],
            array_map('intval', $userlist->get_userids())
        );
    }

    public function test_export(): void {
        $system = \context_system::instance();
        $this->export_context_data_for_user((int) $this->author->id, $system, 'local_ltqbuilder');
        $writer = writer::with_context($system);
        $data = $writer->get_data([get_string('privacy:path', 'local_ltqbuilder')]);
        $this->assertSame('frontpage', $data->pages[0]->kind);
        $this->assertSame(get_string('yes'), $data->pages[0]->revisions[0]->author);
        $this->assertNull($data->pages[0]->lock);
        $files = $writer->get_files([get_string('privacy:path', 'local_ltqbuilder'), $this->page->get('uuid')]);
        $this->assertSame(['campus.webp'], array_keys($files), 'Only the files the person uploaded.');

        writer::reset();
        $this->export_context_data_for_user((int) $this->second->id, $system, 'local_ltqbuilder');
        $data = writer::with_context($system)->get_data([get_string('privacy:path', 'local_ltqbuilder')]);
        $this->assertNotNull($data->pages[0]->lock);
        $this->assertSame('corporate', $data->starters[0]->starterkey);
        $path = [get_string('privacy:path', 'local_ltqbuilder'), $this->page->get('uuid')];
        $files = writer::with_context($system)->get_files($path);
        $this->assertSame(['library.webp'], array_keys($files));
    }

    /**
     * The person who last changed a lock is personal data as well (QA-B0.1.0-016).
     */
    public function test_lock_usermodified(): void {
        global $DB;
        $system = \context_system::instance();
        $third = $this->getDataGenerator()->create_user();
        $DB->set_field('local_ltqbuilder_lock', 'usermodified', $third->id, ['pageid' => $this->page->get('id')]);
        $this->assertEquals([$system->id], provider::get_contexts_for_userid((int) $third->id)->get_contextids());
        $userlist = new userlist($system, 'local_ltqbuilder');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $third->id, array_map('intval', $userlist->get_userids()));
        $this->export_context_data_for_user((int) $third->id, $system, 'local_ltqbuilder');
        $data = writer::with_context($system)->get_data([get_string('privacy:path', 'local_ltqbuilder')]);
        $this->assertSame(get_string('no'), $data->pages[0]->lock->holder);
        provider::delete_data_for_user(new approved_contextlist($third, 'local_ltqbuilder', [$system->id]));
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_lock'));
    }

    public function test_delete_for_user(): void {
        global $DB;
        $system = \context_system::instance();
        $list = new approved_contextlist($this->author, 'local_ltqbuilder', [$system->id]);
        provider::delete_data_for_user($list);
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_revision', ['userid' => $this->author->id]));
        $this->assertSame(
            1,
            $DB->count_records('local_ltqbuilder_revision', ['userid' => revision::USER_REMOVED]),
            'The history shows a removed person, not a system revision.'
        );
        $this->assertSame(
            ['campus.webp' => [null, null], 'library.webp' => [(int) $this->second->id, fullname($this->second)]],
            $this->file_authors()
        );
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_revision', ['usermodified' => $this->author->id]));
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_page', ['usermodified' => $this->author->id]));
        $this->assertSame(1, $DB->count_records('local_ltqbuilder_revision'), 'The revision stays, only the author is removed.');
        $this->assertSame(1, $DB->count_records('local_ltqbuilder_lock', ['userid' => $this->second->id]), 'Others stay.');
    }

    public function test_delete_for_users(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($system, 'local_ltqbuilder', [(int) $this->second->id]));
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_lock'));
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_starter', ['usermodified' => $this->second->id]));
        $this->assertSame(1, $DB->count_records('local_ltqbuilder_revision', ['userid' => $this->author->id]));
    }

    public function test_delete_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(0, $DB->count_records_select('local_ltqbuilder_revision', 'userid > 0 OR usermodified > 0'));
        $this->assertSame(0, $DB->count_records('local_ltqbuilder_lock'));
        $this->assertSame(0, $DB->count_records_select('local_ltqbuilder_page', 'usermodified > 0'));
        $this->assertSame(0, $DB->count_records_select('local_ltqbuilder_starter', 'usermodified > 0'));
        $this->assertSame(1, $DB->count_records('local_ltqbuilder_page'));
        $this->assertSame(['campus.webp' => [null, null], 'library.webp' => [null, null]], $this->file_authors());
    }
}
