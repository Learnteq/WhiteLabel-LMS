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
 * English strings of local_ltqterms.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activate'] = 'Activate terminology set "{$a}"';
$string['applied'] = '{$a->applied} texts replaced, {$a->skipped} left alone.';
$string['component'] = 'Component';
$string['customlanglink'] = 'Language customisation of Moodle';
$string['eventterminologyupdated'] = 'Terminology set activated or removed';
$string['feature_terms'] = 'Terminology';
$string['feature_terms_desc'] = 'Terminology sets replace terms such as "course" or "participants" on the whole site through the language customisation of Moodle.';
$string['intro'] = 'A terminology set replaces terms of Moodle on the whole site, for example "training" instead of "course". The texts go into the language customisation of Moodle; language packs stay unchanged, and updates of Moodle keep the texts.';
$string['isactive'] = 'active';
$string['ltqterms:manage'] = 'Manage the terminology of the site';
$string['markreviewed'] = 'Mark list as reviewed';
$string['newheader'] = 'New texts with these terms';
$string['newinfo'] = '{$a} texts of Moodle contain a term of the set and came in since the set was activated or the list was reviewed last, for example with an update. Check whether they need a customisation.';
$string['newmore'] = 'The list shows the first 100 texts.';
$string['nonew'] = 'No new texts since the set was activated or the list was reviewed last.';
$string['norows'] = 'The set has replaced no text.';
$string['pluginname'] = 'Terminology';
$string['privacy:metadata'] = 'The terminology plugin stores no personal data. It remembers which language strings it has customised.';
$string['reason_conflict'] = 'has a customisation of its own that was kept';
$string['reason_missing'] = 'does not exist in this version of Moodle';
$string['remove'] = 'Remove terminology';
$string['removed'] = '{$a->removed} texts restored, {$a->kept} changed texts kept.';
$string['removeheader'] = 'Remove';
$string['removeinfo'] = 'Removing restores the texts of the language pack for all entries listed above as active. Texts that somebody changed afterwards in the language customisation stay as they are.';
$string['reviewed'] = 'List marked as reviewed.';
$string['rowsheader'] = 'Texts replaced by the set "{$a}"';
$string['set_corporate'] = 'Corporate';
$string['set_corporate_desc'] = 'For companies: "training" instead of "course" and "employees" instead of "participants".';
$string['setinfo'] = '{$a->count} texts; maintained for: {$a->languages}; installed on this site: {$a->installed}.';
$string['setsheader'] = 'Terminology sets';
$string['skippedheader'] = 'Texts left alone';
$string['skippedinfo'] = 'The set did not replace these texts.';
$string['state_active'] = 'Active';
$string['state_changed'] = 'Changed afterwards';
$string['state_orphaned'] = 'No longer in Moodle';
$string['state_removed'] = 'Removed by somebody else';
$string['stringid'] = 'String';
$string['text'] = 'Text';
$string['unknownset'] = 'Unknown terminology set: {$a}';
