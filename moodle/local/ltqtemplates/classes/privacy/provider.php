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

namespace local_ltqtemplates\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of local_ltqtemplates (pattern P2; 05, section 9.3; 07, section 5).
 *
 * The plugin stores who changed a template last (usermodified), who created a version (userid) and who created a
 * course from a template (userid of the origin). Templates and versions belong to the system context, origins to the
 * context of the created course. The backup files contain no user data and, like the preview images, no reference to a
 * person (files without userid and author, QA-T0.1.0-006); they can contain the author names that files and questions
 * of the source course carry, as every course backup of the core does. A deletion request removes the person from the
 * records (0) and keeps templates, versions and origins.
 * The plugin stores no data about the behaviour of persons (ADR-0007).
 *
 * @package    local_ltqtemplates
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
        $collection->add_database_table('local_ltqtemplates_tpl', [
            'name' => 'privacy:metadata:tpl:name',
            'usermodified' => 'privacy:metadata:tpl:usermodified',
            'timemodified' => 'privacy:metadata:tpl:timemodified',
        ], 'privacy:metadata:tpl');
        $collection->add_database_table('local_ltqtemplates_ver', [
            'version' => 'privacy:metadata:ver:version',
            'userid' => 'privacy:metadata:ver:userid',
            'timecreated' => 'privacy:metadata:ver:timecreated',
        ], 'privacy:metadata:ver');
        $collection->add_database_table('local_ltqtemplates_use', [
            'courseid' => 'privacy:metadata:use:courseid',
            'userid' => 'privacy:metadata:use:userid',
            'timecreated' => 'privacy:metadata:use:timecreated',
        ], 'privacy:metadata:use');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        return $collection;
    }

    /**
     * Contexts with data of a person: the system context for templates and versions, course contexts for origins.
     *
     * @param int $userid Person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if (
            $DB->record_exists('local_ltqtemplates_tpl', ['usermodified' => $userid])
                || $DB->record_exists('local_ltqtemplates_ver', ['userid' => $userid])
        ) {
            $contextlist->add_system_context();
        }
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {local_ltqtemplates_use} u
               JOIN {context} ctx ON ctx.instanceid = u.courseid AND ctx.contextlevel = :courselevel
              WHERE u.userid = :userid',
            ['courselevel' => CONTEXT_COURSE, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Persons with data in a context.
     *
     * @param userlist $userlist List to extend.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {local_ltqtemplates_tpl} WHERE usermodified > 0',
                []
            );
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ltqtemplates_ver} WHERE userid > 0', []);
        } else if ($context->contextlevel == CONTEXT_COURSE) {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_ltqtemplates_use} WHERE courseid = :courseid AND userid > 0',
                ['courseid' => $context->instanceid]
            );
        }
    }

    /**
     * Export the data of a person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        $subcontext = [get_string('pluginname', 'local_ltqtemplates')];
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                $templates = [];
                foreach ($DB->get_records('local_ltqtemplates_tpl', ['usermodified' => $userid], 'id') as $template) {
                    $templates[] = [
                        'name' => format_string($template->name, true, ['context' => $context]),
                        'timemodified' => transform::datetime($template->timemodified),
                    ];
                }
                $sql = 'SELECT v.id, v.version, v.timecreated, t.name
                          FROM {local_ltqtemplates_ver} v
                          JOIN {local_ltqtemplates_tpl} t ON t.id = v.tplid
                         WHERE v.userid = :userid
                      ORDER BY v.id';
                $versions = [];
                foreach ($DB->get_records_sql($sql, ['userid' => $userid]) as $version) {
                    $versions[] = [
                        'template' => format_string($version->name, true, ['context' => $context]),
                        'version' => (int) $version->version,
                        'timecreated' => transform::datetime($version->timecreated),
                    ];
                }
                if ($templates || $versions) {
                    writer::with_context($context)->export_data($subcontext, (object) [
                        'templateschanged' => $templates,
                        'versionscreated' => $versions,
                    ]);
                }
            } else if ($context->contextlevel == CONTEXT_COURSE) {
                $sql = 'SELECT u.id, u.timecreated, t.name, v.version
                          FROM {local_ltqtemplates_use} u
                     LEFT JOIN {local_ltqtemplates_tpl} t ON t.id = u.tplid
                     LEFT JOIN {local_ltqtemplates_ver} v ON v.id = u.verid
                         WHERE u.userid = :userid AND u.courseid = :courseid';
                $origin = $DB->get_record_sql($sql, ['userid' => $userid, 'courseid' => $context->instanceid]);
                if ($origin) {
                    writer::with_context($context)->export_data($subcontext, (object) [
                        'createdfromtemplate' => format_string(
                            (string) $origin->name,
                            true,
                            ['context' => \context_system::instance()]
                        ),
                        'version' => (int) $origin->version,
                        'timecreated' => transform::datetime($origin->timecreated),
                    ]);
                }
            }
        }
    }

    /**
     * Remove the data of all persons in a context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field_select('local_ltqtemplates_tpl', 'usermodified', 0, 'usermodified > 0');
            $DB->set_field_select('local_ltqtemplates_ver', 'userid', 0, 'userid > 0');
        } else if ($context->contextlevel == CONTEXT_COURSE) {
            $DB->set_field('local_ltqtemplates_use', 'userid', 0, ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Remove the data of one person.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                $DB->set_field('local_ltqtemplates_tpl', 'usermodified', 0, ['usermodified' => $userid]);
                $DB->set_field('local_ltqtemplates_ver', 'userid', 0, ['userid' => $userid]);
            } else if ($context->contextlevel == CONTEXT_COURSE) {
                $DB->set_field('local_ltqtemplates_use', 'userid', 0, [
                    'courseid' => $context->instanceid,
                    'userid' => $userid,
                ]);
            }
        }
    }

    /**
     * Remove the data of several persons in a context.
     *
     * @param approved_userlist $userlist Approved persons.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if (!$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->set_field_select('local_ltqtemplates_tpl', 'usermodified', 0, "usermodified {$insql}", $params);
            $DB->set_field_select('local_ltqtemplates_ver', 'userid', 0, "userid {$insql}", $params);
        } else if ($context->contextlevel == CONTEXT_COURSE) {
            $DB->set_field_select(
                'local_ltqtemplates_use',
                'userid',
                0,
                "courseid = :courseid AND userid {$insql}",
                ['courseid' => $context->instanceid] + $params
            );
        }
    }
}
