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

namespace tool_ltqexport\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use tool_ltqexport\local\access;
use tool_ltqexport\local\job;

/**
 * Tests of the privacy provider (patterns P2 and P3).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * Two people with one finished export each.
     *
     * @return array The two people and their jobs.
     */
    private function setup_jobs(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $result = [];
        foreach (['a', 'b'] as $key) {
            $user = $this->getDataGenerator()->create_user();
            $job = access::start(
                (object) ['scope' => access::SCOPE_LIST, 'courseids' => [$course->id]],
                (int) get_admin()->id
            );
            $result[$key] = [$user, $job];
        }
        ob_start();
        $this->runAdhocTasks(\tool_ltqexport\task\export_course::class);
        $this->runAdhocTasks(\tool_ltqexport\task\finalise_job::class);
        ob_end_clean();
        foreach ($result as [$user, $job]) {
            $DB->set_field(job::TABLE, 'userid', $user->id, ['id' => $job->id]);
        }
        return $result;
    }

    /**
     * Metadata names the table, the files and the messages.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('tool_ltqexport'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertSame([job::TABLE, 'core_files', 'core_message'], $names);
    }

    /**
     * Contexts, users, export and deletion of one person.
     */
    public function test_export_and_delete_for_user(): void {
        global $DB;
        ['a' => [$a, $joba], 'b' => [$b, $jobb]] = $this->setup_jobs();
        $system = \context_system::instance();
        $this->assertEquals([$system->id], provider::get_contexts_for_userid((int) $a->id)->get_contextids());
        $this->assertEquals([], provider::get_contexts_for_userid((int) get_admin()->id)->get_contextids());

        $userlist = new userlist($system, 'tool_ltqexport');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([(int) $a->id, (int) $b->id], $userlist->get_userids());

        $this->export_context_data_for_user((int) $a->id, $system, 'tool_ltqexport');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'tool_ltqexport')]);
        $this->assertCount(1, $data->jobs);
        $this->assertSame($joba->uuid, $data->jobs[0]['uuid']);
        $this->assertStringEndsWith('.zip', $data->jobs[0]['package']['filename']);
        $this->assertSame(64, strlen($data->jobs[0]['package']['sha256']));

        provider::delete_data_for_user(new approved_contextlist($a, 'tool_ltqexport', [$system->id]));
        $this->assertNull(job::get((int) $joba->id));
        $this->assertNotNull(job::get((int) $jobb->id));
        $this->assertSame(0, $DB->count_records(job::ITEMS, ['jobid' => $joba->id]));
        $this->assertSame(0, $DB->count_records_select(
            'files',
            'component = ? AND itemid = ? AND filename <> ?',
            ['tool_ltqexport', $joba->id, '.']
        ));
        $this->assertNotNull(job::package(job::get((int) $jobb->id)));
    }

    /**
     * Deletion for a list of people and for the whole context.
     */
    public function test_delete_users_and_context(): void {
        global $DB;
        ['a' => [$a, $joba], 'b' => [$b, $jobb]] = $this->setup_jobs();
        $system = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($system, 'tool_ltqexport', [(int) $b->id]));
        $this->assertNull(job::get((int) $jobb->id));
        $this->assertNotNull(job::get((int) $joba->id));
        provider::delete_data_for_all_users_in_context(\context_user::instance($a->id));
        $this->assertNotNull(job::get((int) $joba->id));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records(job::TABLE));
        $this->assertSame(0, $DB->count_records_select('files', 'component = ? AND filename <> ?', ['tool_ltqexport', '.']));
    }
}
