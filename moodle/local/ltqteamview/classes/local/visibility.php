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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;

/**
 * Who sees which learning data of a person (US-E10-013, US-E19-015 AK3): the line managers with the kinds of data of
 * every switched-on view, the legal basis and date of the approval, and the roles of the education management.
 * Computed on every call, so that the page follows every change of the console or the approval (US-E10-013 AK2).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class visibility {
    /** @var string Capability of local_ltqcompliance that opens all mandatory trainings (education management). */
    private const VIEWALL = 'local/ltqcompliance:viewall';

    /**
     * Data of the transparency page of a person. The line managers of the team view come from the role of this plugin;
     * those of the views of local_ltqcompliance from its own source (QA-TV0.1.0-003). If that source cannot be read,
     * the page does not say "no line manager" but gives a neutral notice (uncertain).
     *
     * @param int $userid Person.
     * @return array Keys hasmanager, uncertain, managers (fullname), views (title, datatypes), approval (legalbasis,
     *     approvedat) or null, roles (name, count), admins (number of site administrators).
     */
    public static function for_user(int $userid): array {
        global $DB;
        $views = [];
        $managerids = [];
        $uncertain = false;
        if (compat::feature_enabled()) {
            $ids = relations::managers_of($userid);
            if ($ids) {
                $datatypes = [get_string('datatype:membership', 'local_ltqteamview')];
                foreach (compat::visible_fields() as $field) {
                    $datatypes[] = get_string('datatype:' . $field, 'local_ltqteamview');
                }
                $views[] = ['key' => 'teamview', 'title' => get_string('view:teamview', 'local_ltqteamview'),
                    'datatypes' => $datatypes];
                $managerids = array_merge($managerids, $ids);
            }
        }
        $compliance = [];
        if (compat::compliance_team_enabled()) {
            $compliance[] = ['key' => 'complianceteam', 'title' => get_string('view:complianceteam', 'local_ltqteamview'),
                'datatypes' => [get_string(self::compliance_datatype(), 'local_ltqteamview')]];
        }
        if (compat::compliance_escalation_enabled()) {
            $compliance[] = ['key' => 'escalation', 'title' => get_string('view:escalation', 'local_ltqteamview'),
                'datatypes' => [get_string('datatype:escalation', 'local_ltqteamview')]];
        }
        if ($compliance) {
            $ids = compat::compliance_managers_of($userid);
            if ($ids === null) {
                $uncertain = true;
            } else if ($ids) {
                $views = array_merge($views, $compliance);
                $managerids = array_merge($managerids, $ids);
            }
        }
        $managers = [];
        $managerids = array_values(array_unique($managerids));
        if ($managerids) {
            [$in, $params] = $DB->get_in_or_equal($managerids, SQL_PARAMS_NAMED);
            $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $sql = "SELECT u.id, {$namefields} FROM {user} u WHERE u.id {$in} AND u.deleted = 0";
            foreach ($DB->get_records_sql($sql, $params) as $user) {
                $managers[] = fullname($user);
            }
            \core_collator::asort($managers);
            $managers = array_values($managers);
        }
        $approval = compat::feature_enabled() ? compat::approval() : null;
        return [
            'hasmanager' => $managers !== [],
            'uncertain' => $managers === [] && $uncertain,
            'managers' => $managers,
            'views' => $managers !== [] ? $views : [],
            'approval' => $approval === null || !in_array('teamview', array_column($views, 'key'), true) ? null : [
                'legalbasis' => $approval['legalbasis'],
                'approvedat' => $approval['approvedat'],
            ],
            'roles' => self::education_roles(),
            'admins' => self::site_admins(),
        ];
    }

    /**
     * Kind of data of the team compliance of local_ltqcompliance after the scope of its approval (QA-TV0.1.1-001):
     * state and deadline, the state only, or only the name in the list of the team. Without the scope (compliance
     * 0.1.0) state and deadline.
     *
     * @return string Key of the language string.
     */
    private static function compliance_datatype(): string {
        $fields = compat::compliance_team_fields();
        if ($fields === null) {
            return 'datatype:compliancestate';
        }
        if (!in_array(compat::FIELD_STATE, $fields, true)) {
            return 'datatype:compliancemembership';
        }
        return in_array(compat::FIELD_DUE, $fields, true) ? 'datatype:compliancestate' : 'datatype:compliancestateonly';
    }

    /**
     * Number of active site administrators ($CFG->siteadmins): they hold every capability without a role and can open
     * all learning data (QA-TV0.1.0-008). Without names (decision D9).
     *
     * @return int
     */
    public static function site_admins(): int {
        return count(array_filter(get_admins(), fn($user) => empty($user->suspended)));
    }

    /**
     * Roles of the education management that see all mandatory trainings (local/ltqcompliance:viewall in the system
     * context) with the number of persons, without names (decision D9). Empty without local_ltqcompliance or with
     * its feature key off.
     *
     * @return array List of name and count.
     */
    public static function education_roles(): array {
        global $DB;
        if (
            !compat::component_installed(compat::COMPLIANCE) || !compat::key_enabled(compat::COMPLIANCE)
                || !get_capability_info(self::VIEWALL)
        ) {
            return [];
        }
        $context = \context_system::instance();
        $result = [];
        foreach (get_roles_with_capability(self::VIEWALL, CAP_ALLOW, $context) as $role) {
            $count = $DB->count_records_sql(
                'SELECT COUNT(DISTINCT ra.userid)
                   FROM {role_assignments} ra
                   JOIN {user} u ON u.id = ra.userid
                  WHERE ra.roleid = :roleid AND ra.contextid = :contextid AND u.deleted = 0 AND u.suspended = 0',
                ['roleid' => $role->id, 'contextid' => $context->id]
            );
            if ($count > 0) {
                $result[] = ['name' => role_get_name($role, $context), 'count' => $count];
            }
        }
        return $result;
    }

    /**
     * Context of the template local_ltqteamview/visibility.
     *
     * @param array $data Result of for_user().
     * @return array
     */
    public static function export_for_template(array $data): array {
        $views = [];
        foreach ($data['views'] as $view) {
            $views[] = [
                'title' => $view['title'],
                'datatypes' => array_map(fn($label) => ['label' => $label], $view['datatypes']),
            ];
        }
        return [
            'hasmanager' => $data['hasmanager'],
            'nomanager' => !$data['hasmanager'] && empty($data['uncertain']),
            'managers' => array_map(fn($name) => ['name' => $name], $data['managers']),
            'views' => $views,
            'hasapproval' => $data['hasmanager'] && $data['approval'] !== null,
            'legalbasis' => $data['approval']['legalbasis'] ?? '',
            'approvedat' => $data['approval']
                ? userdate($data['approval']['approvedat'], get_string('strftimedate', 'langconfig')) : '',
            'hasroles' => $data['roles'] !== [],
            'roles' => $data['roles'],
            'uncertain' => !empty($data['uncertain']),
            'hasadmins' => ($data['admins'] ?? 0) > 0,
            'admins' => (int) ($data['admins'] ?? 0),
        ];
    }
}
