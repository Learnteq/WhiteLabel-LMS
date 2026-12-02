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
 * English language strings of local_ltqassessment.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['affected'] = '{$a->affected} of {$a->graded} participants with grades get a different final grade.';
$string['affectednone'] = 'No grades are recorded in this course yet. The scheme changes no final grade.';
$string['applied'] = 'The grade scheme was saved. The gradebook setup shows the new categories, aggregations and weights.';
$string['assignment_desc'] = 'Choose for every graded activity the category it counts in.';
$string['calc_points'] = '({$a->terms}) / {$a->total} = {$a->final} %';
$string['calc_points_part'] = '{$a->percent} % × {$a->points}';
$string['calc_weighted'] = '{$a->terms} = {$a->final} %';
$string['calc_weighted_part'] = '{$a->factor} × {$a->percent} %';
$string['calculation'] = 'Calculation';
$string['categories'] = 'Categories';
$string['categories_desc'] = 'Up to {$a} categories below the course total. Empty fields are ignored; existing categories with the same name are reused.';
$string['categoryn'] = 'Category {$a}';
$string['confirmscheme'] = 'I checked the preview and want to save the scheme in the gradebook.';
$string['error_categoryduplicate'] = 'The name "{$a}" is used more than once.';
$string['error_categoryempty'] = 'The category "{$a}" has a maximum of 0 points. Assign at least one activity with points to it or remove it.';
$string['error_confirm'] = 'Confirm that you checked the preview.';
$string['error_itemunassigned'] = 'Assign "{$a}" to a category. With weighted categories every activity counts in a category.';
$string['error_maxgrade'] = 'Enter a number of points from 1 to {$a}.';
$string['error_modname'] = 'Choose an activity type.';
$string['error_nocategories'] = 'Weighted categories need at least one category.';
$string['error_noitems'] = 'The course has no graded activities yet. Add activities with grades first.';
$string['error_passpercent'] = 'Enter a pass mark greater than 0 and at most 100 percent.';
$string['error_presetnotfound'] = 'The preset does not exist.';
$string['error_scale'] = 'Choose a scale.';
$string['error_weightrange'] = 'Enter a weight from 0 to 100 percent for "{$a}".';
$string['error_weightsum'] = 'Sum {$a->sum} %. The weights must add up to 100 %. Adjust the category "{$a->category}".';
$string['eventgradeschemeapplied'] = 'Grade scheme applied';
$string['eventgradeschemereverted'] = 'Grade scheme undone';
$string['eventpresetapplied'] = 'Assessment preset applied';
$string['example'] = 'Example {$a}';
$string['examplecolumn'] = 'Example';
$string['feature_gradescheme'] = 'Grade scheme assistant';
$string['feature_gradescheme_desc'] = 'Guided setup of grade scheme, categories and weights with preview of the final grade in the course menu. When switched off, the saved scheme stays effective.';
$string['feature_presets'] = 'Assessment presets';
$string['feature_presets_desc'] = 'Presets of the instance in the settings form of assignments and quizzes, for example rubric templates, anonymous marking and self-tests.';
$string['featuredisabled'] = 'This function is switched off.';
$string['feedbackduring'] = 'Show feedback during the attempt';
$string['feedbackduring_help'] = 'Shows the learner whether the answer is right, the marks and the specific and general feedback right after "Check", so the learner can try again.';
$string['finalgrade'] = 'Final grade';
$string['gradescheme'] = 'Set up grade scheme';
$string['gradescheme_intro'] = 'Set up the grade scheme, the categories and their weights in four steps. The preview shows how the final grade is calculated before anything changes in the gradebook.';
$string['itemlabel'] = '{$a->name} ({$a->points} points)';
$string['itemlabel_excluded'] = '{$a->name} ({$a->points} points, weight 0, does not count for the final grade)';
$string['letter_failed'] = 'failed';
$string['letter_passed'] = 'passed';
$string['letters'] = 'Grade letters';
$string['letters_help'] = 'Grade letters turn the percentage of the course total into a grade. "Keep" changes nothing; "Inherit" removes the own letters of the course, so the letters of the category or the site apply.';
$string['letters_ihk'] = 'Grades 1 to 6 (IHK)';
$string['letters_inherit'] = 'Inherit from category or site';
$string['letters_keep'] = 'Keep';
$string['letters_passfail'] = 'Passed or failed';
$string['letters_points15'] = 'Points 15 to 0 (upper secondary level)';
$string['letters_university'] = 'University grades 1,0 to 5,0';
$string['ltqassessment:managegradescheme'] = 'Set up the grade scheme of a course';
$string['ltqassessment:managepresets'] = 'Manage assessment presets';
$string['ltqassessment:usepresets'] = 'Use assessment presets in activities';
$string['nocategory'] = 'No category';
$string['nopresets'] = 'There are no presets yet.';
$string['noweights_desc'] = 'This scheme needs no weights: every activity counts with its points.';
$string['passpercent'] = 'Pass mark in percent';
$string['passpercent_help'] = 'Learners pass from this percentage of the course total. The pass mark is set on the course total of the gradebook.';
$string['percentvalue'] = '{$a} %';
$string['pluginname'] = 'Assessment presets and grade scheme';
$string['pointsvalue'] = '{$a} points';
$string['preset'] = 'Preset';
$string['preset_essay'] = 'Term paper with rubric';
$string['preset_essay_desc'] = 'Points with the rubric template "Term paper", feedback comments and feedback files.';
$string['preset_exam'] = 'Anonymous exam submission';
$string['preset_exam_desc'] = 'Anonymous submissions, hidden grader, marking workflow and marker allocation for second marking.';
$string['preset_help'] = 'Presets fill in proven settings for grading. After "Apply preset" the form shows the settings; nothing is saved until you save the activity.';
$string['preset_presentation'] = 'Presentation with rubric';
$string['preset_presentation_desc'] = 'Points with the rubric template "Presentation" and feedback comments.';
$string['preset_project'] = 'Project with rubric';
$string['preset_project_desc'] = 'Points with the rubric template "Project", feedback comments and feedback files.';
$string['preset_selftest'] = 'Self-test';
$string['preset_selftest_desc'] = 'Immediate feedback, unlimited attempts and weight 0 in the gradebook.';
$string['presetadd'] = 'Add preset';
$string['presetapplied'] = 'The preset "{$a}" was filled in. Check the settings and save the activity.';
$string['presetapply'] = 'Apply preset';
$string['presetassign'] = 'Settings for assignments';
$string['presetassign_desc'] = 'Apply only to presets for assignments.';
$string['presetdelete'] = 'Delete preset';
$string['presetdeleteconfirm'] = 'Delete the preset "{$a}"? Activities that used it keep their settings.';
$string['presetdeleted'] = 'The preset "{$a}" was deleted.';
$string['presetdescription'] = 'Description';
$string['presetdescriptions'] = 'Available presets';
$string['presetedit'] = 'Edit preset "{$a}"';
$string['presetheader'] = 'Assessment preset';
$string['presetintro'] = 'Choose a preset to fill in the grading settings. You can change every setting before saving.';
$string['presetmodname'] = 'Activity type';
$string['presetname'] = 'Name';
$string['presetnocap_rubric'] = 'The grading method and the rubric template are not applied, because you may not manage grading forms in this course.';
$string['presetnocap_weightzero'] = 'The weight 0 in the gradebook is not set, because you may not change the gradebook setup of this course.';
$string['presetquiz'] = 'Settings for quizzes';
$string['presetquiz_desc'] = 'Apply only to presets for quizzes.';
$string['presets'] = 'Assessment presets';
$string['presets_desc'] = 'Presets fill in the grading settings of assignments and quizzes. Teachers choose them in the settings form of the activity.';
$string['presetsaved'] = 'The preset "{$a}" was saved.';
$string['previewcaption'] = 'Preview of the final grade with three example results';
$string['previewnote'] = 'The preview uses fictitious results and calculates like the gradebook; differences are below 0.01 points. Nothing is saved before you confirm.';
$string['privacy:metadata'] = 'The plugin stores no personal data. Presets are settings without a person; the undo state of the grade scheme is a file in the course with the structure of the gradebook, without grades and without a person.';
$string['result'] = 'Result';
$string['revert'] = 'Undo last change';
$string['revert_desc'] = 'The assistant last changed the gradebook on {$a}. You can undo this change.';
$string['revertconfirm'] = 'Undo the change of the grade scheme from {$a}? Categories, aggregations, weights, pass mark and grade letters return to the state before; grades stay. Changes to these settings made since then on the pages "Gradebook setup" and "Grade letters" are overwritten as well.';
$string['reverted'] = 'The last change of the grade scheme was undone.';
$string['revertnoletters'] = 'The grade letters stay as they are, because you may not manage grade letters in this course.';
$string['rubric_essay'] = 'Term paper';
$string['rubric_essay_c1'] = 'Research question and structure';
$string['rubric_essay_c2'] = 'Use of sources and citation';
$string['rubric_essay_c3'] = 'Argumentation and analysis';
$string['rubric_essay_c4'] = 'Language and form';
$string['rubric_essay_desc'] = 'Shared rubric template for term papers with four criteria.';
$string['rubric_level1'] = 'Not met';
$string['rubric_level2'] = 'Partly met';
$string['rubric_level3'] = 'Met';
$string['rubric_level4'] = 'Exceeded';
$string['rubric_presentation'] = 'Presentation';
$string['rubric_presentation_c1'] = 'Content and accuracy';
$string['rubric_presentation_c2'] = 'Structure and time';
$string['rubric_presentation_c3'] = 'Delivery and media';
$string['rubric_presentation_c4'] = 'Answers to questions';
$string['rubric_presentation_desc'] = 'Shared rubric template for presentations with four criteria.';
$string['rubric_project'] = 'Project';
$string['rubric_project_c1'] = 'Goals and planning';
$string['rubric_project_c2'] = 'Implementation and result';
$string['rubric_project_c3'] = 'Teamwork and process';
$string['rubric_project_c4'] = 'Documentation and reflection';
$string['rubric_project_desc'] = 'Shared rubric template for projects with four criteria.';
$string['rubrictemplate'] = 'Rubric template';
$string['rubrictemplate_help'] = 'Shared rubric template of the instance. It is copied into the assignment when the activity is saved, if the assignment has no rubric yet.';
$string['rubrictemplate_none'] = 'None, define the rubric in the activity';
$string['savescheme'] = 'Save scheme';
$string['step_assignment'] = 'Assignment';
$string['step_preview'] = 'Preview';
$string['step_schema'] = 'Scheme';
$string['step_weights'] = 'Weights';
$string['stepdone'] = ', finished';
$string['stepper'] = 'Progress of the assistant';
$string['stepxofy'] = 'Step {$a->step} of {$a->total}: {$a->name}';
$string['type'] = 'Scheme';
$string['type_help'] = 'Sum of points: the final grade is the sum of all points (default of Moodle). Weighted categories: every category counts with its weight in percent. Passed or failed: sum of points with a pass mark.';
$string['type_natural'] = 'Sum of points';
$string['type_passfail'] = 'Passed or failed';
$string['type_weighted'] = 'Weighted categories';
$string['weightlabel'] = '{$a->name} ({$a->points} points), weight in percent';
$string['weights_desc'] = 'Enter the weight of every category in percent. Together they make 100 %.';
$string['weightsum'] = 'Sum of the weights';
$string['weightsum_value'] = '{$a} %';
$string['weightvalue'] = 'Weight {$a} %';
$string['weightzero'] = 'Weight 0 in the gradebook';
$string['weightzero_help'] = 'The quiz does not count for the final grade. In the aggregation "Natural" the weight is set to 0, in "Weighted mean of grades" the item weight.';
