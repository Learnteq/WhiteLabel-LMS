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
 * Installation steps of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Mark a new site so that the setup wizard starts with the next login of an administrator (US-E14-001 AK1).
 * Only an installation that is part of the installation of Moodle itself counts (during_initial_install(), the core
 * has no administrator roles active yet). A plugin added to an existing site does not redirect anybody, the wizard is
 * reached through the site administration. Test sites are left out, their tests log in as administrator.
 *
 * @return bool
 */
function xmldb_local_ltqconsole_install() {
    $testsite = (defined('PHPUNIT_UTIL') && PHPUNIT_UTIL) || (defined('BEHAT_UTIL') && BEHAT_UTIL);
    if (!$testsite && during_initial_install()) {
        set_config('setuppending', 1, 'local_ltqconsole');
    }
    return true;
}
