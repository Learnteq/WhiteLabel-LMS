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
 * English strings of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actor'] = 'Actor';
$string['affected'] = 'Affected person';
$string['allcategories'] = 'All categories';
$string['auditor:active'] = 'Active access';
$string['auditor:add'] = 'Grant access';
$string['auditor:ended'] = 'Ended on';
$string['auditor:endedaccess'] = 'Ended access';
$string['auditor:error:expirypast'] = 'The end of the access must be in the future.';
$string['auditor:error:expirytoolate'] = 'The access may last at most {$a} days.';
$string['auditor:error:usernotfound'] = 'No active account has this user name.';
$string['auditor:expires'] = 'Access until';
$string['auditor:granted'] = 'Read access to the security log and the data protection evidence granted to {$a->name} until {$a->date}.';
$string['auditor:grantedby'] = 'Granted by';
$string['auditor:grantedon'] = 'Granted on';
$string['auditor:intro'] = 'Auditors read the security log and the data protection evidence and can change nothing. Their access ends on its own on the date you set. Every view and every download of an auditor is recorded in the security log.';
$string['auditor:none'] = 'Nobody has access as an auditor at the moment.';
$string['auditor:person'] = 'Person';
$string['auditor:reason'] = 'Reason';
$string['auditor:reason:expired'] = 'Date reached';
$string['auditor:reason:removed'] = 'Role assignment removed';
$string['auditor:reason:replaced'] = 'Replaced by a new grant';
$string['auditor:reason:revoked'] = 'Revoked';
$string['auditor:revoke'] = 'Revoke access of {$a}';
$string['auditor:revoked'] = 'Access revoked.';
$string['auditor:unknown'] = 'Deleted account';
$string['auditor:username'] = 'User name';
$string['auditor:username_help'] = 'The user name of the account of the auditor on this site. The account must exist and be active.';
$string['auditors'] = 'Auditors of the security log';
$string['category'] = 'Category';
$string['category:auth'] = 'Accounts and authentication';
$string['category:config'] = 'Configuration';
$string['category:export'] = 'Data exports';
$string['category:login'] = 'Sign-in';
$string['category:role'] = 'Roles and capabilities';
$string['change:changed'] = 'changed';
$string['change:empty'] = '(empty)';
$string['change:filter'] = 'Show';
$string['change:intro'] = 'Changes of settings, feature flags, roles and plugins from the security log. Values of settings come from the configuration log of the site. Values of passwords, keys and tokens are never shown: such a setting only reads "changed".';
$string['change:kind'] = 'Kind';
$string['change:kind:all'] = 'All changes';
$string['change:kind:feature'] = 'Feature flags';
$string['change:kind:plugin'] = 'Plugins';
$string['change:kind:role'] = 'Roles and capabilities';
$string['change:kind:setting'] = 'Settings';
$string['change:new'] = 'New value';
$string['change:none'] = 'No changes were recorded for this choice.';
$string['change:notinstalled'] = '(not installed)';
$string['change:notrecorded'] = '(not recorded)';
$string['change:notset'] = '(not set)';
$string['change:old'] = 'Old value';
$string['change:person'] = 'Person';
$string['change:pluginnote'] = 'Plugins: the site notices an installation, update or removal within 15 minutes. The entry carries the time it was noticed and no person.';
$string['change:role'] = 'Role {$a}';
$string['change:state:inherit'] = 'inherited';
$string['change:state:off'] = 'off';
$string['change:state:on'] = 'on';
$string['change:subject'] = 'Setting';
$string['change:total'] = 'Changes: {$a}';
$string['change:valuegone'] = '(value no longer available)';
$string['changes'] = 'Change log of the configuration';
$string['context'] = 'Context';
$string['dataprotection'] = 'Data protection evidence';
$string['dataprotection:acceptances'] = 'Acceptances';
$string['dataprotection:completed'] = 'Completed';
$string['dataprotection:component'] = 'Component';
$string['dataprotection:created'] = 'Created';
$string['dataprotection:days'] = 'Processing time in days';
$string['dataprotection:firstaccepted'] = 'First acceptance';
$string['dataprotection:id'] = 'Number';
$string['dataprotection:lastaccepted'] = 'Last acceptance';
$string['dataprotection:noentries'] = 'No entries.';
$string['dataprotection:none'] = 'none';
$string['dataprotection:open'] = 'open';
$string['dataprotection:overdue'] = 'Over 30 days';
$string['dataprotection:plugin'] = 'Plugin';
$string['dataprotection:policies'] = 'Policy versions';
$string['dataprotection:policiesnote'] = 'Moodle does not record from when to when a version applied. Shown are the state of today, the creation date and the first and last acceptance; they do not replace a period of validity.';
$string['dataprotection:policy'] = 'Policy';
$string['dataprotection:provider:missing'] = 'Privacy provider missing';
$string['dataprotection:provider:present'] = 'Privacy provider present';
$string['dataprotection:providers'] = 'Privacy providers';
$string['dataprotection:providersnote'] = 'Check of the Privacy API of the Moodle core for every installed plugin. An incomplete provider counts as missing.';
$string['dataprotection:received'] = 'Received';
$string['dataprotection:requests'] = 'Data requests';
$string['dataprotection:requestsnote'] = 'Requests from the data privacy tool of Moodle, newest first. The duration counts started days, for open requests up to today. The last change of a finished request counts as its completion; for expired exports Moodle overwrites that time, so it is unknown.';
$string['dataprotection:state:active'] = 'active';
$string['dataprotection:state:archived'] = 'archived';
$string['dataprotection:state:draft'] = 'draft';
$string['dataprotection:status'] = 'Status';
$string['dataprotection:table'] = 'Table of the data protection evidence';
$string['dataprotection:total'] = 'Number of entries: {$a}';
$string['dataprotection:type'] = 'Type';
$string['dataprotection:unknown'] = 'unknown';
$string['dataprotection:version'] = 'Version';
$string['details'] = 'Details';
$string['downloadcsv'] = 'Download the filtered entries as CSV';
$string['event'] = 'Event';
$string['event:auditorended'] = 'Access of an auditor ended';
$string['event:auditorgranted'] = 'Access for an auditor granted';
$string['event:dataprotectionviewed'] = 'Data protection evidence viewed by an auditor';
$string['event:logdownloaded'] = 'Security log downloaded as CSV';
$string['event:logread'] = 'Security log read through the web service';
$string['event:logviewed'] = 'Security log viewed by an auditor';
$string['event:plugininstalled'] = 'Plugin installed';
$string['event:pluginremoved'] = 'Plugin removed';
$string['event:pluginupdated'] = 'Plugin or core updated';
$string['event:sourcedownloaded'] = 'Report of the audit centre downloaded by an auditor';
$string['event:sourceviewed'] = 'Report of the audit centre viewed by an auditor';
$string['event:usersuspended'] = 'Account suspended';
$string['event:userunsuspended'] = 'Account no longer suspended';
$string['feature_seclog'] = 'Security log';
$string['feature_seclog_desc'] = 'Records sign-ins, role and capability changes, configuration changes, data exports and changes of accounts and authentication in a log that administrators cannot change or delete, and forwards each entry to the central logging (US-E19-010).';
$string['featuredisabled'] = 'The security log is switched off in the control console.';
$string['featureoffnotice'] = 'The security log is switched off in the control console. No new entries are recorded; existing entries are kept until the end of the retention period.';
$string['filtercategory'] = 'Category';
$string['filterdatefrom'] = 'From (date)';
$string['filterdateto'] = 'To (date)';
$string['filterip'] = 'IP address';
$string['filterip_help'] = 'Exact address, or the beginning ending with a dot or colon, for example 192.0.2.';
$string['filters'] = 'Filter the security log';
$string['filteruser'] = 'Account';
$string['filteruser_help'] = 'User name, e-mail address or ID; "id:" before a number searches only by ID. Shows entries in which the account acted or was affected.';
$string['forward'] = 'Forwarding to central logging';
$string['forward:errorlog'] = 'PHP error log';
$string['forward:none'] = 'No forwarding (the table is the only source)';
$string['forward:stderr'] = 'Standard error output of the PHP process (platform default)';
$string['forward:syslog'] = 'Syslog (facility auth, identity ltq-seclog)';
$string['forward_desc'] = 'Each entry is written additionally as one line in the format ltq-seclog 1.0.0 (JSON Lines) with numeric IDs only, no names. On the platform, Fluent Bit collects the standard error output. Self-hosted sites can choose another target or switch forwarding off. A failed forwarding never blocks the request.';
$string['ip'] = 'IP address';
$string['logcaption'] = 'Entries of the security log, newest first';
$string['loginas'] = 'in a "log in as" session';
$string['ltqaudit:manageauditors'] = 'Grant and revoke the access of auditors to the security log';
$string['ltqaudit:viewsecuritylog'] = 'View and download the security log';
$string['nobody'] = 'none';
$string['noentries'] = 'No entries match the filters.';
$string['noip'] = 'none (command line or task)';
$string['nopurges'] = 'No deletion run yet.';
$string['origin'] = 'origin: {$a}';
$string['personwithid'] = '{$a->name} (ID {$a->id})';
$string['pluginname'] = 'Audit centre';
$string['privacy:export:actor'] = 'Actor';
$string['privacy:export:affected'] = 'Affected person';
$string['privacy:metadata:centrallogging'] = 'Each security log entry is forwarded as a line to the central logging of the platform, which keeps it with the full IP address for 7 days and with a shortened IP address for up to 30 days.';
$string['privacy:metadata:centrallogging:actor'] = 'ID of the person who acted';
$string['privacy:metadata:centrallogging:event'] = 'Name of the event';
$string['privacy:metadata:centrallogging:ip'] = 'IP address of the request';
$string['privacy:metadata:centrallogging:related'] = 'ID of the person affected';
$string['privacy:metadata:centrallogging:ts'] = 'Time of the event';
$string['privacy:metadata:grant'] = 'Grants of the auditor role: who had read access to the security log, from when until when, and who granted and ended it. Ended grants stay as evidence without a time limit; after the deletion of an account they stay without the person.';
$string['privacy:metadata:grant:endedby'] = 'Person who ended the access';
$string['privacy:metadata:grant:endreason'] = 'Why the access ended';
$string['privacy:metadata:grant:grantedby'] = 'Person who granted the access';
$string['privacy:metadata:grant:timecreated'] = 'Time the access was granted';
$string['privacy:metadata:grant:timeended'] = 'Time the access ended';
$string['privacy:metadata:grant:timeexpires'] = 'Date the access ends on its own';
$string['privacy:metadata:grant:userid'] = 'Person with the access';
$string['privacy:metadata:seclog'] = 'Security log for the analysis of security incidents (US-E19-010). Kept for the retention period (default three years); a deletion request replaces every reference to the person (actor, affected person, account id and account context) by a pseudonym.';
$string['privacy:metadata:seclog:actorid'] = 'Person who acted';
$string['privacy:metadata:seclog:category'] = 'Category of the event';
$string['privacy:metadata:seclog:contextid'] = 'Context of the event';
$string['privacy:metadata:seclog:eventname'] = 'Name of the event';
$string['privacy:metadata:seclog:ip'] = 'IP address of the request';
$string['privacy:metadata:seclog:payload'] = 'Identifiers and states of the event without names';
$string['privacy:metadata:seclog:relateduserid'] = 'Person affected';
$string['privacy:metadata:seclog:timecreated'] = 'Time of the event';
$string['pseudonym'] = 'pseudonym {$a}';
$string['purgecutoff'] = 'Deleted entries before';
$string['purgedeleted'] = 'Number deleted';
$string['purgelog'] = 'Deletion log';
$string['purgerule'] = '{$a} days';
$string['purgerulecolumn'] = 'Retention rule';
$string['purgestatus'] = 'Result';
$string['purgestatus:done'] = 'Done';
$string['purgestatus:failed'] = 'Failed';
$string['purgetime'] = 'Time of the run';
$string['retention'] = 'Retention of the security log';
$string['retention_desc'] = 'Entries older than this are deleted by a daily scheduled task; each run is recorded in the deletion log without the content of the deleted entries, and every change of this setting is logged with the old and the new value. Default and minimum three years (category audit log), at most ten years.';
$string['role:description'] = 'Reads the security log and the data protection evidence until the date of the grant and can change nothing. The role is assigned on the page "Auditors of the security log", not by hand.';
$string['role:name'] = 'Auditor';
$string['securitylog'] = 'Security log';
$string['show'] = 'Show';
$string['source:unavailable'] = 'This report is currently not available.';
$string['source:unknown'] = 'This report source does not exist.';
$string['sources'] = 'Audit centre reports';
$string['summary'] = '{$a->total} entries match the filters. Entries are kept for {$a->days} days and cannot be changed or deleted.';
$string['task:detectpluginchanges'] = 'Notice installed, updated and removed plugins';
$string['task:expireauditors'] = 'End the access of auditors whose date is reached';
$string['task:purge'] = 'Delete security log entries after the retention period';
$string['time'] = 'Time';
$string['unknownuser'] = 'unknown account (ID {$a})';
$string['userambiguous'] = 'The number in the field Account is the user name of one account and the ID of another account, so no entries are shown. Enter "id:" before the number to search by ID, or enter the e-mail address.';
$string['usernotfound'] = 'No account matches the value in the field Account, so no entries are shown.';
