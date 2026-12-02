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
 * Steps of factor_ltqrecovery.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of factor_ltqrecovery: page of the codes, feature flag, theme_ltq and reading a displayed code.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_factor_ltqrecovery extends behat_base {
    /** @var string Code read from the one-time display. */
    protected static string $rememberedcode = '';

    /**
     * Pages without an instance: Codes.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        if (strtolower($page) === 'codes') {
            return new moodle_url('/admin/tool/mfa/factor/ltqrecovery/codes.php');
        }
        throw new Exception('Unrecognised factor_ltqrecovery page "' . $page . '".');
    }

    /**
     * Switch the feature key of the factor on or off.
     *
     * @Given /^the ltq recovery feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_recovery_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('factor_ltqrecovery', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq recovery site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_recovery_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check the number of codes in the one-time display.
     *
     * @Then /^the ltq recovery code list should contain "(?P<count_number>\d+)" codes$/
     * @param int $count Expected number.
     */
    public function the_ltq_recovery_code_list_should_contain_codes(int $count): void {
        $codes = $this->find_all('css', '#factor-ltqrecovery-codes [data-code]');
        if (count($codes) !== $count) {
            throw new ExpectationException('The list shows ' . count($codes) . " codes instead of {$count}.", $this->getSession());
        }
        foreach ($codes as $code) {
            if (!preg_match('/^[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $code->getText())) {
                throw new ExpectationException('Unexpected code format: ' . $code->getText(), $this->getSession());
            }
        }
    }

    /**
     * Remember one code of the one-time display for a later sign-in.
     *
     * @Given /^I remember the ltq recovery code number "(?P<number_number>\d+)"$/
     * @param int $number Position in the list, starting with 1.
     */
    public function i_remember_the_ltq_recovery_code_number(int $number): void {
        $codes = $this->find_all('css', '#factor-ltqrecovery-codes [data-code]');
        if (!isset($codes[$number - 1])) {
            throw new ExpectationException("There is no code number {$number}.", $this->getSession());
        }
        self::$rememberedcode = $codes[$number - 1]->getAttribute('data-code');
    }

    /**
     * Enter the remembered code into a field.
     *
     * @When /^I set the field "(?P<field_string>[^"]*)" to the remembered ltq recovery code$/
     * @param string $field Label of the field.
     */
    public function i_set_the_field_to_the_remembered_ltq_recovery_code(string $field): void {
        if (self::$rememberedcode === '') {
            throw new ExpectationException('No code was remembered.', $this->getSession());
        }
        $this->execute('behat_forms::i_set_the_field_to', [$field, self::$rememberedcode]);
    }
}
