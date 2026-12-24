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

namespace local_ltqexample;

use core_external\external_api;
use local_ltqcontent\api\content;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;
use local_ltqcontent\external\get_content_text;
use local_ltqcontent\external\get_course_structure;
use local_ltqcontent\external\get_metadata;
use local_ltqcontent\external\set_metadata;

/**
 * Contract tests of the stable extension points with the real registrations of this plugin (US-E28-011 AK2).
 *
 * @package    local_ltqexample
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class contract_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::reset_registries();
    }

    #[\Override]
    protected function tearDown(): void {
        self::reset_registries();
        parent::tearDown();
    }

    /**
     * Forget the collected registrations of all registries that cache them.
     *
     * @return void
     */
    private static function reset_registries(): void {
        \local_ltqbuilder\local\registry::reset();
        \local_ltqconsole\api\features::reset_caches();
        \local_ltqcontent\api\provenance::reset();
        \block_ltqgrading\local\sources::reset();
        \tool_ltqpresets\local\restrictions::reset();
    }

    public function test_theme_slot(): void {
        $hook = new \theme_ltq\hook\slot_content(\theme_ltq\hook\slot_content::FRONTPAGE, new \moodle_page());
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $this->assertContains('local_ltqexample', $hook->get_components());
    }

    public function test_block_type(): void {
        $type = \local_ltqbuilder\local\registry::get('local_ltqexample_quote');
        $this->assertNotNull($type);
        $this->assertSame('local_ltqexample', $type->get_component());
        $this->assertSame('local_ltqexample/block/local_ltqexample_quote', $type->get_template());
    }

    public function test_feature(): void {
        $this->assertTrue(\local_ltqconsole\api\features::is_declared('local_ltqexample'));
        $this->assertFalse(\local_ltqconsole\api\features::enabled('local_ltqexample'));
    }

    public function test_provenance_value(): void {
        $values = \local_ltqcontent\api\provenance::values();
        $this->assertSame('local_ltqexample', $values['example_converted']['component']);
        $this->assertTrue($values['example_converted']['displayed']);
    }

    public function test_known_limitation(): void {
        $limitations = \local_ltqa11y\local\limitations::collect('en');
        $this->assertContains('local_ltqexample', array_column($limitations, 'component'));
    }

    public function test_grading_source(): void {
        $source = \block_ltqgrading\local\sources::get('page');
        $this->assertNotNull($source);
        $this->assertSame('local_ltqexample', $source->get_component());
    }

    public function test_metric(): void {
        $names = [];
        foreach (\tool_ltqmetrics\local\registry::collectors() as $collector) {
            if ($collector instanceof \tool_ltqmetrics\local\collectors\contribution) {
                foreach ($collector->collect(time()) as $family) {
                    $names[] = $family->name;
                }
            }
        }
        $this->assertContains('ltq_example_info', $names);
    }

    public function test_offonly(): void {
        $this->assertTrue(\tool_ltqpresets\local\restrictions::plugin_is_offonly('local_ltqexample'));
        $this->assertFalse(\tool_ltqpresets\local\restrictions::plugin_is_offonly('local_ltqbuilder'));
    }

    public function test_content_interface(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Example page']);
        $contextid = \context_module::instance($page->cmid)->id;

        // PHP interface: a component without an assigned field profile gets the structural fields only.
        $result = content::get_course_structure((int) $course->id, 0, 10, 'local_ltqexample');
        $this->assertSame(1, $result['total']);
        $this->assertArrayNotHasKey('title', $result['items'][0]);
        $profile = fieldprofile::for_component('local_ltqexample');
        $this->assertSame(['id' => 1], fieldprofile::apply($profile, ['id' => 1, 'title' => 'x']));

        // Web services: every answer has to pass the declared structure.
        $structure = external_api::clean_returnvalue(
            get_course_structure::execute_returns(),
            get_course_structure::execute((int) $course->id)
        );
        $this->assertSame('Example page', $structure['items'][0]['title']);
        $text = external_api::clean_returnvalue(
            get_content_text::execute_returns(),
            get_content_text::execute((int) $course->id)
        );
        $this->assertSame(1, $text['total']);
        external_api::clean_returnvalue(
            set_metadata::execute_returns(),
            set_metadata::execute($contextid, ['objective' => 'Example objective'])
        );
        external_api::clean_returnvalue(get_metadata::execute_returns(), get_metadata::execute($contextid));
        $this->assertSame('Example objective', metadata::get(\context_module::instance($page->cmid))->objective);
    }
}
