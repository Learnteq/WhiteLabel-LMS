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

namespace local_ltqsso\local;

use core\oauth2\endpoint;
use core\oauth2\issuer;
use core\oauth2\user_field_mapping;
use local_ltqsso\tests\sso_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/sso_testcase.php');

/**
 * Tests of the OpenID Connect configuration through the OAuth 2 API of the core.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(oidc::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqsso\event\configuration_updated::class)]
final class oidc_test extends sso_testcase {
    /**
     * Saving creates one issuer with the endpoints of the discovery document, the mapping of the form, no external
     * image, and enables auth_oauth2; the button is then available on the login page.
     *
     * Runs in its own process: the persistent of the core caches the allowed internal fields (with the profile
     * fields) once per process, so the new profile field must exist before the first mapping is created.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_create_issuer(): void {
        $this->setAdminUser();
        $managerfield = $this->create_profile_field();
        $this->assertFalse(status::auth_enabled('oauth2'));
        $sink = $this->redirectEvents();
        $issuer = $this->create_issuer(['claim_manager' => 'manager', 'managerfield' => $managerfield]);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame(1, issuer::count_records());
        $this->assertSame((int) $issuer->get('id'), (int) get_config('local_ltqsso', 'issuerid'));
        $this->assertSame(self::ISSUER, $issuer->get('baseurl'));
        $this->assertSame('Staff account', $issuer->get('loginpagename'));
        $this->assertEquals(issuer::LOGINONLY, $issuer->get('showonloginpage'));
        $this->assertEmpty($issuer->get('image'));
        $this->assertSame(self::ISSUER . '/protocol/openid-connect/userinfo', $issuer->get_endpoint_url('userinfo'));
        $this->assertGreaterThanOrEqual(4, endpoint::count_records(['issuerid' => $issuer->get('id')]));

        $mapping = [];
        foreach (user_field_mapping::get_records(['issuerid' => $issuer->get('id')]) as $record) {
            $mapping[$record->get('internalfield')] = $record->get('externalfield');
        }
        ksort($mapping);
        $this->assertSame([
            'department' => 'department',
            'email' => 'email',
            'firstname' => 'given_name',
            'lastname' => 'family_name',
            $managerfield => 'manager',
            'username' => 'preferred_username',
        ], $mapping);
        $read = oidc::get_mapping($issuer);
        $this->assertSame('manager', $read['manager']);
        $this->assertSame($managerfield, $read['managerfield']);

        $this->assertTrue(status::auth_enabled('oauth2'));
        $this->assertTrue(status::oidc_active());
        $this->assertTrue(status::sso_active());
        $this->assertNotNull(login_settings::get_backup());

        // The event names the area only; the secret appears nowhere in it.
        $own = array_values(array_filter($events, fn($event) => $event instanceof \local_ltqsso\event\configuration_updated));
        $this->assertCount(1, $own);
        $this->assertSame(['area' => 'oidc', 'protocol' => 'oidc'], $own[0]->other);
        foreach ($events as $event) {
            $this->assertStringNotContainsString(self::SECRET, json_encode($event->get_data()));
        }
    }

    /**
     * Updating with an empty secret keeps the stored secret; a new secret replaces it. The issuer stays one record.
     */
    public function test_update_keeps_secret(): void {
        $this->setAdminUser();
        $issuer = $this->create_issuer();
        \curl::mock_response(self::discovery());
        oidc::save(self::oidc_data(['clientsecret' => '', 'name' => 'Company account', 'claim_department' => '']));
        $issuer = new issuer($issuer->get('id'));
        $this->assertSame(self::SECRET, $issuer->get('clientsecret'));
        $this->assertSame('Company account', $issuer->get('loginpagename'));
        $this->assertSame('', oidc::get_mapping($issuer)['department']);
        $this->assertSame(1, issuer::count_records());

        \curl::mock_response(self::discovery());
        oidc::save(self::oidc_data(['clientsecret' => 'New-Secret-2']));
        $this->assertSame('New-Secret-2', (new issuer($issuer->get('id')))->get('clientsecret'));
    }

    /**
     * A failed discovery leaves no issuer behind and enables nothing; an own logo address is kept.
     */
    public function test_failed_discovery(): void {
        global $CFG;
        $this->setAdminUser();
        \curl::mock_response('');
        try {
            oidc::save(self::oidc_data());
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_discoveryfailed', $e->errorcode);
            $this->assertStringNotContainsString(self::SECRET, $e->getMessage() . $e->debuginfo);
        }
        $this->assertSame(0, issuer::count_records());
        $this->assertSame(0, user_field_mapping::count_records());
        $this->assertSame(0, endpoint::count_records());
        $this->assertFalse(status::auth_enabled('oauth2'));
        $this->assertFalse(status::sso_active());

        $issuer = $this->create_issuer(['image' => $CFG->wwwroot . '/pix/i/key.png']);
        $this->assertSame($CFG->wwwroot . '/pix/i/key.png', $issuer->get('image'));
    }

    /**
     * Only admins with moodle/site:config can save a provider; a manager cannot.
     */
    public function test_capability(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $managerrole = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrole, $user->id, \context_system::instance());
        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        oidc::save(self::oidc_data());
    }

    /**
     * The secret is written neither to the configuration log nor to the standard log.
     */
    public function test_secret_not_logged(): void {
        global $DB;
        $this->preventResetByRollback();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
        $this->setAdminUser();
        $this->create_issuer();
        login_settings::apply(login_settings::MODE_SSOONLY, true, 'Use the staff account');
        $logs = $DB->get_records('logstore_standard_log', ['component' => 'local_ltqsso']);
        $this->assertNotEmpty($logs);
        foreach ($logs as $log) {
            $this->assertStringNotContainsString(self::SECRET, json_encode($log));
        }
        foreach ($DB->get_records('config_log') as $log) {
            $this->assertStringNotContainsString(self::SECRET, (string) $log->value . (string) $log->oldvalue);
        }
        foreach ($DB->get_records('config_plugins', ['plugin' => 'local_ltqsso']) as $config) {
            $this->assertStringNotContainsString(self::SECRET, (string) $config->value);
        }
    }

    /**
     * The confirmation of new accounts and links is on by default (QA-S0.1.0-001): the form starts with it, saving
     * without the field keeps it, and switching it off needs the statement about verified e-mail addresses. Without
     * confirmation the summary always warns that existing accounts, also admins, are linked by e-mail address.
     */
    public function test_confirmation_default(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $this->setAdminUser();
        wizard::set_template('keycloak');
        $url = new \moodle_url('/local/ltqsso/index.php');
        $form = new \local_ltqsso\form\oidc_form($url, ['template' => 'keycloak', 'hassecret' => false]);
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $this->assertEquals(1, $mform->_defaultValues['requireconfirmation']);
        $this->assertEquals(0, $mform->_defaultValues['emailverified']);
        $data = (array) self::oidc_data(['template' => 'keycloak', 'protocol' => 'oidc', 'emailverified' => 0]);
        $this->assertArrayHasKey('emailverified', $form->validation($data, []));
        $data['emailverified'] = 1;
        $this->assertArrayNotHasKey('emailverified', $form->validation($data, []));
        $data['requireconfirmation'] = 1;
        $data['emailverified'] = 0;
        $this->assertArrayNotHasKey('emailverified', $form->validation($data, []));

        $record = self::oidc_data();
        unset($record->requireconfirmation);
        \curl::mock_response(self::discovery());
        $issuer = oidc::save($record);
        $this->assertEquals(1, $issuer->get('requireconfirmation'));
        $texts = array_column(wizard::summary()['warnings'], 'text');
        $this->assertNotContains(get_string('summary_warn_emaillink', 'local_ltqsso'), $texts);

        // Switched off with allowed domains: the warning still shows, because a domain does not protect own admins.
        \curl::mock_response(self::discovery());
        oidc::save(self::oidc_data(['requireconfirmation' => 0, 'emailverified' => 1, 'clientsecret' => '']));
        $this->assertSame('1', get_config('local_ltqsso', 'emailverified'));
        $texts = array_column(wizard::summary()['warnings'], 'text');
        $this->assertContains(get_string('summary_warn_emaillink', 'local_ltqsso'), $texts);
        $this->assertNotContains(get_string('summary_warn_nodomains', 'local_ltqsso'), $texts);
    }

    /**
     * Microsoft Entra ID maps the username to the stable claim sub, not to the e-mail address, and shows its hint.
     */
    public function test_entra_template(): void {
        $template = providers::get('entra');
        $this->assertSame('sub', $template['username']);
        $this->assertSame('email', $template['email']);
        $this->assertTrue(get_string_manager()->string_exists($template['note'], 'local_ltqsso'));
    }

    /**
     * A changed address needs the secret again in the form; the stored secret stays bound to the saved issuer.
     */
    public function test_secret_bound_to_address(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $this->setAdminUser();
        $url = new \moodle_url('/local/ltqsso/index.php');
        $form = new \local_ltqsso\form\oidc_form($url, ['template' => 'keycloak', 'hassecret' => true,
            'storedbaseurl' => self::ISSUER]);
        $data = (array) self::oidc_data(['template' => 'keycloak', 'protocol' => 'oidc', 'clientsecret' => '',
            'requireconfirmation' => 1]);
        $this->assertArrayNotHasKey('clientsecret', $form->validation($data, []));
        $data['baseurl'] = 'https://attacker.example.net';
        $this->assertArrayHasKey('clientsecret', $form->validation($data, []));
        $data['clientsecret'] = 'typed-again';
        $this->assertArrayNotHasKey('clientsecret', $form->validation($data, []));

        $this->assertSame(['secret' => '', 'tokenendpoint' => ''], oidc::stored_secret_for(self::ISSUER, 'lms'));
        $this->create_issuer();
        $stored = oidc::stored_secret_for(self::ISSUER . '/.well-known/openid-configuration', 'lms');
        $this->assertSame(self::SECRET, $stored['secret']);
        $this->assertSame(self::ISSUER . '/protocol/openid-connect/token', $stored['tokenendpoint']);
        $this->assertSame('', oidc::stored_secret_for('https://attacker.example.net', 'lms')['secret']);
        $this->assertSame('', oidc::stored_secret_for(self::ISSUER, 'other')['secret']);
    }

    /**
     * A failed discovery while changing a saved provider leaves fields, endpoints and mapping as they were, so that
     * the login keeps working (QA-S0.1.0-F-001).
     */
    public function test_failed_discovery_on_update(): void {
        $this->setAdminUser();
        $issuer = $this->create_issuer();
        $endpoints = fn() => array_values(array_map(
            fn($item) => $item->get('name') . '=' . $item->get('url'),
            endpoint::get_records(['issuerid' => $issuer->get('id')], 'name')
        ));
        $before = $endpoints();
        $mappingbefore = oidc::get_mapping($issuer);
        $this->assertTrue(status::oidc_active());

        \curl::mock_response('');
        try {
            oidc::save(self::oidc_data(['baseurl' => 'https://new.example.org', 'clientid' => 'changed',
                'clientsecret' => 'Other-Secret', 'claim_department' => '']));
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_discoveryfailed', $e->errorcode);
        }
        $issuer = new issuer($issuer->get('id'));
        $this->assertSame(self::ISSUER, $issuer->get('baseurl'));
        $this->assertSame('lms', $issuer->get('clientid'));
        $this->assertSame(self::SECRET, $issuer->get('clientsecret'));
        $this->assertSame($before, $endpoints());
        $this->assertSame($mappingbefore, oidc::get_mapping($issuer));
        $this->assertTrue(status::oidc_active());
    }
}
