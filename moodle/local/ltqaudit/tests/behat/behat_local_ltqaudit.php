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
 * Steps of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqaudit: pages, the feature key and theme_ltq.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqaudit extends behat_base {
    /**
     * Pages without an instance: Security log.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'security log':
                return new moodle_url('/local/ltqaudit/index.php');
            case 'data protection':
                return new moodle_url('/local/ltqaudit/dataprotection.php');
            case 'auditors':
                return new moodle_url('/local/ltqaudit/auditors.php');
            case 'change log':
                return new moodle_url('/local/ltqaudit/changes.php');
        }
        throw new Exception('Unrecognised local_ltqaudit page "' . $page . '".');
    }

    /**
     * Switch the feature key of the security log off in the control console.
     *
     * @Given /^the ltq security log is switched off$/
     * @return void
     */
    public function the_ltq_security_log_is_switched_off(): void {
        \local_ltqconsole\api\features::set_state(\local_ltqaudit\local\compat::FEATURE, \context_system::instance(), false);
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq audit site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username Person.
     * @return void
     */
    public function the_ltq_audit_site_uses_the_ltq_theme(string $mode, string $username): void {
        global $DB;
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }
}
