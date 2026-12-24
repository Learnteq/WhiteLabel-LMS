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

namespace local_ltqaudit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqaudit\local\auditors;
use local_ltqaudit\local\seclog;

/**
 * Privacy provider of local_ltqaudit (pattern P5; 05, section 9.3; 07, section 5).
 *
 * The security log is evidence for the analysis of security incidents (Art. 6 para. 1 lit. c and f GDPR, Art. 32
 * GDPR). All entries belong to the system context. The export contains every entry in which the person acted or was
 * affected; the IP address only where the person acted, because otherwise it is the address of another person (an
 * administrator, or the source of a failed sign-in). A deletion request pseudonymises: every reference to the person
 * (actor, affected person, the object id of account events and the context of the account) is removed and the payload
 * receives a random pseudonym per request, so that the entries of the person stay linked to each other without naming
 * the person; the IP address stays until the end of the retention (07, section 5). The entries are deleted by the
 * retention rule (default three years). Forwarded lines in the central logging of the platform follow the log rule
 * of the platform (05, section 9.5) and are declared as an external location.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Grants a person takes part in: as auditor, as the person who granted or who ended the access. */
    private const GRANT_WHERE = 'userid = :guser OR grantedby = :ggrantedby OR endedby = :gendedby';

    /**
     * Describe the stored personal data.
     *
     * @param collection $collection Collection to extend.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(seclog::TABLE, [
            'eventname' => 'privacy:metadata:seclog:eventname',
            'category' => 'privacy:metadata:seclog:category',
            'actorid' => 'privacy:metadata:seclog:actorid',
            'relateduserid' => 'privacy:metadata:seclog:relateduserid',
            'contextid' => 'privacy:metadata:seclog:contextid',
            'ip' => 'privacy:metadata:seclog:ip',
            'payload' => 'privacy:metadata:seclog:payload',
            'timecreated' => 'privacy:metadata:seclog:timecreated',
        ], 'privacy:metadata:seclog');
        $collection->add_database_table(auditors::TABLE, [
            'userid' => 'privacy:metadata:grant:userid',
            'timeexpires' => 'privacy:metadata:grant:timeexpires',
            'grantedby' => 'privacy:metadata:grant:grantedby',
            'timecreated' => 'privacy:metadata:grant:timecreated',
            'timeended' => 'privacy:metadata:grant:timeended',
            'endreason' => 'privacy:metadata:grant:endreason',
            'endedby' => 'privacy:metadata:grant:endedby',
        ], 'privacy:metadata:grant');
        $collection->add_external_location_link('centrallogging', [
            'actor' => 'privacy:metadata:centrallogging:actor',
            'related' => 'privacy:metadata:centrallogging:related',
            'ip' => 'privacy:metadata:centrallogging:ip',
            'event' => 'privacy:metadata:centrallogging:event',
            'ts' => 'privacy:metadata:centrallogging:ts',
        ], 'privacy:metadata:centrallogging');
        return $collection;
    }

    /**
     * Contexts with data of a person: the system context.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if (
            $DB->record_exists(seclog::TABLE, ['actorid' => $userid])
                || $DB->record_exists(seclog::TABLE, ['relateduserid' => $userid])
                || $DB->record_exists_select(auditors::TABLE, self::GRANT_WHERE, self::grant_params($userid))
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
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('actorid', 'SELECT actorid FROM {local_ltqaudit_seclog} WHERE actorid > 0', []);
        $userlist->add_from_sql(
            'relateduserid',
            'SELECT relateduserid FROM {local_ltqaudit_seclog} WHERE relateduserid > 0',
            []
        );
        foreach (['userid', 'grantedby', 'endedby'] as $field) {
            $userlist->add_from_sql($field, "SELECT $field FROM {local_ltqaudit_grant} WHERE $field > 0", []);
        }
    }

    /**
     * Export the entries in which the person acted or was affected.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_SYSTEM) {
                continue;
            }
            $entries = [];
            $records = $DB->get_recordset_select(
                seclog::TABLE,
                'actorid = :actorid OR relateduserid = :relateduserid',
                ['actorid' => $userid, 'relateduserid' => $userid],
                'timecreated ASC, id ASC'
            );
            foreach ($records as $record) {
                $payload = seclog::decode_payload($record->payload);
                $entries[] = [
                    'time' => transform::datetime((int) $record->timecreated),
                    'category' => $record->category,
                    'event' => $record->eventname,
                    'role' => (int) $record->actorid === $userid
                        ? get_string('privacy:export:actor', 'local_ltqaudit')
                        : get_string('privacy:export:affected', 'local_ltqaudit'),
                    'contextid' => (int) $record->contextid,
                    // The IP address belongs to the request of the actor; another person's address is not exported.
                    'ip' => (int) $record->actorid === $userid ? $record->ip : null,
                    'details' => $payload['other'] ?? [],
                ];
            }
            $records->close();
            if ($entries) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ltqaudit'), get_string('securitylog', 'local_ltqaudit')],
                    (object) ['entries' => $entries]
                );
            }
            $grants = [];
            $rows = $DB->get_records_select(auditors::TABLE, self::GRANT_WHERE, self::grant_params($userid), 'id ASC');
            foreach ($rows as $grant) {
                // Other persons of the grant are not exported, only the part this person had in it.
                $grants[] = [
                    'auditor' => transform::yesno((int) $grant->userid === $userid),
                    'grantedbyyou' => transform::yesno((int) $grant->grantedby === $userid),
                    'endedbyyou' => transform::yesno((int) $grant->endedby === $userid),
                    'granted' => transform::datetime((int) $grant->timecreated),
                    'expires' => transform::datetime((int) $grant->timeexpires),
                    'ended' => (int) $grant->timeended ? transform::datetime((int) $grant->timeended) : null,
                    'reason' => $grant->endreason,
                ];
            }
            if ($grants) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ltqaudit'), get_string('auditors', 'local_ltqaudit')],
                    (object) ['grants' => $grants]
                );
            }
        }
    }

    /**
     * Pseudonymise the entries of all persons in the system context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userids = array_unique(array_merge(
            $DB->get_fieldset_select(seclog::TABLE, 'DISTINCT actorid', 'actorid > 0'),
            $DB->get_fieldset_select(seclog::TABLE, 'DISTINCT relateduserid', 'relateduserid > 0'),
            $DB->get_fieldset_select(auditors::TABLE, 'DISTINCT userid', 'userid > 0'),
            $DB->get_fieldset_select(auditors::TABLE, 'DISTINCT grantedby', 'grantedby > 0'),
            $DB->get_fieldset_select(auditors::TABLE, 'DISTINCT endedby', 'endedby > 0')
        ));
        foreach ($userids as $userid) {
            self::pseudonymise((int) $userid);
        }
    }

    /**
     * Pseudonymise the entries of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::pseudonymise((int) $contextlist->get_user()->id);
            }
        }
    }

    /**
     * Pseudonymise the entries of several persons.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            self::pseudonymise((int) $userid);
        }
    }

    /**
     * Contexts that identify a person: the context of the account, also when the account and its context were
     * deleted already (then it is known from the entries of the creation and the deletion of the account).
     *
     * @param int $userid Person.
     * @return int[]
     */
    private static function user_contextids(int $userid): array {
        global $DB;
        $contextids = [];
        $context = \context_user::instance($userid, IGNORE_MISSING);
        if ($context) {
            $contextids[] = (int) $context->id;
        }
        $records = $DB->get_recordset_select(
            seclog::TABLE,
            'relateduserid = :userid AND (eventname = :created OR eventname = :deleted)',
            ['userid' => $userid, 'created' => '\core\event\user_created', 'deleted' => '\core\event\user_deleted'],
            'id ASC',
            'id, contextid'
        );
        foreach ($records as $record) {
            $contextids[] = (int) $record->contextid;
        }
        $records->close();
        $system = (int) \context_system::instance()->id;
        return array_values(array_unique(array_filter($contextids, fn($id) => $id > 0 && $id !== $system)));
    }

    /**
     * Replace the references to a person by a random pseudonym in the payload (one pseudonym per request, the same for
     * all entries of the person). Removed are: actor and affected person (set to 0), the object id of entries about
     * the account itself (object table user) and the context of the account (set to 0), because both are the id of
     * the person or map to it. Everything else stays, also the IP address.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function pseudonymise(int $userid): void {
        global $DB;
        if ($userid <= 0) {
            return;
        }
        $pseudonym = 'p-' . bin2hex(random_bytes(8));
        // An active access of the person as auditor ends first and outside of the transaction: the core holds back
        // the event of the role assignment until a transaction is committed, and its log entry has to exist before
        // the entries are pseudonymised below.
        foreach ($DB->get_records(auditors::TABLE, ['userid' => $userid, 'timeended' => 0], 'id ASC', 'id') as $grant) {
            auditors::revoke((int) $grant->id);
        }
        $transaction = $DB->start_delegated_transaction();
        $usercontextids = self::user_contextids($userid);
        $records = $DB->get_recordset_select(
            seclog::TABLE,
            'actorid = :actorid OR relateduserid = :relateduserid',
            ['actorid' => $userid, 'relateduserid' => $userid],
            'id ASC',
            'id, actorid, relateduserid, contextid, payload'
        );
        foreach ($records as $record) {
            $payload = seclog::decode_payload($record->payload);
            $pseudonyms = is_array($payload['pseudonym'] ?? null) ? $payload['pseudonym'] : [];
            $update = (object) ['id' => $record->id];
            if ((int) $record->actorid === $userid) {
                $update->actorid = 0;
                $pseudonyms['actor'] = $pseudonym;
            }
            if ((int) $record->relateduserid === $userid) {
                $update->relateduserid = 0;
                $pseudonyms['related'] = $pseudonym;
            }
            if (($payload['objecttable'] ?? '') === 'user' && (int) ($payload['objectid'] ?? 0) === $userid) {
                $payload['objectid'] = null;
            }
            if (in_array((int) $record->contextid, $usercontextids, true)) {
                $update->contextid = 0;
            }
            $payload['pseudonym'] = $pseudonyms;
            $update->payload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            $DB->update_record(seclog::TABLE, $update);
        }
        $records->close();
        // Grants of the auditor role stay as evidence without the person.
        foreach (['userid', 'grantedby', 'endedby'] as $field) {
            $DB->set_field(auditors::TABLE, $field, 0, [$field => $userid]);
        }
        $transaction->allow_commit();
    }

    /**
     * Parameters for GRANT_WHERE.
     *
     * @param int $userid Person.
     * @return array
     */
    private static function grant_params(int $userid): array {
        return ['guser' => $userid, 'ggrantedby' => $userid, 'gendedby' => $userid];
    }
}
