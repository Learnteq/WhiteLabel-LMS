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
 * English strings of factor_ltqrecovery.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action:manage'] = 'Manage recovery codes';
$string['codefield'] = 'Recovery code';
$string['codeformat'] = 'A recovery code has 12 characters, for example 7KQM-2WXR-H9TD. Hyphens, spaces and lower case letters do not matter.';
$string['codelabel'] = 'Recovery code {$a}';
$string['codesdone'] = 'When you have stored the codes, select Done. The codes will not be shown again.';
$string['codesheading'] = 'Your {$a} new recovery codes';
$string['codeskeep'] = 'Each code works once. Keep them in a safe place that you can reach without your other sign-in method, for example printed or in a password manager. All earlier codes are no longer valid.';
$string['codesonce'] = 'These codes are shown only now.';
$string['codespage'] = 'Recovery codes';
$string['confirmation'] = 'Confirmation';
$string['confirmheading'] = 'Confirm that it is you';
$string['copied'] = 'The codes were copied to the clipboard.';
$string['copy'] = 'Copy codes';
$string['copyfailed'] = 'The codes could not be copied. Select the codes and copy them, or use Download.';
$string['currentpassword'] = 'Your current password';
$string['currentpassword_help'] = 'For your safety, enter the password of your account again before new recovery codes are generated.';
$string['done'] = 'Done';
$string['download'] = 'Download as text file';
$string['downloaded'] = 'The text file with the codes was offered for download.';
$string['error:busy'] = 'The recovery codes are being changed right now. Try again in a moment.';
$string['error:expired'] = 'This page has expired. Open the page of the recovery codes again.';
$string['error:loggedinas'] = 'Recovery codes cannot be generated while you are logged in as another person. Only the person can generate her own codes.';
$string['error:loginnotrecent'] = 'Your sign-in is too long ago. Sign out and in again.';
$string['error:nootherfactor'] = 'Recovery codes replace another sign-in method if it is lost. Set up an authenticator app or a security key first.';
$string['error:notconfirmed'] = 'Confirm that it is you before new recovery codes are generated.';
$string['error:toomanyattempts'] = 'Too many wrong passwords. Sign out and in again to generate recovery codes.';
$string['error:wrongcode'] = 'This recovery code is not valid or has already been used.';
$string['error:wrongpassword'] = 'The password is not correct.';
$string['eventcodesgenerated'] = 'Recovery codes generated';
$string['eventcodeused'] = 'Recovery code used';
$string['feature_recovery'] = 'Recovery codes for multi-factor authentication';
$string['feature_recovery_desc'] = 'People can generate one-time recovery codes and sign in with one of them if their other factor is lost. The factor must also be enabled in the multi-factor authentication of the core.';
$string['fileheading'] = 'Recovery codes for {$a->site} ({$a->url}), generated {$a->time}. Each code works once.';
$string['filename'] = 'recovery-codes';
$string['generate'] = 'Generate recovery codes';
$string['info'] = 'One-time codes for signing in if you lose your authenticator app or security key.';
$string['intro'] = 'Recovery codes let you sign in when your other sign-in method is not at hand. You get {$a} codes; each code works once. They are shown only once and stored only in a form that cannot be read back.';
$string['logindesc'] = 'Enter one of your recovery codes. The code is used up afterwards.';
$string['loginoption'] = 'Use a recovery code';
$string['loginsubmit'] = 'Verify code';
$string['logintitle'] = 'Verify it\'s you with a recovery code';
$string['managefactor'] = 'Manage recovery codes';
$string['manageinfo'] = '{$a->remaining} of {$a->total} recovery codes left.';
$string['message:codesgenerated:body'] = 'New recovery codes were generated for your account at {$a->site} on {$a->time} (address {$a->ip}). All earlier codes are no longer valid. If this was not you, change your password and contact support. Recovery codes: {$a->url}';
$string['message:codesgenerated:subject'] = 'New recovery codes for your account';
$string['message:codeused:body'] = 'A recovery code was used to sign in to your account at {$a->site} on {$a->time} (address {$a->ip}). {$a->remaining} codes are left. If this was not you, change your password, generate new codes and contact support. Recovery codes: {$a->url}';
$string['message:codeused:subject'] = 'A recovery code was used for your account';
$string['messageprovider:codesgenerated'] = 'New recovery codes for your account';
$string['messageprovider:codeused'] = 'Use of a recovery code for your account';
$string['notavailable'] = 'Recovery codes are not available on this site.';
$string['pluginname'] = 'Recovery codes';
$string['print'] = 'Print';
$string['privacy:metadata'] = 'The plugin stores no personal data itself. The hashed recovery codes are stored in the table of the multi-factor authentication of the core (tool_mfa), whose privacy provider exports and deletes them; messages about recovery codes are stored by the messaging system of the core.';
$string['recentloginok'] = 'You signed in a moment ago. Your sign-in counts as confirmation.';
$string['regenerate'] = 'Generate new recovery codes';
$string['regeneratewarning'] = 'New codes replace all earlier codes. Earlier codes stop working at once.';
$string['relogin'] = 'Sign out and in again';
$string['reloginblocked'] = 'Too many wrong passwords. Sign out and in again to generate recovery codes.';
$string['reloginneeded'] = 'For your safety, recovery codes can only be generated within {$a} after signing in. Sign out and in again; you will come back to this page.';
$string['revokefactorconfirmation'] = 'Remove \'{$a}\'? This code can then no longer be used.';
$string['settings:codecount'] = 'Number of codes';
$string['settings:codecount_help'] = 'Number of recovery codes in a new set.';
$string['settings:description'] = 'People generate one-time recovery codes after confirming their identity again and use one code if their other factor is lost. Codes are stored only as hashes. Generating codes requires another active factor with input, so codes are only a replacement. With the default weight of 100, one code alone is enough to sign in, also for privileged roles.';
$string['settings:reauthwindow'] = 'Window for a recent sign-in';
$string['settings:reauthwindow_help'] = 'Accounts without a password stored in Moodle (for example single sign-on) can generate codes only within this time after signing in. Accounts with a password enter it again instead.';
$string['settings:shortdescription'] = 'One-time recovery codes for signing in if another factor is lost.';
$string['settings:warnthreshold'] = 'Warning from remaining codes';
$string['settings:warnthreshold_help'] = 'If this number of codes or fewer is left, people see a warning and a link to generate new codes.';
$string['settings:weight_help'] = 'Weight of one recovery code. With 100 (default), one code alone is enough to sign in, also for privileged roles; the codes then replace a lost factor fully. With a lower weight a code must be combined with other factors.';
$string['setupfactor'] = 'Generate recovery codes';
$string['statusgenerated'] = 'Generated';
$string['statusnone'] = 'You have no recovery codes yet.';
$string['statusremaining'] = 'Codes left';
$string['statusremainingvalue'] = '{$a->remaining} of {$a->total}';
$string['summarycondition'] = 'using a recovery code';
$string['warnfew'] = 'Only {$a} recovery codes are left. Generate new codes.';
$string['warnnone'] = 'You have used your last recovery code. Generate new codes.';
$string['warnone'] = 'Only 1 recovery code is left. Generate new codes.';
