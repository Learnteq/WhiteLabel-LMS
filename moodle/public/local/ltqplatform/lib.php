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
 * Callbacks of local_ltqplatform for the course module form (US-E23-014).
 *
 * The names and signatures of these callbacks are the same in Moodle 5.1, 5.2 and 5.3
 * (public/course/moodleform_mod.php, public/course/modlib.php). The work is done in
 * {@see \local_ltqplatform\local\exam_form}.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the section for the registration of the exam date to the settings form of a quiz.
 *
 * @param moodleform_mod $formwrapper The form.
 * @param MoodleQuickForm $mform The form elements.
 * @return void
 */
function local_ltqplatform_coursemodule_standard_elements($formwrapper, $mform) {
    \local_ltqplatform\local\exam_form::standard_elements($formwrapper, $mform);
}

/**
 * Check the input of the section.
 *
 * @param moodleform_mod $formwrapper The form.
 * @param array $data Submitted data.
 * @return array Element name to error message.
 */
function local_ltqplatform_coursemodule_validation($formwrapper, $data) {
    return \local_ltqplatform\local\exam_form::validation($formwrapper, $data);
}

/**
 * Store the registration after saving and ask the capacity planner.
 *
 * @param stdClass $moduleinfo Saved module data.
 * @param stdClass $course Course.
 * @return stdClass The module data.
 */
function local_ltqplatform_coursemodule_edit_post_actions($moduleinfo, $course) {
    return \local_ltqplatform\local\exam_form::edit_post_actions($moduleinfo, $course);
}
