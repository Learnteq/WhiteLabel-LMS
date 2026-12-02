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
 * Uninstallation of local_ltqtemplates.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: the flags of the control console. The tables, the files of the
 * plugin (versions and preview images), the capabilities, the external functions and the configuration are removed
 * by the core with the plugin. Courses, also courses created from templates and the source courses of the starter
 * templates, stay unchanged, because they are data of the core.
 *
 * @return bool
 */
function xmldb_local_ltqtemplates_uninstall() {
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqtemplates');
    }
    return true;
}
