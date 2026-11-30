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

namespace local_ltqconsole;

use local_ltqconsole\api\features;
use local_ltqconsole\output\console_page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of the data of the console page.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(console_page::class)]
final class console_page_test extends \advanced_testcase {
    use fixture_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_fixture_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->drop_fixture_table();
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * Export the page and index the rows by key.
     *
     * @param \context $context Context.
     * @param bool $canmanage Whether the user may switch.
     * @return array
     */
    private function export(\context $context, bool $canmanage = true): array {
        global $PAGE;
        $data = (new console_page($context, $canmanage))->export_for_template($PAGE->get_renderer('core'));
        $data['rows'] = array_column($data['features'], null, 'key');
        return $data;
    }

    public function test_system_level(): void {
        global $DB;
        $this->create_fixture_table();
        $DB->insert_record(feature_fixture::TABLE, (object) ['name' => 'one']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Pilot course']);
        features::set_state('local_ltqfixture:badges', \context_course::instance($course->id), true);

        $data = $this->export(\context_system::instance());
        $this->assertTrue($data['issystem']);
        $this->assertTrue($data['hasfeatures']);
        $reports = $data['rows']['local_ltqfixture:reports'];
        $this->assertTrue($reports['checked']);
        $this->assertTrue($reports['switchable']);
        $this->assertSame('off', $reports['nextstate']);
        $this->assertTrue($reports['confirm']);
        $this->assertStringContainsString('1 stored records stay unchanged', $reports['confirmmessage']);
        $this->assertStringContainsString('No data is deleted', $reports['confirmmessage']);
        $this->assertSame('ltq-feature-local-ltqfixture-reports', $reports['domid']);

        $teamview = $data['rows']['local_ltqfixture:teamview'];
        $this->assertFalse($teamview['switchable']);
        $this->assertSame(get_string('approvalmissing', 'local_ltqconsole'), $teamview['notes'][0]['text']);

        $this->assertTrue($data['hasdeviations']);
        $this->assertStringContainsString('Pilot course', $data['deviations'][0]['contextname']);
        $this->assertStringContainsString('contextid=', $data['deviations'][0]['url']);
    }

    public function test_course_level(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        features::set_state('local_ltqfixture:reports', $context, false);
        features::set_state('local_ltqfixture:badges', \context_system::instance(), true);

        $data = $this->export($context);
        $this->assertFalse($data['issystem']);
        $this->assertSame([], $data['deviations']);
        $reports = $data['rows']['local_ltqfixture:reports'];
        $this->assertFalse($reports['checked']);
        $this->assertFalse($reports['isinherited']);
        $this->assertTrue($reports['canreset']);
        $this->assertSame('on', $reports['nextstate']);

        $badges = $data['rows']['local_ltqfixture:badges'];
        $this->assertTrue($badges['checked']);
        $this->assertFalse($badges['enabled']);
        $this->assertStringContainsString('local_ltqfixture:reports', $badges['notes'][0]['text']);

        $dashboard = $data['rows']['local_ltqfixture:dashboard'];
        $this->assertFalse($dashboard['showcontrols']);
        $this->assertSame(get_string('levelnotswitchable', 'local_ltqconsole'), $dashboard['notes'][0]['text']);

        $readonly = $this->export($context, false);
        $this->assertFalse($readonly['rows']['local_ltqfixture:reports']['switchable']);
        $this->assertFalse($readonly['rows']['local_ltqfixture:reports']['showcontrols']);
    }

    /**
     * Regression test for QA-0.1.0-009: a title with markup is escaped in the confirmation message.
     */
    public function test_title_with_markup_is_escaped_in_confirmation(): void {
        global $PAGE;
        $this->use_fixture_hooks(['local_ltqconsole' => __DIR__ . '/fixtures/hooks_markup.php']);
        $strings = $this->get_mocked_string_manager();
        $strings->mock_string('console', 'local_ltqconsole', 'Console <img src="x" onerror="alert(1)">');

        $row = $this->export(\context_system::instance())['rows']['local_ltqconsole:markup'];
        $this->assertStringNotContainsString('<img', $row['confirmmessage']);
        $this->assertStringContainsString('Console &lt;img src=&quot;x&quot;', $row['confirmmessage']);
        $this->assertSame('Console <img src="x" onerror="alert(1)">', $row['title']);

        $html = $PAGE->get_renderer('core')->render_from_template(
            'local_ltqconsole/console',
            (new console_page(\context_system::instance(), true))->export_for_template($PAGE->get_renderer('core'))
        );
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('aria-labelledby="ltq-feature-local-ltqconsole-markup-title"', $html);
    }

    /**
     * Regression test for QA-0.1.0-016: the deviations list loads its contexts in one query.
     */
    public function test_deviations_load_contexts_in_one_query(): void {
        global $DB;
        for ($i = 0; $i < 6; $i++) {
            $course = $this->getDataGenerator()->create_course();
            features::set_state('local_ltqfixture:reports', \context_course::instance($course->id), false);
        }
        \core\context_helper::reset_caches();
        $page = new class (\context_system::instance(), true) extends console_page {
            /**
             * Expose the deviations.
             *
             * @return array
             */
            public function deviations(): array {
                return $this->export_deviations();
            }
        };
        $reads = $DB->perf_get_reads();
        $this->assertCount(6, $page->deviations());
        // One query for the entries, one for all contexts and one per course for its name.
        $this->assertLessThanOrEqual(2 + 6, $DB->perf_get_reads() - $reads);
    }

    public function test_template_renders(): void {
        global $PAGE;
        $PAGE->set_url('/local/ltqconsole/index.php');
        $html = $PAGE->get_renderer('core')->render_from_template(
            'local_ltqconsole/console',
            (new console_page(\context_system::instance(), true))->export_for_template($PAGE->get_renderer('core'))
        );
        $this->assertStringNotContainsString('role="switch"', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('<th scope="col">', $html);
        $this->assertStringContainsString('data-ltq-confirm=', $html);
        $this->assertStringNotContainsString('<script', $html);
    }
}
