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
 * Steps of tiny_ltqa11yhint.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of tiny_ltqa11yhint: feature keys, active rules and theme.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tiny_ltqa11yhint extends behat_base {
    /**
     * Switch a feature key of the plugin at the instance level: "check" for the check, "hint" for the automatic hint.
     *
     * @Given /^the ltq a11yhint feature "(?P<key_string>check|hint)" is switched (?P<state_string>on|off)$/
     * @param string $key Feature, check or hint.
     * @param string $state On or off.
     */
    public function the_ltq_a11yhint_feature_is_switched(string $key, string $state): void {
        $feature = $key === 'check'
            ? \tiny_ltqa11yhint\local\hook_callbacks::FEATURE
            : \tiny_ltqa11yhint\local\hook_callbacks::FEATURE_SAVEHINT;
        \local_ltqconsole\api\features::set_state($feature, \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq a11yhint site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<user_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_a11yhint_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Press the keyboard shortcut of the check (Ctrl+Shift+F9; Cmd on macOS) in an editor, as a person using the
     * keyboard does. The core step for named keys does not know the function keys.
     *
     * @When /^I press the ltq a11yhint shortcut in the TinyMCE editor "(?P<id_string>[^"]*)"$/
     * @param string $id Id of the text area of the editor, for example id_page.
     */
    public function i_press_the_ltq_a11yhint_shortcut(string $id): void {
        behat_base::require_javascript_in_session($this->getSession());
        $this->execute_script('window.tinymce.get(' . json_encode($id) . ').focus();');
        // The WebDriver null key (U+E000) releases the modifiers. It is written as a literal, because the constant has
        // different names in the WebDriver library of 5.1 and of 5.3.
        behat_base::type_keys($this->getSession(), [behat_keys::CONTROL, behat_keys::SHIFT, behat_keys::F9, "\u{E000}"]);
        $this->wait_for_pending_js();
    }

    /**
     * Check that the keyboard focus is inside an editor: the iframe of the editor is the active element of the page.
     *
     * @Then /^the focus should be in the ltq a11yhint TinyMCE editor "(?P<id_string>[^"]*)"$/
     * @param string $id Id of the text area of the editor, for example id_page.
     */
    public function the_focus_should_be_in_the_editor(string $id): void {
        behat_base::require_javascript_in_session($this->getSession());
        $script = 'return document.activeElement !== null && document.activeElement.id === ' . json_encode($id . '_ifr') . ';';
        $this->spin(function () use ($script): bool {
            return (bool) $this->evaluate_script($script);
        }, [], behat_base::get_reduced_timeout(), new \Behat\Mink\Exception\ExpectationException(
            'The focus is not in the editor.',
            $this->getSession()
        ));
    }
}
