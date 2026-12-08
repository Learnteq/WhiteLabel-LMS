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

use local_ltqsso\tests\sso_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/sso_testcase.php');

/**
 * Tests of the SAML 2.0 branch with and without the third party plugin auth_saml2 (simulated by feature detection).
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(saml::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqsso\form\saml_form::class)]
final class saml_test extends sso_testcase {
    /**
     * Form data of the SAML step.
     *
     * @param array $overrides Values to change.
     * @return \stdClass
     */
    private static function saml_data(array $overrides = []): \stdClass {
        return (object) array_merge([
            'name' => 'University account',
            'idpmetadata' => 'https://idp.example.org/idp/shibboleth',
            'spentityid' => '',
            'mdlattr' => 'username',
            'autocreate' => 1,
            'wantassertionssigned' => 1,
            'claim_firstname' => 'urn:oid:2.5.4.42',
            'claim_lastname' => 'urn:oid:2.5.4.4',
            'claim_email' => 'urn:oid:0.9.2342.19200300.100.1.3',
            'claim_username' => 'urn:oid:1.3.6.1.4.1.5923.1.1.1.6',
            'claim_department' => 'urn:oid:2.5.4.11',
            'claim_manager' => '',
            'managerfield' => '',
        ], $overrides);
    }

    /**
     * Without auth_saml2 the detection says so, the status is inactive and saving fails with a clear error, without
     * changing anything.
     */
    public function test_without_saml2(): void {
        $this->setAdminUser();
        compat::override_for_testing(['feature' => true, 'saml2' => false]);
        $this->assertFalse(compat::saml2_available());
        $this->assertFalse(status::saml_active());
        try {
            saml::save(self::saml_data());
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_saml2missing', $e->errorcode);
        }
        $this->assertFalse(get_config('auth_saml2', 'idpmetadata'));
        $this->assertNull(login_settings::get_backup());
        // In the test installation auth_saml2 is not installed: the real detection agrees.
        compat::override_for_testing(['feature' => true]);
        $this->assertFalse(compat::saml2_available());
    }

    /**
     * With auth_saml2 and settings outside of the admin tree the values go through set_config; the plugin is enabled.
     */
    public function test_with_saml2_config(): void {
        $this->setAdminUser();
        $managerfield = $this->create_profile_field();
        compat::override_for_testing(['feature' => true, 'saml2' => true, 'saml2settings' => []]);
        $sink = $this->redirectEvents();
        $errors = saml::save(self::saml_data(['claim_manager' => 'urn:oid:0.9.2342.19200300.100.1.10',
            'managerfield' => $managerfield, 'spentityid' => 'https://lms.example.org/sp']));
        $events = $sink->get_events();
        $sink->close();
        // The core reports the simulated plugin as missing while it cleans up sessions; that is expected here.
        $this->resetDebugging();
        $this->assertSame([], $errors);
        $config = get_config('auth_saml2');
        $this->assertSame('https://idp.example.org/idp/shibboleth', $config->idpmetadata);
        $this->assertSame('University account', $config->idpdefaultname);
        $this->assertSame('urn:oid:1.3.6.1.4.1.5923.1.1.1.6', $config->idpattr);
        $this->assertSame('username', $config->mdlattr);
        $this->assertSame('1', $config->wantassertionssigned);
        $this->assertSame('https://lms.example.org/sp', $config->spentityid);
        $this->assertSame('urn:oid:2.5.4.42', $config->field_map_firstname);
        $this->assertSame('onlogin', $config->field_updatelocal_firstname);
        $this->assertSame('urn:oid:0.9.2342.19200300.100.1.10', $config->{'field_map_' . $managerfield});
        $this->assertTrue(status::auth_enabled('saml2'));
        $this->assertTrue(status::saml_active());
        $own = array_values(array_filter($events, fn($event) => $event instanceof \local_ltqsso\event\configuration_updated));
        $this->assertCount(1, $own);
        $this->assertSame(['area' => 'saml', 'protocol' => 'saml'], $own[0]->other);

        $values = saml::get_values();
        $this->assertSame('University account', $values['name']);
        $this->assertSame($managerfield, $values['managerfield']);
        $this->assertSame('urn:oid:2.5.4.42', $values['claim_firstname']);
    }

    /**
     * Values pass through the admin settings of auth_saml2 when they exist; a rejected value is reported and the
     * plugin stays disabled.
     */
    public function test_with_saml2_admin_settings(): void {
        $this->setAdminUser();
        $accepted = new class {
            /** @var string Plugin of the setting. */
            public $plugin = 'auth_saml2';
            /** @var array Written values. */
            public $written = [];

            /**
             * Current value.
             *
             * @return string
             */
            public function get_setting() {
                return '';
            }

            /**
             * Write a value.
             *
             * @param string $value Value.
             * @return string
             */
            public function write_setting($value) {
                $this->written[] = $value;
                return '';
            }
        };
        $rejected = new class {
            /** @var string Plugin of the setting. */
            public $plugin = 'auth_saml2';

            /**
             * Current value.
             *
             * @return string
             */
            public function get_setting() {
                return '';
            }

            /**
             * Reject every value.
             *
             * @param string $value Value.
             * @return string
             */
            public function write_setting($value) {
                return '<b>Metadata "idp" could not be loaded</b>';
            }
        };
        compat::override_for_testing(['feature' => true, 'saml2' => true,
            'saml2settings' => ['idpdefaultname' => $accepted, 'idpmetadata' => $rejected]]);
        $errors = saml::save(self::saml_data());
        $this->assertSame(['University account'], $accepted->written);
        $this->assertArrayHasKey('idpmetadata', $errors);
        // Plain text without tags, not escaped yet: the page escapes it once (QA-S0.1.0-F-007).
        $this->assertSame('Metadata "idp" could not be loaded', $errors['idpmetadata']);
        $this->assertFalse(status::auth_enabled('saml2'));
    }

    /**
     * The values contain the mapping for empty claims as "on creation" and only allowed matching fields.
     */
    public function test_build_values(): void {
        $values = saml::build_values(self::saml_data(['claim_department' => '', 'mdlattr' => 'auth', 'autocreate' => 0]));
        $this->assertSame('', $values['field_map_department']);
        $this->assertSame('oncreate', $values['field_updatelocal_department']);
        $this->assertSame('username', $values['mdlattr']);
        $this->assertSame('0', $values['autocreate']);
        $this->assertArrayNotHasKey('spentityid', $values);
        $this->assertStringEndsWith('/auth/saml2/sp/metadata.php', saml::sp_metadata_url()->out(false));
    }

    /**
     * An existing configuration of auth_saml2 is backed up before the assistant writes it, the form asks before it
     * replaces it, and the rollback restores it, including settings that were not set before (QA-S0.1.0-S-004).
     */
    public function test_backup_and_rollback(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $this->setAdminUser();
        compat::override_for_testing(['feature' => true, 'saml2' => true, 'saml2settings' => []]);
        set_config('idpmetadata', 'https://old.example.org/metadata', 'auth_saml2');
        set_config('idpdefaultname', 'Old login', 'auth_saml2');
        set_config('mdlattr', 'email', 'auth_saml2');
        set_config('field_map_firstname', 'givenName', 'auth_saml2');
        set_config('field_updatelocal_firstname', 'oncreate', 'auth_saml2');
        $this->assertTrue(saml::has_foreign_configuration());

        $url = new \moodle_url('/local/ltqsso/index.php');
        $form = new \local_ltqsso\form\saml_form($url, ['template' => 'shibboleth', 'foreignconfig' => true]);
        $data = (array) self::saml_data(['template' => 'shibboleth', 'protocol' => 'saml']);
        $this->assertArrayHasKey('overwritesaml', $form->validation($data, []));
        $data['overwritesaml'] = 1;
        $this->assertArrayNotHasKey('overwritesaml', $form->validation($data, []));

        // The summary warns while auth_saml2 finds accounts by e-mail address.
        wizard::set_template('shibboleth');
        $texts = array_column(wizard::summary()['warnings'], 'text');
        $this->assertContains(get_string('summary_warn_samlemail', 'local_ltqsso'), $texts);

        $this->assertSame([], saml::save(self::saml_data()));
        $this->assertFalse(saml::has_foreign_configuration());
        $this->assertSame('https://idp.example.org/idp/shibboleth', get_config('auth_saml2', 'idpmetadata'));
        $this->assertSame('username', get_config('auth_saml2', 'mdlattr'));
        $this->assertNotContains(
            get_string('summary_warn_samlemail', 'local_ltqsso'),
            array_column(wizard::summary()['warnings'], 'text')
        );
        // A second save keeps the first backup.
        $this->assertSame([], saml::save(self::saml_data(['name' => 'Second', 'spentityid' => 'https://lms.example.org/sp'])));
        $backup = saml::get_backup();
        $this->assertSame('Old login', $backup['idpdefaultname']);
        $this->assertNull($backup['spentityid']);
        $this->assertStringNotContainsString('BEGIN', json_encode($backup));

        $this->assertTrue(login_settings::rollback());
        $this->resetDebugging();
        $this->assertSame('https://old.example.org/metadata', get_config('auth_saml2', 'idpmetadata'));
        $this->assertSame('Old login', get_config('auth_saml2', 'idpdefaultname'));
        $this->assertSame('email', get_config('auth_saml2', 'mdlattr'));
        $this->assertSame('givenName', get_config('auth_saml2', 'field_map_firstname'));
        $this->assertSame('oncreate', get_config('auth_saml2', 'field_updatelocal_firstname'));
        $this->assertFalse(get_config('auth_saml2', 'spentityid'));
        $this->assertFalse(get_config('auth_saml2', 'idpattr'));
        $this->assertNull(saml::get_backup());
        $this->assertFalse(status::auth_enabled('saml2'));
    }
}
