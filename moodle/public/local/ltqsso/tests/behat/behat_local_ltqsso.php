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

/**
 * Steps of local_ltqsso.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqsso: pages of the assistant, a configured provider without network access, the feature flag and
 * theme_ltq.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqsso extends behat_base {
    /**
     * Pages without an instance: Assistant, Emergency access.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'assistant':
                return new moodle_url('/local/ltqsso/index.php');
            case 'emergency access':
                return new moodle_url('/local/ltqsso/emergency.php');
        }
        throw new Exception('Unrecognised local_ltqsso page "' . $page . '".');
    }

    /**
     * Pages with an instance: Step (provider, connection, login, summary).
     *
     * @param string $type Page type.
     * @param string $identifier Step name.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        if (strtolower($type) === 'step') {
            return new moodle_url('/local/ltqsso/index.php', ['step' => strtolower($identifier)]);
        }
        throw new Exception('Unrecognised local_ltqsso page type "' . $type . '".');
    }

    /**
     * Configure an OpenID Connect provider as the assistant does, without network access: issuer, endpoints and
     * mapping are created directly, auth_oauth2 is enabled after the backup of the settings of the core.
     *
     * @Given /^the ltq sso provider "(?P<name_string>[^"]*)" is configured$/
     * @param string $name Name of the login button.
     */
    public function the_ltq_sso_provider_is_configured(string $name): void {
        $base = 'https://idp.example.org/realms/staff';
        $issuer = new \core\oauth2\issuer(0, (object) [
            'name' => $name,
            'loginpagename' => $name,
            'baseurl' => $base,
            'clientid' => 'lms',
            'clientsecret' => 'behat-secret-value',
            'showonloginpage' => \core\oauth2\issuer::LOGINONLY,
            'servicetype' => 'custom',
            'image' => '',
            'enabled' => 1,
            'requireconfirmation' => 1,
            'alloweddomains' => 'example.com',
        ]);
        $issuer->create();
        foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $endpoint) {
            (new \core\oauth2\endpoint(0, (object) [
                'issuerid' => $issuer->get('id'),
                'name' => $endpoint,
                'url' => $base . '/' . $endpoint,
            ]))->create();
        }
        foreach (['given_name' => 'firstname', 'family_name' => 'lastname', 'email' => 'email'] as $claim => $field) {
            (new \core\oauth2\user_field_mapping(0, (object) [
                'issuerid' => $issuer->get('id'),
                'externalfield' => $claim,
                'internalfield' => $field,
            ]))->create();
        }
        set_config('issuerid', $issuer->get('id'), 'local_ltqsso');
        \local_ltqsso\local\wizard::set_template('keycloak');
        \local_ltqsso\local\login_settings::enable_auth('oauth2');
    }

    /**
     * Switch the feature of the assistant on or off.
     *
     * @Given /^the ltq sso feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_sso_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqsso', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq sso site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_sso_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Open the assistant directly and check that the core refuses it with "Access denied". The step leaves the error
     * page afterwards, so that the check for exceptions after the step does not report the expected message.
     *
     * @Then /^opening the ltq sso assistant should be denied$/
     */
    public function opening_the_ltq_sso_assistant_should_be_denied(): void {
        $this->getSession()->visit($this->locate_path('/local/ltqsso/index.php'));
        $text = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/my/'));
        $expected = get_string('accessdenied', 'admin');
        if (strpos($text, $expected) === false) {
            throw new ExpectationException("The assistant does not show '{$expected}'.", $this->getSession());
        }
    }

    /**
     * Check the display of the manual login form in the settings of the core.
     *
     * @Then /^the ltq sso login form of the core should be (?P<state_string>shown|hidden)$/
     * @param string $state Shown or hidden.
     */
    public function the_ltq_sso_login_form_should_be(string $state): void {
        global $DB;
        // Read the database: the configuration cache of this process does not see changes of the web server.
        $value = $DB->get_field('config', 'value', ['name' => 'showloginform']);
        $shown = $value === false || (bool) $value;
        if ($shown !== ($state === 'shown')) {
            throw new ExpectationException("The login form of the core is not {$state}.", $this->getSession());
        }
    }
}
