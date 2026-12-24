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
 * Settings of the site administration ordered by task and level of detail (US-E14-003).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqconsole\local\settings_areas;

$area = optional_param('area', settings_areas::DEFAULT_AREA, PARAM_ALPHA);
$tier = optional_param('tier', '', PARAM_ALPHA);
$url = new moodle_url('/local/ltqconsole/areas.php', ['area' => $area]);

require_login(null, false);
require_capability('local/ltqconsole:view', context_system::instance());
admin_externalpage_setup('local_ltqconsole_areas', '', null, $url);

if ($tier !== '') {
    // The level of detail is a preference of the person and is kept beyond the session (US-E14-003 AK2).
    require_sesskey();
    settings_areas::set_tier($tier);
    redirect($url);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('areas', 'local_ltqconsole'));
echo $OUTPUT->render_from_template('local_ltqconsole/settings_areas', settings_areas::view($area, settings_areas::tier()));
echo $OUTPUT->footer();
