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

namespace local_ltqcontent\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;

/**
 * Tests of the privacy provider: metadata, export and deletion.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /** @var \stdClass Person who changed metadata. */
    private \stdClass $author;

    /** @var \stdClass Other person. */
    private \stdClass $other;

    /** @var \context_module Context of the activity. */
    private \context_module $modulecontext;

    /** @var \context_course Context of the course. */
    private \context_course $coursecontext;

    /**
     * Metadata changed by two persons, a profile and an assignment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $this->coursecontext = \context_course::instance($course->id);
        $this->modulecontext = \context_module::instance($page->cmid);
        $this->author = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();
        $this->setUser($this->author);
        metadata::set($this->modulecontext, ['objective' => 'Goal', 'provenance' => 'imported']);
        fieldprofile::save(['shortname' => 'mine', 'name' => 'Mine', 'fields' => ['title'], 'users' => [$this->other->id]]);
        $this->setUser($this->other);
        metadata::set($this->coursecontext, ['level' => 'advanced']);
        $this->setUser();
    }

    /**
     * Metadata of the provider.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqcontent'));
        $this->assertCount(3, $collection->get_collection());
    }

    /**
     * Contexts and persons with data.
     */
    public function test_contexts_and_users(): void {
        $contexts = provider::get_contexts_for_userid((int) $this->author->id)->get_contextids();
        sort($contexts);
        $expected = [\context_system::instance()->id, $this->modulecontext->id];
        sort($expected);
        $this->assertEquals($expected, array_map('intval', $contexts));
        $this->assertContains(
            (string) \context_system::instance()->id,
            array_map('strval', provider::get_contexts_for_userid((int) $this->other->id)->get_contextids())
        );

        $userlist = new userlist($this->modulecontext, 'local_ltqcontent');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->author->id], $userlist->get_userids());
        $userlist = new userlist(\context_system::instance(), 'local_ltqcontent');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $this->assertEquals([$this->author->id, $this->other->id], $ids);
    }

    /**
     * Export of the metadata and the profiles of a person.
     */
    public function test_export(): void {
        $this->export_context_data_for_user((int) $this->author->id, $this->modulecontext, 'local_ltqcontent');
        $data = writer::with_context($this->modulecontext)->get_data([get_string(
            'privacy:path:metadata',
            'local_ltqcontent'
        )]);
        $this->assertSame('Goal', $data->objective);
        $this->assertSame('imported', $data->provenance);
        $this->export_context_data_for_user((int) $this->author->id, \context_system::instance(), 'local_ltqcontent');
        $data = writer::with_context(\context_system::instance())->get_data([get_string(
            'privacy:path:fieldprofiles',
            'local_ltqcontent'
        )]);
        $this->assertSame('mine', $data->changedprofiles[0]['shortname']);
        $this->assertSame([], $data->assignedprofiles);
        $this->assertFalse(writer::with_context($this->coursecontext)->has_any_data());
        writer::reset();
        $this->export_context_data_for_user((int) $this->other->id, \context_system::instance(), 'local_ltqcontent');
        $data = writer::with_context(\context_system::instance())->get_data([get_string(
            'privacy:path:fieldprofiles',
            'local_ltqcontent'
        )]);
        $this->assertSame('mine', $data->assignedprofiles[0]['shortname']);
    }

    /**
     * Deletion for one person keeps the metadata and removes the reference; the profile assignment of the service
     * user is kept, so that the deletion never widens its responses (QA-C0.1.0-002).
     */
    public function test_delete_for_user(): void {
        global $DB;
        $list = new approved_contextlist($this->other, 'local_ltqcontent', [$this->coursecontext->id,
            \context_system::instance()->id]);
        provider::delete_data_for_user($list);
        $this->assertEquals(0, metadata::get($this->coursecontext)->usermodified);
        $this->assertSame('advanced', metadata::get($this->coursecontext)->level);
        $this->assertSame(1, $DB->count_records(fieldprofile::MAP_TABLE, ['subjecttype' => 'user']));
        $this->assertSame('mine', fieldprofile::resolve((int) $this->other->id, 0, '', fieldprofile::get_empty())->shortname);
        $this->assertEquals($this->author->id, metadata::get($this->modulecontext)->usermodified);
        $this->assertEquals($this->author->id, fieldprofile::get_by_shortname('mine')->usermodified);
    }

    /**
     * Deletion for all persons in a context and for a list of persons.
     */
    public function test_delete_for_context_and_users(): void {
        provider::delete_data_for_all_users_in_context($this->modulecontext);
        $this->assertEquals(0, metadata::get($this->modulecontext)->usermodified);
        $this->assertEquals($this->other->id, metadata::get($this->coursecontext)->usermodified);

        provider::delete_data_for_users(new approved_userlist(
            $this->coursecontext,
            'local_ltqcontent',
            [$this->other->id]
        ));
        $this->assertEquals(0, metadata::get($this->coursecontext)->usermodified);

        provider::delete_data_for_users(new approved_userlist(
            \context_system::instance(),
            'local_ltqcontent',
            [$this->author->id]
        ));
        $this->assertEquals(0, fieldprofile::get_by_shortname('mine')->usermodified);
        provider::delete_data_for_users(new approved_userlist(
            \context_system::instance(),
            'local_ltqcontent',
            [$this->other->id]
        ));
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $mine = fieldprofile::get_by_shortname('mine');
        $this->assertSame([(int) $this->other->id], fieldprofile::get_assignments((int) $mine->id)['users']);
        $this->assertSame(['title'], fieldprofile::get_fields(fieldprofile::resolve((int) $this->other->id)));
    }
}
