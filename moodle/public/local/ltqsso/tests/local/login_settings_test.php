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
 * Tests of the login page settings, the backup, the rollback and the emergency access.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(login_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqsso\event\configuration_rolled_back::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqsso\output\emergency_login::class)]
final class login_settings_test extends sso_testcase {
    /**
     * The backup keeps the values from before the first change, also after later changes.
     */
    public function test_backup_first_state(): void {
        set_config('auth', 'email');
        set_config('auth_instructions', 'Old text');
        unset_config('showloginform');
        $this->assertTrue(login_settings::ensure_backup());
        set_config('auth', 'email,oauth2');
        $this->assertFalse(login_settings::ensure_backup());
        $backup = login_settings::get_backup();
        $this->assertSame(
            ['auth' => 'email', 'showloginform' => null, 'auth_instructions' => 'Old text'],
            $backup['values']
        );
        set_config('backup', 'not json', 'local_ltqsso');
        $this->assertNull(login_settings::get_backup());
    }

    /**
     * "Only single sign-on" needs an active provider; otherwise nothing changes.
     */
    public function test_ssoonly_needs_provider(): void {
        $this->setAdminUser();
        try {
            login_settings::apply(login_settings::MODE_SSOONLY, true);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_nosso', $e->errorcode);
        }
        $this->assertSame(login_settings::MODE_BOTH, login_settings::get_mode());
        $this->assertNull(login_settings::get_backup());
    }

    /**
     * Apply the login page, then roll back: authentication plugins, login form and instructions return, the issuer is
     * disabled, the backup is removed and an event without values is triggered. Accounts stay.
     */
    public function test_apply_and_rollback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        set_config('auth', 'email');
        set_config('auth_instructions', '');
        $issuer = $this->create_issuer();
        $user = $this->getDataGenerator()->create_user(['auth' => 'oauth2']);
        login_settings::apply(login_settings::MODE_SSOONLY, true, 'Use the staff account');
        $this->assertSame(login_settings::MODE_SSOONLY, login_settings::get_mode());
        $this->assertSame('0', get_config('core', 'showloginform'));
        $this->assertSame('Use the staff account', $CFG->auth_instructions);
        $this->assertSame('email,oauth2', $CFG->auth);
        $this->assertTrue($DB->record_exists_select(
            'config_log',
            'name = :name AND ' . $DB->sql_compare_text('value') . ' = :value',
            ['name' => 'showloginform', 'value' => '0']
        ));

        $sink = $this->redirectEvents();
        $this->assertTrue(login_settings::rollback());
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame('email', $CFG->auth);
        $this->assertSame('1', get_config('core', 'showloginform'));
        $this->assertSame('', $CFG->auth_instructions);
        $this->assertSame(login_settings::MODE_BOTH, login_settings::get_mode());
        $this->assertEquals(0, (new \core\oauth2\issuer($issuer->get('id')))->get('enabled'));
        $this->assertFalse(status::sso_active());
        $this->assertNull(login_settings::get_backup());
        $this->assertTrue($DB->record_exists('user', ['id' => $user->id, 'deleted' => 0]));
        $rolledback = array_values(array_filter(
            $events,
            fn($event) => $event instanceof \local_ltqsso\event\configuration_rolled_back
        ));
        $this->assertCount(1, $rolledback);
        $this->assertSame(['backuptime'], array_keys($rolledback[0]->other));
        $this->assertFalse(login_settings::rollback());

        // The assistant can run again: saving enables the issuer again.
        \curl::mock_response(self::discovery());
        oidc::save(self::oidc_data(['clientsecret' => '']));
        $this->assertTrue(status::oidc_active());
    }

    /**
     * A previous value of showloginform that was not set is removed again by the rollback.
     */
    public function test_rollback_unset_value(): void {
        $this->setAdminUser();
        unset_config('showloginform');
        $this->create_issuer();
        login_settings::apply(login_settings::MODE_SSOONLY, false);
        $this->assertFalse(login_settings::emergency_enabled());
        login_settings::rollback();
        $this->assertFalse(get_config('core', 'showloginform'));
    }

    /**
     * The emergency access is on by default; the uninstallation shows the login form again if only single sign-on
     * was active, and leaves it alone otherwise.
     */
    public function test_emergency_and_restore_login_form(): void {
        $this->setAdminUser();
        unset_config('emergencyaccess', 'local_ltqsso');
        $this->assertTrue(login_settings::emergency_enabled());
        $this->assertStringEndsWith('/local/ltqsso/emergency.php', login_settings::emergency_url()->out(false));

        login_settings::restore_login_form();
        $this->assertFalse(get_config('core', 'showloginform') === '0');

        $this->create_issuer();
        login_settings::apply(login_settings::MODE_SSOONLY, true);
        login_settings::restore_login_form();
        $this->assertSame('1', get_config('core', 'showloginform'));
    }

    /**
     * The emergency page renders the login form of the core although the core hides it.
     */
    public function test_emergency_login_form(): void {
        global $OUTPUT, $PAGE;
        set_config('showloginform', 0);
        $PAGE->set_url(login_settings::emergency_url());
        $PAGE->set_context(\context_system::instance());
        // As on the page, the core login renderable needs the initialised renderer (in 5.1 and 5.2 strictly).
        $renderer = $PAGE->get_renderer('core');
        $OUTPUT = $renderer;
        $form = new \local_ltqsso\output\emergency_login(get_enabled_auth_plugins(), '');
        $data = $form->export_for_template($renderer);
        $this->assertTrue($data->showloginform);
        $this->assertObjectHasProperty('logintoken', $data);
        $this->assertSame('core/loginform', $form->get_template_name($renderer));
        $html = $renderer->render($form);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('/login/index.php', $html);
    }
}
