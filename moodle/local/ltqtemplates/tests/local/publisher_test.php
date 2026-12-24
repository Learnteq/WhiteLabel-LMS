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

namespace local_ltqtemplates\local;

use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/templates_testcase.php');

/**
 * Tests of publishing templates and of versions (US-E05-002 AK1, AK2, AK4).
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(publisher::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class publisher_test extends templates_testcase {
    /**
     * Publishing stores the template, the first version with checksum, size and core release, and the backup file.
     */
    public function test_publish_creates_template_and_version(): void {
        global $DB;
        $course = $this->create_source_course();
        $category = $this->getDataGenerator()->create_category();
        $sink = $this->redirectEvents();
        $template = publisher::publish($course, (object) [
            'name' => 'Seminar',
            'description' => 'Plain description',
            'categoryids' => [$category->id],
            'includesub' => 0,
            'status' => repository::PUBLISHED,
            'previewalt' => 'Students in a seminar room',
            'changelog' => 'First version',
        ]);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame('Seminar', $template->name);
        $this->assertSame(repository::PUBLISHED, $template->status);
        $this->assertSame(1, (int) $template->currentversion);
        $this->assertSame((int) $course->id, (int) $template->sourcecourseid);
        $this->assertSame('Students in a seminar room', $template->previewalt);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $template->uuid);

        $version = repository::current_version($template);
        $this->assertSame(2, (int) $version->sectioncount);
        $this->assertSame(3, (int) $version->activitycount);
        $this->assertSame('First version', $version->changelog);
        $this->assertSame(compat::moodle_release(), $version->moodlerelease);
        $file = repository::version_file((int) $version->id);
        $this->assertNotNull($file);
        $this->assertSame(publisher::FILENAME, $file->get_filename());
        $this->assertSame(hash('sha256', $file->get_content()), $version->sha256);

        $releases = repository::categories((int) $template->id);
        $this->assertSame([(int) $category->id], array_keys($releases));
        $this->assertSame(0, (int) $releases[$category->id]->includesub);

        $classes = array_map('get_class', $events);
        $this->assertContains(\local_ltqtemplates\event\template_version_created::class, $classes);
        $this->assertContains(\local_ltqtemplates\event\template_published::class, $classes);
        foreach ($events as $event) {
            if ($event instanceof \local_ltqtemplates\event\template_published) {
                $this->assertSame(['tpluuid' => $template->uuid, 'version' => 1], $event->other);
                $this->assertSame((int) $template->id, (int) $event->objectid);
            }
        }
        // The backup file of the core was moved, not copied.
        $this->assertSame(1, $DB->count_records_select('files', $DB->sql_like('filename', ':mbz'), ['mbz' => '%.mbz']));
    }

    /**
     * The backup file contains no user data: no users, no enrolments, no forum posts, no submissions.
     */
    public function test_version_contains_no_user_data(): void {
        global $CFG;
        $course = $this->create_source_course();
        $template = $this->publish($course);
        $file = repository::version_file((int) repository::current_version($template)->id);
        $dir = make_request_directory();
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $dir);

        $info = file_get_contents($dir . '/moodle_backup.xml');
        $this->assertMatchesRegularExpression('#<name>users</name>\s*<value>0</value>#', $info);
        if (file_exists($dir . '/users.xml')) {
            $this->assertStringNotContainsString('@example.com', file_get_contents($dir . '/users.xml'));
        }
        $all = '';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $entry) {
            if ($entry->isFile() && str_ends_with($entry->getFilename(), '.xml')) {
                $all .= file_get_contents($entry->getPathname());
            }
        }
        $this->assertStringNotContainsString('Private question of the student', $all);
        $this->assertStringNotContainsString('Answer of the student', $all);
        $this->assertStringContainsString('Welcome page', $all);
        $this->assertNotEmpty($CFG->tempdir);
    }

    /**
     * A new version gets the next number and a file of its own; the earlier version stays unchanged (AK2).
     */
    public function test_new_version(): void {
        $course = $this->create_source_course();
        $first = $this->publish($course);
        $firstversion = repository::current_version($first);
        $firsthash = $firstversion->sha256;

        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Added page']);
        $sink = $this->redirectEvents();
        $second = $this->publish($course, [0], ['changelog' => 'Added a page']);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame((int) $first->id, (int) $second->id);
        $this->assertSame(2, (int) $second->currentversion);
        $versions = repository::versions((int) $second->id);
        $this->assertCount(2, $versions);
        $this->assertSame(4, (int) repository::current_version($second)->activitycount);
        $this->assertSame($firsthash, repository::versions((int) $second->id)[$firstversion->id]->sha256);
        $this->assertNotNull(repository::version_file((int) $firstversion->id));
        // Status unchanged: no second "published" event, but a version event.
        $classes = array_map('get_class', $events);
        $this->assertContains(\local_ltqtemplates\event\template_version_created::class, $classes);
        $this->assertNotContains(\local_ltqtemplates\event\template_published::class, $classes);
    }

    /**
     * Publishing needs the feature, local/ltqtemplates:manage and the backup capability (AK4).
     */
    public function test_publish_rights(): void {
        $course = $this->create_source_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertFalse(access::can_publish($course));
        try {
            publisher::publish($course, (object) ['name' => 'X', 'categoryids' => [0]]);
            $this->fail('A teacher without the capability must not publish.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqtemplates:manage', 'local_ltqtemplates'), $e->getMessage());
        }

        $manager = $this->getDataGenerator()->create_and_enrol($course, 'manager');
        $this->setUser($manager);
        $this->assertTrue(access::can_publish($course));

        compat::override_for_testing(['feature:' . access::FEATURE => false]);
        $this->assertFalse(access::can_publish($course));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqtemplates'));
        publisher::publish($course, (object) ['name' => 'X', 'categoryids' => [0]]);
    }

    /**
     * Invalid data is refused: empty name, unknown status, id number of another template; the site course cannot be
     * published.
     */
    public function test_invalid_data(): void {
        $course = $this->create_source_course();
        $this->publish($course, [0], ['idnumber' => 'unique-1']);
        $other = $this->create_source_course(['shortname' => 'other']);
        foreach ([['name' => ''], ['status' => 'unknown'], ['idnumber' => 'unique-1']] as $data) {
            try {
                $this->publish($other, [0], $data);
                $this->fail('Invalid data must be refused: ' . json_encode($data));
            } catch (\moodle_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertFalse(access::can_publish(get_site()));
        $this->expectException(\moodle_exception::class);
        access::require_publish(get_site());
    }

    /**
     * Status changes trigger the events of the catalogue; a template without version cannot be released.
     */
    public function test_status_changes(): void {
        $template = $this->publish($this->create_source_course(), [0], ['status' => repository::DRAFT]);
        $sink = $this->redirectEvents();
        $template = repository::set_status($template, repository::PUBLISHED);
        $template = repository::set_status($template, repository::RETIRED);
        $template = repository::set_status($template, repository::RETIRED);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(2, $events);
        $this->assertInstanceOf(\local_ltqtemplates\event\template_published::class, $events[0]);
        $this->assertInstanceOf(\local_ltqtemplates\event\template_retired::class, $events[1]);
        $this->assertSame(['tpluuid' => $template->uuid], $events[1]->other);

        $template->currentversion = 0;
        $template->status = repository::DRAFT;
        $this->expectException(\moodle_exception::class);
        repository::set_status($template, repository::PUBLISHED);
    }

    /**
     * Deleting a template removes versions, releases and files and keeps courses and their origin.
     */
    public function test_delete(): void {
        global $DB;
        $template = $this->publish($this->create_source_course());
        $category = $this->getDataGenerator()->create_category();
        $result = creator::create_unchecked($template, 'Created', '', (int) $category->id, 2);
        repository::delete((int) $template->id);
        $this->assertFalse($DB->record_exists(repository::TPL, ['id' => $template->id]));
        $this->assertFalse($DB->record_exists(repository::VER, ['tplid' => $template->id]));
        $this->assertFalse($DB->record_exists(repository::CAT, ['tplid' => $template->id]));
        $this->assertSame(0, $DB->count_records('files', ['component' => repository::COMPONENT]));
        $this->assertTrue($DB->record_exists('course', ['id' => $result['course']->id]));
        $this->assertTrue($DB->record_exists(repository::USE, ['courseid' => $result['course']->id]));
    }

    /**
     * Person with a role in the context of a category.
     *
     * @param string $role Short name of the role.
     * @param \core_course_category $category Category.
     * @return \stdClass Person.
     */
    private function create_category_role(string $role, \core_course_category $category): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
        role_assign($roleid, $user->id, \context_coursecat::instance($category->id));
        return $user;
    }

    /**
     * Check that a call is refused with the permission message of the core.
     *
     * @param callable $call Call.
     * @param string $message Message of the assertion.
     * @return void
     */
    private function assert_refused(callable $call, string $message): void {
        try {
            $call();
            $this->fail($message);
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * Releasing needs local/ltqtemplates:manage in every target category, for all categories in the system context. A
     * person with the capability only in the course can save a draft without categories; the template is then not
     * offered anywhere (QA-T0.1.0-001).
     */
    public function test_release_needs_category_right(): void {
        global $DB;
        $catb = $this->getDataGenerator()->create_category(['name' => 'Category B']);
        $cata = \core_course_category::get($this->getDataGenerator()->create_category(['name' => 'Category A'])->id);
        $course = $this->create_source_course(['category' => $cata->id]);
        $data = fn(array $categoryids, string $status) => (object) ['name' => 'Course template',
            'categoryids' => $categoryids, 'status' => $status, 'previewdecorative' => 1];

        // A manager of the course only.
        $coursemanager = $this->getDataGenerator()->create_and_enrol($course, 'manager');
        $this->setUser($coursemanager);
        $this->assertTrue(access::can_publish($course));
        $this->assertSame([], access::releasable_categories());
        $this->assertFalse(access::can_release_to(0));
        $refused = [
            [[0], repository::PUBLISHED],
            [[(int) $cata->id], repository::PUBLISHED],
            [[(int) $catb->id], repository::DRAFT],
        ];
        foreach ($refused as [$categoryids, $status]) {
            $this->assert_refused(
                fn() => publisher::publish($course, $data($categoryids, $status)),
                'A course manager must not release for ' . json_encode($categoryids)
            );
        }
        $this->assertSame(0, $DB->count_records(repository::TPL));
        $template = publisher::publish($course, $data([], repository::DRAFT));
        $this->assertSame(repository::DRAFT, $template->status);
        $this->assertSame([], repository::categories((int) $template->id));

        // A manager of category A releases for category A, not for all categories and not for category B.
        $categorymanager = $this->create_category_role('manager', $cata);
        $this->setUser($categorymanager);
        $this->assertSame([(int) $cata->id], array_keys(access::releasable_categories()));
        $this->assert_refused(fn() => publisher::publish($course, $data([0], repository::PUBLISHED)), 'All categories');
        $this->assert_refused(
            fn() => publisher::publish($course, $data([(int) $catb->id], repository::PUBLISHED)),
            'Foreign category'
        );
        $template = publisher::publish($course, $data([(int) $cata->id], repository::PUBLISHED));
        $this->assertSame(repository::PUBLISHED, $template->status);

        // The course manager can no longer change the release or publish a released version for category A.
        $this->setUser($coursemanager);
        $this->assert_refused(
            fn() => publisher::publish($course, $data([(int) $cata->id], repository::PUBLISHED)),
            'A released version for a category without the right'
        );
        $this->assert_refused(fn() => publisher::publish($course, $data([], repository::DRAFT)), 'Removing category A');
        $this->assertFalse(access::can_release_change([(int) $cata->id], [(int) $cata->id], repository::PUBLISHED));
        $this->assertTrue(access::can_release_change([(int) $cata->id], [(int) $cata->id], repository::DRAFT));
        $this->assertArrayHasKey((int) $cata->id, access::category_options([(int) $cata->id]));

        // Neither can the course manager replace the released template by a draft, retire or delete it.
        $this->assert_refused(
            fn() => publisher::publish($course, $data([(int) $cata->id], repository::DRAFT)),
            'A draft that takes a released template offline'
        );
        $this->assert_refused(fn() => access::require_change($template), 'Retire or delete');
        $this->setUser($categorymanager);
        access::require_change($template);

        // The site administration releases for all categories.
        $this->setAdminUser();
        $this->assertArrayHasKey(0, access::releasable_categories());
        $this->assertTrue(access::can_release_all([0, (int) $cata->id, (int) $catb->id]));
        $creator = $this->create_course_creator(\core_course_category::get($catb->id));
        $this->setUser($creator);
        $this->assertSame([], access::available_templates());
    }

    /**
     * Content settings that the administration has switched off and locked stay off; the settings of user data are
     * switched off also when the administration has locked them on (QA-T0.1.0-002).
     */
    public function test_backup_respects_locked_content_settings(): void {
        set_config('backup_general_files', 0, 'backup');
        set_config('backup_general_files_locked', 1, 'backup');
        set_config('backup_general_users', 1, 'backup');
        set_config('backup_general_users_locked', 1, 'backup');
        $this->assertArrayHasKey('files', publisher::locked_content_settings());
        $template = $this->publish($this->create_source_course());
        $file = repository::version_file((int) repository::current_version($template)->id);
        $dir = make_request_directory();
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $dir);
        $info = file_get_contents($dir . '/moodle_backup.xml');
        $this->assertMatchesRegularExpression('#<name>files</name>\s*<value>0</value>#', $info);
        $this->assertMatchesRegularExpression('#<name>users</name>\s*<value>0</value>#', $info);
        $this->assertMatchesRegularExpression('#<name>activities</name>\s*<value>1</value>#', $info);

        set_config('backup_general_files_locked', 0, 'backup');
        $this->assertArrayNotHasKey('files', publisher::locked_content_settings());
    }

    /**
     * The backup files and the preview images carry no reference to a person and no author (QA-T0.1.0-006).
     */
    public function test_files_without_user_reference(): void {
        global $DB, $USER;
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'preview.png',
            'userid' => $USER->id,
            'author' => 'Erika Mustermann',
        ], base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $template = publisher::publish($this->create_source_course(), (object) ['name' => 'With image',
            'categoryids' => [0], 'status' => repository::PUBLISHED, 'previewalt' => 'Seminar room'], $draftid);
        $files = $DB->get_records('files', ['component' => repository::COMPONENT]);
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $this->assertNull($file->userid, $file->filearea . $file->filepath . $file->filename);
            $this->assertEmpty($file->author);
        }
        $this->assertArrayHasKey((int) $template->id, repository::preview_files());
        $this->assertSame('preview.png', repository::preview_files()[(int) $template->id]->get_filename());
    }

    /**
     * Only the newest versions keep their backup file (setting keepversions); a version that is the origin of a course
     * keeps its record (QA-T0.1.0-008).
     */
    public function test_prune_versions(): void {
        global $DB;
        set_config('keepversions', 2, 'local_ltqtemplates');
        $course = $this->create_source_course();
        $template = $this->publish($course);
        $category = $this->getDataGenerator()->create_category();
        $first = repository::current_version($template);
        creator::create_unchecked($template, 'From version 1', '', (int) $category->id, 2);
        $this->publish($course);
        $second = repository::current_version(repository::get((int) $template->id));
        $this->publish($course);
        $template = $this->publish($course);
        $this->assertSame(4, (int) $template->currentversion);
        $this->assertNull(repository::version_file((int) $first->id));
        $this->assertNull(repository::version_file((int) $second->id));
        $this->assertTrue($DB->record_exists(repository::VER, ['id' => $first->id]));
        $this->assertFalse($DB->record_exists(repository::VER, ['id' => $second->id]));
        $this->assertCount(3, repository::versions((int) $template->id));
        $this->assertNotNull(repository::version_file((int) repository::current_version($template)->id));
        $this->assertSame(2, $DB->count_records('files', ['component' => repository::COMPONENT,
            'filearea' => repository::AREA_VERSION, 'filename' => publisher::FILENAME]));

        set_config('keepversions', 0, 'local_ltqtemplates');
        $this->assertSame(0, publisher::prune_versions((int) $template->id));
    }

    /**
     * Preview images are only for persons who can use or maintain the template, never for guests (QA-T0.1.0-005).
     */
    public function test_preview_access(): void {
        $cata = \core_course_category::get($this->getDataGenerator()->create_category()->id);
        $catb = \core_course_category::get($this->getDataGenerator()->create_category()->id);
        $course = $this->create_source_course(['category' => $cata->id]);
        $template = $this->publish($course, [(int) $cata->id], ['status' => repository::DRAFT]);
        $creatora = $this->create_course_creator($cata);
        $creatorb = $this->create_course_creator($catb);
        $manager = $this->getDataGenerator()->create_and_enrol($course, 'manager');

        $this->setUser($creatora);
        $this->assertFalse(access::can_view_preview((int) $template->id), 'Draft');
        $this->setAdminUser();
        repository::set_status($template, repository::PUBLISHED);
        $this->setUser($creatora);
        $this->assertTrue(access::can_view_preview((int) $template->id), 'Released for the category');
        $this->assertFalse(access::can_view_preview((int) $template->id + 1000), 'Unknown');
        $this->setUser($creatorb);
        $this->assertFalse(access::can_view_preview((int) $template->id), 'Other category');
        $this->setUser($manager);
        $this->assertTrue(access::can_view_preview((int) $template->id), 'Manager of the source course');
        $this->setGuestUser();
        $this->assertFalse(access::can_view_preview((int) $template->id), 'Guest');
        $this->setUser(null);
        $this->assertFalse(access::can_view_preview((int) $template->id), 'Not logged in');
    }
}
