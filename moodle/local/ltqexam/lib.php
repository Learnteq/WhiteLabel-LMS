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
 * Callbacks of local_ltqexam for the core.
 *
 * The names and signatures of these callbacks are the same in Moodle 5.1, 5.2 and 5.3 (public/course/moodleform_mod.php,
 * public/course/modlib.php). The work is done in classes of the plugin.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the section "Exam mode" to the settings form of quizzes.
 *
 * @param moodleform_mod $formwrapper The form.
 * @param MoodleQuickForm $mform The form elements.
 * @return void
 */
function local_ltqexam_coursemodule_standard_elements($formwrapper, $mform) {
    \local_ltqexam\local\form_integration::definition($formwrapper, $mform);
}

/**
 * Store the exam mode settings after a quiz was saved.
 *
 * @param stdClass $moduleinfo Saved module data.
 * @param stdClass $course Course.
 * @return stdClass The module data.
 */
function local_ltqexam_coursemodule_edit_post_actions($moduleinfo, $course) {
    return \local_ltqexam\local\form_integration::post_actions($moduleinfo, $course);
}
