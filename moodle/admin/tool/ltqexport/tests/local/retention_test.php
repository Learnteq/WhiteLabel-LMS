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

namespace tool_ltqexport\local;

use tool_ltqexport\task\cleanup_exports;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Tests of download, expiry and retention (US-E20-001 AK3 for every package; 05, section 9.5; 07, section 5).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(download::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(cleanup_exports::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(job::class)]
final class retention_test extends export_testcase {
    /**
     * Export one course as the given person and return the finished job.
     *
     * @return \stdClass Job.
     */
    private function finished_job(): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        return job::get((int) $job->id);
    }

    /**
     * Only the person who started the job, with the right, while the package is available and the feature is on.
     */
    public function test_download_only_for_owner_with_right(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $this->setUser($manager);
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        $job = job::get((int) $job->id);

        [$found, $file] = download::find((int) $job->id, (int) $manager->id);
        $this->assertSame((int) $job->id, (int) $found->id);
        $this->assertSame(job::package($job)->get_id(), $file->get_id());
        $this->assertSame([null, null], download::find((int) $job->id, (int) get_admin()->id));
        $this->assertSame([null, null], download::find((int) $job->id, (int) $this->getDataGenerator()->create_user()->id));
        $this->assertSame([null, null], download::find(99999, (int) $manager->id));

        compat::override_for_testing(['feature' => false]);
        $this->assertSame([null, null], download::find((int) $job->id, (int) $manager->id));
        compat::override_for_testing(null);

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_unassign($roleid, $manager->id, \context_coursecat::instance($category->id)->id);
        $this->assertSame([null, null], download::find((int) $job->id, (int) $manager->id));
    }

    /**
     * After the first complete download the package is no longer offered when the setting is on (default) and deleted
     * by the scheduled task after the grace time; when the setting is off it stays available. The download event
     * names the job.
     */
    public function test_expiry_after_download(): void {
        $clock = $this->mock_clock_with_frozen();
        $job = $this->finished_job();
        set_config('expireafterdownload', 0, 'tool_ltqexport');
        download::record_complete($job);
        $job = job::get((int) $job->id);
        $this->assertGreaterThan(0, (int) $job->timedownloaded);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertTrue(job::is_available($job));
        $this->assertNotNull(job::package($job));

        set_config('expireafterdownload', 1, 'tool_ltqexport');
        download::record_complete($job);
        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertFalse(job::is_available($job));
        $this->assertTrue(job::is_expired_by_download($job));
        $this->assertSame([null, null], download::find((int) $job->id, (int) get_admin()->id));
        $this->assertSame($clock->time() + job::DOWNLOAD_GRACE, (int) $job->timeexpires);
        $this->assertNotNull(job::package($job));

        $clock->bump(job::DOWNLOAD_GRACE);
        $this->assertSame(1, cleanup_exports::run()['expired']);
        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_EXPIRED, $job->status);
        $this->assertNull(job::package($job));

        $event = \tool_ltqexport\event\export_downloaded::create_from_job($job);
        $this->assertSame($job->uuid, $event->get_data()['other']['jobuuid']);
        $this->assertSame('r', $event->crud);
    }

    /**
     * Packages expire after 7 days by the scheduled task; job records stay for a year and are deleted afterwards.
     */
    public function test_expiry_after_seven_days_and_retention(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $job = $this->finished_job();
        $this->assertSame($clock->time() + 7 * DAYSECS, (int) $job->timeexpires);

        $clock->bump(7 * DAYSECS - 1);
        $this->assertSame(0, cleanup_exports::run()['expired']);
        $this->assertTrue(job::is_available(job::get((int) $job->id)));
        $clock->bump(1);
        $this->assertFalse(job::is_available(job::get((int) $job->id)));
        $this->assertSame(1, cleanup_exports::run()['expired']);
        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_EXPIRED, $job->status);
        $this->assertNull(job::package($job));

        $clock->bump(365 * DAYSECS - 7 * DAYSECS - 1);
        $this->assertSame(0, cleanup_exports::run()['deleted']);
        $clock->bump(2);
        $this->assertSame(1, cleanup_exports::run()['deleted']);
        $this->assertNull(job::get((int) $job->id));
        $this->assertSame(0, $DB->count_records(job::ITEMS, ['jobid' => $job->id]));
    }

    /**
     * The availability is configurable up to 7 days; a longer value is cut.
     */
    public function test_file_lifetime_setting(): void {
        set_config('filelifetime', 2 * DAYSECS, 'tool_ltqexport');
        $this->assertSame(2 * DAYSECS, job::file_lifetime());
        set_config('filelifetime', 30 * DAYSECS, 'tool_ltqexport');
        $this->assertSame(7 * DAYSECS, job::file_lifetime());
        set_config('joblifetime', 0, 'tool_ltqexport');
        $this->assertSame(365 * DAYSECS, job::job_lifetime());
    }

    /**
     * A job whose items have finished without packing is packed again; a job without progress for 7 days fails.
     */
    public function test_repair_and_stalled_jobs(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $course = $this->getDataGenerator()->create_course();
        $repair = $this->start_list([$course->id]);
        $DB->set_field(job::ITEMS, 'status', job::STATUS_SKIPPED, ['jobid' => $repair->id]);
        $stalled = $this->start_list([$course->id]);
        $DB->delete_records('task_adhoc', ['component' => 'tool_ltqexport']);

        $clock->bump(2 * HOURSECS);
        $result = cleanup_exports::run();
        $this->assertSame(1, $result['repaired']);
        $this->assertSame(0, $result['stalled']);
        $this->run_export_tasks();
        $this->assertSame(job::STATUS_FAILED, job::get((int) $repair->id)->status);

        $clock->bump(7 * DAYSECS);
        $result = cleanup_exports::run();
        $this->assertSame(1, $result['stalled']);
        $this->assertSame(job::STATUS_FAILED, job::get((int) $stalled->id)->status);
        $this->assertSame(1, $DB->count_records(job::ITEMS, ['jobid' => $stalled->id, 'status' => job::STATUS_FAILED]));
    }

    /**
     * Deleting an account deletes its jobs and files.
     */
    public function test_user_deleted(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        $DB->set_field(job::TABLE, 'userid', $user->id, ['id' => $job->id]);
        delete_user($user);
        $this->assertNull(job::get((int) $job->id));
        $this->assertSame(0, $DB->count_records_select('files', 'component = ? AND filename <> ?', ['tool_ltqexport', '.']));
    }
}
