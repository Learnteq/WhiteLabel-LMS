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

namespace tool_ltqpresets\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of tool_ltqpresets.
 *
 * The log of preset runs and the imported presets store the person who started the run or imported the file. The
 * log is evidence of configuration changes, so a deletion request removes the reference to the person and keeps the
 * run (pseudonymisation, 07 section 4.3).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored personal data.
     *
     * @param collection $collection Collection to extend.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('tool_ltqpresets_run', [
            'userid' => 'privacy:metadata:run:userid',
            'action' => 'privacy:metadata:run:action',
            'presetid' => 'privacy:metadata:run:presetid',
            'status' => 'privacy:metadata:run:status',
            'timecreated' => 'privacy:metadata:run:timecreated',
        ], 'privacy:metadata:run');
        $collection->add_database_table('tool_ltqpresets_preset', [
            'userid' => 'privacy:metadata:preset:userid',
            'presetid' => 'privacy:metadata:preset:presetid',
            'timemodified' => 'privacy:metadata:preset:timemodified',
        ], 'privacy:metadata:preset');
        // The preset file of each run lies in the file area run for 90 days and holds configuration only.
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        return $collection;
    }

    /**
     * Contexts with data of a person: the system context if the person started a run or imported a preset.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if (
            $userid > 0 && ($DB->record_exists('tool_ltqpresets_run', ['userid' => $userid])
                || $DB->record_exists('tool_ltqpresets_preset', ['userid' => $userid]))
        ) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Persons with data in a context.
     *
     * @param userlist $userlist List to extend.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {tool_ltqpresets_run} WHERE userid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {tool_ltqpresets_preset} WHERE userid > 0', []);
    }

    /**
     * Export the runs and imports of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $runs = [];
            foreach ($DB->get_records('tool_ltqpresets_run', ['userid' => $userid], 'timecreated, id') as $run) {
                $runs[] = [
                    'uuid' => $run->uuid,
                    'action' => $run->action,
                    'origin' => $run->origin,
                    'presetid' => $run->presetid,
                    'presetversion' => $run->presetversion,
                    'status' => $run->status,
                    'changecount' => (int) $run->changecount,
                    'timecreated' => transform::datetime($run->timecreated),
                ];
            }
            $imports = [];
            foreach ($DB->get_records('tool_ltqpresets_preset', ['userid' => $userid], 'timemodified, id') as $preset) {
                $imports[] = [
                    'presetid' => $preset->presetid,
                    'version' => $preset->version,
                    'timemodified' => transform::datetime($preset->timemodified),
                ];
            }
            $subcontext = [get_string('pluginname', 'tool_ltqpresets')];
            if ($runs) {
                writer::with_context($context)->export_data($subcontext, (object) ['runs' => $runs]);
            }
            if ($imports) {
                writer::with_context($context)->export_related_data($subcontext, 'imports', (object) ['imports' => $imports]);
            }
        }
    }

    /**
     * Remove the reference to all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $DB->set_field_select('tool_ltqpresets_run', 'userid', 0, 'userid > 0');
        $DB->set_field_select('tool_ltqpresets_preset', 'userid', 0, 'userid > 0');
    }

    /**
     * Remove the reference to one person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $userid = (int) $contextlist->get_user()->id;
            $DB->set_field('tool_ltqpresets_run', 'userid', 0, ['userid' => $userid]);
            $DB->set_field('tool_ltqpresets_preset', 'userid', 0, ['userid' => $userid]);
        }
    }

    /**
     * Remove the reference to several persons.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->set_field_select('tool_ltqpresets_run', 'userid', 0, "userid {$insql}", $params);
        $DB->set_field_select('tool_ltqpresets_preset', 'userid', 0, "userid {$insql}", $params);
    }
}
