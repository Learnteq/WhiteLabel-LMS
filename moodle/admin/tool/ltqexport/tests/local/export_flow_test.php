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

use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Tests of the export flow: job, ad-hoc tasks per course, progress, skipped courses, package and manifest
 * (US-E20-002 AK1).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(job::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(packager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(manifest::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqexport\task\export_course::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqexport\task\finalise_job::class)]
final class export_flow_test extends export_testcase {
    /**
     * Starting a job stores one queued item and one ad-hoc task per course and triggers export_started; the page does
     * not wait for any backup.
     */
    public function test_start_queues_one_task_per_course(): void {
        global $DB;
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $sink = $this->redirectEvents();
        $job = $this->start_list(array_column($courses, 'id'));
        $events = array_filter($sink->get_events(), fn($e) => $e instanceof \tool_ltqexport\event\export_started);
        $sink->close();

        $this->assertSame(job::STATUS_QUEUED, $job->status);
        $this->assertSame(2, (int) $job->itemcount);
        $this->assertSame(2, $DB->count_records(job::ITEMS, ['jobid' => $job->id, 'status' => job::STATUS_QUEUED]));
        $tasks = \core\task\manager::get_adhoc_tasks(\tool_ltqexport\task\export_course::class);
        $this->assertCount(2, $tasks);
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertSame($job->uuid, $event->other['jobuuid']);
        $this->assertSame(2, $event->other['itemcount']);
        $this->assertSame(0, $DB->count_records('files', ['component' => 'backup']));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $job->uuid);
    }

    /**
     * The tasks export every course as a standard backup without user data, then pack them with the manifest; the
     * checksums of the manifest match the files; the backup area of the core stays empty; the person gets a message.
     */
    public function test_export_without_user_data_and_manifest(): void {
        global $DB;
        $first = $this->create_course_with_content(['shortname' => 'BIO 1']);
        $second = $this->create_course_with_content(['shortname' => 'CHE/2']);
        $job = $this->start_list([$first->id, $second->id]);
        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();
        $this->run_export_tasks();
        $completed = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \tool_ltqexport\event\export_completed
        ));
        $events->close();

        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertSame(100, (int) $job->progress);
        $this->assertSame(2, (int) $job->filecount);
        $this->assertGreaterThan(0, (int) $job->timestarted);
        $this->assertGreaterThan(0, (int) $job->timefinished);
        $this->assertSame((int) $job->timefinished + job::DEFAULT_FILELIFETIME, (int) $job->timeexpires);
        $this->assertSame(2, $DB->count_records(job::ITEMS, ['jobid' => $job->id, 'status' => job::STATUS_DONE]));
        $this->assertSame(0, $DB->count_records_select('files', "component = 'backup' AND filename <> '.'"));
        $this->assertSame(0, $DB->count_records_select(
            'files',
            'component = ? AND filearea = ? AND filename <> ?',
            ['tool_ltqexport', job::AREA_COURSE, '.']
        ));
        $this->assertCount(1, $completed);
        $this->assertSame('done', $completed[0]->other['status']);
        $this->assertSame($job->sha256, $completed[0]->other['sha256']);

        $dir = $this->unpack_package($job);
        $json = file_get_contents($dir . '/' . manifest::FILENAME);
        $this->assertSame($job->sha256, hash('sha256', $json));
        $data = json_decode($json, true);
        $this->assertSame('1.0.0', $data['schemaVersion']);
        $this->assertSame('coursebackup', $data['kind']);
        $this->assertFalse($data['personalData']);
        $this->assertSame($job->uuid, $data['job']['uuid']);
        $this->assertSame(manifest::iso_time((int) $job->timeexpires), $data['expiresAt']);
        $this->assertSame(compat::moodle_release(), $data['source']['moodleRelease']);
        // The courses use only plugins of the standard distribution: the manifest names no plugin and no exact
        // versions of PHP and the database (it goes to people without rights on the site).
        $this->assertSame([], $data['source']['plugins']);
        $this->assertArrayNotHasKey('phpVersion', $data['source']);
        $this->assertArrayNotHasKey('databaseVersion', $data['source']);
        $this->assertSame(manifest::SCHEMA_URI, $data['$schema']);
        $this->assertCount(2, $data['files']);
        $this->assertSame([], $data['skipped']);
        foreach ($data['files'] as $entry) {
            $this->assertMatchesRegularExpression('/^courses\/course-[0-9]+-[A-Za-z0-9._-]+\.mbz$/', $entry['path']);
            $this->assertFileExists($dir . '/' . $entry['path']);
            $this->assertSame(hash_file('sha256', $dir . '/' . $entry['path']), $entry['sha256']);
            $this->assertSame(filesize($dir . '/' . $entry['path']), $entry['size']);
            $this->assertSame('application/vnd.moodle.backup', $entry['format']);
            $info = $this->backup_info($dir . '/' . $entry['path']);
            $this->assertMatchesRegularExpression('/<name>users<\/name>\s*<value>0<\/value>/', $info);
            $this->assertMatchesRegularExpression('/<type>course<\/type>/', $info);
            $this->assertStringContainsString('<modulename>forum</modulename>', $info);
        }
        $this->assertContains('BIO-1', array_map(fn($e) => preg_replace(
            '/^courses\/course-[0-9]+-|\.mbz$/',
            '',
            $e['path']
        ), $data['files']));
        $params = job::params($job);
        $this->assertSame(hash('sha256', job::package($job)->get_content()), $params['package']['sha256']);

        $sent = $messages->get_messages();
        $messages->close();
        $this->assertCount(1, $sent);
        $this->assertSame('exportfinished', $sent[0]->eventtype);
        $this->assertStringContainsString('2 of 2', $sent[0]->fullmessage);
    }

    /**
     * A course deleted after the start is skipped, a course without the backup right of the core is skipped, the
     * skipped courses are named in the manifest, and the rest is exported.
     */
    public function test_skipped_courses_are_visible(): void {
        global $DB;
        $kept = $this->getDataGenerator()->create_course(['shortname' => 'KEEP']);
        $deleted = $this->getDataGenerator()->create_course(['shortname' => 'GONE']);
        $job = $this->start_list([$kept->id, $deleted->id]);
        delete_course($deleted, false);
        $this->run_export_tasks();

        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertSame(1, (int) $job->filecount);
        $item = $DB->get_record(job::ITEMS, ['jobid' => $job->id, 'itemid' => $deleted->id]);
        $this->assertSame(job::STATUS_SKIPPED, $item->status);
        $this->assertSame(get_string('skip_coursedeleted', 'tool_ltqexport'), job::message_text($item->message));
        $this->assertSame(['skip_coursedeleted'], job::message_codes($item->message));
        $data = json_decode(file_get_contents($this->unpack_package($job) . '/manifest.json'), true);
        $this->assertCount(1, $data['skipped']);
        $this->assertSame('skipped', $data['skipped'][0]['status']);
        $this->assertSame((int) $deleted->id, $data['skipped'][0]['course']['id']);
        $this->assertSame(['skip_coursedeleted'], $data['skipped'][0]['reasonCodes']);
        $this->assertSame('The course was deleted after the start of the export.', $data['skipped'][0]['reason']);
    }

    /**
     * Without the backup right of the core the course is skipped; a job without any exported course fails without
     * package and the person learns it.
     */
    public function test_missing_backup_right_and_failed_job(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability('moodle/backup:backupcourse', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($manager);
        $job = $this->start_list([$course->id]);
        $this->setAdminUser();
        $messages = $this->redirectMessages();
        $this->run_export_tasks();

        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_FAILED, $job->status);
        $this->assertNull(job::package($job));
        $item = $DB->get_record(job::ITEMS, ['jobid' => $job->id]);
        $this->assertSame(job::STATUS_SKIPPED, $item->status);
        $this->assertSame(get_string('skip_nobackupright', 'tool_ltqexport'), job::message_text($item->message));
        $this->assertSame('Your course export failed', $messages->get_messages()[0]->subject);
        $messages->close();
    }

    /**
     * With user data the backup contains the participants; the manifest marks personal data.
     */
    public function test_export_with_user_data(): void {
        $course = $this->create_course_with_content();
        $job = $this->start_list([$course->id], true);
        $this->run_export_tasks();
        $job = job::get((int) $job->id);
        $dir = $this->unpack_package($job);
        $data = json_decode(file_get_contents($dir . '/manifest.json'), true);
        $this->assertTrue($data['personalData']);
        $this->assertTrue($data['job']['userData']);
        $this->assertTrue($data['files'][0]['userData']);
        $info = $this->backup_info($dir . '/' . $data['files'][0]['path']);
        $this->assertMatchesRegularExpression('/<name>users<\/name>\s*<value>1<\/value>/', $info);
    }

    /**
     * With user data but without moodle/backup:userinfo in a course, the core removes the user data from that backup;
     * the course names the reason.
     */
    public function test_user_data_without_core_right(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $course = $this->create_course_with_content(['category' => $category->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability('moodle/backup:userinfo', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($manager);
        $job = $this->start_list([$course->id], true);
        $this->run_export_tasks();
        $item = $DB->get_record(job::ITEMS, ['jobid' => $job->id]);
        $this->assertSame(job::STATUS_DONE, $item->status);
        $this->assertSame(get_string('note_nouserdata', 'tool_ltqexport'), job::message_text($item->message));
        $data = json_decode(file_get_contents($this->unpack_package(job::get((int) $job->id)) . '/manifest.json'), true);
        // The user data was requested, but the core removed it: the manifest reports what the backup holds.
        $this->assertTrue($data['job']['userData']);
        $this->assertFalse($data['files'][0]['userData']);
        $this->assertFalse($data['personalData']);
        $info = $this->backup_info($this->unpack_package(job::get((int) $job->id)) . '/' . $data['files'][0]['path']);
        $this->assertMatchesRegularExpression('/<name>users<\/name>\s*<value>0<\/value>/', $info);
    }

    /**
     * Progress follows the finished items; packing happens once, also when the task is queued twice.
     */
    public function test_progress_and_single_packing(): void {
        global $DB;
        $courses = [];
        for ($i = 0; $i < 4; $i++) {
            $courses[] = $this->getDataGenerator()->create_course();
        }
        $job = $this->start_list(array_column($courses, 'id'));
        $items = array_values(job::items((int) $job->id));
        exporter::export_item(job::get((int) $job->id), $items[0]);
        $this->assertSame(25, (int) job::get((int) $job->id)->progress);
        $this->assertSame(job::STATUS_RUNNING, job::get((int) $job->id)->status);
        $this->assertSame([job::STATUS_QUEUED => 3, job::STATUS_RUNNING => 0, job::STATUS_DONE => 1,
            job::STATUS_SKIPPED => 0, job::STATUS_FAILED => 0], job::item_counts((int) $job->id));
        $this->run_export_tasks();
        $job = job::get((int) $job->id);
        $this->assertSame(100, (int) $job->progress);
        $finished = (int) $job->timefinished;

        $this->assertSame($finished, (int) packager::finalise((int) $job->id)->timefinished);
        $this->assertSame(1, $DB->count_records_select(
            'files',
            'component = ? AND filearea = ? AND filename <> ?',
            ['tool_ltqexport', job::AREA_EXPORT, '.']
        ));
    }

    /**
     * Tasks of a deleted job end without work.
     */
    public function test_task_of_deleted_job(): void {
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        job::delete((int) $job->id);
        $this->run_export_tasks();
        $this->assertNull(job::get((int) $job->id));
        $this->assertEmpty(\core\task\manager::get_adhoc_tasks(\tool_ltqexport\task\export_course::class));
    }

    /**
     * File names are safe for every file system.
     */
    public function test_filename(): void {
        $this->assertSame('course-7-BIO-1.mbz', exporter::filename((object) ['id' => 7, 'shortname' => 'BIO 1']));
        $this->assertSame('course-8-a-b.mbz', exporter::filename((object) ['id' => 8, 'shortname' => '../a/b']));
        $this->assertSame('course-9.mbz', exporter::filename((object) ['id' => 9, 'shortname' => '<>']));
    }
}
