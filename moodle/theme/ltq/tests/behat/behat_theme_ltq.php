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
 * Behat steps of theme_ltq.
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps of theme_ltq.
 *
 * @package    theme_ltq
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_theme_ltq extends behat_base {
    /**
     * Set the colour mode preference of a user, in whichever layer this Moodle version uses.
     *
     * @Given /^the ltq colour mode of "(?P<username_string>(?:[^"]|\\")*)" is "(?P<mode_string>light|dark|auto)"$/
     * @param string $username User name.
     * @param string $mode Colour mode.
     */
    public function the_ltq_colour_mode_of_is(string $username, string $mode): void {
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check the colour mode the page is rendered in.
     *
     * @Then /^the page should be shown in the ltq colour mode "(?P<mode_string>light|dark)"$/
     * @param string $mode Expected rendered mode.
     */
    public function the_page_should_be_shown_in_the_ltq_colour_mode(string $mode): void {
        $this->execute('behat_general::the_attribute_of_should_contain', ['data-bs-theme', 'html', 'css_element', $mode]);
    }

    /**
     * Check the stored colour mode preference of a user.
     *
     * @Then /^the ltq colour mode of "(?P<username_string>(?:[^"]|\\")*)" should be "(?P<mode_string>light|dark|auto)"$/
     * @param string $username User name.
     * @param string $mode Expected mode.
     */
    public function the_ltq_colour_mode_of_should_be(string $username, string $mode): void {
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $actual = \theme_ltq\local\colour_mode::get_user_mode((int) $user->id);
        if ($actual !== $mode) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "Colour mode of {$username} is " . var_export($actual, true) . ", expected {$mode}",
                $this->getSession()
            );
        }
    }

    /**
     * Skip the scenario when block_ltqnext, the source of the course header, is not installed (soft dependency).
     *
     * @Given /^the ltq course header source is available$/
     */
    public function the_ltq_course_header_source_is_available(): void {
        if (!class_exists('\block_ltqnext\local\store')) {
            throw new \Moodle\BehatExtension\Exception\SkippedException('block_ltqnext is not installed.');
        }
    }

    /**
     * Check the target size of an element: its box is at least the given number of pixels wide and high (JavaScript
     * only, US-E03-009 AK3, US-E04-002 AK3).
     *
     * @Then /^the "(?P<element>(?:[^"]|\\")*)" "(?P<selector>[^"]*)" should be at least (?P<size>\d+) pixels wide and high$/
     * @param string $element Element.
     * @param string $selectortype Selector type.
     * @param string $size Minimum width and height in pixels.
     */
    public function the_element_should_be_at_least_pixels_wide_and_high(string $element, string $selectortype, string $size): void {
        $this->require_javascript();
        $node = $this->get_selected_node($selectortype, $element);
        $xpath = json_encode($node->getXpath());
        $script = "return (function() { const node = document.evaluate({$xpath}, document, null, " .
            "XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue; const box = node.getBoundingClientRect(); " .
            "return [box.width, box.height]; })();";
        [$width, $height] = $this->evaluate_script($script);
        if ($width < (int) $size || $height < (int) $size) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "{$element} is {$width} x {$height} pixels, expected at least {$size} x {$size}",
                $this->getSession()
            );
        }
    }

    /**
     * Configure an OpenID Connect provider with a button on the login page, without network access.
     *
     * @Given /^the ltq theme identity provider "(?P<name_string>[^"]*)" is configured$/
     * @param string $name Name of the login button.
     */
    public function the_ltq_theme_identity_provider_is_configured(string $name): void {
        $base = 'https://idp.example.org/';
        $issuer = new \core\oauth2\issuer(0, (object) [
            'name' => $name,
            'loginpagename' => $name,
            'baseurl' => $base,
            'clientid' => 'lms',
            'clientsecret' => 'behat-secret-value',
            'showonloginpage' => \core\oauth2\issuer::LOGINONLY,
            'image' => '',
            'enabled' => 1,
        ]);
        $issuer->create();
        foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $endpoint) {
            (new \core\oauth2\endpoint(0, (object) [
                'issuerid' => $issuer->get('id'),
                'name' => $endpoint,
                'url' => $base . $endpoint,
            ]))->create();
        }
        \core\plugininfo\auth::enable_plugin('oauth2', 1);
    }
}
