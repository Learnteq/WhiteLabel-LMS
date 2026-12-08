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

namespace local_ltqbuilder;

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\persistent\revision;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/builder_setup.php');

/**
 * Tests of capabilities per archetype and context (US-E13-008 AK1, AK2) and of the scheduled tasks.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(task\cleanup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(task\migrate_documents::class)]
final class access_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->use_hooks(null);
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    public function test_capabilities_are_defined_with_risks(): void {
        foreach (['edit', 'publish', 'managetemplates', 'managepages'] as $name) {
            $capability = get_capability_info('local/ltqbuilder:' . $name);
            $this->assertNotEmpty($capability, $name);
            $this->assertSame('write', $capability->captype);
            $this->assertTrue(get_string_manager()->string_exists('ltqbuilder:' . $name, 'local_ltqbuilder'));
        }
        $this->assertNotEmpty(get_capability_info('local/ltqbuilder:publish')->riskbitmask & RISK_CONFIG);
        $this->assertNotEmpty(get_capability_info('local/ltqbuilder:edit')->riskbitmask & RISK_SPAM);
        $this->assertEquals(CONTEXT_COURSE, get_capability_info('local/ltqbuilder:edit')->contextlevel);
        $this->assertEquals(CONTEXT_COURSECAT, get_capability_info('local/ltqbuilder:managepages')->contextlevel);
    }

    public function test_archetypes(): void {
        $system = \context_system::instance();
        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, $system->id);
        $creator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('coursecreator', $creator->id, $system->id);
        $student = $this->getDataGenerator()->create_user();
        foreach (['edit', 'publish', 'managetemplates', 'managepages'] as $name) {
            $this->assertTrue(has_capability('local/ltqbuilder:' . $name, $system, $manager), $name);
            $this->assertFalse(has_capability('local/ltqbuilder:' . $name, $system, $student), $name);
        }
        $this->assertTrue(has_capability('local/ltqbuilder:edit', $system, $creator));
        $this->assertFalse(has_capability('local/ltqbuilder:publish', $system, $creator));
    }

    public function test_category_level_applies_to_category_and_its_courses(): void {
        $category = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $catcontext = \context_coursecat::instance($category->id);
        assign_capability('local/ltqbuilder:publish', CAP_ALLOW, $roleid, $catcontext->id);
        role_assign($roleid, $user->id, $catcontext->id);
        $this->assertTrue(has_capability('local/ltqbuilder:publish', $catcontext, $user));
        $this->assertTrue(has_capability('local/ltqbuilder:publish', \context_course::instance($course->id), $user));
        $this->assertFalse(has_capability('local/ltqbuilder:publish', \context_coursecat::instance($other->id), $user));
        $this->assertFalse(has_capability('local/ltqbuilder:publish', \context_system::instance(), $user));
    }

    public function test_cleanup_task(): void {
        $this->setAdminUser();
        $this->enable_builder();
        $page = $this->create_frontpage();
        for ($i = 0; $i < page_manager::KEEP_REVISIONS + 2; $i++) {
            page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id);
        }
        page_manager::acquire_lock($page, (int) get_admin()->id, time() - 2 * page_manager::LOCK_DURATION);
        $task = new task\cleanup();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        $output = ob_get_clean();
        $this->assertStringContainsString('Deleted 3 revisions and 1 expired locks.', $output);
        $this->assertSame(page_manager::KEEP_REVISIONS, revision::count_records(['pageid' => $page->get('id')]));
    }

    /**
     * Migration waits for the feature flag; retention and expired locks are handled anyway (QA-B0.1.0-017).
     */
    public function test_tasks_when_switched_off(): void {
        $this->setAdminUser();
        $this->enable_builder();
        $page = $this->create_frontpage();
        page_manager::acquire_lock($page, (int) get_admin()->id, time() - 2 * page_manager::LOCK_DURATION);
        set_config('enabled', 0, 'local_ltqbuilder');
        \local_ltqbuilder\local\compat::override_for_testing(['console' => false]);
        try {
            ob_start();
            (new task\migrate_documents())->execute();
            $this->assertStringContainsString('switched off', ob_get_clean());
            ob_start();
            (new task\cleanup())->execute();
            $this->assertStringContainsString('Deleted 0 revisions and 1 expired locks.', ob_get_clean());
            $this->assertFalse(\local_ltqbuilder\persistent\lock::get_record(['pageid' => $page->get('id')]));
        } finally {
            \local_ltqbuilder\local\compat::override_for_testing(null);
        }
    }

    public function test_migrate_task(): void {
        $this->setAdminUser();
        $this->enable_builder();
        $this->create_frontpage();
        $task = new task\migrate_documents();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        $this->assertStringContainsString('Wrote 0 system revisions.', ob_get_clean());
    }
}
