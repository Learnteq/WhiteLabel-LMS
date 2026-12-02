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

use core_external\external_api;
use tool_ltqexport\external\get_jobs;
use tool_ltqexport\task\cleanup_exports;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Regression tests of the review of version 0.1.0: deletion during a backup, single download, deferred expiry, rights
 * of the core, identity of the tasks, manifest details, enumeration and stored reasons.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(download::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(cleanup_exports::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(manifest::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(job::class)]
final class regression_test extends export_testcase {
    /**
     * Number of files of the plugin and of the backup area of the core, without directories.
     *
     * @return int
     */
    private function count_files(): int {
        global $DB;
        return $DB->count_records_select(
            'files',
            "(component = 'tool_ltqexport' OR component = 'backup') AND filename <> '.'"
        );
    }

    /**
     * Export one course as the current person and return the finished job.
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
     * A job deleted while its backup runs leaves no file: the backup is deleted instead of being stored.
     */
    public function test_job_deleted_during_backup_leaves_no_file(): void {
        $course = $this->create_course_with_content();
        $job = $this->start_list([$course->id], true);
        $items = job::items((int) $job->id);
        $item = reset($items);
        // The job and the item were loaded by the task before the deletion (account deleted, privacy request).
        job::delete((int) $job->id);
        $this->assertSame(job::STATUS_SKIPPED, exporter::export_item($job, $item));
        $this->assertSame(0, $this->count_files());
        $this->assertNull(job::get((int) $job->id));
    }

    /**
     * Files of the plugin without a job are deleted by the scheduled task; files of existing jobs stay.
     */
    public function test_orphaned_files_are_deleted(): void {
        $job = $this->finished_job();
        $fs = get_file_storage();
        $system = \context_system::instance()->id;
        foreach ([job::AREA_EXPORT, job::AREA_COURSE] as $area) {
            $fs->create_file_from_string(['contextid' => $system, 'component' => job::COMPONENT, 'filearea' => $area,
                'itemid' => (int) $job->id + 1000, 'filepath' => '/', 'filename' => 'left.zip'], 'data');
        }
        $result = cleanup_exports::run();
        $this->assertSame(2, $result['orphans']);
        $this->assertNotNull(job::package($job));
        $this->assertSame(1, $this->count_files());
        $this->assertSame(0, cleanup_exports::run()['orphans']);
    }

    /**
     * A request with Range for the whole file counts as complete: the package is no longer offered.
     */
    public function test_range_request_counts_as_complete(): void {
        $job = $this->finished_job();
        $_SERVER['HTTP_RANGE'] = 'bytes=0-';
        try {
            $complete = download::begin($job);
        } finally {
            $rangeleft = isset($_SERVER['HTTP_RANGE']);
            unset($_SERVER['HTTP_RANGE']);
        }
        // The Range header is removed, so the core sends the whole file, and the download counts as complete.
        $this->assertTrue($complete);
        $this->assertFalse($rangeleft);
        $this->assertNull(download::begin($job));
        download::record_complete($job);
        $job = job::get((int) $job->id);
        $this->assertGreaterThan(0, (int) $job->timedownloaded);
        $this->assertFalse(job::is_available($job));
        $this->assertSame([null, null], download::find((int) $job->id, (int) get_admin()->id));

        // Without the expiry after download, a partial request does not count as complete.
        set_config('expireafterdownload', 0, 'tool_ltqexport');
        $_SERVER['HTTP_RANGE'] = 'bytes=0-99';
        try {
            $this->assertFalse(download::begin($job));
        } finally {
            unset($_SERVER['HTTP_RANGE']);
        }
    }

    /**
     * Only one of two parallel requests may send the package; an aborted download gives the claim back. Without the
     * expiry after download, the package stays available.
     */
    public function test_parallel_requests_claim_once(): void {
        $job = $this->finished_job();
        [$first] = download::find((int) $job->id, (int) get_admin()->id);
        [$second] = download::find((int) $job->id, (int) get_admin()->id);
        $this->assertTrue(download::claim($first));
        $this->assertFalse(download::claim($second));
        $this->assertSame([null, null], download::find((int) $job->id, (int) get_admin()->id));
        download::release($first);
        $this->assertTrue(job::is_available(job::get((int) $job->id)));
        $this->assertTrue(download::claim($second));
    }

    /**
     * With X-Accel-Redirect the request ends before the web server reads the file: the package is kept for the
     * grace time and deleted by the scheduled task afterwards.
     */
    public function test_expiry_is_deferred_for_xsendfile(): void {
        global $CFG;
        $clock = $this->mock_clock_with_frozen();
        $CFG->xsendfile = 'X-Accel-Redirect';
        $job = $this->finished_job();
        $this->assertTrue(download::claim($job));
        download::record_complete($job);
        $job = job::get((int) $job->id);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertNotNull(job::package($job));
        $this->assertFalse(job::is_available($job));

        $clock->bump(job::DOWNLOAD_GRACE - 1);
        $this->assertSame(0, cleanup_exports::run()['expired']);
        $this->assertNotNull(job::package($job));
        $clock->bump(1);
        $this->assertSame(1, cleanup_exports::run()['expired']);
        $this->assertNull(job::package($job));
        $this->assertSame(job::STATUS_EXPIRED, job::get((int) $job->id)->status);
    }

    /**
     * Without moodle/backup:downloadfile of the core the course is skipped; if the right is withdrawn after the
     * export, the package cannot be downloaded.
     */
    public function test_download_right_of_the_core(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $other = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability('moodle/backup:downloadfile', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($manager);
        $job = $this->start_list([$course->id, $other->id]);
        $this->run_export_tasks();
        $item = $DB->get_record(job::ITEMS, ['jobid' => $job->id, 'itemid' => $course->id]);
        $this->assertSame(job::STATUS_SKIPPED, $item->status);
        $this->assertSame(['skip_nodownloadright'], job::message_codes($item->message));
        $this->assertSame(job::STATUS_DONE, job::get((int) $job->id)->status);
        [$found] = download::find((int) $job->id, (int) $manager->id);
        $this->assertNotNull($found);

        assign_capability('moodle/backup:downloadfile', CAP_PROHIBIT, $roleid, \context_course::instance($other->id));
        $this->assertSame([null, null], download::find((int) $job->id, (int) $manager->id));
    }

    /**
     * The tasks run in the name of the person who started the job: the core logs the backup for this person.
     */
    public function test_tasks_run_as_the_person_who_started(): void {
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $manager = $this->create_category_manager((int) $category->id);
        $this->setUser($manager);
        $job = $this->start_list([$course->id]);
        foreach (\core\task\manager::get_adhoc_tasks(\tool_ltqexport\task\export_course::class) as $task) {
            $this->assertSame((int) $manager->id, (int) $task->get_userid());
        }
        $this->setAdminUser();
        $sink = $this->redirectEvents();
        $this->run_export_tasks();
        $backups = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \core\event\course_backup_created
        ));
        $sink->close();
        $this->assertCount(1, $backups);
        $this->assertSame((int) $manager->id, (int) $backups[0]->userid);
        $this->assertSame(job::STATUS_DONE, job::get((int) $job->id)->status);
    }

    /**
     * A task that does not run in the name of the person who started the job exports nothing.
     */
    public function test_task_of_another_person_exports_nothing(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        $DB->set_field('task_adhoc', 'userid', null, ['component' => 'tool_ltqexport']);
        $DB->set_field(job::TABLE, 'userid', $this->getDataGenerator()->create_user()->id, ['id' => $job->id]);
        $this->run_export_tasks();
        $item = $DB->get_record(job::ITEMS, ['jobid' => $job->id]);
        $this->assertSame(job::STATUS_SKIPPED, $item->status);
        $this->assertSame(['skip_nouser'], job::message_codes($item->message));
    }

    /**
     * The manifest of a course export names PHP only with major and minor version, no database version and only the
     * additional plugins of the exported courses; the manifest of the instance part keeps the details.
     */
    public function test_course_manifest_without_server_details(): void {
        $course = $this->create_course_with_content();
        compat::override_for_testing(['standard:mod_page' => false]);
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        $data = json_decode(file_get_contents($this->unpack_package(job::get((int) $job->id)) . '/manifest.json'), true);
        $this->assertSame(['mod_page'], array_column($data['source']['plugins'], 'component'));
        $this->assertArrayNotHasKey('phpVersion', $data['source']);
        $this->assertArrayNotHasKey('databaseVersion', $data['source']);
        $this->assertMatchesRegularExpression('/^[0-9]+\.[0-9]+$/', $data['source']['php']);

        $instance = manifest::for_instance([], true);
        $this->assertSame(PHP_VERSION, $instance['source']['phpVersion']);
        $this->assertArrayHasKey('databaseVersion', $instance['source']);
    }

    /**
     * Both manifests carry the schema URI and are valid against the schema file of the plugin.
     */
    public function test_manifests_match_the_schema(): void {
        global $CFG;
        $schemafile = $CFG->dirroot . '/admin/tool/ltqexport/schema/ltq-export-manifest-1.0.0.schema.json';
        $schema = json_decode(file_get_contents($schemafile));
        $this->assertSame(manifest::SCHEMA_URI, $schema->{'$id'});
        $course = $this->create_course_with_content();
        $deleted = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id, $deleted->id], true);
        delete_course($deleted, false);
        $this->run_export_tasks();
        $json = file_get_contents($this->unpack_package(job::get((int) $job->id)) . '/manifest.json');
        $path = make_request_directory() . '/dump.sql';
        file_put_contents($path, 'SELECT 1;');
        $manifests = [
            'course' => json_decode($json),
            'instance' => json_decode(manifest::to_json(manifest::for_instance([$path], false))),
        ];
        foreach ($manifests as $name => $data) {
            $this->assertSame(manifest::SCHEMA_URI, $data->{'$schema'}, $name);
            $this->assertSame([], $this->validate($data, $schema, '$'), $name);
        }
        // The validator finds errors.
        $broken = clone($manifests['instance']);
        $broken->kind = 'unknown';
        unset($broken->files);
        $this->assertCount(2, $this->validate($broken, $schema, '$'));
    }

    /**
     * Validate a value against the parts of JSON Schema 2020-12 that the manifest schema uses: type, required,
     * properties, items, enum, pattern, maxLength, minimum and the format date-time.
     *
     * @param mixed $value Value.
     * @param \stdClass $schema Schema.
     * @param string $path Path of the value, for the messages.
     * @return string[] Errors.
     */
    private function validate($value, \stdClass $schema, string $path): array {
        $errors = [];
        if (isset($schema->type)) {
            $actual = match (true) {
                is_object($value) => 'object',
                is_array($value) => 'array',
                is_bool($value) => 'boolean',
                is_int($value) => 'integer',
                is_float($value) => 'number',
                is_string($value) => 'string',
                default => 'null',
            };
            $types = (array) $schema->type;
            if (!in_array($actual, $types, true) && !($actual === 'integer' && in_array('number', $types, true))) {
                return [$path . ': type ' . $actual];
            }
        }
        if (isset($schema->enum) && !in_array($value, $schema->enum, true)) {
            $errors[] = $path . ': enum';
        }
        if (is_string($value)) {
            if (isset($schema->pattern) && !preg_match('/' . str_replace('/', '\/', $schema->pattern) . '/u', $value)) {
                $errors[] = $path . ': pattern';
            }
            if (isset($schema->maxLength) && \core_text::strlen($value) > $schema->maxLength) {
                $errors[] = $path . ': maxLength';
            }
            if (($schema->format ?? '') === 'date-time' && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $value)) {
                $errors[] = $path . ': date-time';
            }
        }
        if ((is_int($value) || is_float($value)) && isset($schema->minimum) && $value < $schema->minimum) {
            $errors[] = $path . ': minimum';
        }
        if (is_object($value)) {
            foreach ((array) ($schema->required ?? []) as $required) {
                if (!property_exists($value, $required)) {
                    $errors[] = $path . ': required ' . $required;
                }
            }
            foreach ((array) ($schema->properties ?? []) as $name => $property) {
                if (property_exists($value, $name)) {
                    $errors = array_merge($errors, $this->validate($value->{$name}, $property, $path . '.' . $name));
                }
            }
        }
        if (is_array($value) && isset($schema->items)) {
            foreach ($value as $index => $entry) {
                $errors = array_merge($errors, $this->validate($entry, $schema->items, $path . '[' . $index . ']'));
            }
        }
        return $errors;
    }

    /**
     * The right to export carries the risk of personal data.
     */
    public function test_capability_risk(): void {
        $info = get_capability_info(access::CAP_EXPORT);
        $this->assertSame(RISK_PERSONAL, (int) $info->riskbitmask & RISK_PERSONAL);
    }

    /**
     * A job of another person and a missing job give the same error, also when the job lies in a hidden category.
     */
    public function test_get_jobs_does_not_reveal_jobs(): void {
        $hidden = $this->getDataGenerator()->create_category(['visible' => 0]);
        $this->getDataGenerator()->create_course(['category' => $hidden->id]);
        $job = access::start((object) ['scope' => access::SCOPE_CATEGORY, 'categoryid' => $hidden->id], (int) get_admin()->id);
        $own = $this->getDataGenerator()->create_category();
        $this->setUser($this->create_category_manager((int) $own->id));
        $codes = [];
        foreach ([(int) $job->id, (int) $job->id + 1000] as $id) {
            try {
                get_jobs::execute($id);
                $this->fail('Exception expected.');
            } catch (\moodle_exception $e) {
                $codes[] = $e->errorcode;
            }
        }
        $this->assertSame(['error_nojob', 'error_nojob'], $codes);
    }

    /**
     * Called as a web service with a token, the address of the package uses webservice/pluginfile.php.
     */
    public function test_file_address_for_web_service_clients(): void {
        $job = $this->finished_job();
        compat::override_for_testing(['webservice' => true]);
        $result = external_api::clean_returnvalue(get_jobs::execute_returns(), get_jobs::execute((int) $job->id));
        $this->assertStringContainsString('/webservice/pluginfile.php/', $result['items'][0]['fileurl']);
        compat::override_for_testing(['webservice' => false]);
        $result = external_api::clean_returnvalue(get_jobs::execute_returns(), get_jobs::execute((int) $job->id));
        $this->assertStringNotContainsString('/webservice/', $result['items'][0]['fileurl']);
        $this->assertStringContainsString('/pluginfile.php/', $result['items'][0]['fileurl']);
    }

    /**
     * Reasons are stored as keys and shown in the language of the reader; older text stays readable.
     */
    public function test_reasons_are_translated_when_shown(): void {
        $message = job::encode_message([['note_settinglocked', 'badges'], ['note_nouserdata']], false);
        $this->assertSame(['note_settinglocked', 'note_nouserdata'], job::message_codes($message));
        $this->assertSame(
            get_string('note_settinglocked', 'tool_ltqexport', 'badges') . ' ' . get_string('note_nouserdata', 'tool_ltqexport'),
            job::message_text($message)
        );
        $this->assertFalse(job::decode_message($message)['userdata']);
        $this->assertSame('Old text', job::message_text('Old text'));
        $this->assertSame([], job::message_codes('Old text'));
        $this->assertSame('', job::message_text(null));
        $long = job::encode_message(array_fill(0, 50, ['fail_backup', str_repeat('x', 400)]));
        $this->assertLessThanOrEqual(1333, \core_text::strlen($long));
        $this->assertNotEmpty(job::message_codes($long));
    }

    /**
     * A stalled job ends with the event and the notification; the retention of jobs is at most one year.
     */
    public function test_stalled_job_event_and_retention_limit(): void {
        $clock = $this->mock_clock_with_frozen();
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        \core\di::get(\moodle_database::class)->delete_records('task_adhoc', ['component' => 'tool_ltqexport']);
        $clock->bump(job::STALLED_AFTER + 1);
        $events = $this->redirectEvents();
        $messages = $this->redirectMessages();
        $this->assertSame(1, cleanup_exports::run()['stalled']);
        $completed = array_values(array_filter(
            $events->get_events(),
            fn($event) => $event instanceof \tool_ltqexport\event\export_completed
        ));
        $events->close();
        $this->assertCount(1, $completed);
        $this->assertSame('failed', $completed[0]->other['status']);
        $this->assertSame('Your course export failed', $messages->get_messages()[0]->subject);
        $messages->close();
        $this->assertSame(job::STATUS_FAILED, job::get((int) $job->id)->status);

        set_config('joblifetime', 3 * 365 * DAYSECS, 'tool_ltqexport');
        $this->assertSame(365 * DAYSECS, job::job_lifetime());
    }

    /**
     * The request of the start form uses its own field for the category, so that the page parameter categoryid of
     * the category page stays untouched.
     */
    public function test_form_request_mapping(): void {
        $request = \tool_ltqexport\form\start_form::to_request((object) ['scope' => 'list', 'exportcategory' => 7,
            'categoryid' => 9, 'courselist' => 'A, B', 'userdata' => 1, 'includesub' => 0]);
        $this->assertSame(7, $request->categoryid);
        $this->assertSame('list', $request->scope);
        $this->assertSame('A, B', $request->courselist);
        $this->assertTrue($request->userdata);
        $this->assertFalse($request->includesub);
    }
}
