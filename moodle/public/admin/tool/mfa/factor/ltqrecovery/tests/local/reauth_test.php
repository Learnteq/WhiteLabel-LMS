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

namespace factor_ltqrecovery\local;

use factor_ltqrecovery\form\generate_form;
use factor_ltqrecovery\tests\recovery_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/recovery_testcase.php');

/**
 * Tests of the renewed confirmation before codes are generated.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(reauth::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(generate_form::class)]
final class reauth_test extends recovery_testcase {
    /**
     * Accounts with a password in Moodle confirm with it; other accounts with a recent sign-in.
     */
    public function test_method(): void {
        $this->assertSame(reauth::METHOD_PASSWORD, reauth::get_method($this->user));
        $sso = $this->getDataGenerator()->create_user(['auth' => 'oauth2']);
        $this->assertSame(reauth::METHOD_RECENTLOGIN, reauth::get_method($sso));
        $sso->currentlogin = time() - 30;
        $this->assertTrue(reauth::is_login_recent($sso));
        $sso->currentlogin = time() - reauth::DEFAULT_WINDOW - 10;
        $this->assertFalse(reauth::is_login_recent($sso));
        set_config('reauthwindow', 3600, 'factor_ltqrecovery');
        $this->assertTrue(reauth::is_login_recent($sso));
    }

    /**
     * The password is checked with the function of the core; five wrong passwords block until a new sign-in.
     */
    public function test_password_and_block(): void {
        $this->assertFalse(reauth::check_password($this->user, 'wrong'));
        $this->assertTrue(reauth::check_password($this->user, 'Secret-1234!'));
        for ($i = 0; $i < reauth::MAX_FAILURES; $i++) {
            $this->assertFalse(reauth::check_password($this->user, 'wrong'));
        }
        $this->assertTrue(reauth::is_blocked());
        $this->assertFalse(reauth::check_password($this->user, 'Secret-1234!'));
    }

    /**
     * A confirmation belongs to one person, is used up once and expires.
     */
    public function test_confirmation(): void {
        global $SESSION;
        $other = $this->getDataGenerator()->create_user();
        reauth::confirm($this->user);
        $this->assertFalse(reauth::is_confirmed($other));
        $this->assertTrue(reauth::consume_confirmation($this->user));
        $this->assertFalse(reauth::consume_confirmation($this->user));
        reauth::confirm($this->user);
        $SESSION->factor_ltqrecovery_confirmed['time'] = time() - reauth::CONFIRMATION_LIFETIME - 1;
        $this->assertFalse(reauth::is_confirmed($this->user));
    }

    /**
     * The form confirms only with the correct password and the current one-time token.
     */
    public function test_form(): void {
        $token = reauth::get_token();
        $this->assertSame($token, reauth::get_token());

        $data = ['password' => 'wrong', 'token' => $token];
        $form = $this->submit_form($data);
        $this->assertNull($form->get_data());
        $this->assertFalse(reauth::is_confirmed($this->user));

        $form = $this->submit_form(['password' => 'Secret-1234!', 'token' => 'invalid']);
        $this->assertNull($form->get_data());
        $this->assertFalse(reauth::is_confirmed($this->user));

        $form = $this->submit_form(['password' => 'Secret-1234!', 'token' => $token]);
        $this->assertNotNull($form->get_data());
        $this->assertTrue(reauth::is_confirmed($this->user));
        $this->assertCount(10, code_manager::regenerate($this->user));
        reauth::consume_token();

        // Sending the same form again, for example by reloading the page, does not confirm again.
        $form = $this->submit_form(['password' => 'Secret-1234!', 'token' => $token]);
        $this->assertNull($form->get_data());
        $this->assertFalse(reauth::is_confirmed($this->user));
    }

    /**
     * Accounts without a password confirm with a recent sign-in only.
     */
    public function test_form_recent_login(): void {
        $sso = $this->getDataGenerator()->create_user(['auth' => 'oauth2']);
        $sso->currentlogin = time() - reauth::DEFAULT_WINDOW - 60;
        $form = $this->submit_form(['token' => reauth::get_token()], $sso, reauth::METHOD_RECENTLOGIN);
        $this->assertNull($form->get_data());
        $sso->currentlogin = time();
        $form = $this->submit_form(['token' => reauth::get_token()], $sso, reauth::METHOD_RECENTLOGIN);
        $this->assertNotNull($form->get_data());
        $this->assertTrue(reauth::is_confirmed($sso));
    }

    /**
     * Submit the form with data.
     *
     * @param array $data Submitted values.
     * @param \stdClass|null $user Person, default the person of the test.
     * @param string $method Confirmation method.
     * @return generate_form
     */
    private function submit_form(array $data, ?\stdClass $user = null, string $method = reauth::METHOD_PASSWORD): generate_form {
        generate_form::mock_submit($data + ['submitbutton' => 'x']);
        return new generate_form(null, [
            'user' => $user ?? $this->user,
            'method' => $method,
            'regenerate' => false,
        ]);
    }
}
