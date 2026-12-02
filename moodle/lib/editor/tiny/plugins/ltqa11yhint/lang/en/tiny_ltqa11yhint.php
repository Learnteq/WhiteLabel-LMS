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
 * Language strings of tiny_ltqa11yhint (English).
 *
 * @package    tiny_ltqa11yhint
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['autohint'] = 'Show hints automatically while writing and after saving';
$string['autohint_off'] = 'Automatic hints are switched off. The check stays available in the menu Tools and on the toolbar; you can switch the hints on again in its dialogue.';
$string['autohint_on'] = 'Automatic hints are switched on.';
$string['buttontitle'] = 'Check accessibility';
$string['corechecker'] = 'The accessibility checker of the editor in the menu Tools checks further rules.';
$string['detail_contrast'] = 'Contrast {$a->ratio}:1, at least {$a->required}:1 is required.';
$string['detail_headings'] = 'A heading of level {$a->level} follows a heading of level {$a->previous}.';
$string['detail_imagealt_empty'] = 'The alternative text is empty, but the image is not marked as decorative.';
$string['detail_imagealt_filename'] = 'The alternative text is a file name.';
$string['detail_imagealt_missing'] = 'The image has no alternative text.';
$string['detail_linktext'] = 'The link has no text that a screen reader can announce.';
$string['detail_mediacaptions_audio'] = 'The audio has no caption track.';
$string['detail_mediacaptions_link'] = 'The link to a media file is shown as a player without captions.';
$string['detail_mediacaptions_video'] = 'The video has no caption or subtitle track.';
$string['detail_tableheaders'] = 'The table has no header cells.';
$string['dialogtitle'] = 'Accessibility check';
$string['dismiss'] = 'Do not show again';
$string['feature_check'] = 'Accessibility check in the editor';
$string['feature_check_desc'] = 'Check of the text in the editor with locations and hints for fixing (US-E05-006). Off: the editor loads nothing of the check.';
$string['feature_savehint'] = 'Accessibility hint while writing and after saving';
$string['feature_savehint_desc'] = 'Status line below the editor and a notification after saving when the text has issues. Saving is never blocked (US-E05-006 AK3).';
$string['goto'] = 'Go to location';
$string['goto_label'] = 'Go to location: {$a}';
$string['limits'] = 'The check finds frequent issues of the text. It does not replace a manual review, for example of the reading order or the meaning of alternative texts.';
$string['location'] = 'Location';
$string['location_image'] = 'Image {$a}';
$string['ltqa11yhint:use'] = 'Use the accessibility check in the editor';
$string['noissues'] = 'No issues found.';
$string['pluginname'] = 'Accessibility hints';
$string['privacy:metadata:preference:dismissed'] = 'Whether the person switched off the automatic accessibility hints in the editor ("Do not show again").';
$string['privacy:preference:dismissed'] = 'Automatic accessibility hints in the editor switched off';
$string['rule_contrast'] = 'Text contrast too low';
$string['rule_contrast_fix'] = 'Choose a darker text colour or a lighter background, or the reverse, or remove the colour. Normal text needs 4.5:1, large text (24 pixels, or 18.7 pixels in bold) 3:1.';
$string['rule_headings'] = 'Skipped heading level';
$string['rule_headings_fix'] = 'Use the next level below the previous heading, for example a heading 3 below a heading 2. The level is set in the menu Format, Blocks.';
$string['rule_imagealt'] = 'Image without alternative text';
$string['rule_imagealt_fix'] = 'Select the image, open the image dialogue and describe the image, or mark it as decorative if it carries no information.';
$string['rule_linktext'] = 'Link without text';
$string['rule_linktext_fix'] = 'Give the link a text that says where it leads, or give a linked image an alternative text.';
$string['rule_mediacaptions'] = 'Media without captions';
$string['rule_mediacaptions_fix'] = 'Select the media, open the media dialogue and add a caption or subtitle file (WebVTT), or provide a transcript next to it.';
$string['rule_tableheaders'] = 'Table without header cells';
$string['rule_tableheaders_fix'] = 'Set the first row or the first column as header cells in the properties of the table or the row.';
$string['savehint'] = 'Number of possible accessibility issues in the submitted text: {$a}. Saving was not blocked. Open the text in the editor and choose "Check accessibility" in the menu Tools to see the locations and how to fix them.';
$string['settings_core'] = 'Functions of the core';
$string['settings_core_desc'] = 'Some requirements are met by the core and are configured there, not rebuilt here. The image dialogue of the editor asks for an alternative text or the marking "decorative" (tiny_media): {$a->mediaalt}. The accessibility checker of the editor (tiny_accessibilitychecker) is switched on: {$a->corechecker}. Both are switched in the plugin management of the editor.';
$string['settings_rules'] = 'Active rules';
$string['settings_rules_desc'] = 'Rules of the check in the editor for this instance. Whether the check and the automatic hint are on is set with the feature keys in the control console, also per category and course.';
$string['show'] = 'Show issues';
$string['status'] = 'Accessibility: possible issues in this text: {$a}';
$string['summary'] = 'Possible issues found: {$a}';
