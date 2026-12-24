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

namespace local_ltqterms;

use local_ltqterms\event\terminology_updated;
use local_ltqterms\local\hook_callbacks;
use local_ltqterms\local\localpack;
use local_ltqterms\local\terminology;
use local_ltqterms\tests\terms_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/terms_testcase.php');

/**
 * Tests of installation, uninstallation, the feature declaration and the event.
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(terminology_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqterms\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqterms_uninstall')]
final class lifecycle_test extends terms_testcase {
    /**
     * The installation created the table and registered the capability and the hook callback.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->get_manager()->table_exists(terminology::TABLE));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqterms:manage']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqterms', array_column($callbacks, 'component'));
        $this->assertSame('privacy:metadata', \local_ltqterms\privacy\provider::get_reason());
    }

    /**
     * The control console knows the feature key, on by default, on the instance level only.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], array_values($features::get_declaration(hook_callbacks::FEATURE)->levels));
    }

    /**
     * The uninstallation removes the customisations of the plugin and the flags of the control console;
     * customisations of administrators stay (01, section 8.3).
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        $this->customise('en', 'core', ['grade' => 'Mark']);
        terminology::apply('corporate');
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));

        require_once($CFG->dirroot . '/local/ltqterms/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqterms_uninstall());

        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $this->assertSame(0, $DB->count_records(terminology::TABLE));
        $this->assertSame(['grade' => 'Mark'], localpack::read('en', 'core'));
        $this->assertSame('My courses', get_string('mycourses'));
        $this->assertFalse(get_config('local_ltqterms', 'activeset'));
    }

    /**
     * The event belongs to the site, names set and action and is documented for the catalogue.
     */
    public function test_event(): void {
        $this->setAdminUser();
        $sink = $this->redirectEvents();
        terminology_updated::create([
            'context' => \context_system::instance(),
            'other' => ['set' => 'corporate', 'action' => 'applied'],
        ])->trigger();
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(\local_ltqconsole\event\documented::class, $event);
        $this->assertSame('u', $event->crud);
        $this->assertSame(['set' => 'corporate', 'action' => 'applied'], $event->other);
        $this->assertStringContainsString("applied the terminology set 'corporate'", $event->get_description());
        $this->assertStringEndsWith('/local/ltqterms/index.php', $event->get_url()->out(false));
        $this->assertFalse($event::get_catalog_info()['personaldata']);
        $this->assertSame(['set', 'action'], $event::get_other_schema()['required']);
        $this->assertDebuggingNotCalled();
    }

    /**
     * The event refuses unknown actions, missing data and other contexts.
     *
     * @param array $data Data of the event without the context.
     * @param bool $system Whether the context is the system context.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_event_provider')]
    public function test_event_is_validated(array $data, bool $system): void {
        $course = $this->getDataGenerator()->create_course();
        $context = $system ? \context_system::instance() : \context_course::instance($course->id);
        $this->expectException(\coding_exception::class);
        terminology_updated::create(['context' => $context] + $data);
    }

    /**
     * Invalid data of the event.
     *
     * @return array
     */
    public static function invalid_event_provider(): array {
        return [
            'unknown action' => [['other' => ['set' => 'corporate', 'action' => 'renamed']], true],
            'without action' => [['other' => ['set' => 'corporate']], true],
            'without other' => [[], true],
            'course context' => [['other' => ['set' => 'corporate', 'action' => 'applied']], false],
        ];
    }
}
