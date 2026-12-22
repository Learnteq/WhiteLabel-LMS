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
 * Steps of local_ltqreports.
 *
 * @package    local_ltqreports
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps of local_ltqreports: feature flag and the pages of the plugin.
 *
 * @package    local_ltqreports
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqreports extends behat_base {
    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq report templates feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_report_templates_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('local_ltqreports', \context_system::instance(), $state === 'on');
    }

    /**
     * Convert page names to URLs for steps like 'When I am on the "local_ltqreports > [page name]" page'.
     *
     * Recognised page names are:
     * | Templates      | The report templates                |
     * | Custom reports | The custom reports page of the core |
     *
     * @param string $page Name of the page, with the component name removed.
     * @return moodle_url
     * @throws Exception With an unknown page name.
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'templates':
                return new moodle_url('/local/ltqreports/index.php');
            case 'custom reports':
                return new moodle_url('/reportbuilder/index.php');
            default:
                throw new Exception('Unrecognised local_ltqreports page "' . $page . '"');
        }
    }
}
