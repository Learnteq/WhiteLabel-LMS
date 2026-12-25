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
 * Language strings for theme_ltq (en).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activitynav:locked'] = 'Next activity locked:';
$string['activitynav:next'] = 'Next:';
$string['activitynav:previous'] = 'Previous:';
$string['announcement'] = 'Announcement';
$string['announcement:close'] = 'Close announcement';
$string['announcement:new'] = 'New announcement';
$string['appearance'] = 'Appearance';
$string['appearance:close'] = 'Close appearance settings';
$string['appearance:font'] = 'Font';
$string['appearance:font:readable'] = 'Atkinson Hyperlegible (easier to read)';
$string['appearance:font:theme'] = 'Font of the site';
$string['appearance:fontscale'] = 'Text size';
$string['appearance:fontscale:100'] = '100 %';
$string['appearance:fontscale:125'] = '125 %';
$string['appearance:fontscale:150'] = '150 %';
$string['appearance:more'] = 'All appearance settings';
$string['appearance:motion'] = 'Motion';
$string['appearance:motion:reduce'] = 'Reduce motion';
$string['appearance:motion:system'] = 'Follow system setting';
$string['appearance:saved'] = 'Your appearance settings have been saved.';
$string['appearance:savedlive'] = 'Saved: {$a}';
$string['appearance_help'] = 'Text size, colour mode, font and motion apply to every page of this site on all your devices. Without a choice, colour mode and motion follow the settings of your device.';
$string['assignstatus:addsubmission'] = 'Add submission';
$string['assignstatus:draft'] = 'Draft, not submitted yet';
$string['assignstatus:files'] = 'Submitted files';
$string['assignstatus:graded'] = 'Submitted and graded';
$string['assignstatus:heading'] = '{$a->name}: {$a->status}';
$string['assignstatus:next:add'] = 'Next step: add your submission.';
$string['assignstatus:next:contact'] = 'Next step: submissions are closed. Please contact your teacher.';
$string['assignstatus:next:submit'] = 'Next step: check your files and submit them for grading.';
$string['assignstatus:next:wait'] = 'Next step: your teacher will grade your submission.';
$string['assignstatus:none'] = 'Nothing submitted yet';
$string['assignstatus:overdue'] = 'Not submitted: due date passed on {$a}';
$string['assignstatus:reopened'] = 'Reopened: a new attempt is possible';
$string['assignstatus:submitnow'] = 'Submit now';
$string['assignstatus:submitted'] = 'Submitted';
$string['assignstatus:submittedon'] = 'Submitted on {$a->date} at {$a->time}';
$string['brandcolour'] = 'Brand colour';
$string['brandcolour_desc'] = 'Primary colour of your organisation as #rrggbb. The theme derives a full tone scale from it and checks every text and control colour in light and dark mode against WCAG 2.2 AA (4.5:1 for text, 3:1 for controls). A colour that does not reach these values is moved to the nearest conformant step; both values are shown. Leave empty for the default colour.';
$string['brandcolourconformant'] = 'Brand colour {$a->input} meets all contrast requirements. Buttons use {$a->light} in light mode ({$a->lightratio}:1 with white text) and {$a->dark} in dark mode.';
$string['brandcolourcorrected'] = 'Conformant variant: your brand colour {$a->input} does not reach the required contrast everywhere. Buttons and links therefore use {$a->light} in light mode ({$a->lightratio}:1 with white text) and {$a->dark} in dark mode. Your colour stays the anchor of the tone scale.';
$string['brandcolourinvalid'] = 'Invalid colour "{$a}". Enter a hexadecimal colour such as #0b5cad.';
$string['brandcolournoconformant'] = 'No conformant variant could be found for the colour "{$a}". The previous brand colour stays active.';
$string['check_colourmode'] = 'Colour mode of theme_ltq';
$string['check_colourmode_core'] = 'The theme uses the colour modes of Moodle.';
$string['check_colourmode_coreoff'] = 'Moodle brings its own colour modes, but they are switched off. The theme uses its own colour mode layer, so the header toggle, the user menu and the appearance page keep working. To hand the colour mode over to Moodle, switch colour modes on in the Boost settings.';
$string['check_colourmode_own'] = 'The theme uses its own colour mode layer.';
$string['check_customscss'] = 'Additional SCSS of theme_ltq';
$string['check_customscss_error'] = 'The stored additional SCSS is not applied because it contains an error (checked {$a}). The theme, the tokens and the brand colour are compiled without it.';
$string['check_customscss_ok'] = 'The additional SCSS is applied or empty.';
$string['choosereadme'] = 'LTQ is a child theme of Boost built on the design tokens of the design system: brand colour with contrast check, light and dark mode, local fonts and accessible defaults.';
$string['colourmode'] = 'Colour mode';
$string['colourmode:auto'] = 'Follow system setting';
$string['colourmode:dark'] = 'Dark';
$string['colourmode:light'] = 'Light';
$string['colourmode_help'] = 'Choose light or dark, or follow the setting of your device. The header toggle, the user menu and this page always show the same choice.';
$string['colourmodesaved'] = 'Your colour mode has been saved.';
$string['colourmodesdisabled'] = 'Colour modes are switched off on this site.';
$string['configtitle'] = 'LTQ';
$string['corecolourmode'] = 'Colour modes of Moodle';
$string['corecolourmode_desc'] = 'This Moodle version has its own colour modes. The theme uses them, so there is only one colour mode and one preference. Switch colour modes on or off and choose the default mode in the <a href="{$a}">Boost settings</a> (tab Advanced settings).';
$string['corecolourmodeoff'] = 'Colour modes of Moodle are switched off';
$string['corecolourmodeoff_desc'] = 'This Moodle version brings its own colour modes, but they are switched off. The theme therefore uses its own colour mode layer with the settings on this page. To hand the colour mode over to Moodle, switch colour modes on in the <a href="{$a}">Boost settings</a> (tab Advanced settings); preferences already chosen are taken over.';
$string['courseeditor:announcements'] = 'Changes in the course editor';
$string['courseeditor:moved'] = '{$a->name} moved to {$a->section}, position {$a->position}';
$string['courseeditor:movefailed'] = '{$a} could not be moved and stays at its previous place.';
$string['courseeditor:savefailed'] = 'Not saved: {$a} Your text is still in the field.';
$string['courseheader:continue'] = 'Continue learning';
$string['courseheader:count'] = '{$a->completed} of {$a->total} activities completed';
$string['courseheader:percent'] = '{$a}%';
$string['courseheader:progress'] = 'Course progress:';
$string['courseheader:start'] = 'Start course';
$string['customscss'] = 'Additional SCSS';
$string['customscss_desc'] = 'SCSS added after the theme. It is checked before saving: first on its own, then together with the whole theme in a staging run. Code with errors is not saved and never goes live; the last valid CSS stays active. Use the tokens (var(--ltq-...)) instead of fixed colours.';
$string['customscssinvalid'] = 'The SCSS was not saved because it contains an error. The last valid CSS stays active. Details: {$a}';
$string['customscsstokens'] = 'The SCSS was not saved because it sets colour tokens of the theme, which would bypass the contrast check of the brand colour: {$a}. Use the brand colour setting for colours, or style elements with the existing tokens (var(--ltq-...)).';
$string['darkmode'] = 'Dark mode';
$string['defaultcolourmode'] = 'Default colour mode';
$string['defaultcolourmode_desc'] = 'Colour mode for people who have not chosen one. "Follow system setting" uses the setting of the device.';
$string['feature_announcements'] = 'Announcements in the course header';
$string['feature_announcements_desc'] = 'Button "Announcement" for teachers and a notice of the latest announcement on the course page.';
$string['feature_learningpath'] = 'Learning path layout';
$string['feature_learningpath_desc'] = 'Shows learners the learning path on the course page: the activities with completion tracking as ordered stations with their status.';
$string['flatprimarynav'] = 'Flat primary navigation';
$string['flatprimarynav_desc'] = 'Shows at most Start, My courses, Calendar, Messages and Help in the primary navigation, plus the custom menu items and, for administrators, Site administration. Switched off, the navigation is the one of Boost.';
$string['font:atkinson'] = 'Atkinson Hyperlegible (SIL OFL 1.1, local)';
$string['font:inter'] = 'Inter (SIL OFL 1.1, local, default)';
$string['font:noto'] = 'Noto Sans (provided by Moodle from 5.3, otherwise the system font)';
$string['font:system'] = 'System font';
$string['fontfamily'] = 'Font';
$string['fontfamily_desc'] = 'Font for text and headings. All fonts are delivered from this site; no external font service is used.';
$string['gradingprogress'] = 'Grading progress';
$string['gradingprogress:graded'] = 'Graded: {$a}';
$string['gradingprogress:late'] = 'Late: {$a} (the grading table has no filter for late submissions)';
$string['gradingprogress:needgrading'] = 'Needs grading: {$a}';
$string['gradingprogress:nosubmission'] = 'No submission: {$a}';
$string['gradingprogress:summary'] = '{$a->graded} of {$a->total} graded, {$a->late} late, {$a->nosubmission} without submission';
$string['headertoggle'] = 'Colour mode toggle in the header';
$string['headertoggle_desc'] = 'Shows a button in the header and on the login page that switches between light and dark mode with one click. When it is hidden, people can still choose the colour mode in the user menu and in their preferences.';
$string['helpurl'] = 'Help page';
$string['helpurl_desc'] = 'Target of the entry Help in the primary navigation. Empty: the documentation of the site, if the setting docroot points to an own documentation; with the default documentation of Moodle or without documentation there is no entry.';
$string['learningpath'] = 'Learning path';
$string['learningpath:current'] = 'Current';
$string['learningpath:done'] = 'Completed';
$string['learningpath:locked'] = 'Locked';
$string['learningpath:open'] = 'Open';
$string['learningpath:step'] = 'Step {$a->step} of {$a->total}';
$string['limitation:darkalert:alternative'] = 'Use the light colour mode.';
$string['limitation:darkalert:description'] = 'In the dark colour mode of the platform theme, links in coloured notices have a contrast below 4.5:1 (WCAG success criterion 1.4.3).';
$string['limitation:darkalert:title'] = 'Links in notices in the dark colour mode';
$string['locked'] = 'Locked';
$string['loginbackground'] = 'Background image of the login page';
$string['loginbackground_desc'] = 'JPEG, PNG or WebP, preferably at least 1920 pixels wide and at most 40 megapixels. The image is shown in the brand panel next to the form from a window width of 992 pixels and is delivered as WebP in three sizes. The text stands on an opaque surface in the brand colour.';
$string['loginbackgrounderror'] = 'The background image could not be converted and is not shown. Use a smaller JPEG, PNG or WebP image. The PHP extension GD must support WebP.';
$string['loginor'] = 'or';
$string['logo'] = 'Logo';
$string['logo_desc'] = 'SVG or PNG, shown in the header and on the login page. Scripts and external references are removed from SVG files.';
$string['logoalt'] = 'Alternative text of the logo';
$string['logoalt_desc'] = 'Text read out instead of the logo, usually the name of your organisation. Required when a logo is set; without a logo the site name is used.';
$string['logoaltrequired'] = 'Enter an alternative text for the logo.';
$string['ltq:editexpertscss'] = 'Edit the additional SCSS of the theme';
$string['nav:help'] = 'Help';
$string['nav:start'] = 'Start';
$string['pluginname'] = 'LTQ';
$string['privacy:metadata:preference:announcement'] = 'The last announcement closed in each course, so that its notice does not appear again.';
$string['privacy:metadata:preference:colourmode'] = 'The colour mode chosen by the user (light, dark or follow the system setting). The same value is kept in a technically necessary browser cookie for one year, so that pages without login are shown in the chosen mode. No tracking.';
$string['privacy:metadata:preference:fontscale'] = 'The text size chosen by the user (100, 125 or 150 percent).';
$string['privacy:metadata:preference:motion'] = 'Whether the user wants reduced motion or follows the system setting.';
$string['privacy:metadata:preference:readablefont'] = 'Whether the user reads the site in the easier to read font Atkinson Hyperlegible.';
$string['privacy:preference:announcement'] = 'Closed announcement in the course with the ID {$a}';
$string['privacy:preference:colourmode'] = 'Colour mode: {$a}';
$string['privacy:preference:fontscale'] = 'Text size: {$a} percent';
$string['privacy:preference:motion'] = 'Motion: {$a}';
$string['privacy:preference:readablefont'] = 'Font: {$a}';
$string['region-side-pre'] = 'Right';
$string['settingsadvanced'] = 'Advanced';
$string['settingsbasics'] = 'Basics';
$string['settingsbasics_desc'] = 'Logo, brand colour and font. Changes apply to all pages, the login page and both colour modes.';
$string['settingscolourmode'] = 'Colour mode';
$string['settingsnavigation'] = 'Navigation';
$string['ssocontactfallback'] = 'your contact person';
$string['ssounreachable'] = 'Signing in with {$a->name} is not available at the moment. Please try again later or contact {$a->contact}.';
$string['strftimedatesubmission'] = '%d/%m/%Y';
$string['strftimetimesubmission'] = '%H:%M';
$string['tableregion'] = 'Scrollable table: {$a}';
$string['tableregion:default'] = 'Scrollable table';
$string['tokenerror'] = 'Error in the design tokens.';
$string['tokenfileinvalid'] = 'The token file {$a} cannot be read.';
