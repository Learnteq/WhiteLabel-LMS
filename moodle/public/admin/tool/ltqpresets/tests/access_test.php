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

namespace tool_ltqpresets;

/**
 * Tests of the capability and the admin page.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class access_test extends \advanced_testcase {
    /**
     * The capability carries the configuration and XSS risks and no archetype gets it (QA-P0.1.0-001): managers have
     * no moodle/site:config and must not change site wide configuration through presets.
     *
     * @return void
     */
    public function test_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $capability = get_capability_info('tool/ltqpresets:manage');
        $this->assertNotEmpty($capability);
        $this->assertSame('write', $capability->captype);
        $this->assertSame(CONTEXT_SYSTEM, (int) $capability->contextlevel);
        $this->assertNotEmpty($capability->riskbitmask & RISK_CONFIG);
        $this->assertNotEmpty($capability->riskbitmask & RISK_XSS);
        $this->assertTrue(get_string_manager()->string_exists('ltqpresets:manage', 'tool_ltqpresets'));

        $system = \context_system::instance();
        $manager = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($managerrole, $manager->id, $system->id);
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->assertFalse(has_capability('tool/ltqpresets:manage', $system, $manager));
        $this->assertFalse(has_capability('tool/ltqpresets:manage', $system, $teacher));
        $this->assertFalse(has_capability('tool/ltqpresets:manage', $system, $this->getDataGenerator()->create_user()));
    }

    /**
     * The admin page needs the capability and exists only for people who may configure the site.
     *
     * @return void
     */
    public function test_admin_page(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/adminlib.php');
        $this->setAdminUser();
        $page = admin_get_root(true, false)->locate('tool_ltqpresets');
        $this->assertInstanceOf(\admin_externalpage::class, $page);
        $this->assertSame(['tool/ltqpresets:manage'], $page->req_capability);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($page->check_access());

        // A manager who was given the capability of the plugin, but not moodle/site:config, gets no page.
        $manager = $this->getDataGenerator()->create_user();
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability('tool/ltqpresets:manage', CAP_ALLOW, $managerrole, \context_system::instance()->id, true);
        $this->getDataGenerator()->role_assign($managerrole, $manager->id);
        $this->setUser($manager);
        $this->assertNull(admin_get_root(true, false)->locate('tool_ltqpresets'));
    }

    /**
     * The engine and the repository check moodle/site:config themselves (QA-P0.1.0-001): a manager with the capability
     * of the plugin cannot apply, undo, import or delete presets.
     *
     * @return void
     */
    public function test_engine_requires_site_config(): void {
        global $DB;
        $this->resetAfterTest();
        $manager = $this->getDataGenerator()->create_user();
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability('tool/ltqpresets:manage', CAP_ALLOW, $managerrole, \context_system::instance()->id, true);
        $this->getDataGenerator()->role_assign($managerrole, $manager->id);
        $this->setUser($manager);
        set_config('enabled', 1, 'media_youtube');
        $preset = local\preset::from_json(json_encode([
            'schemaVersion' => '1.0.0',
            'preset' => ['id' => 'manager-test', 'name' => 'Manager test', 'version' => '1.0.0'],
            'plugins' => [['component' => 'media_youtube', 'enabled' => false]],
        ]));
        $calls = [
            fn() => (new local\engine())->apply($preset, local\engine::ORIGIN_UI, '', (int) $manager->id),
            fn() => (new local\engine())->undo(local\engine::ORIGIN_UI, '', (int) $manager->id),
            fn() => local\repository::import($preset->get_json(), (int) $manager->id),
            fn() => local\repository::delete('manager-test'),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('A manager without moodle/site:config changed presets.');
            } catch (\required_capability_exception $e) {
                $this->assertStringContainsString(get_capability_string('moodle/site:config'), $e->getMessage());
            }
        }
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_run'));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_preset'));
        $this->assertArrayHasKey('youtube', \core\plugininfo\media::get_enabled_plugins());
    }
}
