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
 * Language strings of local_ltqbuilder (English).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alllanguages'] = 'All languages';
$string['background:brand'] = 'Brand';
$string['background:brand-subtle'] = 'Brand, subtle';
$string['background:surface'] = 'Surface';
$string['background:surface-alt'] = 'Surface, alternative';
$string['block:button'] = 'Button or link';
$string['block:button_desc'] = 'Call to action with a unique link text.';
$string['block:cardgrid'] = 'Card grid';
$string['block:cardgrid_desc'] = 'Up to twelve cards with title, text, image and one link each.';
$string['block:courselist'] = 'Course cards';
$string['block:courselist_desc'] = 'Courses of a category or a selection, only those the visitor may see.';
$string['block:heading'] = 'Heading';
$string['block:heading_desc'] = 'Heading with a level that fits the page structure.';
$string['block:hero'] = 'Hero';
$string['block:hero_desc'] = 'Head area with heading, short text, image and actions.';
$string['block:image'] = 'Image';
$string['block:image_desc'] = 'Image with alternative text and optional caption.';
$string['block:text'] = 'Text';
$string['block:text_desc'] = 'Rich text with paragraphs, lists, links and headings.';
$string['blockversionunsupported'] = 'Version {$a->version} of the block type {$a->type} is newer than the installed version {$a->current}.';
$string['cachedef_rendered'] = 'Rendered builder pages';
$string['changes'] = 'Changes';
$string['check:r01_filename'] = 'The alternative text "{$a->alt}" is the file name. Describe what the image shows.';
$string['check:r01_generic'] = 'The alternative text "{$a->alt}" says nothing about the image.';
$string['check:r01_missing'] = 'The image has no alternative text and is not marked as decorative.';
$string['check:r02_block'] = '"{$a->label}": the contrast is {$a->ratio}:1 in {$a->mode} mode, at least {$a->min}:1 is required. Choose another variant or background.';
$string['check:r02_section'] = 'Section {$a->section}: the text reaches only {$a->ratio}:1 on this background in {$a->mode} mode, at least {$a->min}:1 is required. Suggestion: {$a->suggestion}.';
$string['check:r03_empty'] = 'A heading has no text. Enter a text or remove the heading.';
$string['check:r03_h1layout'] = 'The layout already provides the first level heading. Use level {$a->suggestion} for "{$a->text}".';
$string['check:r03_h1multiple'] = 'The page has more than one first level heading. Use level {$a->suggestion} for "{$a->text}".';
$string['check:r03_layoutstart'] = 'The layout of this page already provides the first level heading. Set the first heading level of the page to {$a->suggestion}.';
$string['check:r03_skipped'] = 'The heading "{$a->text}" skips a level (level {$a->level}). Suggested level: {$a->suggestion}.';
$string['check:r04_ambiguous'] = 'The link text "{$a->text}" is used for different targets.';
$string['check:r04_empty'] = 'The link has no text.';
$string['check:r04_generic'] = 'The link text "{$a->text}" does not say where the link leads.';
$string['check:r04_newwindow'] = 'The link "{$a->text}" opens a new window without saying so.';
$string['check:r05_captions'] = 'The video has no captions and is not marked as without speech.';
$string['check:r05_transcript'] = 'The audio has no transcript.';
$string['check:r06_contrast'] = 'Text on the scrim reaches only {$a->ratio}:1 in {$a->mode} mode.';
$string['check:r06_nooverlay'] = 'Text on the image needs a scrim or a surface.';
$string['check:r07_pause'] = 'Movement longer than {$a->seconds} seconds needs a pause control.';
$string['check:r07_reducedmotion'] = 'The movement starts automatically even if reduced motion is requested.';
$string['check:r08_mismatch'] = 'The page language {$a->lang} differs from the language of the page assignment {$a->pagelang}.';
$string['check:r08_missing'] = 'The page language is not set.';
$string['check:r08_notinstalled'] = 'The page language {$a->lang} is not installed.';
$string['check:r08_redundant'] = 'The block language {$a->lang} is the page language. Mark only parts in other languages.';
$string['check:r09_duplicate'] = 'Section {$a->section}: the landmark name "{$a->label}" is used more than once.';
$string['check:r09_noname'] = 'Section {$a->section} is a landmark without a name.';
$string['check:r10_missing'] = 'The login page needs the block with login form and single sign-on.';
$string['check:r10_multiple'] = 'The login block may appear only once.';
$string['check:r10_wrongpage'] = 'The login block is only allowed on the login page.';
$string['check:r11_blocks'] = 'The page has more than {$a->max} blocks.';
$string['check:r11_heavy'] = 'More than {$a->max} data or script blocks slow the page down.';
$string['check:r11_image'] = 'The image {$a->file} has {$a->size}, the budget is {$a->max}.';
$string['check:r11_missingfile'] = 'The file {$a->file} is missing in the media of the page.';
$string['check:unavailable'] = 'The block type {$a->type} is not available. The block is not shown; remove it or install its plugin.';
$string['checkandpublish'] = 'Check and publish';
$string['checkdone'] = 'The checks were run.';
$string['checkresult'] = 'Accessibility check';
$string['checksummary'] = 'Errors: {$a->errors}, warnings: {$a->warnings}.';
$string['conflict'] = 'The page was changed in the meantime. Load the latest revision and apply your changes again.';
$string['coursehidden'] = 'Hidden from students';
$string['createfrontpage'] = 'Create front page from template (empty front page)';
$string['diff:added'] = '{$a} added';
$string['diff:changed'] = '{$a} changed';
$string['diff:none'] = 'No block changes';
$string['diff:removed'] = '{$a} removed';
$string['document'] = 'Page document (JSON)';
$string['document_help'] = 'The page as JSON document following the schema ltq-page 1.0.0 (schema/ltq-page-1.0.0.schema.json in the plugin). Design values are token names, rich text is cleaned when saved. This view is a transition until the visual editor.';
$string['document_intro'] = 'Saving creates a new draft revision. The published page changes only when you publish.';
$string['documentinvalid'] = 'The document does not follow the schema (errors: {$a->count}). First error at {$a->path}: {$a->message}';
$string['documentinvalidheading'] = 'The document was not saved. Errors: {$a}.';
$string['documentinvalidshort'] = 'The document does not follow the schema (errors: {$a}, see the list above).';
$string['documenttoolarge'] = 'The document is larger than {$a} bytes.';
$string['draftsaved'] = 'Draft saved as revision {$a}.';
$string['editdocument'] = 'Edit document';
$string['editdocumentof'] = 'Edit document: {$a}';
$string['enabled'] = 'Enable page builder';
$string['enabled_desc'] = 'Switches the page builder on for this site. Without the control console this setting is the feature flag local_ltqbuilder.';
$string['enabledinconsole'] = 'The page builder is switched in the control console (feature local_ltqbuilder).';
$string['errors'] = 'Errors';
$string['eventpagecreated'] = 'Builder page created';
$string['eventpagepublished'] = 'Builder page published';
$string['eventrevisioncreated'] = 'Builder page changed';
$string['eventrevisionrestored'] = 'Builder revision restored';
$string['feature'] = 'Page builder';
$string['feature_desc'] = 'Front page and pages from blocks with revisions and accessibility checks. Switching off keeps all pages.';
$string['featuredisabled'] = 'The page builder is switched off.';
$string['featuredisabled_page'] = 'The page builder is switched off. Pages and revisions are kept. It can be switched on in the control console or in the plugin settings.';
$string['invalidjson'] = 'The document is no valid JSON: {$a}';
$string['invalidpage'] = 'The page does not exist.';
$string['invalidrevision'] = 'The revision does not exist.';
$string['kind'] = 'Kind';
$string['kind:coursehome'] = 'Course home page';
$string['kind:dashboard'] = 'Dashboard';
$string['kind:frontpage'] = 'Front page';
$string['kind:landing'] = 'Landing page';
$string['kind:login'] = 'Login page';
$string['location:block'] = 'Section {$a->section}, block {$a->position} ({$a->type})';
$string['location:page'] = 'Page';
$string['locked'] = '{$a->name} is editing this page since {$a->time}. You can open it read only.';
$string['locktimeout'] = 'Another change of this page is in progress. Try again in a moment.';
$string['ltqbuilder:edit'] = 'Save drafts of builder pages';
$string['ltqbuilder:managepages'] = 'Manage builder pages';
$string['ltqbuilder:managetemplates'] = 'Manage block templates and starter sites';
$string['ltqbuilder:publish'] = 'Publish and restore builder pages';
$string['media'] = 'Media of the page';
$string['media_help'] = 'Images of the page. The document refers to them by file name, for example in an image block: "file": "campus.webp". Budgets: hero image 150 KB, other images 100 KB.';
$string['mode:dark'] = 'dark';
$string['mode:light'] = 'light';
$string['nocourses'] = 'No courses are available.';
$string['nopages'] = 'There are no builder pages yet.';
$string['opensinnewwindow'] = '(opens in a new window)';
$string['page'] = 'Page';
$string['pagecreated'] = 'The front page was created as draft.';
$string['pageexists'] = 'A page of this kind already exists for this language.';
$string['pagepublished'] = 'The page was published.';
$string['pages'] = 'Page builder';
$string['pages_intro'] = 'Pages built from blocks. Every change is a new revision; a page is published only when the accessibility check reports no errors.';
$string['pagetitle'] = 'Page builder: {$a}';
$string['passedrules'] = 'Passed rules: {$a}';
$string['person'] = 'Person';
$string['pluginname'] = 'Page builder';
$string['preview'] = 'Preview of the latest revision';
$string['previewexpired'] = 'The preview address has expired. Open the preview again.';
$string['previewtitle'] = 'Preview of the page {$a}';
$string['privacy:metadata:core_files'] = 'Images of builder pages are stored in the working area media, with the person who uploaded them, and as immutable copies without a person in the file area revisionmedia.';
$string['privacy:metadata:lock'] = 'Edit locks of builder pages.';
$string['privacy:metadata:lock:pageid'] = 'Locked page';
$string['privacy:metadata:lock:timeacquired'] = 'Time the lock was acquired';
$string['privacy:metadata:lock:timeexpires'] = 'Time the lock expires';
$string['privacy:metadata:lock:userid'] = 'Person who holds the lock';
$string['privacy:metadata:lock:usermodified'] = 'Person who last changed the lock';
$string['privacy:metadata:page'] = 'Builder pages. The content belongs to the organisation.';
$string['privacy:metadata:page:contextid'] = 'Context of the page';
$string['privacy:metadata:page:kind'] = 'Kind of the page';
$string['privacy:metadata:page:timemodified'] = 'Time of the last change';
$string['privacy:metadata:page:usermodified'] = 'Person who changed the page last';
$string['privacy:metadata:revision'] = 'Revisions of builder pages.';
$string['privacy:metadata:revision:pageid'] = 'Page of the revision';
$string['privacy:metadata:revision:status'] = 'Status of the revision';
$string['privacy:metadata:revision:timecreated'] = 'Time the revision was created';
$string['privacy:metadata:revision:userid'] = 'Author of the revision';
$string['privacy:metadata:revision:usermodified'] = 'Person who changed the status of the revision last';
$string['privacy:metadata:starter'] = 'Installed starter sites.';
$string['privacy:metadata:starter:installedat'] = 'Time of the installation';
$string['privacy:metadata:starter:starterkey'] = 'Key of the starter site';
$string['privacy:metadata:starter:usermodified'] = 'Person who installed the starter site';
$string['privacy:path'] = 'Page builder';
$string['publish'] = 'Publish';
$string['publishblocked'] = 'Publishing is blocked while errors are open (errors: {$a}).';
$string['publishblockedfirst'] = 'Publishing is blocked while errors are open (errors: {$a->count}). First error: {$a->rule} {$a->message} ({$a->location})';
$string['publishconflict'] = 'Another revision was saved after your check. Check the latest revision and publish again.';
$string['publishedrevision'] = 'Revision {$a->id} is published since {$a->time}.';
$string['removedperson'] = 'Person removed (privacy request)';
$string['restore'] = 'Restore';
$string['restoredfrom'] = 'Restored from revision {$a}';
$string['revision'] = 'Revision';
$string['revisionrestored'] = 'Revision {$a->from} was restored as new revision {$a->id}.';
$string['revisions'] = 'Revisions';
$string['revisionsof'] = 'Revisions: {$a}';
$string['runchecks'] = 'Run checks';
$string['savedraft'] = 'Save draft';
$string['schemaversionunsupported'] = 'The schema version {$a} is not supported.';
$string['severity:error'] = 'Error';
$string['severity:warning'] = 'Warning';
$string['status'] = 'Status';
$string['status:archived'] = 'Archived';
$string['status:draft'] = 'Draft';
$string['status:published'] = 'Published';
$string['status:publishedchanged'] = 'Published, draft with changes';
$string['status:scheduled'] = 'Scheduled';
$string['system'] = 'System';
$string['systemrevision'] = 'System revision after a migration';
$string['taskcleanup'] = 'Remove old builder revisions and expired locks';
$string['taskmigrate'] = 'Write migrated builder documents as system revisions';
$string['warnings'] = 'Warnings';
