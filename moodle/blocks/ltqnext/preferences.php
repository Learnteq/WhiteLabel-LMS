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
 * Store a preference of the block without JavaScript (forms of the block) and return to the page. The own target
 * date of a course (US-E08-005) is always stored this way.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_ltqnext\local\compat;
use block_ltqnext\local\goals;
use block_ltqnext\local\hook_callbacks;
use block_ltqnext\local\preferences;
use block_ltqnext\local\store;

require_once(__DIR__ . '/../../config.php');

$action = required_param('action', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '/my/', PARAM_LOCALURL);

$PAGE->set_url(new moodle_url('/blocks/ltqnext/preferences.php'));
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no preferences.');
}
require_sesskey();

if ($action === 'toggle') {
    preferences::set_collapsed(!preferences::is_collapsed());
} else if ($action === 'count') {
    preferences::set_count(required_param('count', PARAM_INT));
} else if ($action === 'target' || $action === 'removetarget') {
    $course = get_course(required_param('courseid', PARAM_INT));
    require_login($course, false);
    if (!goals::is_private_view()) {
        throw new moodle_exception('targetownonly', 'block_ltqnext');
    }
    require_capability('moodle/course:isincompletionreports', context_course::instance($course->id));
    if ($action === 'removetarget') {
        goals::remove_target((int) $course->id);
    } else {
        if (!compat::feature_enabled(hook_callbacks::FEATURE, context_course::instance($course->id))) {
            throw new moodle_exception('targetinvalid', 'block_ltqnext');
        }
        $day = required_param('targetdate', PARAM_RAW_TRIMMED);
        $summary = store::course($course)['courses'][(int) $course->id] ?? null;
        if (
            !$summary || empty($summary['tracking'])
            || !goals::set_target((int) $course->id, $day, $summary['total'] - $summary['completed'])
        ) {
            \core\notification::error(get_string('targetinvalid', 'block_ltqnext'));
        }
    }
} else {
    throw new invalid_parameter_exception('Unknown action.');
}
redirect(new moodle_url($returnurl ?: '/my/'));
