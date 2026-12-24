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
 * Admin settings and pages of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('root', new admin_externalpage(
        'local_ltqconsole_setup',
        new lang_string('setup', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/setup.php'),
        'moodle/site:config',
    ));
}
if ($hassiteconfig || has_capability('local/ltqconsole:view', context_system::instance())) {
    $ADMIN->add('root', new admin_category('local_ltqconsole', new lang_string('console', 'local_ltqconsole')));
    $ADMIN->add('local_ltqconsole', new admin_externalpage(
        'local_ltqconsole_features',
        new lang_string('featureflags', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/index.php'),
        'local/ltqconsole:view',
    ));
    $ADMIN->add('local_ltqconsole', new admin_externalpage(
        'local_ltqconsole_search',
        new lang_string('search', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/search.php'),
        'local/ltqconsole:view',
    ));
    $ADMIN->add('local_ltqconsole', new admin_externalpage(
        'local_ltqconsole_areas',
        new lang_string('areas', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/areas.php'),
        'local/ltqconsole:view',
    ));
    $ADMIN->add('local_ltqconsole', new admin_externalpage(
        'local_ltqconsole_approvals',
        new lang_string('approvals', 'local_ltqconsole'),
        new moodle_url('/local/ltqconsole/approvals.php'),
        'local/ltqconsole:approve',
    ));
}
