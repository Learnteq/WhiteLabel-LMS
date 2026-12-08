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

namespace local_ltqsso;

use local_ltqsso\local\compat;
use local_ltqsso\local\hook_callbacks;
use local_ltqsso\local\login_settings;
use local_ltqsso\local\providers;
use local_ltqsso\local\status;
use local_ltqsso\local\wizard;
use local_ltqsso\tests\sso_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/sso_testcase.php');

/**
 * Tests of installation, feature flag, steps of the assistant, status of the multi-factor authentication, events and
 * uninstallation.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(wizard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(providers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqsso\event\configuration_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqsso_uninstall')]
final class lifecycle_test extends sso_testcase {
    /**
     * The installation registers the web service and the hook callback, creates no table and only the default of
     * the emergency access; the provider of the core and auth_oauth2 stay untouched.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqsso_test_connection']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqsso', array_column($callbacks, 'component'));
        $tables = array_filter($DB->get_tables(), fn($table) => str_starts_with($table, 'local_ltqsso'));
        $this->assertSame([], array_values($tables));
        $this->assertSame('1', get_config('local_ltqsso', 'emergencyaccess'));
        $this->assertFalse(get_config('local_ltqsso', 'backup'));
        $this->assertStringNotContainsString('oauth2', (string) $CFG->auth);
    }

    /**
     * The feature key is declared, on by default and only switchable for the whole site.
     */
    public function test_feature(): void {
        compat::override_for_testing(null);
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(compat::FEATURE));
        $declaration = $features::get_declaration(compat::FEATURE);
        $this->assertTrue($declaration->default);
        $this->assertSame([CONTEXT_SYSTEM], $declaration->levels);
        $this->assertTrue(compat::feature_enabled());
        $features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::feature_enabled());
    }

    /**
     * Steps of the assistant follow the state: provider, connection, login page, summary.
     */
    public function test_steps(): void {
        $this->setAdminUser();
        $this->assertSame('provider', wizard::current_step());
        $this->assertFalse(wizard::reachable('connection'));
        wizard::set_template('keycloak');
        $this->assertSame(providers::OIDC, wizard::protocol());
        $this->assertSame('connection', wizard::current_step());
        $this->assertFalse(wizard::reachable('login'));
        $stepper = wizard::stepper('connection');
        $this->assertTrue($stepper['steps'][1]['current']);
        $this->assertSame('', $stepper['steps'][1]['url']);
        $this->assertNotSame('', $stepper['steps'][0]['url']);
        $this->assertSame('', $stepper['steps'][2]['url']);

        $this->create_issuer();
        $this->assertSame('login', wizard::current_step());
        $this->assertSame('Staff account', wizard::button_name());
        login_settings::apply(login_settings::MODE_BOTH, true);
        set_config('logindone', 1, 'local_ltqsso');
        $this->assertSame('summary', wizard::current_step());

        $summary = wizard::summary();
        $this->assertTrue($summary['canrollback']);
        $values = array_column($summary['items'], 'value', 'label');
        $this->assertSame('Keycloak', $values[get_string('summary_provider', 'local_ltqsso')]);
        $this->assertSame(get_string('summary_active_yes', 'local_ltqsso'), $values[get_string('summary_active', 'local_ltqsso')]);
        $this->assertStringNotContainsString(self::SECRET, json_encode($summary));

        wizard::set_template('shibboleth');
        $this->assertSame(providers::SAML, wizard::protocol());
        $this->assertSame('connection', wizard::current_step());
        $this->expectException(\coding_exception::class);
        wizard::set_template('unknown');
    }

    /**
     * Every template names a protocol, an address example and all fields of the mapping.
     */
    public function test_templates(): void {
        foreach (providers::all() as $key => $template) {
            $this->assertContains($template['protocol'], [providers::OIDC, providers::SAML], $key);
            $this->assertNotEmpty($template['url'], $key);
            foreach (providers::FIELDS as $field) {
                $this->assertArrayHasKey($field, $template, $key);
            }
            $this->assertTrue(get_string_manager()->string_exists('template_' . $key, 'local_ltqsso'));
        }
        $this->assertTrue(providers::get('google')['domainrequired']);
        $this->assertSame('oidc', providers::get('unknown')['protocol']);
    }

    /**
     * The status of the multi-factor authentication reads only settings of the core. Privileged roles are the admins
     * and every role with the archetype manager; single sign-on as a factor is a warning (QA-S0.1.0-S-003).
     */
    public function test_mfa_status(): void {
        $status = status::mfa();
        $this->assertTrue($status['available']);
        $this->assertFalse($status['enabled']);
        $this->assertSame([false, false, false, true], array_column($status['items'], 'ok'));
        $this->assertSame([false, false, false, false], array_column($status['items'], 'warning'));

        set_config('enabled', 1, 'tool_mfa');
        set_config('enabled', 1, 'factor_totp');
        set_config('enabled', 1, 'factor_role');
        set_config('roles', 'admin', 'factor_role');
        $status = status::mfa();
        $this->assertSame([true, true, false, true], array_column($status['items'], 'ok'));

        $managers = array_keys(get_archetype_roles('manager'));
        $this->assertNotEmpty($managers);
        set_config('roles', implode(',', array_merge(['admin'], $managers)), 'factor_role');
        $this->assertSame([true, true, true, true], array_column(status::mfa()['items'], 'ok'));

        set_config('enabled', 1, 'factor_auth');
        set_config('goodauth', 'oauth2', 'factor_auth');
        $status = status::mfa();
        $this->assertSame([true, true, true, false], array_column($status['items'], 'ok'));
        $this->assertTrue($status['items'][3]['warning']);
        $this->assertSame(get_string('status_warning', 'local_ltqsso'), $status['items'][3]['state']);
        $this->assertSame(get_string('status_mfa_ssonotfactor_missing', 'local_ltqsso'), $status['items'][3]['text']);
        $this->assertStringContainsString('section=managemfa', $status['url']);

        compat::override_for_testing(['feature' => true, 'mfa' => false]);
        $this->assertFalse(status::mfa()['available']);
    }

    /**
     * With "Single sign-on only" the summary warns about self-registration, guest access and accounts other than
     * admins with a password of this site (QA-S0.1.0-F-002, QA-S0.1.0-S-006).
     */
    public function test_summary_open_ways(): void {
        global $CFG;
        $this->setAdminUser();
        wizard::set_template('keycloak');
        $this->create_issuer(['requireconfirmation' => 1]);
        set_config('registerauth', 'email');
        set_config('guestloginbutton', 1);
        $this->getDataGenerator()->create_user(['auth' => 'manual']);
        $this->getDataGenerator()->create_user(['auth' => 'manual', 'suspended' => 1]);
        $this->getDataGenerator()->create_user(['auth' => 'oauth2']);
        $this->assertSame(1, login_settings::count_manual_accounts());
        $texts = array_column(wizard::summary()['warnings'], 'text');
        $this->assertNotContains(get_string('summary_warn_selfregistration', 'local_ltqsso'), $texts);

        login_settings::apply(login_settings::MODE_SSOONLY, true);
        $texts = array_column(wizard::summary()['warnings'], 'text');
        $this->assertContains(get_string('summary_warn_selfregistration', 'local_ltqsso'), $texts);
        $this->assertContains(get_string('summary_warn_guestlogin', 'local_ltqsso'), $texts);
        $this->assertContains(get_string('summary_warn_manualaccounts', 'local_ltqsso', 1), $texts);
        $this->assertNotContains(get_string('summary_warn_emaillink', 'local_ltqsso'), $texts);
        $this->assertNotEmpty($CFG->siteadmins);
    }

    /**
     * The event accepts only area and protocol.
     */
    public function test_event_validation(): void {
        $event = \local_ltqsso\event\configuration_updated::create_for_area('login', '');
        $this->assertSame(['area' => 'login', 'protocol' => ''], $event->other);
        $this->assertSame(['area', 'protocol'], \local_ltqsso\event\configuration_updated::get_other_schema()['required']);
        $this->expectException(\coding_exception::class);
        \local_ltqsso\event\configuration_updated::create([
            'context' => \context_system::instance(),
            'other' => ['area' => 'oidc', 'protocol' => 'oidc', 'clientsecret' => 'x'],
        ]);
    }

    /**
     * The uninstallation runs the rollback of the assistant: authentication order, login form and instructions
     * return, auth_oauth2 and the issuer are disabled, the issuer stays; the flags are removed (QA-S0.1.0-F-004).
     */
    public function test_uninstall(): void {
        global $CFG, $DB;
        compat::override_for_testing(null);
        $this->setAdminUser();
        set_config('auth_instructions', 'Previous text');
        $authbefore = (string) $CFG->auth;
        $issuer = $this->create_issuer();
        login_settings::apply(login_settings::MODE_SSOONLY, true, 'Use the staff account');
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertSame('0', get_config('core', 'showloginform'));
        $this->assertTrue(status::auth_enabled('oauth2'));

        // The uninstallation runs from the command line without a logged in person.
        $this->setUser(0);
        require_once($CFG->dirroot . '/local/ltqsso/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqsso_uninstall());
        $this->assertSame('1', get_config('core', 'showloginform'));
        $this->assertSame('Previous text', get_config('core', 'auth_instructions'));
        $this->assertSame($authbefore, (string) get_config('core', 'auth'));
        $this->assertFalse(status::auth_enabled('oauth2'));
        $this->assertTrue(\core\oauth2\issuer::record_exists($issuer->get('id')));
        $this->assertEquals(0, (new \core\oauth2\issuer($issuer->get('id')))->get('enabled'));
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_flag',
            $DB->sql_like('feature', ':f'),
            ['f' => 'local_ltqsso%']
        ));
    }

    /**
     * Without a backup (login form hidden outside of the assistant) the uninstallation only shows the login form
     * again, so that the removed emergency page locks nobody out.
     */
    public function test_uninstall_without_backup(): void {
        global $CFG;
        set_config('showloginform', 0);
        require_once($CFG->dirroot . '/local/ltqsso/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqsso_uninstall());
        $this->assertSame('1', get_config('core', 'showloginform'));
    }
}
