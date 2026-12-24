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
 * English strings of local_ltqpaths.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_first'] = 'First step, stays open';
$string['action_keep'] = 'Keeps its restriction';
$string['action_locked'] = 'Stays without restriction, you may not edit it';
$string['action_replace'] = 'Restriction is replaced, requires: {$a}';
$string['action_replacefirst'] = 'Restriction is removed, first step stays open';
$string['action_set'] = 'Requires: {$a}';
$string['action_unchanged'] = 'Already requires: {$a}';
$string['applied'] = 'Learning path set: {$a->set} activities restricted, {$a->replaced} restrictions replaced, {$a->kept} kept, {$a->unchanged} already in place.';
$string['apply'] = 'Unlock one after the other';
$string['currentrestriction'] = 'Restriction now';
$string['feature_paths'] = 'Learning path assistant';
$string['feature_paths_desc'] = 'Makes the activities of a course a linear learning path in one step, with the access restrictions of the core.';
$string['intro'] = 'The assistant makes the activities of this course a path: every activity opens when the activity before it is complete. It uses the access restrictions of Moodle; you can change every activity afterwards as usual.';
$string['keptinfo'] = 'Some activities already have a restriction of their own. They keep it, unless you choose to replace it below.';
$string['ltqpaths:manage'] = 'Use the learning path assistant';
$string['noactivities'] = 'This course has no activities yet.';
$string['norestriction'] = 'None';
$string['overwrite'] = 'Replace restrictions of activities that have one of their own';
$string['overwrite_help'] = 'Without this, activities that already have a restriction keep it and are not part of the path. With it, their restriction is replaced by the one of the path; the old restriction is lost.';
$string['planned'] = 'With the path';
$string['pluginname'] = 'Learning path assistant';
$string['position'] = 'Step';
$string['previewheader'] = 'Activities of the course and what the path changes';
$string['privacy:metadata'] = 'The learning path assistant stores no personal data. It sets access restrictions of the core for activities.';
$string['problem_activities'] = 'A path needs at least two activities, and the earlier one needs completion tracking.';
$string['problem_availability'] = 'Access restrictions are switched off on this site.';
$string['problem_completion'] = 'Completion tracking is switched off on this site or in this course.';
$string['untracked'] = 'No completion tracking: the next step does not wait for this activity.';
