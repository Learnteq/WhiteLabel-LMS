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
 * Installation of local_ltqassessment.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create the three shared rubric templates (US-E06-003 AK3) and the default presets of the instance.
 *
 * @return bool
 */
function xmldb_local_ltqassessment_install() {
    // Names and texts in the default language of the site, also when an administrator with another language
    // upgrades the site in the browser.
    \local_ltqassessment\local\site_language::call(function (): void {
        $templates = \local_ltqassessment\local\presets\rubric_templates::install();
        \local_ltqassessment\local\presets\repository::install_defaults($templates);
    });
    return true;
}
