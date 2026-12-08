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

namespace local_ltqcontent\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;

/**
 * Privacy provider of local_ltqcontent.
 *
 * Metadata and the origin of content are content, not personal data: the reviewing party is a role. Personal data
 * are only the reference to the person who changed metadata or a field profile last (usermodified) and the
 * assignment of a field profile to a service user. On a deletion request the reference is set to 0 and the
 * metadata stay with the content. Assignments of a field profile to a service user are exported but kept: they are
 * the access configuration of a service account, and removing them would give the account a wider profile
 * (QA-C0.1.0-002). They are removed when the account itself is deleted. The calls of the content interface are
 * logged through the event content_retrieved in the logs of the core, which have their own provider.
 *
 * @package    local_ltqcontent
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
     * @param collection $collection Collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(metadata::TABLE, [
            'contextid' => 'privacy:metadata:meta:contextid',
            'provenance' => 'privacy:metadata:meta:provenance',
            'usermodified' => 'privacy:metadata:meta:usermodified',
            'timemodified' => 'privacy:metadata:meta:timemodified',
        ], 'privacy:metadata:meta');
        $collection->add_database_table(fieldprofile::TABLE, [
            'shortname' => 'privacy:metadata:profile:shortname',
            'usermodified' => 'privacy:metadata:profile:usermodified',
            'timemodified' => 'privacy:metadata:profile:timemodified',
        ], 'privacy:metadata:profile');
        $collection->add_database_table(fieldprofile::MAP_TABLE, [
            'profileid' => 'privacy:metadata:profmap:profileid',
            'subjectid' => 'privacy:metadata:profmap:subjectid',
            'timecreated' => 'privacy:metadata:profmap:timecreated',
        ], 'privacy:metadata:profmap');
        return $collection;
    }

    /**
     * Contexts with data of the person: contexts of metadata changed last by the person, and the system context
     * for field profiles and assignments.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT contextid FROM {' . metadata::TABLE . '} WHERE usermodified = :userid',
            ['userid' => $userid]
        );
        $insystem = $DB->record_exists(fieldprofile::TABLE, ['usermodified' => $userid])
            || $DB->record_exists(fieldprofile::MAP_TABLE, ['subjecttype' => fieldprofile::SUBJECT_USER,
                'subjectid' => $userid]);
        if ($insystem) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Persons with data in a context.
     *
     * @param userlist $userlist List to fill.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {' . fieldprofile::TABLE . '}
                WHERE usermodified <> 0', []);
            $userlist->add_from_sql('subjectid', 'SELECT subjectid FROM {' . fieldprofile::MAP_TABLE . '}
                WHERE subjecttype = :type', ['type' => fieldprofile::SUBJECT_USER]);
            return;
        }
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {' . metadata::TABLE . '}
            WHERE contextid = :contextid AND usermodified <> 0', ['contextid' => $context->id]);
    }

    /**
     * Export the data of the person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::export_system($context, $userid);
                continue;
            }
            $records = $DB->get_records(metadata::TABLE, ['contextid' => $context->id, 'usermodified' => $userid]);
            foreach ($records as $record) {
                $values = metadata::export($record);
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:metadata', 'local_ltqcontent')],
                    (object) [
                        'objective' => $values['objective'],
                        'level' => $values['level'],
                        'duration' => $values['duration'],
                        'lang' => $values['lang'],
                        'license' => $values['license'],
                        'provenance' => $values['provenance'],
                        'provenancemethod' => $values['provenancemethod'],
                        'reviewerrole' => $values['reviewerrole'],
                        'timereviewed' => $values['timereviewed'] ? transform::date($values['timereviewed']) : '',
                        'timemodified' => transform::datetime((int) $record->timemodified),
                        'changedbyyou' => transform::yesno(true),
                    ]
                );
            }
        }
    }

    /**
     * Export field profiles changed last by the person and its assignments.
     *
     * @param \context $context System context.
     * @param int $userid User id.
     * @return void
     */
    private static function export_system(\context $context, int $userid): void {
        global $DB;
        $profiles = [];
        foreach ($DB->get_records(fieldprofile::TABLE, ['usermodified' => $userid], 'id ASC') as $profile) {
            $profiles[] = [
                'shortname' => $profile->shortname,
                'name' => $profile->name,
                'timemodified' => transform::datetime((int) $profile->timemodified),
            ];
        }
        $assignments = [];
        $sql = 'SELECT m.id, p.shortname, p.name, m.timecreated
                  FROM {' . fieldprofile::MAP_TABLE . '} m
                  JOIN {' . fieldprofile::TABLE . '} p ON p.id = m.profileid
                 WHERE m.subjecttype = :type AND m.subjectid = :userid';
        foreach ($DB->get_records_sql($sql, ['type' => fieldprofile::SUBJECT_USER, 'userid' => $userid]) as $map) {
            $assignments[] = [
                'shortname' => $map->shortname,
                'name' => $map->name,
                'timecreated' => transform::datetime((int) $map->timecreated),
            ];
        }
        if ($profiles === [] && $assignments === []) {
            return;
        }
        writer::with_context($context)->export_data(
            [get_string('privacy:path:fieldprofiles', 'local_ltqcontent')],
            (object) ['changedprofiles' => $profiles, 'assignedprofiles' => $assignments]
        );
    }

    /**
     * Remove the reference to all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field(fieldprofile::TABLE, 'usermodified', 0, []);
            return;
        }
        $DB->set_field(metadata::TABLE, 'usermodified', 0, ['contextid' => $context->id]);
    }

    /**
     * Remove the reference to the person in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                $DB->set_field(fieldprofile::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
                continue;
            }
            $DB->set_field(metadata::TABLE, 'usermodified', 0, ['contextid' => $context->id, 'usermodified' => $userid]);
        }
    }

    /**
     * Remove the reference to the persons of a list in a context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if ($userids === []) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field_select(fieldprofile::TABLE, 'usermodified', 0, "usermodified {$insql}", $params);
            return;
        }
        $params['contextid'] = $context->id;
        $DB->set_field_select(
            metadata::TABLE,
            'usermodified',
            0,
            "contextid = :contextid AND usermodified {$insql}",
            $params
        );
    }
}
