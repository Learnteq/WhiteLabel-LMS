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

namespace local_ltqtemplates\task;

/**
 * Ad-hoc task that creates the starter templates after the installation (US-E05-002 AK3).
 *
 * The core does not allow building courses during an installation or upgrade (get_fast_modinfo() refuses to run), so
 * the installation queues this task. The library offers to run it at once, and the command line script
 * cli/install_starters.php runs it during the provisioning of an instance.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class install_starters extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_installstarters', 'local_ltqtemplates');
    }

    /**
     * Create the missing starter templates.
     *
     * @return void
     */
    public function execute() {
        $templates = \local_ltqtemplates\local\starter\installer::install();
        mtrace(count($templates) . ' starter templates available.');
    }
}
