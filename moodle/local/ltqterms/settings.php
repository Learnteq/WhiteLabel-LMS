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
 * Administration page of local_ltqterms.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Without the feature the page is missing from the administration.
if (\local_ltqterms\local\compat::feature_enabled(\local_ltqterms\local\hook_callbacks::FEATURE)) {
    $ADMIN->add('language', new admin_externalpage(
        'local_ltqterms',
        new lang_string('pluginname', 'local_ltqterms'),
        new moodle_url('/local/ltqterms/index.php'),
        'local/ltqterms:manage'
    ));
}
