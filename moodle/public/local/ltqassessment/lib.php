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
 * Callbacks of local_ltqassessment for the core.
 *
 * The names and signatures of these callbacks are the same in Moodle 5.1, 5.2 and 5.3 (public/course/moodleform_mod.php,
 * public/course/modlib.php, public/lib/navigationlib.php). The work is done in classes of the plugin.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the section "Assessment preset" to the settings form of assignments and quizzes.
 *
 * @param moodleform_mod $formwrapper The form.
 * @param MoodleQuickForm $mform The form elements.
 * @return void
 */
function local_ltqassessment_coursemodule_standard_elements($formwrapper, $mform) {
    \local_ltqassessment\local\presets\form_integration::definition($formwrapper, $mform);
}

/**
 * Fill the settings of a preset into the form when the teacher chose "Apply preset".
 *
 * @param moodleform_mod $formwrapper The form.
 * @param MoodleQuickForm $mform The form elements.
 * @return void
 */
function local_ltqassessment_coursemodule_definition_after_data($formwrapper, $mform) {
    \local_ltqassessment\local\presets\form_integration::definition_after_data($formwrapper, $mform);
}

/**
 * Apply the parts of a preset that need the saved activity: rubric template and weight in the gradebook.
 *
 * @param stdClass $moduleinfo Saved module data.
 * @param stdClass $course Course.
 * @return stdClass The module data.
 */
function local_ltqassessment_coursemodule_edit_post_actions($moduleinfo, $course) {
    return \local_ltqassessment\local\presets\form_integration::post_actions($moduleinfo, $course);
}

/**
 * Add "Set up grade scheme" to the course menu (US-E06-015). The entry is missing with the feature switched off and
 * without the capabilities.
 *
 * @param navigation_node $navigation The course node.
 * @param stdClass $course The course.
 * @param context_course $context The course context.
 * @return void
 */
function local_ltqassessment_extend_navigation_course($navigation, $course, $context) {
    try {
        if (!\local_ltqassessment\local\access::can_manage_gradescheme($context)) {
            return;
        }
        $navigation->add(
            get_string('gradescheme', 'local_ltqassessment'),
            new moodle_url('/local/ltqassessment/gradescheme.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_ltqassessment_gradescheme',
            new pix_icon('i/grades', '')
        );
    } catch (\Throwable $e) {
        debugging('local_ltqassessment: course menu entry failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}
