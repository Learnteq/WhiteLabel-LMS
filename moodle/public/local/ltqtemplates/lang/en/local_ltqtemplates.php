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
 * English language strings of local_ltqtemplates.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allcategories'] = 'All categories';
$string['alltemplates'] = 'Show all templates';
$string['backupfailed'] = 'The backup of the course could not be created.';
$string['categorynotallowed'] = 'You can only add or remove categories for which you may release templates.';
$string['changelog'] = 'Changes in this version';
$string['choosetemplate'] = 'Choose a template.';
$string['coursecreated'] = 'Course created from the template "{$a->template}" with {$a->sections} sections and {$a->activities} activities. Adapt titles and dates; the course contains no data of persons.';
$string['createcourse'] = 'Create course';
$string['createfromtemplate'] = 'Create course from template';
$string['createintro'] = 'Choose a template, enter the name of the course and choose the category. Sections, activities, completion settings and the course image of the template are copied, data of persons are not.';
$string['deleteconfirm'] = 'Delete the template "{$a}" with all its versions? Courses created from it stay unchanged.';
$string['deleted'] = 'The template "{$a}" was deleted.';
$string['deletetemplate'] = 'Delete template {$a}';
$string['edittemplate'] = 'Edit template {$a}';
$string['eventcoursecreatedfromtemplate'] = 'Course created from a template';
$string['eventtemplatepublished'] = 'Course template released';
$string['eventtemplateretired'] = 'Course template taken back';
$string['eventtemplateversioncreated'] = 'Course template version created';
$string['feature_templates'] = 'Course templates';
$string['feature_templates_desc'] = 'Course authors publish courses as templates and create new courses from released templates with the backup and restore of the core, without data of persons.';
$string['featuredisabled'] = 'Course templates are switched off here.';
$string['hinttext'] = 'Sections, activities and completion settings are ready at once. Choose a template:';
$string['hinttitle'] = 'Start with a template';
$string['idnumbertaken'] = 'This id number is already used by another template.';
$string['includesub'] = 'Subcategories';
$string['includesub_label'] = 'Release the template also for all subcategories';
$string['installstarters'] = 'Create starter templates now';
$string['invalidaction'] = 'Unknown action.';
$string['keepversions'] = 'Kept versions per template';
$string['keepversions_desc'] = 'Number of the newest versions of a template whose backup file is kept. Older backup files are deleted when a new version is published; the current version is always kept. 0 keeps all versions. Default 10.';
$string['lastchange'] = 'Last change';
$string['library'] = 'Template library';
$string['librarycaption'] = 'Course templates';
$string['libraryintro'] = 'Released templates appear in the selection "Create course from template" of the categories they are released for. A new version changes no course that was created before.';
$string['librarynone'] = 'There are no templates yet. Open a course and choose "Publish as template".';
$string['lockedcontent'] = 'The administration has switched off and locked some content of course backups: {$a}. The template does not contain this content.';
$string['ltqtemplates:manage'] = 'Publish courses as templates and maintain the template library';
$string['ltqtemplates:use'] = 'Create courses from templates';
$string['newversion'] = 'Publish new version';
$string['newversioninfo'] = 'This course is published as the template "{$a->name}". Publishing creates version {$a->version}; courses created from earlier versions stay unchanged.';
$string['nocategories'] = 'No category';
$string['noreleaseright'] = 'You can save the template as a draft. Only a person who manages a category can release the template for it.';
$string['notemplates'] = 'No template is released for your categories yet.';
$string['noversion'] = 'The template has no version yet.';
$string['pluginname'] = 'Course templates';
$string['previewalt'] = 'Alternative text of the preview image';
$string['previewalt_help'] = 'Describe what the preview image shows, for persons who cannot see it. Not needed for a decorative image.';
$string['previewaltrequired'] = 'Enter an alternative text or mark the image as decorative.';
$string['previewdecorative'] = 'Decorative image';
$string['previewdecorative_label'] = 'The preview image is decorative and needs no alternative text';
$string['previewimage'] = 'Preview image';
$string['privacy:metadata:core_files'] = 'Backup files of the template versions and preview images, stored without a reference to a person. The backup files can contain the author names that the files and questions of the source course carry.';
$string['privacy:metadata:tpl'] = 'Course templates of the library.';
$string['privacy:metadata:tpl:name'] = 'Name of the template.';
$string['privacy:metadata:tpl:timemodified'] = 'Time of the last change of the template.';
$string['privacy:metadata:tpl:usermodified'] = 'Person who changed the template last.';
$string['privacy:metadata:use'] = 'Origin of courses created from a template.';
$string['privacy:metadata:use:courseid'] = 'Course created from the template.';
$string['privacy:metadata:use:timecreated'] = 'Time of the creation of the course.';
$string['privacy:metadata:use:userid'] = 'Person who created the course.';
$string['privacy:metadata:ver'] = 'Versions of the course templates.';
$string['privacy:metadata:ver:timecreated'] = 'Time of the creation of the version.';
$string['privacy:metadata:ver:userid'] = 'Person who created the version.';
$string['privacy:metadata:ver:version'] = 'Number of the version.';
$string['publish'] = 'Publish';
$string['publishastemplate'] = 'Publish as template';
$string['published'] = 'The template "{$a->name}" was saved as version {$a->version}.';
$string['publishintro'] = 'The course is saved as a template with the backup of the core, without data of persons. Courses created from the template later get the sections, activities, completion settings and the course image.';
$string['release'] = 'Release';
$string['releasenotallowed'] = 'You may not release the template for all selected categories. Save it as a draft; a person who manages these categories can release it.';
$string['releasetemplate'] = 'Release template {$a}';
$string['restorefailed'] = 'The course could not be created from the template.';
$string['retire'] = 'Take back';
$string['retiretemplate'] = 'Take back template {$a}';
$string['saved'] = 'The template "{$a}" was saved.';
$string['shortnameoptional'] = 'Course short name';
$string['shortnameoptional_help'] = 'Optional. Without a short name the course name is used, with a number if it already exists.';
$string['size'] = 'Size';
$string['sourcecourse'] = 'Source course';
$string['startersinstalled'] = '{$a} starter templates are available.';
$string['starterspending'] = 'The five starter templates (seminar, self-paced course, mandatory training, school subject, blended learning) are created at the next run of the scheduled tasks.';
$string['status'] = 'Status';
$string['status_draft'] = 'Draft';
$string['status_help'] = 'Released templates appear in the selection. Drafts and templates taken back are only visible in the library.';
$string['status_published'] = 'Released';
$string['status_retired'] = 'Taken back';
$string['statuschanged'] = 'Status of the template "{$a->name}": {$a->status}.';
$string['targetcategories'] = 'Released for categories';
$string['targetcategories_help'] = 'The template appears in the selection of these categories, for persons who can create courses there. Choose "All categories" for the whole site.';
$string['task_installstarters'] = 'Create the starter templates';
$string['template'] = 'Template';
$string['templatedescription'] = 'Description';
$string['templatedescription_help'] = 'What the template contains and for which kind of course it is suited. The description is shown in the selection.';
$string['templatename'] = 'Name of the template';
$string['templatenotavailable'] = 'This template is not available for you in this category.';
$string['templatenotforcategory'] = 'The chosen template is not released for this category.';
$string['templatesize'] = '{$a->sections} sections, {$a->activities} activities, version {$a->version}';
$string['templatesizeshort'] = '{$a->sections} sections, {$a->activities} activities';
$string['unknowncategory'] = 'Category {$a}';
$string['version'] = 'Version';
