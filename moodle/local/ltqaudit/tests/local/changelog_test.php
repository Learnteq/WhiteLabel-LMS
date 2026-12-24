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

namespace local_ltqaudit\local;

use local_ltqaudit\tests\audit_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the change log of the configuration (US-E25-003).
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(changelog::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqaudit\task\detect_plugin_changes::class)]
final class changelog_test extends audit_testcase {
    /**
     * Items of the change log for a kind, newest first.
     *
     * @param string $kind Kind of change, empty for all.
     * @return array[]
     */
    private function items(string $kind = ''): array {
        [, $records] = changelog::search($kind, 0, 100);
        return changelog::items($records);
    }

    /**
     * A changed setting shows time, person, setting, old value and new value (AK1).
     */
    public function test_setting(): void {
        global $USER;
        add_to_config_log('forcelogin', '0', '1', null);
        add_to_config_log('maxusers', null, '', 'local_example');

        $items = $this->items(changelog::KIND_SETTING);
        $this->assertCount(2, $items);
        $this->assertSame('local_example | maxusers', $items[0]['subject']);
        $this->assertSame('(not set)', $items[0]['old']);
        $this->assertSame('(empty)', $items[0]['new']);
        $this->assertSame('core | forcelogin', $items[1]['subject']);
        $this->assertSame('0', $items[1]['old']);
        $this->assertSame('1', $items[1]['new']);
        $this->assertFalse($items[1]['masked']);
        $this->assertSame('Settings', $items[1]['kind']);
        $this->assertStringContainsString(fullname($USER), $items[1]['person']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $items[1]['datetime']);
    }

    /**
     * Settings with passwords, keys or tokens only read "changed": neither value is shown, whatever the
     * configuration log of the core holds (AK3).
     */
    public function test_secret_is_never_shown(): void {
        add_to_config_log('smtppass', 'old-secret-value', 'new-secret-value', null);
        add_to_config_log('apikey', 'abc123', 'def456', 'local_example');
        add_to_config_log('clientsecret', null, 'ghi789', 'auth_example');

        $items = $this->items();
        $this->assertCount(3, $items);
        foreach ($items as $item) {
            $this->assertTrue($item['masked'], $item['subject']);
            $this->assertSame(changelog::MASK, $item['old'], $item['subject']);
            $this->assertSame('changed', $item['new'], $item['subject']);
        }
        $text = json_encode($items);
        foreach (['old-secret-value', 'new-secret-value', 'abc123', 'def456', 'ghi789'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    /**
     * A row in which the core itself stored its mask is a secret, whatever the name of the setting is.
     */
    public function test_value_masked_by_the_core(): void {
        add_to_config_log('bindpw', '********', '********', 'auth_example');
        add_to_config_log('harmless', '', '********', 'local_example');
        add_to_config_log('maxusers', '1', '2', 'local_example');

        $items = array_column($this->items(), null, 'subject');
        $this->assertTrue($items['auth_example | bindpw']['masked']);
        $this->assertSame('changed', $items['auth_example | bindpw']['new']);
        $this->assertTrue($items['local_example | harmless']['masked']);
        $this->assertSame('changed', $items['local_example | harmless']['new']);
        $this->assertFalse($items['local_example | maxusers']['masked']);
        $this->assertSame('2', $items['local_example | maxusers']['new']);
    }

    /**
     * Names that count as secrets, and names that do not.
     */
    public function test_is_secret(): void {
        foreach (['smtppass', 'password', 'apikey', 'client_secret', 'bearertoken', 'passwordsaltmain', 'privatekey'] as $name) {
            $this->assertTrue(changelog::is_secret($name), $name);
        }
        foreach (['forcelogin', 'maxbytes', 'theme', 'retention', 'lang'] as $name) {
            $this->assertFalse(changelog::is_secret($name), $name);
        }
    }

    /**
     * The password rules of the core are rules, not secrets: old and new value are shown. The same name in a
     * plugin stays hidden (QA-AU0.3.0-002).
     */
    public function test_password_rules_are_shown(): void {
        add_to_config_log('minpasswordlength', '8', '12', null);
        add_to_config_log('passwordpolicy', '0', '1', null);
        add_to_config_log('tokenduration', '7257600', '86400', null);
        add_to_config_log('minpasswordlength', '8', '12', 'local_example');

        $items = array_column($this->items(), null, 'subject');
        $this->assertFalse($items['core | minpasswordlength']['masked']);
        $this->assertSame('8', $items['core | minpasswordlength']['old']);
        $this->assertSame('12', $items['core | minpasswordlength']['new']);
        $this->assertSame('1', $items['core | passwordpolicy']['new']);
        $this->assertSame('86400', $items['core | tokenduration']['new']);
        $this->assertTrue($items['local_example | minpasswordlength']['masked']);
        foreach (changelog::PUBLIC_CORE_SETTINGS as $name) {
            $this->assertFalse(changelog::is_secret($name), $name);
            // This name does not look like a secret, so no plugin setting of that name is hidden either.
            $this->assertSame($name !== 'maxconsecutiveidentchars', changelog::is_secret($name, 'local_example'), $name);
        }
    }

    /**
     * An encrypted value is never shown, whatever the name of the setting is (QA-AU0.3.0-004).
     */
    public function test_encrypted_value(): void {
        add_to_config_log('endpointdata', '', 'sodium:abcDEF123456', 'local_example');
        add_to_config_log('otherdata', 'openssl-aes-256-ctr:abcDEF123456', 'plain', 'local_example');

        $items = array_column($this->items(), null, 'subject');
        $this->assertTrue($items['local_example | endpointdata']['masked']);
        $this->assertTrue($items['local_example | otherdata']['masked']);
        $this->assertStringNotContainsString('abcDEF123456', json_encode($items));
    }

    /**
     * A row of the configuration log that belongs to another setting is not shown under this one
     * (QA-AU0.3.0-006).
     */
    public function test_row_of_another_setting(): void {
        global $DB;
        add_to_config_log('maxusers', '1', '2', 'local_example');
        $DB->set_field('config_log', 'name', 'somethingelse', ['name' => 'maxusers']);

        $item = $this->items()[0];
        $this->assertSame('local_example | maxusers', $item['subject']);
        $this->assertSame('(value no longer available)', $item['old']);
        $this->assertSame('(value no longer available)', $item['new']);
    }

    /**
     * The name of a role with an ampersand is not escaped twice (QA-AU0.3.0-005).
     */
    public function test_role_name_with_ampersand(): void {
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'ab', 'name' => 'A & B']);
        $this->clear_log();
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, \context_system::instance()->id);

        $this->assertSame('A & B (ab) | moodle/site:viewreports', $this->items(changelog::KIND_ROLE)[0]['subject']);
    }
    /**
     * A long value is shortened, and a setting whose row in the configuration log of the core is gone says so.
     */
    public function test_long_and_missing_values(): void {
        global $DB;
        add_to_config_log('frontpagesummary', 'short', str_repeat('x', 500), null);
        $item = $this->items()[0];
        $this->assertSame(changelog::MAX_VALUE_LENGTH + 1, \core_text::strlen($item['new']));
        $this->assertSame('short', $item['old']);

        $DB->delete_records('config_log');
        $item = $this->items()[0];
        $this->assertSame('core | frontpagesummary', $item['subject']);
        $this->assertSame('(value no longer available)', $item['old']);
        $this->assertSame('(value no longer available)', $item['new']);
    }

    /**
     * A feature flag switched in the control console shows the old and the new state (AK1).
     */
    public function test_feature_flag(): void {
        global $USER;
        $context = \context_system::instance();
        \local_ltqconsole\api\features::set_state(compat::FEATURE, $context, false);
        \local_ltqconsole\api\features::set_state(compat::FEATURE, $context, true);

        $items = $this->items(changelog::KIND_FEATURE);
        $this->assertCount(2, $items);
        $this->assertStringStartsWith(compat::FEATURE, $items[0]['subject']);
        $this->assertSame('off', $items[0]['old']);
        $this->assertSame('on', $items[0]['new']);
        $this->assertSame('inherited', $items[1]['old']);
        $this->assertSame('off', $items[1]['new']);
        $this->assertSame('Feature flags', $items[1]['kind']);
        $this->assertStringContainsString(fullname($USER), $items[1]['person']);
    }

    /**
     * A changed capability of a role is found under roles, with the role, the capability and both permissions
     * (AK2).
     */
    public function test_capability_of_a_role(): void {
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'checker', 'name' => 'Checker']);
        $context = \context_system::instance();
        $this->clear_log();
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, $context->id);
        assign_capability('moodle/site:viewreports', CAP_PROHIBIT, $roleid, $context->id, true);
        unassign_capability('moodle/site:viewreports', $roleid, $context->id);

        $items = $this->items(changelog::KIND_ROLE);
        $this->assertCount(3, $items);
        foreach ($items as $item) {
            $this->assertSame('Checker (checker) | moodle/site:viewreports', $item['subject']);
            $this->assertSame('Roles and capabilities', $item['kind']);
        }
        $this->assertSame('Inherit', $items[0]['new']);
        $this->assertSame('Allow', $items[1]['old']);
        $this->assertSame('Prohibit', $items[1]['new']);
        $this->assertSame('Allow', $items[2]['new']);
        $this->assertSame([], $this->items(changelog::KIND_SETTING));
    }

    /**
     * An override in a course names the course; the core records no old value for a removed capability.
     *
     * @return void
     */
    public function test_override_names_its_context(): void {
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'checker', 'name' => 'Checker']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Fire safety', 'shortname' => 'Fire safety']);
        $context = \context_course::instance($course->id);
        $this->clear_log();
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, $context->id);
        unassign_capability('moodle/site:viewreports', $roleid, $context->id);

        $items = $this->items(changelog::KIND_ROLE);
        $this->assertCount(2, $items);
        foreach ($items as $item) {
            $this->assertStringStartsWith('Checker (checker) | moodle/site:viewreports | ', $item['subject']);
            $this->assertStringContainsString('Fire safety', $item['subject']);
        }
        $this->assertContains('(not recorded)', array_column($items, 'old'));
    }

    /**
     * A role that was deleted afterwards is still named by its id.
     */
    public function test_deleted_role(): void {
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'shortlived']);
        $this->clear_log();
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, \context_system::instance()->id);
        delete_role($roleid);

        $subjects = array_column($this->items(changelog::KIND_ROLE), 'subject');
        $this->assertContains('Role ' . $roleid . ' | moodle/site:viewreports', $subjects);
    }

    /**
     * The first comparison only stores the installed plugins. Later an installed, an updated and a removed plugin
     * are each written once and found under plugins (AK2).
     */
    public function test_plugins(): void {
        $this->assertSame(0, changelog::detect_plugin_changes());
        $current = changelog::installed_versions();
        $this->assertSame($current, json_decode(get_config('local_ltqaudit', changelog::SNAPSHOT), true));
        $this->assertArrayHasKey('core', $current);
        $this->assertArrayHasKey('local_ltqaudit', $current);
        $this->assertSame(0, changelog::detect_plugin_changes());
        $this->assertSame([], $this->items(changelog::KIND_PLUGIN));

        // The state known so far: local_ltqconsole missing, the own plugin older, one plugin more.
        $known = $current;
        unset($known['local_ltqconsole']);
        $known['local_ltqaudit'] = '2026121800';
        // An update of the core that only changes the decimals is an update (QA-AU0.3.0-003).
        $known['core'] = explode('.', $current['core'])[0] . '.995';
        $known['local_gone'] = '2026010100';
        set_config(changelog::SNAPSHOT, json_encode($known), 'local_ltqaudit');

        $this->assertSame(4, changelog::detect_plugin_changes());
        $items = array_column($this->items(changelog::KIND_PLUGIN), null, 'subject');
        $this->assertCount(4, $items);
        $this->assertSame($known['core'], $items['core']['old']);
        $this->assertSame($current['core'], $items['core']['new']);
        $this->assertIsString($current['core']);
        $this->assertSame('(not installed)', $items['local_ltqconsole']['old']);
        $this->assertSame((string) $current['local_ltqconsole'], $items['local_ltqconsole']['new']);
        $this->assertSame('2026121800', $items['local_ltqaudit']['old']);
        $this->assertSame((string) $current['local_ltqaudit'], $items['local_ltqaudit']['new']);
        $this->assertSame('2026010100', $items['local_gone']['old']);
        $this->assertSame('(not installed)', $items['local_gone']['new']);
        $this->assertSame('Plugins', $items['local_gone']['kind']);
        $this->assertSame('none', $items['local_gone']['person']);

        $this->assertCount(1, $this->entries(catalogue::PLUGIN_INSTALLED));
        $this->assertCount(2, $this->entries(catalogue::PLUGIN_UPDATED));
        $this->assertCount(1, $this->entries(catalogue::PLUGIN_REMOVED));
        $this->assertSame(catalogue::CONFIG, $this->entries(catalogue::PLUGIN_REMOVED)[0]->category);
        $this->assertEquals(0, $this->entries(catalogue::PLUGIN_REMOVED)[0]->actorid);
        $this->assertSame('Plugin removed', report::event_label(catalogue::PLUGIN_REMOVED));

        $this->assertSame(0, changelog::detect_plugin_changes());
        $this->assertCount(4, $this->items(changelog::KIND_PLUGIN));
    }

    /**
     * The scheduled task runs the comparison.
     */
    public function test_task(): void {
        changelog::detect_plugin_changes();
        $known = changelog::installed_versions();
        $known['local_gone'] = 2026010100;
        set_config(changelog::SNAPSHOT, json_encode($known), 'local_ltqaudit');

        $task = new \local_ltqaudit\task\detect_plugin_changes();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $this->assertStringContainsString('1 plugin changes', $output);
        $this->assertCount(1, $this->entries(catalogue::PLUGIN_REMOVED));
        $this->assertNotFalse(\core\task\manager::get_scheduled_task(\local_ltqaudit\task\detect_plugin_changes::class));
    }

    /**
     * With the feature switched off nothing is compared and nothing is stored.
     */
    public function test_plugins_with_the_feature_switched_off(): void {
        compat::override_for_testing(['feature' => false, 'origin' => 'web']);
        $this->assertSame(0, changelog::detect_plugin_changes());
        $this->assertFalse(get_config('local_ltqaudit', changelog::SNAPSHOT));
        $this->assertSame([], $this->entries(catalogue::PLUGIN_INSTALLED));
    }

    /**
     * The change log contains changes of the configuration only, and the filter narrows them to one kind.
     */
    public function test_kinds(): void {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $context = \context_system::instance();
        $this->clear_log();
        // Not part of the change log: a role assignment and a sign-in.
        role_assign($roleid, $user->id, $context->id);
        \core\event\user_loggedin::create(['userid' => $user->id, 'objectid' => $user->id,
            'other' => ['username' => $user->username]])->trigger();
        add_to_config_log('forcelogin', '0', '1', null);
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, $context->id);
        \local_ltqconsole\api\features::set_state(compat::FEATURE, $context, true);

        $this->assertCount(3, $this->items());
        $this->assertCount(3, $this->items('doesnotexist'));
        $this->assertCount(1, $this->items(changelog::KIND_SETTING));
        $this->assertCount(1, $this->items(changelog::KIND_ROLE));
        $this->assertCount(1, $this->items(changelog::KIND_FEATURE));
        $this->assertCount(0, $this->items(changelog::KIND_PLUGIN));
        [$total, $records] = changelog::search('', 1, 1);
        $this->assertSame(3, $total);
        $this->assertCount(1, $records);

        $this->assertSame(changelog::KIND_SETTING, changelog::kind('\core\event\config_log_created'));
        $this->assertSame(changelog::KIND_PLUGIN, changelog::kind(catalogue::PLUGIN_UPDATED));
        $this->assertNull(changelog::kind('\core\event\role_assigned'));
        $this->assertNull(changelog::kind('\core\event\user_loggedin'));
    }

    /**
     * The other filters of the security log still work together with the new filter by event names.
     */
    public function test_filter_by_event_names(): void {
        add_to_config_log('forcelogin', '0', '1', null);
        add_to_config_log('maxusers', '1', '2', 'local_example');
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, \context_system::instance()->id);

        $this->assertSame(2, seclog::count(['eventnames' => ['\core\event\config_log_created']]));
        $this->assertSame(0, seclog::count(['eventnames' => ['\core\event\config_log_created'],
            'category' => catalogue::ROLE]));
        $this->assertSame(3, seclog::count(['eventnames' => ['\core\event\config_log_created',
            '\core\event\capability_assigned']]));
        $this->assertGreaterThanOrEqual(3, seclog::count(['eventnames' => []]));
    }
}
