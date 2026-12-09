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

namespace local_ltqteamview;

use local_ltqteamview\api\relations;
use local_ltqteamview\local\compat;
use local_ltqteamview\local\hook_callbacks;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/teamview_testcase.php');

/**
 * Tests of installation, feature keys, entries, cache, language files and uninstallation.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqteamview_myprofile_navigation')]
final class lifecycle_test extends teamview_testcase {
    /**
     * The installation creates the role only for the user context with only viewmember and selects it.
     */
    public function test_installation(): void {
        global $DB;
        $role = $DB->get_record('role', ['shortname' => relations::ROLE_SHORTNAME], '*', MUST_EXIST);
        $this->assertSame((int) $role->id, relations::role_id());
        $this->assertSame('', (string) $role->archetype);
        $this->assertSame([CONTEXT_USER], array_map('intval', array_values(get_role_contextlevels((int) $role->id))));
        $caps = $DB->get_records_menu('role_capabilities', ['roleid' => $role->id], 'capability', 'capability, permission');
        $this->assertSame(['local/ltqteamview:viewmember' => (string) CAP_ALLOW], array_map('strval', $caps));
        $this->assertTrue(relations::revoke_manual());
        $this->assertNotNull(\core\task\manager::get_scheduled_task(\local_ltqteamview\task\sync_relations::class));
        $this->assertTrue($DB->record_exists(
            'message_providers',
            ['component' => 'local_ltqteamview', 'name' => 'visibilitychanged']
        ));
        $this->assertSame(['manual', 'cohort'], \local_ltqteamview\local\status::duty_methods());

        // A second call reuses the role (reinstallation, decision D7).
        $this->assertSame((int) $role->id, relations::install_role());
        $this->assertSame(1, $DB->count_records('role', ['shortname' => relations::ROLE_SHORTNAME]));
    }

    /**
     * Three keys: the team view off with approval (US-E19-015 AK1), relations off without approval (D2),
     * transparency on.
     */
    public function test_features(): void {
        $features = \local_ltqconsole\api\features::class;
        $main = $features::get_declaration(compat::FEATURE);
        $this->assertTrue((bool) $main->requiresapproval);
        $this->assertFalse((bool) $main->default);
        $relations = $features::get_declaration(compat::FEATURE_RELATIONS);
        $this->assertFalse((bool) $relations->requiresapproval);
        $this->assertFalse((bool) $relations->default);
        $this->assertSame([], $relations->dependencies);
        $this->assertTrue((bool) $features::get_declaration(compat::FEATURE_TRANSPARENCY)->default);
        $this->assertFalse(compat::feature_enabled());
        $this->assertFalse(compat::relations_enabled());
        $this->assertTrue(compat::transparency_enabled());
        $this->create_team(2);
        $this->assertSame(2, $features::count_data(compat::FEATURE_RELATIONS, \context_system::instance()));
    }

    /**
     * "My team" in the primary navigation only with the approved key and a team (US-E10-003 AK5); the cache follows
     * role changes at once.
     */
    public function test_navigation(): void {
        global $PAGE;
        [$manager, [$member]] = $this->create_team(1);
        $this->setUser($manager);
        $find = function () {
            global $PAGE;
            $PAGE = new \moodle_page();
            $PAGE->set_url('/');
            $primary = new \core\navigation\views\primary($PAGE);
            $primary->initialise();
            return $primary->find('local_ltqteamview_team', \navigation_node::TYPE_ROOTNODE);
        };
        $this->assertEmpty($find());
        $this->setAdminUser();
        $this->enable(compat::FEATURE);
        $this->setUser($manager);
        $this->assertNotEmpty($find());
        $this->assertTrue(hook_callbacks::has_team((int) $manager->id));

        $this->setUser($member);
        $this->assertEmpty($find());

        $this->setAdminUser();
        role_unassign_all(['component' => relations::COMPONENT]);
        $this->assertFalse(hook_callbacks::has_team((int) $manager->id));
        $this->assertNotEmpty($PAGE);
    }

    /**
     * "Who sees my learning data" in the user menu (both forms of the hook) and in the own profile only.
     */
    public function test_user_menu_and_profile(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $hook = new \core_user\hook\extend_user_menu();
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $links = array_values(array_filter(
            compat::user_menu_links($hook),
            fn(array $link): bool => str_contains($link['url'], '/local/ltqteamview/visibility.php')
        ));
        $this->assertCount(1, $links);
        $this->assertSame('Who sees my learning data', $links[0]['title']);

        $tree = new \core_user\output\myprofile\tree();
        local_ltqteamview_myprofile_navigation($tree, $user, true, null);
        $this->assertArrayHasKey('local_ltqteamview', $tree->nodes);
        $tree = new \core_user\output\myprofile\tree();
        local_ltqteamview_myprofile_navigation($tree, $other, false, null);
        $this->assertArrayNotHasKey('local_ltqteamview', $tree->nodes);

        $this->setAdminUser();
        $this->disable(compat::FEATURE_TRANSPARENCY);
        $this->setUser($user);
        $hook = new \core_user\hook\extend_user_menu();
        hook_callbacks::extend_user_menu($hook);
        $this->assertSame([], compat::user_menu_links($hook));
    }

    /**
     * Uninstallation removes the derived assignments, the flags of the console and the adhoc tasks and leaves no
     * valid approval; manual assignments and the role stay (decision D7).
     */
    public function test_uninstall(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/ltqteamview/db/uninstall.php');
        [$manager, [$member]] = $this->create_team(1);
        $other = $this->getDataGenerator()->create_user();
        $this->assign_manually((int) $manager->id, (int) $other->id);
        $this->enable(compat::FEATURE);
        $this->assertTrue(xmldb_local_ltqteamview_uninstall());
        $this->assertSame([], $this->assignments((int) $member->id));
        $this->assertSame([(int) $manager->id], $this->assignments((int) $other->id, false));
        // From local_ltqconsole 0.1.1 on the approvals stay as evidence and are closed (OP-7.Z18); 0.1.0 deleted them.
        // Either way no approval stays valid.
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_approval',
            'feature = :feature AND (revokedat IS NULL OR revokedat = 0)',
            ['feature' => compat::FEATURE]
        ));
        $this->assertSame(0, $DB->count_records('task_adhoc', ['component' => 'local_ltqteamview']));
        $this->assertTrue($DB->record_exists('role', ['shortname' => relations::ROLE_SHORTNAME]));
    }

    /**
     * English and German language files have the same keys in sorted order and no long dashes.
     */
    public function test_language_files(): void {
        global $CFG;
        $keys = [];
        foreach (['en', 'de'] as $lang) {
            $string = [];
            $file = $CFG->dirroot . '/local/ltqteamview/lang/' . $lang . '/local_ltqteamview.php';
            include($file);
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $keys[$lang], $lang);
            $this->assertStringNotContainsString("\u{2013}", file_get_contents($file));
            $this->assertStringNotContainsString("\u{2014}", file_get_contents($file));
        }
        $this->assertSame($keys['en'], $keys['de']);
        $capabilities = [];
        include($CFG->dirroot . '/local/ltqteamview/db/access.php');
        foreach (array_keys($capabilities) as $capability) {
            $this->assertContains(str_replace('local/', '', $capability), $keys['en']);
        }
    }
}
