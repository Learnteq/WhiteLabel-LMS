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
 * Restore of exported courses with the Restore API of the core (US-E20-002 AK2, AK3; 07, section 9.4).
 *
 * The test site has no plugins of the suite with activities; an activity of an additional plugin is simulated by
 * renaming the module of one activity in moodle_backup.xml to a module that is not installed, as a backup of a site
 * with that plugin looks on a site without it.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(packager::class)]
final class restore_test extends export_testcase {
    /**
     * Export a course and return the path of its backup from the package.
     *
     * @param \stdClass $course Course.
     * @return array Path of the backup and the manifest entry.
     */
    private function export(\stdClass $course): array {
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        $job = job::get((int) $job->id);
        $dir = $this->unpack_package($job);
        $data = json_decode(file_get_contents($dir . '/manifest.json'), true);
        return [$dir . '/' . $data['files'][0]['path'], $data['files'][0]];
    }

    /**
     * Restore a course backup into a new course as administrator.
     *
     * @param string $mbz Path of the backup.
     * @param callable|null $change Callback that changes the extracted backup before the restore.
     * @return array Id of the new course, the activities of the backup whose module is not installed, and the signal
     *     of the core for skipped modules (restore_plan::is_missing_modules()).
     */
    private function restore(string $mbz, ?callable $change = null): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $folder = 'ltqexport_' . random_string(8);
        $path = make_backup_temp_directory($folder);
        $this->assertTrue(get_file_packer('application/vnd.moodle.backup')->extract_to_pathname($mbz, $path) !== false);
        if ($change) {
            $change($path);
        }
        $category = $this->getDataGenerator()->create_category();
        $courseid = \restore_dbops::create_new_course('Restored', 'RESTORED' . random_string(4), $category->id);
        $missing = [];
        foreach (\backup_general_helper::get_backup_information($folder)->activities as $activity) {
            if (!\core_component::get_component_directory('mod_' . $activity->modulename)) {
                $missing[] = $activity->modulename . ':' . $activity->title;
            }
        }
        $controller = new \restore_controller(
            $folder,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int) $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($controller->execute_precheck());
        $controller->execute_plan();
        $this->assertSame(\backup::STATUS_FINISHED_OK, $controller->get_status());
        $missingmodules = (bool) $controller->get_plan()->is_missing_modules();
        $controller->destroy();
        return [$courseid, $missing, $missingmodules];
    }

    /**
     * All activities, sections, page content and files of a core course come back in a new course, without user data.
     */
    public function test_restore_core_course_complete(): void {
        global $DB;
        $course = $this->create_course_with_content(['fullname' => 'Source course']);
        [$mbz, $entry] = $this->export($course);
        $this->assertSame([], $entry['additionalPlugins']);
        [$courseid, $missing, $missingmodules] = $this->restore($mbz);

        $this->assertSame([], $missing);
        $this->assertFalse($missingmodules);
        $modinfo = get_fast_modinfo($courseid);
        $names = array_map(fn($cm) => $cm->modname . ':' . $cm->name, array_values($modinfo->get_cms()));
        sort($names);
        $this->assertSame(['forum:Questions', 'page:Welcome page', 'resource:Handout'], $names);
        $this->assertSame(
            count(get_fast_modinfo($course->id)->get_section_info_all()),
            count($modinfo->get_section_info_all())
        );
        $page = $DB->get_record('page', ['course' => $courseid]);
        $this->assertStringContainsString('Hello', $page->content);
        $resource = $modinfo->get_instances_of('resource');
        $cm = reset($resource);
        $files = get_file_storage()->get_area_files(
            \context_module::instance($cm->id)->id,
            'mod_resource',
            'content',
            0,
            'id',
            false
        );
        $this->assertCount(1, $files);
        $this->assertSame('handout.txt', reset($files)->get_filename());
        $this->assertSame(0, $DB->count_records('forum_discussions', ['course' => $courseid]));
        $this->assertSame(0, $DB->count_records_sql('SELECT COUNT(1) FROM {user_enrolments} ue JOIN {enrol} e
            ON e.id = ue.enrolid WHERE e.courseid = ?', [$courseid]));
    }

    /**
     * An activity of a plugin that the target site does not have is skipped: the restore does not stop, the other
     * activities come back, and the manifest of the export names the plugin beforehand.
     */
    public function test_restore_skips_activities_of_missing_plugins(): void {
        $course = $this->create_course_with_content();
        compat::override_for_testing(['standard:mod_page' => false]);
        [$mbz, $entry] = $this->export($course);
        compat::override_for_testing(null);
        $this->assertSame([['component' => 'mod_page', 'count' => 1]], $entry['additionalPlugins']);

        [$courseid, $missing, $missingmodules] = $this->restore($mbz, function (string $path): void {
            $file = $path . '/moodle_backup.xml';
            $xml = file_get_contents($file);
            $changed = preg_replace(
                '/<modulename>page<\/modulename>/',
                '<modulename>ltqmissing</modulename>',
                $xml,
                -1,
                $count
            );
            $this->assertSame(1, $count);
            file_put_contents($file, $changed);
        });
        // The activity of the missing plugin is the one the manifest named; it is skipped, the rest is restored.
        $this->assertSame(['ltqmissing:Welcome page'], $missing);
        // The core skips an activity of a plugin that is not installed without any signal: restore_plan_builder checks
        // plugin_supports() and leaves is_missing_modules() unset (5.1 to 5.3). The manifest names the plugin beforehand.
        $this->assertFalse($missingmodules);
        $names = array_map(fn($cm) => $cm->modname, array_values(get_fast_modinfo($courseid)->get_cms()));
        sort($names);
        $this->assertSame(['forum', 'resource'], $names);
    }

    /**
     * The manifest lists blocks and course formats of additional plugins as well.
     */
    public function test_additional_plugins_of_blocks_and_formats(): void {
        $course = $this->getDataGenerator()->create_course(['format' => 'topics']);
        $this->getDataGenerator()->create_block('html', ['parentcontextid' => \context_course::instance($course->id)->id]);
        $this->assertSame([], exporter::additional_plugins((int) $course->id));
        compat::override_for_testing(['standard:block_html' => false, 'standard:format_topics' => false]);
        $this->assertSame([
            ['component' => 'block_html', 'count' => 1],
            ['component' => 'format_topics', 'count' => 1],
        ], exporter::additional_plugins((int) $course->id));
    }
}
