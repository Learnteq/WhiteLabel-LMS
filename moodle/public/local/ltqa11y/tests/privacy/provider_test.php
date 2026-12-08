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

namespace local_ltqa11y\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqa11y\local\report;
use local_ltqa11y\local\statement;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the privacy provider (pattern P2): export and deletion of reports, contact details and editors.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass Reporting person. */
    private \stdClass $reporter;

    /** @var \stdClass Person who handles reports and maintains the statement. */
    private \stdClass $editor;

    /** @var \stdClass Report of the reporting person. */
    private \stdClass $own;

    /** @var \stdClass Report without account with the e-mail address of the reporting person. */
    private \stdClass $byemail;

    /** @var \stdClass Report of somebody else. */
    private \stdClass $foreign;

    /**
     * Create reports and a statement.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        set_config('minfilltime', 0, 'local_ltqa11y');
        $this->reporter = $this->getDataGenerator()->create_user(['email' => 'Reporter@Example.org']);
        $this->editor = $this->getDataGenerator()->create_user();
        $data = fn(array $changes): \stdClass => (object) ($changes + ['url' => $CFG->wwwroot . '/my/',
            'pagetype' => 'my-index', 'description' => 'No captions', 'lang' => 'en']);
        $this->own = report::create($data(['contactname' => 'Rea']), (int) $this->reporter->id);
        $this->byemail = report::create($data(['contactemail' => 'reporter@example.org', 'contactname' => 'R']), 0);
        $this->foreign = report::create($data(['contactemail' => 'other@example.org']), 0);
        report::update((int) $this->foreign->id, report::STATUS_INPROGRESS, '', false, (int) $this->editor->id);
        statement::save_draft('en', statement::new_document('en'), (int) $this->editor->id);
    }

    /**
     * Metadata lists both tables and the messaging subsystem.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqa11y'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertContains('local_ltqa11y_report', $names);
        $this->assertContains('local_ltqa11y_statement', $names);
        $this->assertContains('core_message', $names);
    }

    /**
     * Contexts and persons of the system context.
     */
    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $this->assertSame([(int) $system->id], array_map('intval', provider::get_contexts_for_userid(
            (int) $this->reporter->id
        )->get_contextids()));
        $this->assertSame([(int) $system->id], array_map('intval', provider::get_contexts_for_userid(
            (int) $this->editor->id
        )->get_contextids()));
        $nobody = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid((int) $nobody->id)->get_contextids());

        $userlist = new userlist($system, 'local_ltqa11y');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $expected = [(int) $this->reporter->id, (int) $this->editor->id];
        sort($expected);
        $this->assertSame($expected, array_map('intval', $ids));
    }

    /**
     * The export holds the own reports, also those found by the e-mail address, and the handled records.
     */
    public function test_export(): void {
        $system = \context_system::instance();
        $this->export_context_data_for_user((int) $this->reporter->id, $system, 'local_ltqa11y');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqa11y')]);
        $this->assertCount(2, $data->reports);
        $this->assertSame([$this->own->reference, $this->byemail->reference], array_column($data->reports, 'reference'));
        $this->assertSame('en', $data->reports[0]['lang']);
        $this->assertSame('my-index', $data->reports[0]['pagetype']);
        $this->assertSame([], $data->reportshandled);

        writer::reset();
        $this->export_context_data_for_user((int) $this->editor->id, $system, 'local_ltqa11y');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqa11y')]);
        $this->assertSame([], $data->reports);
        $this->assertSame($this->foreign->reference, $data->reportshandled[0]['reference']);
        $this->assertSame(1, $data->statementschanged[0]['version']);
    }

    /**
     * Deleting one person removes account link, contact details and description of open own reports, deletes completed
     * own reports and leaves other reports alone (QA-Y0.1.0-003).
     */
    public function test_delete_for_user(): void {
        $system = \context_system::instance();
        $done = report::create(
            (object) ['description' => 'Screen reader cannot read the menu.', 'lang' => 'en'],
            (int) $this->reporter->id
        );
        report::update((int) $done->id, report::STATUS_RESOLVED, '', false, (int) $this->editor->id);
        provider::delete_data_for_user(new approved_contextlist($this->reporter, 'local_ltqa11y', [$system->id]));
        foreach ([$this->own, $this->byemail] as $item) {
            $record = report::get((int) $item->id);
            $this->assertSame(0, (int) $record->userid);
            $this->assertNull($record->contactemail);
            $this->assertNull($record->contactname);
            $this->assertSame(report::DESCRIPTION_REMOVED, $record->description);
        }
        $this->assertNull(report::get((int) $done->id));
        $this->assertSame('No captions', report::get((int) $this->foreign->id)->description);
        $this->assertSame('other@example.org', report::get((int) $this->foreign->id)->contactemail);

        provider::delete_data_for_users(new approved_userlist($system, 'local_ltqa11y', [(int) $this->editor->id]));
        $this->assertSame(0, (int) report::get((int) $this->foreign->id)->usermodified);
        $this->assertSame(0, (int) statement::get_draft('en')->usermodified);
        $this->assertSame([], provider::get_contexts_for_userid((int) $this->editor->id)->get_contextids());
    }

    /**
     * Deleting all persons of the system context removes all contact details and account links.
     */
    public function test_delete_all(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(0, $DB->count_records_select(
            report::TABLE,
            'userid > 0 OR usermodified > 0 OR contactemail IS NOT NULL OR contactname IS NOT NULL'
        ));
        $this->assertSame(3, $DB->count_records(report::TABLE));
        $this->assertSame(0, $DB->count_records_select(statement::TABLE, 'usermodified > 0'));
        provider::delete_data_for_all_users_in_context(\context_user::instance((int) $this->reporter->id));
    }

    /**
     * Reports are found by the e-mail address only when they have no account and the account is confirmed; a report
     * of another account with the same address is not part of the data of the person (QA-Y0.1.0-008).
     */
    public function test_email_match_needs_report_without_account_and_confirmed_account(): void {
        global $DB;
        $other = $this->getDataGenerator()->create_user();
        report::create((object) ['description' => 'Other account', 'contactemail' => 'reporter@example.org',
            'lang' => 'en'], (int) $other->id);
        $system = \context_system::instance();
        $this->export_context_data_for_user((int) $this->reporter->id, $system, 'local_ltqa11y');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqa11y')]);
        $this->assertSame([$this->own->reference, $this->byemail->reference], array_column($data->reports, 'reference'));

        $DB->set_field('user', 'confirmed', 0, ['id' => $this->reporter->id]);
        writer::reset();
        $this->export_context_data_for_user((int) $this->reporter->id, $system, 'local_ltqa11y');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqa11y')]);
        $this->assertSame([$this->own->reference], array_column($data->reports, 'reference'));
    }

    /**
     * The metadata names every column with personal data.
     */
    public function test_metadata_columns(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqa11y'));
        foreach ($collection->get_collection() as $item) {
            if ($item->get_name() === 'local_ltqa11y_report') {
                $fields = array_keys($item->get_privacy_fields());
                foreach (['lang', 'pagetype', 'timemodified', 'timeresolved', 'contactemail', 'description'] as $field) {
                    $this->assertContains($field, $fields);
                }
            }
        }
    }
}
