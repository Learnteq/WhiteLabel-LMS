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

use core\hook\navigation\primary_extend;
use local_ltqteamview\api\relations;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Declare the feature keys in the control console (ADR-0013). The team view shows learning data of employees to
     * line managers and therefore needs a documented approval and is off (ADR-0007, US-E19-015 AK1). The derivation of
     * line managers shows nobody any data and needs no approval (decision D2), but is off until the source is set up.
     * The transparency page only informs and is on.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            compat::FEATURE,
            default: false,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_teamview',
            description: 'feature_teamview_desc',
            requiresapproval: true,
        );
        $hook->add_feature(
            compat::FEATURE_RELATIONS,
            default: false,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_relations',
            description: 'feature_relations_desc',
            datacounter: [self::class, 'count_relations'],
        );
        $hook->add_feature(
            compat::FEATURE_TRANSPARENCY,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_transparency',
            description: 'feature_transparency_desc',
        );
    }

    /**
     * Number of derived role assignments, for the confirmation dialogue of the console.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_relations(\context $context): int {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return 0;
        }
        return $DB->count_records('role_assignments', ['component' => relations::COMPONENT]);
    }

    /**
     * Entry "My team" in the primary navigation for persons with team members and the approved feature (US-E10-003
     * AK5, decision D1: a local plugin cannot provide a dashboard block). Without a team the entry is missing.
     *
     * @param primary_extend $hook Hook.
     * @return void
     */
    public static function primary_extend(primary_extend $hook): void {
        global $USER;
        if (during_initial_install() || !isloggedin() || isguestuser() || !compat::feature_enabled()) {
            return;
        }
        if (!has_capability('local/ltqteamview:view', \context_system::instance()) || !self::has_team((int) $USER->id)) {
            return;
        }
        $view = $hook->get_primaryview();
        $view->add_node(\navigation_node::create(
            get_string('myteam', 'local_ltqteamview'),
            new \moodle_url('/local/ltqteamview/index.php'),
            \navigation_node::TYPE_ROOTNODE,
            null,
            'local_ltqteamview_team'
        ), $view->get('siteadminnode') ? 'siteadminnode' : null);
    }

    /**
     * Whether a person has team members, cached for five minutes; role changes delete the entry at once.
     *
     * @param int $userid Person.
     * @return bool
     */
    public static function has_team(int $userid): bool {
        $cache = \cache::make('local_ltqteamview', 'hasteam');
        $value = $cache->get($userid);
        if ($value === false) {
            $value = relations::members_of($userid) ? 1 : 0;
            $cache->set($userid, $value);
        }
        return (bool) $value;
    }

    /**
     * Entry "Who sees my learning data" in the user menu (US-E10-013 AK1). The callback never throws, because the
     * hook manager calls it on every page without catching errors.
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @return void
     */
    public static function extend_user_menu(\core_user\hook\extend_user_menu $hook): void {
        try {
            if (!access::can_view_visibility()) {
                return;
            }
            compat::add_user_menu_link(
                $hook,
                new \moodle_url('/local/ltqteamview/visibility.php'),
                get_string('whoseesmydata', 'local_ltqteamview')
            );
        } catch (\Throwable $e) {
            debugging('local_ltqteamview: user menu entry failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * A role was assigned or removed. The hook names only the context and the holder, not the role
     * (public/lib/classes/hook/access/after_role_assigned.php); in a user context the cached team of the holder is
     * deleted.
     *
     * @param \core\hook\access\after_role_assigned|\core\hook\access\after_role_unassigned $hook Hook.
     * @return void
     */
    public static function role_changed($hook): void {
        if ((int) $hook->context->contextlevel !== CONTEXT_USER) {
            return;
        }
        \cache::make('local_ltqteamview', 'hasteam')->delete((int) $hook->userid);
    }
}
