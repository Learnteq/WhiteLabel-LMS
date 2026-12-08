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

namespace local_ltqtemplates\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqtemplates\local\creator;
use local_ltqtemplates\local\repository;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of the privacy provider (pattern P2).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends templates_testcase {
    /** @var \stdClass Person who published. */
    private \stdClass $author;

    /** @var \stdClass Person who created a course. */
    private \stdClass $creator;

    /** @var \stdClass Template. */
    private \stdClass $template;

    /** @var \stdClass Created course. */
    private \stdClass $course;

    /**
     * A template published by one person and a course created from it by another.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->author = $this->getDataGenerator()->create_user();
        $this->creator = $this->getDataGenerator()->create_user();
        $source = $this->create_source_course();
        $this->getDataGenerator()->enrol_user($this->author->id, $source->id, 'manager');
        $this->setUser($this->author);
        $this->template = $this->publish($source);
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $this->course = creator::create_unchecked(
            $this->template,
            'Created',
            '',
            (int) $category->id,
            (int) $this->creator->id
        )['course'];
    }

    /**
     * Metadata names the three tables and the files subsystem.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqtemplates'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertSame(
            ['local_ltqtemplates_tpl', 'local_ltqtemplates_ver', 'local_ltqtemplates_use', 'core_files'],
            $names
        );
    }

    /**
     * Contexts and persons: the author in the system context, the creator in the course context.
     */
    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $coursecontext = \context_course::instance($this->course->id);
        $this->assertSame([(int) $system->id], array_map(
            'intval',
            provider::get_contexts_for_userid((int) $this->author->id)->get_contextids()
        ));
        $this->assertSame([(int) $coursecontext->id], array_map(
            'intval',
            provider::get_contexts_for_userid((int) $this->creator->id)->get_contextids()
        ));

        $userlist = new userlist($system, 'local_ltqtemplates');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $this->author->id], array_map('intval', $userlist->get_userids()));
        $userlist = new userlist($coursecontext, 'local_ltqtemplates');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $this->creator->id], array_map('intval', $userlist->get_userids()));
    }

    /**
     * Export of the author and of the creator.
     */
    public function test_export(): void {
        $system = \context_system::instance();
        $coursecontext = \context_course::instance($this->course->id);
        provider::export_user_data(new approved_contextlist($this->author, 'local_ltqtemplates', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqtemplates')]);
        $this->assertSame('Source course template', $data->templateschanged[0]['name']);
        $this->assertSame(1, $data->versionscreated[0]['version']);

        writer::reset();
        provider::export_user_data(new approved_contextlist($this->creator, 'local_ltqtemplates', [$coursecontext->id]));
        $data = writer::with_context($coursecontext)->get_data([get_string('pluginname', 'local_ltqtemplates')]);
        $this->assertSame('Source course template', $data->createdfromtemplate);
        $this->assertSame(1, $data->version);
    }

    /**
     * Deletion for one person, for several persons and for a whole context removes the person and keeps templates,
     * versions and origins.
     */
    public function test_delete(): void {
        global $DB;
        $system = \context_system::instance();
        $coursecontext = \context_course::instance($this->course->id);
        provider::delete_data_for_user(new approved_contextlist($this->author, 'local_ltqtemplates', [$system->id]));
        $this->assertSame(0, (int) $DB->get_field(repository::TPL, 'usermodified', ['id' => $this->template->id]));
        $this->assertSame(0, (int) $DB->get_field(repository::VER, 'userid', ['tplid' => $this->template->id]));
        $this->assertSame(1, $DB->count_records(repository::VER));

        provider::delete_data_for_users(new approved_userlist(
            $coursecontext,
            'local_ltqtemplates',
            [(int) $this->creator->id]
        ));
        $this->assertSame(0, (int) $DB->get_field(repository::USE, 'userid', ['courseid' => $this->course->id]));
        $this->assertSame(1, $DB->count_records(repository::USE));

        $DB->set_field(repository::USE, 'userid', $this->creator->id, []);
        $DB->set_field(repository::TPL, 'usermodified', $this->author->id, []);
        provider::delete_data_for_all_users_in_context($coursecontext);
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records_select(repository::USE, 'userid > 0'));
        $this->assertSame(0, $DB->count_records_select(repository::TPL, 'usermodified > 0'));
        $this->assertSame([], provider::get_contexts_for_userid((int) $this->author->id)->get_contextids());
    }
}
