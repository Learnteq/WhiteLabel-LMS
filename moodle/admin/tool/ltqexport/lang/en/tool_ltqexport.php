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
 * Language strings of tool_ltqexport (English).
 *
 * @package    tool_ltqexport
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additionalplugins'] = 'Elements of additional plugins, skipped when restored on a site without them: {$a}';
$string['allcourses'] = 'All courses of the site';
$string['availableuntil'] = 'Available until';
$string['backtoexports'] = 'Back to the course export';
$string['category'] = 'Category';
$string['cli_filemissing'] = 'The file {$a} does not exist or cannot be read.';
$string['cli_help_manifest'] = 'Writes the manifest ltq-export-manifest 1.0.0 of the instance part of a full export: Moodle release, PHP,
database and all plugins with version and licence. The database dump and the archive of moodledata are made by the
operator; their checksums are added with --files.

Options:
  --files=PATH[,PATH]   Files of the operator (database dump, archive of moodledata) to list with SHA-256 checksums.
  --output=PATH         Write the manifest to this file instead of the standard output.
  --additional-only     List only plugins that are not part of the standard distribution.
  --json                Write one JSON object in the format ltq-cli-result 1.0.0 with the manifest.
  -h, --help            Show this help.

Exit codes: 0 success, 3 the manifest could not be written, 4 invalid call.

Example:
  php admin/tool/ltqexport/cli/manifest.php --files=/backup/db.sql.gz,/backup/moodledata.tar.gz --json';
$string['cli_unknownoption'] = 'Unknown option: {$a}';
$string['cli_writefailed'] = 'The manifest could not be written to {$a}.';
$string['cli_written'] = 'Manifest written to {$a}.';
$string['count_done'] = 'Exported: {$a}';
$string['count_failed'] = 'With errors: {$a}';
$string['count_skipped'] = 'Skipped: {$a}';
$string['count_waiting'] = 'Waiting or running: {$a}';
$string['course'] = 'Course';
$string['coursedeleted'] = 'Deleted course (id {$a})';
$string['courselist'] = 'Courses';
$string['courselist_help'] = 'One course per line or separated by commas. Each entry is a course id, a short name or an ID number. You need the right to export in the category of every course.';
$string['courses'] = 'Courses';
$string['download'] = 'Download package';
$string['downloadedat'] = 'Downloaded completely on {$a}.';
$string['error_nocourses'] = 'The selection contains no course.';
$string['error_nojob'] = 'This export does not exist or is not yours.';
$string['error_nopermissioncategory'] = 'You may not export the courses of this category.';
$string['error_nopermissioncourses'] = 'You may not export these courses: {$a}';
$string['error_nopermissionuserdata'] = 'You may not export these courses with user data: {$a}';
$string['error_request'] = 'The export could not be started: {$a}';
$string['error_scope'] = 'Choose a category or a list of courses.';
$string['error_toomanycourses'] = 'The selection contains {$a->count} courses. One export can contain at most {$a->max} courses; split the selection.';
$string['error_toomanyjobs'] = 'You already have {$a} unfinished exports. Wait until one has finished.';
$string['error_unknowncategory'] = 'This category does not exist.';
$string['error_unknowncourses'] = 'No course matches these entries: {$a}';
$string['eventexportcompleted'] = 'Export ended';
$string['eventexportdownloaded'] = 'Export package downloaded';
$string['eventexportstarted'] = 'Export started';
$string['expireafterdownload'] = 'Delete after the first complete download';
$string['expireafterdownload_desc'] = 'A package is offered for one complete download only. Parallel and partial requests (Range) do not avoid this. The package is then no longer offered and deleted by the scheduled task within about two hours, because the web server may still deliver it (X-Sendfile, X-Accel-Redirect). An aborted download can be repeated. Otherwise the package stays available until the end of its availability.';
$string['expiresafterdownload_hint'] = 'The package is deleted after the first complete download. Keep the file and its checksum in a safe place.';
$string['fail_backup'] = 'The backup failed: {$a}';
$string['fail_nofile'] = 'The backup created no file.';
$string['feature_export'] = 'Course export';
$string['feature_export_desc'] = 'Export of many courses as standard course backups (.mbz) with manifest and checksums, for the portability of the data.';
$string['featuredisabled'] = 'The course export is switched off.';
$string['filelifetime'] = 'Availability of a package';
$string['filelifetime_desc'] = 'Time after which a package is deleted, at most 7 days.';
$string['filename'] = 'File name';
$string['finished'] = 'Ended';
$string['includesub'] = 'Subcategories';
$string['includesub_label'] = 'Include the courses of subcategories';
$string['intro'] = 'Export courses as standard course backups (.mbz) that any Moodle site can restore. The export runs in the background, one course after the other; you can leave this page and come back later. The result is one ZIP file with the backups and a manifest with SHA-256 checksums.';
$string['itemscaption'] = 'Status of the {$a} courses of this export';
$string['jobid'] = 'Identifier';
$string['joblifetime'] = 'Retention of the export records';
$string['joblifetime_desc'] = 'Time after which the record of an export (who exported which courses when) is deleted, at least 30 days and at most one year. The packages themselves are deleted much earlier.';
$string['jobscaption'] = 'Your exports ({$a})';
$string['jobstarted'] = 'The export of {$a} courses was started.';
$string['jobstatus'] = 'Export status';
$string['jobsummary'] = 'Summary';
$string['ltqexport:export'] = 'Export courses as course backups';
$string['ltqexport:exportuserdata'] = 'Export courses with user data';
$string['manifestsha256'] = 'SHA-256 of the manifest';
$string['maxactivejobs'] = 'Unfinished exports per person';
$string['maxactivejobs_desc'] = 'Number of exports a person may have running at the same time.';
$string['maxcourses'] = 'Courses per export';
$string['maxcourses_desc'] = 'Largest number of courses in one export. Larger selections have to be split, so that a package stays manageable.';
$string['message_done_body'] = 'Your course export has finished: {$a->count} of {$a->total} courses were exported. Download the package here: {$a->url}';
$string['message_done_subject'] = 'Your course export is ready';
$string['message_failed_body'] = 'Your course export has ended without package: none of the {$a->total} courses could be exported. Details: {$a->url}';
$string['message_failed_subject'] = 'Your course export failed';
$string['messageprovider:exportfinished'] = 'Course export has ended';
$string['newexport'] = 'New export';
$string['nojobs'] = 'You have not started any export yet.';
$string['note_nouserdata'] = 'Exported without user data: the backup settings of the site or your rights in this course (moodle/backup:userinfo) do not allow user data.';
$string['note_settinglocked'] = 'The backup setting {$a} is locked by the administration and was left unchanged.';
$string['notes'] = 'Notes';
$string['package'] = 'Package';
$string['packagedownloadedexpired'] = 'The package was downloaded completely on {$a} and is no longer offered. It is deleted shortly. Start a new export if you need the courses again.';
$string['packageexpired'] = 'The package expired on {$a} and is no longer available. Start a new export if you need the courses again.';
$string['packagefailed'] = 'No course could be exported, so there is no package. The table shows the reasons.';
$string['packagesha256'] = 'SHA-256 of the package';
$string['percent'] = '{$a} %';
$string['pluginname'] = 'Course export';
$string['privacy:metadata:core_files'] = 'The package of an export and the course backups of a running export are stored as files of the person who started it.';
$string['privacy:metadata:core_message'] = 'The person who started an export gets a notification when it has ended.';
$string['privacy:metadata:job'] = 'Export jobs with the person who started them.';
$string['privacy:metadata:job:kind'] = 'Kind of the export.';
$string['privacy:metadata:job:params'] = 'Selection of the export: category or list, subcategories, user data.';
$string['privacy:metadata:job:status'] = 'Status of the export.';
$string['privacy:metadata:job:timecreated'] = 'Time of the start.';
$string['privacy:metadata:job:timedownloaded'] = 'Time of the first complete download.';
$string['privacy:metadata:job:timeexpires'] = 'End of the availability of the package.';
$string['privacy:metadata:job:timefinished'] = 'Time of the end.';
$string['privacy:metadata:job:userid'] = 'Person who started the export.';
$string['privacy:metadata:job:uuid'] = 'Identifier of the export.';
$string['progress'] = 'Progress';
$string['progresstext'] = '{$a->finished} of {$a->total} courses finished ({$a->percent} %). Status: {$a->status}.';
$string['runninghint'] = 'The export runs in the background. This page shows the progress; you can leave it and come back later. You also get a notification at the end.';
$string['scope'] = 'Selection';
$string['scope_category'] = 'Courses of a category';
$string['scope_help'] = 'Export all courses of a category (optionally with its subcategories) or a list of single courses.';
$string['scope_list'] = 'List of courses';
$string['settings'] = 'Course export settings';
$string['showresult'] = 'The export has ended. Show the result.';
$string['size'] = 'Size';
$string['skip_coursedeleted'] = 'The course was deleted after the start of the export.';
$string['skip_nobackupright'] = 'You lack the right to back up this course (moodle/backup:backupcourse).';
$string['skip_nodownloadright'] = 'You lack the right to download backups of this course (moodle/backup:downloadfile).';
$string['skip_nopermission'] = 'You no longer have the right to export this course.';
$string['skip_nouser'] = 'The account that started the export is no longer active.';
$string['started'] = 'Started';
$string['startexport'] = 'Start export';
$string['status'] = 'Status';
$string['status_done'] = 'Done';
$string['status_expired'] = 'Expired';
$string['status_failed'] = 'Failed';
$string['status_queued'] = 'Queued';
$string['status_running'] = 'Running';
$string['status_skipped'] = 'Skipped';
$string['task_cleanup'] = 'Delete expired course exports';
$string['task_exportcourse'] = 'Export a course';
$string['task_finalisejob'] = 'Pack a course export';
$string['userdata'] = 'User data';
$string['userdata_help'] = 'Without user data, the backups contain the content of the courses only: activities, resources, files, question banks, settings. With user data, they also contain participants, submissions, grades and completion; they then hold personal data, which only people with the right may export. Your rights in each course decide in addition.';
$string['userdata_label'] = 'Include user data (participants, submissions, grades)';
$string['userdata_none'] = 'Without user data. You do not have the right to export user data.';
$string['yourexports'] = 'Your exports';
