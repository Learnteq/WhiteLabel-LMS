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
 * Open the grading view of the first open submission of an activity (US-E02-006 AK2).
 *
 * The entries of the block link here. The first open submission is determined when the grader clicks, so that the
 * link is current even if the list comes from the cache; the page then forwards to the grading view of the activity.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_ltqgrading\local\compat;
use block_ltqgrading\local\finder;
use block_ltqgrading\local\hook_callbacks;
use block_ltqgrading\local\sources;

require_once(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid);
$PAGE->set_url(new moodle_url('/blocks/ltqgrading/open.php', ['cmid' => $cm->id]));
require_login($course, false, $cm);

$context = context_module::instance($cm->id);
if (!compat::feature_enabled(hook_callbacks::FEATURE, context_course::instance($course->id))) {
    throw new moodle_exception('featuredisabled', 'local_ltqconsole');
}
$source = sources::get($cm->modname);
if ($source === null) {
    throw new moodle_exception('nosource', 'block_ltqgrading');
}
require_capability($source->get_capability(), $context);

redirect($source->get_grading_url($cm, finder::is_restricted($cm, (int) $USER->id), (int) $USER->id));
