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

namespace local_ltqterms\local;

use local_ltqterms\tests\terms_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/terms_testcase.php');

/**
 * Tests of activating and removing terminology sets (US-E15-006).
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(terminology::class)]
final class terminology_test extends terms_testcase {
    /**
     * An active set replaces the texts of the core through the local language pack (AK1).
     */
    public function test_apply(): void {
        global $DB;
        $this->assertNull(terminology::active());
        $this->assertSame('My courses', get_string('mycourses'));

        $result = terminology::apply('corporate');

        $this->assertSame(['applied' => 8, 'conflicts' => [], 'missing' => []], $result);
        $this->assertSame('corporate', terminology::active());
        $this->assertSame(['en'], terminology::active_languages());
        $this->assertSame('My trainings', get_string('mycourses'));
        $this->assertSame('Employees', get_string('participants'));
        $this->assertSame(8, $DB->count_records(terminology::TABLE));
        $row = $DB->get_record(terminology::TABLE, ['lang' => 'en', 'componentname' => 'core', 'stringid' => 'course']);
        $this->assertSame(sha1('Training'), $row->texthash);
        $this->assertEquals(self::NOW, $row->timecreated);
        $this->assertSame([], terminology::skipped());
        foreach (terminology::status() as $entry) {
            $this->assertSame(terminology::STATE_ACTIVE, $entry['state']);
        }
        // The language pack itself still has its text.
        $this->assertSame('My courses', get_string_manager()->load_component_strings('core', 'en', true, true)['mycourses']);
    }

    /**
     * German and English are written when both are asked for (AK3).
     */
    public function test_apply_two_languages(): void {
        global $DB;
        $result = terminology::apply('corporate', ['en', 'de']);

        $this->assertSame(16, $result['applied']);
        $this->assertSame(16, $DB->count_records(terminology::TABLE));
        $this->assertSame('Schulung', localpack::read('de', 'core')['course']);
        $this->assertSame('Training', localpack::read('en', 'core')['course']);
        $this->assertSame(['en', 'de'], terminology::active_languages());

        terminology::remove();
        $this->assertSame([], localpack::read('de', 'core'));
        $this->assertSame([], localpack::read('en', 'core'));
    }

    /**
     * A customisation of an administrator is neither overwritten nor removed with the set.
     */
    public function test_existing_customisation_is_kept(): void {
        $this->customise('en', 'core', ['course' => 'Module', 'grade' => 'Mark']);

        $result = terminology::apply('corporate');

        $this->assertSame(7, $result['applied']);
        $this->assertSame([['lang' => 'en', 'component' => 'core', 'stringid' => 'course']], $result['conflicts']);
        $this->assertSame('Module', get_string('course'));
        $this->assertSame('Trainings', get_string('courses'));
        $skipped = terminology::skipped();
        $this->assertCount(1, $skipped);
        $this->assertSame('conflict', $skipped[0]['reason']);
        $this->assertSame('course', $skipped[0]['stringid']);

        $this->assertSame(['removed' => 7, 'kept' => 0], terminology::remove());
        $this->assertSame(['course' => 'Module', 'grade' => 'Mark'], localpack::read('en', 'core'));
        $this->assertSame('Courses', get_string('courses'));
    }

    /**
     * Removing restores the texts of the language pack and leaves nothing behind.
     */
    public function test_remove(): void {
        global $DB;
        terminology::apply('corporate');

        $this->assertSame(['removed' => 8, 'kept' => 0], terminology::remove());

        $this->assertNull(terminology::active());
        $this->assertSame([], terminology::active_languages());
        $this->assertSame('My courses', get_string('mycourses'));
        $this->assertSame(0, $DB->count_records(terminology::TABLE));
        $this->assertFileDoesNotExist(localpack::path('en', 'core'));
        $this->assertFalse(get_config('local_ltqterms', 'baseline'));
        $this->assertSame(['removed' => 0, 'kept' => 0], terminology::remove());
    }

    /**
     * A text somebody changed after the activation shows as changed and stays when the set is removed; a text
     * somebody removed shows as removed.
     */
    public function test_later_changes_of_others(): void {
        terminology::apply('corporate');
        $this->customise('en', 'core', ['courses' => 'Programmes', 'participants' => null]);

        $states = array_column(terminology::status(), 'state', 'stringid');
        $this->assertSame(terminology::STATE_CHANGED, $states['courses']);
        $this->assertSame(terminology::STATE_REMOVED, $states['participants']);
        $this->assertSame(terminology::STATE_ACTIVE, $states['course']);

        $this->assertSame(['removed' => 6, 'kept' => 2], terminology::remove());
        $this->assertSame(['courses' => 'Programmes'], localpack::read('en', 'core'));
    }

    /**
     * A string the core no longer has shows as orphaned and is removed with the set.
     */
    public function test_orphaned_string(): void {
        global $DB;
        terminology::apply('corporate');
        $this->customise('en', 'core', ['ltqtermsnosuchstring' => 'Old text']);
        $DB->insert_record(terminology::TABLE, [
            'lang' => 'en',
            'componentname' => 'core',
            'stringid' => 'ltqtermsnosuchstring',
            'texthash' => sha1('Old text'),
            'timecreated' => self::NOW,
        ]);

        $states = array_column(terminology::status(), 'state', 'stringid');
        $this->assertSame(terminology::STATE_ORPHANED, $states['ltqtermsnosuchstring']);

        $this->assertSame(['removed' => 9, 'kept' => 0], terminology::remove());
        $this->assertSame([], localpack::read('en', 'core'));
    }

    /**
     * Activating again replaces the active set without duplicates.
     */
    public function test_apply_twice(): void {
        global $DB;
        terminology::apply('corporate');
        $result = terminology::apply('corporate');

        $this->assertSame(8, $result['applied']);
        $this->assertSame([], $result['conflicts']);
        $this->assertSame(8, $DB->count_records(terminology::TABLE));
        $this->assertCount(8, localpack::read('en', 'core'));
    }

    /**
     * Strings with a search word of the set that come in later are reported until the list is reviewed (AK2).
     */
    public function test_new_strings(): void {
        terminology::apply('corporate');
        $this->assertSame([], terminology::new_strings());

        // The state before an update of Moodle: one string with a search word was not there yet.
        $baseline = json_decode(get_config('local_ltqterms', 'baseline'), true);
        $this->assertNotEmpty($baseline['en']['core']);
        $this->assertNotContains('course', $baseline['en']['core']);
        $late = array_pop($baseline['en']['core']);
        set_config('baseline', json_encode($baseline), 'local_ltqterms');

        $new = terminology::new_strings();
        $this->assertCount(1, $new);
        $this->assertSame(['lang' => 'en', 'component' => 'core', 'stringid' => $late], array_slice($new[0], 0, 3));
        // Not get_string(): the string may be deprecated in the core, which would raise a debugging message.
        $english = get_string_manager()->load_component_strings('core', 'en', true, true);
        $this->assertSame($english[$late], $new[0]['text']);
        // The customisations survive, whatever the update brought (AK2).
        $this->assertSame('My trainings', get_string('mycourses'));

        terminology::mark_reviewed();
        $this->assertSame([], terminology::new_strings());

        // Also strings outside the components the set replaces are watched.
        $baseline = json_decode(get_config('local_ltqterms', 'baseline'), true);
        $late = array_pop($baseline['en']['core_enrol']);
        set_config('baseline', json_encode($baseline), 'local_ltqterms');
        $new = terminology::new_strings();
        $this->assertSame([['core_enrol', $late]], array_map(fn($e) => [$e['component'], $e['stringid']], $new));
    }

    /**
     * Without an active set nothing is reported.
     */
    public function test_without_active_set(): void {
        $this->assertSame([], terminology::status());
        $this->assertSame([], terminology::skipped());
        $this->assertSame([], terminology::new_strings());
        terminology::mark_reviewed();
        $this->assertFalse(get_config('local_ltqterms', 'baseline'));
    }

    /**
     * An open working copy of the language customisation of the core follows, so that saving there does not bring
     * back the old texts.
     */
    public function test_working_copy_of_the_core_follows(): void {
        global $DB;
        $componentid = $DB->insert_record('tool_customlang_components', ['name' => 'core', 'version' => '1']);
        $id = $DB->insert_record('tool_customlang', [
            'lang' => 'en',
            'componentid' => $componentid,
            'stringid' => 'course',
            'original' => 'Course',
            'master' => 'Course',
            'timemodified' => self::NOW - 10,
        ]);

        terminology::apply('corporate');
        $record = $DB->get_record('tool_customlang', ['id' => $id]);
        $this->assertSame('Training', $record->local);
        $this->assertEquals(self::NOW, $record->timecustomized);

        terminology::remove();
        $this->assertNull($DB->get_field('tool_customlang', 'local', ['id' => $id]));
    }

    /**
     * An edit in the working copy of the core that is not saved to the language pack yet is not overwritten.
     */
    public function test_unsaved_edit_in_the_working_copy_stays(): void {
        global $DB;
        $componentid = $DB->insert_record('tool_customlang_components', ['name' => 'core', 'version' => '1']);
        $id = $DB->insert_record('tool_customlang', [
            'lang' => 'en',
            'componentid' => $componentid,
            'stringid' => 'course',
            'original' => 'Course',
            'master' => 'Course',
            'local' => 'Seminar',
            'modified' => 1,
            'timemodified' => self::NOW - 10,
        ]);

        terminology::apply('corporate');
        $this->assertSame('Seminar', $DB->get_field('tool_customlang', 'local', ['id' => $id]));

        terminology::remove();
        $this->assertSame('Seminar', $DB->get_field('tool_customlang', 'local', ['id' => $id]));
    }

    /**
     * The index of the table fits the limit of the core for composed indexes (999 bytes, three per character).
     */
    public function test_index_fits_the_limit_of_the_core(): void {
        global $CFG, $DB;
        // The database manager loads the XMLDB classes.
        $this->assertTrue($DB->get_manager()->table_exists(terminology::TABLE));
        $file = new \xmldb_file($CFG->dirroot . '/local/ltqterms/db/install.xml');
        $this->assertTrue($file->loadXMLStructure());
        $table = $file->getStructure()->getTable(terminology::TABLE);
        $this->assertNotEmpty($table->getIndexes());
        foreach ($table->getIndexes() as $index) {
            $this->assertNull($index->validateDefinition($table), $index->getName());
        }
    }
}
