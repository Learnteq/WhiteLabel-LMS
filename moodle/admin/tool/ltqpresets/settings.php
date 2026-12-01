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
 * Admin pages of tool_ltqpresets.
 *
 * The page sits directly under Site administration. The control console of the suite has no extension point for
 * links or tiles yet, and its admin category is loaded after the admin tools, so the page is not placed there.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Presets change site wide configuration: the page exists only for people who may configure the site.
if ($hassiteconfig) {
    $ADMIN->add('root', new admin_externalpage(
        'tool_ltqpresets',
        new lang_string('pluginname', 'tool_ltqpresets'),
        new moodle_url('/admin/tool/ltqpresets/index.php'),
        'tool/ltqpresets:manage',
    ));
}
