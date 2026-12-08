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

namespace local_ltqcontent\backup;

use local_ltqcontent\api\metadata;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/content_testcase.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests of backup and restore of the metadata (US-E28-005 AK1 and AK3).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class backup_test extends content_testcase {
    /**
     * Back up a course or an activity into a temporary folder.
     *
     * @param string $type backup::TYPE_1COURSE or backup::TYPE_1ACTIVITY.
     * @param int $id Course id or course module id.
     * @return string Name of the folder.
     */
    private function backup(string $type, int $id): string {
        global $CFG, $USER;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            $type,
            $id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(false);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $bc->destroy();
        $folder = 'ltqcontent-' . random_string(8);
        $file->extract_to_pathname(
            get_file_packer('application/vnd.moodle.backup'),
            make_backup_temp_directory($folder)
        );
        $file->delete();
        return $folder;
    }

    /**
     * Restore a backup folder into a course.
     *
     * @param string $folder Folder of the backup.
     * @param int $courseid Target course.
     * @param int $target backup::TARGET_NEW_COURSE or backup::TARGET_EXISTING_ADDING.
     * @param bool $overwrite Whether the settings of an existing course are overwritten.
     * @return void
     */
    private function restore(string $folder, int $courseid, int $target, bool $overwrite = false): void {
        global $USER;
        $rc = new \restore_controller(
            $folder,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            $target
        );
        if ($overwrite) {
            $rc->get_plan()->get_setting('overwrite_conf')->set_value(true);
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
    }

    /**
     * Metadata of course and activities survive backup and restore into a new course, with new ids.
     */
    public function test_course_backup_and_restore(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['shortname' => 'orig']);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Steps']);
        $label = $this->getDataGenerator()->create_module('label', ['course' => $course->id]);
        metadata::set(\context_course::instance($course->id), ['objective' => 'Course goal', 'lang' => 'de']);
        metadata::set(\context_module::instance($page->cmid), ['objective' => "One\nTwo", 'durationmin' => 15,
            'license' => 'cc-4.0', 'provenance' => 'machine_edited', 'provenancemethod' => 'Method',
            'reviewerrole' => 'editingteacher', 'timereviewed' => 1790000000]);

        $folder = $this->backup(\backup::TYPE_1COURSE, (int) $course->id);
        $newcourseid = \restore_dbops::create_new_course('Copy', 'copy', (int) $course->category);
        $this->restore($folder, $newcourseid, \backup::TARGET_NEW_COURSE);

        $coursemeta = metadata::get(\context_course::instance($newcourseid));
        $this->assertSame('Course goal', $coursemeta->objective);
        $this->assertSame('de', $coursemeta->lang);
        $this->assertEquals(\context_course::instance($newcourseid)->id, $coursemeta->contextid);

        $newcm = null;
        foreach (get_fast_modinfo($newcourseid)->get_cms() as $cm) {
            if ($cm->modname === 'page') {
                $newcm = $cm;
            }
        }
        $this->assertNotNull($newcm);
        $this->assertNotEquals($page->cmid, $newcm->id);
        $meta = metadata::get(\context_module::instance($newcm->id));
        $this->assertSame("One\nTwo", $meta->objective);
        $this->assertEquals(15, $meta->durationmin);
        $this->assertSame('machine_edited', $meta->provenance);
        $this->assertSame('Method', $meta->provenancemethod);
        $this->assertSame('editingteacher', $meta->reviewerrole);
        $this->assertEquals(1790000000, $meta->timereviewed);
        $this->assertEquals(\context_module::instance($newcm->id)->id, $meta->contextid);
        $this->assertSame(4, $DB->count_records(metadata::TABLE));
        $this->assertNull(metadata::get(\context_module::instance($label->cmid)));
    }

    /**
     * An activity backup restored into another course carries the metadata of the activity.
     */
    public function test_activity_backup_into_other_course(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_module::instance($page->cmid), ['level' => 'advanced', 'provenance' => 'imported']);
        metadata::set(\context_course::instance($target->id), ['objective' => 'Target goal']);

        $folder = $this->backup(\backup::TYPE_1ACTIVITY, (int) $page->cmid);
        $this->restore($folder, (int) $target->id, \backup::TARGET_EXISTING_ADDING);

        $cms = get_fast_modinfo($target->id)->get_instances_of('page');
        $this->assertCount(1, $cms);
        $newcm = reset($cms);
        $meta = metadata::get(\context_module::instance($newcm->id));
        $this->assertSame('advanced', $meta->level);
        $this->assertSame('imported', $meta->provenance);
        $this->assertSame('Target goal', metadata::get(\context_course::instance($target->id))->objective);
    }

    /**
     * Replace values in the XML files of a backup folder.
     *
     * @param string $folder Folder of the backup.
     * @param array $replacements Search text to replacement.
     * @return int Number of changed files.
     */
    private function tamper(string $folder, array $replacements): int {
        $changed = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(make_backup_temp_directory($folder)));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'xml') {
                continue;
            }
            $xml = file_get_contents($file->getPathname());
            $new = strtr($xml, $replacements);
            if ($new !== $xml) {
                file_put_contents($file->getPathname(), $new);
                $changed++;
            }
        }
        return $changed;
    }

    /**
     * A prepared backup with values that are too long or not valid restores without error; the values are cleaned,
     * shortened or dropped, an origin unknown to this site stays (QA-C0.1.0-004).
     */
    public function test_prepared_backup_is_cleaned(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_module::instance($page->cmid), ['objective' => 'Goal', 'level' => 'advanced',
            'durationmin' => 15, 'lang' => 'de', 'license' => 'cc-4.0', 'provenance' => 'machine',
            'provenancemethod' => 'Method', 'reviewerrole' => 'editingteacher', 'timereviewed' => 1790000000]);
        $folder = $this->backup(\backup::TYPE_1ACTIVITY, (int) $page->cmid);
        $changed = $this->tamper($folder, [
            '<objective>Goal</objective>' => '<objective>&lt;b&gt;Goal&lt;/b&gt;</objective>',
            '<level>advanced</level>' => '<level>expert</level>',
            '<durationmin>15</durationmin>' => '<durationmin>999999999</durationmin>',
            '<lang>de</lang>' => '<lang>' . str_repeat('l', 40) . '</lang>',
            '<provenance>machine</provenance>' => '<provenance>converted</provenance>',
            '<provenancemethod>Method</provenancemethod>' => '<provenancemethod>' . str_repeat('m', 300)
                . '</provenancemethod>',
            '<reviewerrole>editingteacher</reviewerrole>' => '<reviewerrole>' . str_repeat('r', 150)
                . '</reviewerrole>',
        ]);
        $this->assertSame(1, $changed);
        $this->restore($folder, (int) $target->id, \backup::TARGET_EXISTING_ADDING);

        $cms = get_fast_modinfo($target->id)->get_instances_of('page');
        $meta = metadata::get(\context_module::instance(reset($cms)->id));
        $this->assertSame('Goal', $meta->objective);
        $this->assertNull($meta->level);
        $this->assertNull($meta->durationmin);
        $this->assertNull($meta->lang);
        $this->assertSame('cc-4.0', $meta->license);
        $this->assertSame('converted', $meta->provenance);
        $this->assertSame(metadata::MAX_METHOD, \core_text::strlen($meta->provenancemethod));
        $this->assertNull($meta->reviewerrole);
        $this->assertEquals(1790000000, $meta->timereviewed);
    }

    /**
     * Existing metadata of the target course are replaced only by a person who may edit metadata there
     * (QA-C0.1.0-004).
     */
    public function test_replace_needs_capability(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        metadata::set(\context_course::instance($course->id), ['provenance' => 'manual']);
        metadata::set(\context_course::instance($target->id), ['provenance' => 'machine',
            'reviewerrole' => 'editingteacher', 'timereviewed' => 1790000000]);
        $folder = $this->backup(\backup::TYPE_1COURSE, (int) $course->id);

        $teacher = $this->getDataGenerator()->create_and_enrol($target, 'editingteacher');
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        // In the definition of the role: the restore removes the overrides of the course before the metadata.
        assign_capability('local/ltqcontent:editmetadata', CAP_PROHIBIT, $roleid, \context_system::instance(), true);
        $this->setUser($teacher);
        $this->restore($folder, (int) $target->id, \backup::TARGET_EXISTING_DELETING, true);
        $this->assertSame('machine', metadata::get(\context_course::instance($target->id))->provenance);

        $this->setAdminUser();
        $folder = $this->backup(\backup::TYPE_1COURSE, (int) $course->id);
        $this->restore($folder, (int) $target->id, \backup::TARGET_EXISTING_DELETING, true);
        $this->assertSame('manual', metadata::get(\context_course::instance($target->id))->provenance);
    }

    /**
     * Duplicating an activity copies its metadata to the new activity; the original keeps its values
     * (QA-C0.1.0-013).
     */
    public function test_duplicate_module(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        metadata::set($context, ['objective' => 'Goal', 'provenance' => 'imported']);
        $newcm = $this->duplicate_module($course, (int) $page->cmid);
        $this->assertNotEquals($page->cmid, $newcm->id);
        $copy = metadata::get(\context_module::instance($newcm->id));
        $this->assertSame('Goal', $copy->objective);
        $this->assertSame('imported', $copy->provenance);
        $this->assertSame('Goal', metadata::get($context)->objective);
    }

    /**
     * When a course backup is added to an existing course, the metadata of that course are kept.
     */
    public function test_adding_keeps_course_metadata(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $target = $this->getDataGenerator()->create_course();
        metadata::set(\context_course::instance($course->id), ['objective' => 'Source goal']);
        metadata::set(\context_course::instance($target->id), ['objective' => 'Target goal']);
        $folder = $this->backup(\backup::TYPE_1COURSE, (int) $course->id);
        $this->restore($folder, (int) $target->id, \backup::TARGET_EXISTING_ADDING);
        $this->assertSame('Target goal', metadata::get(\context_course::instance($target->id))->objective);
    }
}
