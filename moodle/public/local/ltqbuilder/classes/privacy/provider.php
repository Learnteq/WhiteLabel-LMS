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

namespace local_ltqbuilder\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqbuilder\local\media;
use local_ltqbuilder\persistent\revision;

/**
 * Privacy provider of local_ltqbuilder (Phase 5 data model, section 5).
 *
 * Page content belongs to the organisation (R-DS-01). Personal data are the references to people: who changed a
 * page (usermodified), who wrote a revision (userid, usermodified), who holds or last changed an edit lock (userid,
 * usermodified), who installed a starter site (usermodified) and who uploaded a file to the working area media
 * (userid and author of the file). On a deletion request the author of a revision becomes the marker
 * revision::USER_REMOVED, so the history shows a removed person instead of a system revision, the other
 * references are set to 0 (pseudonymisation pending legal confirmation, OP-5.T09), locks are deleted, and the
 * uploader and author of the person's files are cleared while the files stay, because they are organisation
 * content. The export contains the files the person uploaded. The immutable copies in revisionmedia carry no
 * person. The provider works whether the feature flag is on or off (ADR-0013).
 *
 * @package    local_ltqbuilder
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
        $collection->add_database_table('local_ltqbuilder_page', [
            'kind' => 'privacy:metadata:page:kind',
            'contextid' => 'privacy:metadata:page:contextid',
            'usermodified' => 'privacy:metadata:page:usermodified',
            'timemodified' => 'privacy:metadata:page:timemodified',
        ], 'privacy:metadata:page');
        $collection->add_database_table('local_ltqbuilder_revision', [
            'pageid' => 'privacy:metadata:revision:pageid',
            'status' => 'privacy:metadata:revision:status',
            'userid' => 'privacy:metadata:revision:userid',
            'usermodified' => 'privacy:metadata:revision:usermodified',
            'timecreated' => 'privacy:metadata:revision:timecreated',
        ], 'privacy:metadata:revision');
        $collection->add_database_table('local_ltqbuilder_lock', [
            'pageid' => 'privacy:metadata:lock:pageid',
            'userid' => 'privacy:metadata:lock:userid',
            'timeacquired' => 'privacy:metadata:lock:timeacquired',
            'timeexpires' => 'privacy:metadata:lock:timeexpires',
            'usermodified' => 'privacy:metadata:lock:usermodified',
        ], 'privacy:metadata:lock');
        $collection->add_database_table('local_ltqbuilder_starter', [
            'starterkey' => 'privacy:metadata:starter:starterkey',
            'usermodified' => 'privacy:metadata:starter:usermodified',
            'installedat' => 'privacy:metadata:starter:installedat',
        ], 'privacy:metadata:starter');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        $collection->add_subsystem_link('core_cache', [], 'privacy:metadata:core_cache');
        return $collection;
    }

    /**
     * SQL fragment selecting the ids of pages a user worked on, with named parameters.
     *
     * @param int $userid User id.
     * @return array SQL and parameters.
     */
    private static function pages_sql(int $userid): array {
        $sql = "SELECT p.id
                  FROM {local_ltqbuilder_page} p
                 WHERE p.usermodified = :u1
                    OR EXISTS (SELECT 1 FROM {local_ltqbuilder_revision} r
                                WHERE r.pageid = p.id AND (r.userid = :u2 OR r.usermodified = :u3))
                    OR EXISTS (SELECT 1 FROM {local_ltqbuilder_lock} l
                                WHERE l.pageid = p.id AND (l.userid = :u4 OR l.usermodified = :u5))
                    OR EXISTS (SELECT 1 FROM {files} f
                                WHERE f.component = 'local_ltqbuilder' AND f.filearea = :area
                                      AND f.itemid = p.id AND f.contextid = p.contextid AND f.userid = :u6)";
        return [$sql, ['u1' => $userid, 'u2' => $userid, 'u3' => $userid, 'u4' => $userid, 'u5' => $userid,
            'u6' => $userid, 'area' => media::FILEAREA]];
    }

    /**
     * Contexts with data of the user.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        [$pages, $params] = self::pages_sql($userid);
        $contextlist->add_from_sql("SELECT DISTINCT contextid FROM {local_ltqbuilder_page} WHERE id IN ({$pages})", $params);
        $contextlist->add_from_sql(
            "SELECT ctx.id FROM {context} ctx
                                     WHERE ctx.contextlevel = :level
                                       AND EXISTS (SELECT 1 FROM {local_ltqbuilder_starter} s WHERE s.usermodified = :userid)",
            ['level' => CONTEXT_SYSTEM, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist User list to fill.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        $params = ['contextid' => $context->id];
        $userlist->add_from_sql('usermodified', "SELECT usermodified FROM {local_ltqbuilder_page}
                                                  WHERE contextid = :contextid AND usermodified > 0", $params);
        foreach (['userid', 'usermodified'] as $field) {
            $userlist->add_from_sql($field, "SELECT r.{$field} FROM {local_ltqbuilder_revision} r
                                               JOIN {local_ltqbuilder_page} p ON p.id = r.pageid
                                              WHERE p.contextid = :contextid AND r.{$field} > 0", $params);
        }
        foreach (['userid', 'usermodified'] as $field) {
            $userlist->add_from_sql($field, "SELECT l.{$field} FROM {local_ltqbuilder_lock} l
                                               JOIN {local_ltqbuilder_page} p ON p.id = l.pageid
                                              WHERE p.contextid = :contextid AND l.{$field} > 0", $params);
        }
        $userlist->add_from_sql(
            'userid',
            "SELECT f.userid FROM {files} f
               JOIN {local_ltqbuilder_page} p ON p.id = f.itemid AND p.contextid = f.contextid
              WHERE f.component = 'local_ltqbuilder' AND f.filearea = :area
                    AND f.contextid = :contextid AND f.userid > 0",
            $params + ['area' => media::FILEAREA]
        );
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql('usermodified', "SELECT usermodified FROM {local_ltqbuilder_starter}
                                                      WHERE usermodified > 0", []);
        }
    }

    /**
     * Export the data of the user: pages, own revisions, locks, starter sites and the media of these pages.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        [$pagessql, $params] = self::pages_sql($userid);
        $path = [get_string('privacy:path', 'local_ltqbuilder')];
        foreach ($contextlist->get_contexts() as $context) {
            $pages = $DB->get_records_sql(
                "SELECT * FROM {local_ltqbuilder_page}
                                            WHERE contextid = :contextid AND id IN ({$pagessql}) ORDER BY id",
                $params + ['contextid' => $context->id]
            );
            $data = ['pages' => []];
            foreach ($pages as $page) {
                $revisions = $DB->get_records_select(
                    'local_ltqbuilder_revision',
                    'pageid = :pageid AND (userid = :userid OR usermodified = :usermodified)',
                    ['pageid' => $page->id, 'userid' => $userid, 'usermodified' => $userid],
                    'id'
                );
                $lock = $DB->get_record_select(
                    'local_ltqbuilder_lock',
                    'pageid = :pageid AND (userid = :userid OR usermodified = :usermodified)',
                    ['pageid' => $page->id, 'userid' => $userid, 'usermodified' => $userid]
                );
                $data['pages'][] = (object) [
                    'uuid' => $page->uuid,
                    'kind' => $page->kind,
                    'lang' => $page->lang,
                    'modifiedbyyou' => transform::yesno((int) $page->usermodified === $userid),
                    'timemodified' => transform::datetime($page->timemodified),
                    'revisions' => array_values(array_map(fn($r) => (object) [
                        'id' => (int) $r->id,
                        'status' => $r->status,
                        'author' => transform::yesno((int) $r->userid === $userid),
                        'timecreated' => transform::datetime($r->timecreated),
                    ], $revisions)),
                    'lock' => $lock ? (object) [
                        'holder' => transform::yesno((int) $lock->userid === $userid),
                        'timeacquired' => transform::datetime($lock->timeacquired),
                        'timeexpires' => transform::datetime($lock->timeexpires),
                    ] : null,
                ];
                // Only the files the person uploaded; the other media of the page belong to other people.
                $files = get_file_storage()->get_area_files(
                    $context->id,
                    'local_ltqbuilder',
                    media::FILEAREA,
                    (int) $page->id,
                    'filename',
                    false
                );
                foreach ($files as $file) {
                    if ((int) $file->get_userid() === $userid) {
                        writer::with_context($context)->export_file(array_merge($path, [$page->uuid]), $file);
                    }
                }
            }
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                $starters = $DB->get_records('local_ltqbuilder_starter', ['usermodified' => $userid], 'id');
                $data['starters'] = array_values(array_map(fn($s) => (object) [
                    'starterkey' => $s->starterkey,
                    'version' => $s->version,
                    'installedat' => transform::datetime($s->installedat),
                ], $starters));
            }
            if ($data['pages'] || !empty($data['starters'])) {
                writer::with_context($context)->export_data($path, (object) $data);
            }
        }
    }

    /**
     * Remove the references to all users in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        $pageids = $DB->get_fieldset_select('local_ltqbuilder_page', 'id', 'contextid = :contextid', ['contextid' => $context->id]);
        $DB->set_field('local_ltqbuilder_page', 'usermodified', 0, ['contextid' => $context->id]);
        if ($pageids) {
            [$insql, $params] = $DB->get_in_or_equal($pageids, SQL_PARAMS_NAMED);
            $DB->set_field_select(
                'local_ltqbuilder_revision',
                'userid',
                revision::USER_REMOVED,
                "pageid {$insql} AND userid > 0",
                $params
            );
            $DB->set_field_select('local_ltqbuilder_revision', 'usermodified', 0, "pageid {$insql}", $params);
            $DB->delete_records_select('local_ltqbuilder_lock', "pageid {$insql}", $params);
        }
        self::clear_file_authors($context, null);
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field('local_ltqbuilder_starter', 'usermodified', 0, []);
        }
    }

    /**
     * Remove the references to the user in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users_in_context($context, [$userid]);
        }
    }

    /**
     * Clear uploader and author of files in the working area media of a context. The files stay, they are content
     * of the organisation.
     *
     * The File API has no setter for the uploader, so the plugin updates the records of its own file area.
     *
     * @param \context $context Context.
     * @param int[]|null $userids Users, null for all.
     * @return void
     */
    private static function clear_file_authors(\context $context, ?array $userids): void {
        global $DB;
        $where = 'component = :component AND filearea = :filearea AND contextid = :contextid AND userid IS NOT NULL';
        $params = ['component' => 'local_ltqbuilder', 'filearea' => media::FILEAREA, 'contextid' => $context->id];
        if ($userids !== null) {
            [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'f');
            $where .= " AND userid {$usersql}";
            $params += $userparams;
        }
        $DB->set_field_select('files', 'author', null, $where, $params);
        $DB->set_field_select('files', 'userid', null, $where, $params);
    }

    /**
     * Remove the references to the approved users in a context.
     *
     * @param approved_userlist $userlist Approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $userids = array_map('intval', $userlist->get_userids());
        if ($userids) {
            self::delete_users_in_context($userlist->get_context(), $userids);
        }
    }

    /**
     * Remove the references to users in a context.
     *
     * @param \context $context Context.
     * @param int[] $userids Users.
     * @return void
     */
    private static function delete_users_in_context(\context $context, array $userids): void {
        global $DB;
        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        $params = $userparams + ['contextid' => $context->id];
        $DB->set_field_select(
            'local_ltqbuilder_page',
            'usermodified',
            0,
            "contextid = :contextid AND usermodified {$usersql}",
            $params
        );
        $pages = "SELECT id FROM {local_ltqbuilder_page} WHERE contextid = :contextid";
        $DB->set_field_select(
            'local_ltqbuilder_revision',
            'userid',
            revision::USER_REMOVED,
            "pageid IN ({$pages}) AND userid {$usersql}",
            $params
        );
        $DB->set_field_select(
            'local_ltqbuilder_revision',
            'usermodified',
            0,
            "pageid IN ({$pages}) AND usermodified {$usersql}",
            $params
        );
        [$usersql2, $userparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'v');
        $DB->delete_records_select(
            'local_ltqbuilder_lock',
            "pageid IN ({$pages}) AND (userid {$usersql} OR usermodified {$usersql2})",
            $params + $userparams2
        );
        self::clear_file_authors($context, $userids);
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field_select('local_ltqbuilder_starter', 'usermodified', 0, "usermodified {$usersql}", $userparams);
        }
    }
}
