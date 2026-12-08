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

namespace tool_ltqpresets\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\repository;

/**
 * Tests of the privacy provider: the log keeps runs but removes the reference to the person.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /** @var \stdClass First person. */
    private \stdClass $user1;

    /** @var \stdClass Second person. */
    private \stdClass $user2;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->user1 = $this->getDataGenerator()->create_user();
        $this->user2 = $this->getDataGenerator()->create_user();
        set_config('enablegravatar', 1);
        $preset = preset::from_json(json_encode(['schemaVersion' => '1.0.0',
            'preset' => ['id' => 'privacy-test', 'name' => 'Privacy', 'version' => '1.0.0'],
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']]]));
        (new engine())->apply($preset, engine::ORIGIN_UI, '', (int) $this->user1->id);
        repository::import($preset->get_json(), (int) $this->user2->id);
    }

    /**
     * Metadata names both tables.
     *
     * @return void
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('tool_ltqpresets'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertSame(['tool_ltqpresets_run', 'tool_ltqpresets_preset', 'core_files'], $names);
    }

    /**
     * Contexts and users.
     *
     * @return void
     */
    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $this->assertEquals([$system->id], provider::get_contexts_for_userid($this->user1->id)->get_contextids());
        $this->assertEquals([$system->id], provider::get_contexts_for_userid($this->user2->id)->get_contextids());
        $other = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid($other->id)->get_contextids());
        $userlist = new userlist($system, 'tool_ltqpresets');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->user1->id, $this->user2->id], $userlist->get_userids());
    }

    /**
     * Export of runs and imports.
     *
     * @return void
     */
    public function test_export(): void {
        $system = \context_system::instance();
        $this->export_context_data_for_user($this->user1->id, $system, 'tool_ltqpresets');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'tool_ltqpresets')]);
        $this->assertSame('privacy-test', $data->runs[0]['presetid']);
        writer::reset();
        $this->export_context_data_for_user($this->user2->id, $system, 'tool_ltqpresets');
        $related = writer::with_context($system)->get_related_data([get_string('pluginname', 'tool_ltqpresets')], 'imports');
        $this->assertSame('privacy-test', $related->imports[0]['presetid']);
    }

    /**
     * Deletion for one person removes the reference and keeps the evidence.
     *
     * @return void
     */
    public function test_delete_for_user(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->user1, 'tool_ltqpresets', [$system->id]));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_run', ['userid' => $this->user1->id]));
        $this->assertSame(1, $DB->count_records('tool_ltqpresets_run', ['userid' => 0]));
        $this->assertSame(1, $DB->count_records('tool_ltqpresets_preset', ['userid' => $this->user2->id]));
    }

    /**
     * Deletion for several persons and for the whole context.
     *
     * @return void
     */
    public function test_delete_for_users_and_context(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($system, 'tool_ltqpresets', [$this->user2->id]));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_preset', ['userid' => $this->user2->id]));
        $this->assertSame(1, $DB->count_records('tool_ltqpresets_run', ['userid' => $this->user1->id]));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records_select('tool_ltqpresets_run', 'userid > 0'));
        $this->assertSame(1, $DB->count_records('tool_ltqpresets_run'));
    }
}
