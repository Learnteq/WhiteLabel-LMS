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
 * Installation of local_ltqtemplates.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Queue the creation of the five starter templates (US-E05-002 AK3).
 *
 * The core does not allow building courses during an installation (get_fast_modinfo() refuses to run during an
 * upgrade), so an ad-hoc task creates them with the course API and the Backup API of the core at the next cron run.
 * The library offers to create them at once, and cli/install_starters.php does it during the provisioning.
 *
 * The test environments of PHPUnit and Behat skip this step, so that the courses of the starter templates do not
 * appear in the tests of other components; the tests of this plugin call the installer themselves.
 *
 * @return bool
 */
function xmldb_local_ltqtemplates_install() {
    if (\local_ltqtemplates\local\starter\installer::is_test_installation()) {
        return true;
    }
    set_config('starterspending', 1, 'local_ltqtemplates');
    \core\task\manager::queue_adhoc_task(new \local_ltqtemplates\task\install_starters(), true);
    return true;
}
