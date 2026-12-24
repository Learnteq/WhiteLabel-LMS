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

namespace theme_ltq\local;

use theme_ltq\output\core_renderer;

/**
 * Tests of single sign-on on the login page (US-E01-002 AK1 and AK4).
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sso_login::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class sso_login_test extends \advanced_testcase {
    /**
     * HTML of the login page with one identity provider.
     *
     * @return string
     */
    private function login_page(): string {
        global $OUTPUT;

        $page = new \moodle_page();
        $page->set_url('/login/index.php');
        $page->set_context(\context_system::instance());
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        // Moodle 5.1 and 5.2 pass the global renderer to the language menu of the login page.
        $OUTPUT = $renderer;
        $form = new \core_auth\output\login([]);
        $form->identityproviders = [[
            'url' => new \moodle_url('/auth/oauth2/login.php', ['id' => 1]),
            'name' => 'Staff account',
            'iconurl' => '',
        ]];
        return $renderer->render($form);
    }

    /**
     * The button of the provider comes once and before the local login form (AK1).
     */
    public function test_providers_above_the_form(): void {
        $this->resetAfterTest();
        $html = $this->login_page();
        $this->assertSame(1, substr_count($html, 'Staff account'));
        $this->assertLessThan(strpos($html, '<form class="login-form"'), strpos($html, 'Staff account'));
    }

    /**
     * Without local login form the output of the core stays: the button is there, the form is not.
     */
    public function test_single_sign_on_only(): void {
        $this->resetAfterTest();
        set_config('showloginform', 0);
        $html = $this->login_page();
        $this->assertSame(1, substr_count($html, 'Staff account'));
        $this->assertStringNotContainsString('<form class="login-form"', $html);
    }

    /**
     * Only the failed token request of the OAuth 2 login gets the message, with the contact only if it is public.
     */
    public function test_outage_message(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $issuer = new \core\oauth2\issuer(0, (object) [
            'name' => 'R&D account',
            'loginpagename' => 'R&D account',
            'baseurl' => 'https://idp.example.org/',
            'clientid' => 'lms',
            'clientsecret' => 'test-secret-value',
            'image' => '',
        ]);
        $issuer->create();
        $id = (int) $issuer->get('id');
        $_GET['id'] = $id;
        set_config('supportemail', 'help@example.com');
        set_config('supportpage', '');
        set_config('supportavailability', CONTACT_SUPPORT_AUTHENTICATED);
        $code = 'oauth2upgradetokenerror';

        $message = sso_login::outage_message(sso_login::OAUTH2_SCRIPT, $code);
        // Plain text, not escaped a second time.
        $this->assertStringContainsString('R&D account', $message);
        $this->assertStringContainsString(get_string('ssocontactfallback', 'theme_ltq'), $message);
        $this->assertStringNotContainsString('help@example.com', $message);

        set_config('supportavailability', CONTACT_SUPPORT_ANYONE);
        $this->assertStringContainsString(
            'help@example.com',
            sso_login::outage_message(sso_login::OAUTH2_SCRIPT, $code)
        );

        $this->assertNull(sso_login::outage_message('/login/index.php', $code));
        $this->assertNull(sso_login::outage_message(sso_login::OAUTH2_SCRIPT, 'invalidsesskey'));
        $_GET['id'] = $id + 1;
        $this->assertNull(sso_login::outage_message(sso_login::OAUTH2_SCRIPT, $code));
    }

    /**
     * Every other error page ignores the parameter id, also when a request sends it as array.
     */
    public function test_outage_message_ignores_array_id(): void {
        $this->resetAfterTest();
        $_GET['id'] = ['1'];
        $this->assertNull(sso_login::outage_message('/login/index.php', 'oauth2upgradetokenerror'));
        $this->assertNull(sso_login::outage_message(sso_login::OAUTH2_SCRIPT, 'invalidsesskey'));
    }
}
