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
 * Administration entry of local_ltqreports: the templates, next to the custom reports of the core.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->locate('reportbuilder')) {
    $ADMIN->add('reportbuilder', new admin_externalpage(
        'local_ltqreports_templates',
        new lang_string('templates', 'local_ltqreports'),
        new moodle_url('/local/ltqreports/index.php'),
        \local_ltqreports\local\access::CAPABILITIES,
        empty($CFG->enablecustomreports) || !\local_ltqreports\local\access::enabled()
    ));
}
