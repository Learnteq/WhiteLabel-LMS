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

namespace local_ltqcompliance\local;

use core\hook\navigation\primary_extend;
use core_completion\hook\after_cm_completion_updated;
use core_course\hook\before_course_deleted;
use core_enrol\hook\after_user_enrolled;
use core_enrol\hook\before_user_enrolment_removed;
use core_user\hook\before_user_deleted;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Declare the feature keys in the control console (ADR-0013). The plugin is on by default; escalation and team
     * view evaluate persons for third parties and therefore need a documented approval and are off (ADR-0007).
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            compat::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_compliance',
            description: 'feature_compliance_desc',
            datacounter: [self::class, 'count_assignments'],
        );
        $hook->add_feature(
            compat::FEATURE_ESCALATION,
            default: false,
            levels: [CONTEXT_SYSTEM],
            dependencies: [compat::FEATURE],
            title: 'feature_escalation',
            description: 'feature_escalation_desc',
            requiresapproval: true,
        );
        $hook->add_feature(
            compat::FEATURE_TEAM,
            default: false,
            levels: [CONTEXT_SYSTEM],
            dependencies: [compat::FEATURE],
            title: 'feature_team',
            description: 'feature_team_desc',
            requiresapproval: true,
        );
    }

    /**
     * Number of assignments, for the confirmation dialogue of the console.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_assignments(\context $context): int {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return 0;
        }
        return $DB->count_records(assignment::TABLE);
    }

    /**
     * After an enrolment (also by cohort synchronisation or by hand) the person is recalculated, so that a changed
     * target group takes effect before the next scheduled run. Own enrolments of the recalculation are skipped.
     *
     * @param after_user_enrolled $hook Hook.
     * @return void
     */
    public static function user_enrolled(after_user_enrolled $hook): void {
        if (sync::is_running() || during_initial_install()) {
            return;
        }
        sync::queue_user($hook->get_userid());
    }

    /**
     * Before an enrolment is removed: if the person has an open assignment in the course, a recalculation is queued.
     * It enrols the person again while the rule applies, or withdraws the assignment when it no longer applies.
     *
     * @param before_user_enrolment_removed $hook Hook.
     * @return void
     */
    public static function user_enrolment_removed(before_user_enrolment_removed $hook): void {
        global $DB;
        if (sync::is_running() || !compat::feature_enabled()) {
            return;
        }
        $userid = $hook->get_userid();
        [$in, $params] = $DB->get_in_or_equal(assignment::OPEN, SQL_PARAMS_NAMED);
        $params += ['userid' => $userid, 'courseid' => (int) $hook->enrolinstance->courseid];
        if ($DB->record_exists_select(assignment::TABLE, "userid = :userid AND courseid = :courseid AND status {$in}", $params)) {
            sync::queue_user($userid);
        }
    }

    /**
     * The first completed activity starts an assignment; a completed course completes it (in addition to the event
     * course_completed, which the core triggers when it aggregates the course completion).
     *
     * @param after_cm_completion_updated $hook Hook.
     * @return void
     */
    public static function cm_completion_updated(after_cm_completion_updated $hook): void {
        global $DB;
        if (!compat::feature_enabled()) {
            return;
        }
        $userid = (int) ($hook->data->userid ?? 0);
        $courseid = (int) $hook->cm->course;
        if ($userid <= 0) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal(assignment::OPEN, SQL_PARAMS_NAMED);
        $params += ['userid' => $userid, 'courseid' => $courseid];
        $records = $DB->get_records_select(
            assignment::TABLE,
            "userid = :userid AND courseid = :courseid AND status {$in}",
            $params
        );
        if (!$records) {
            return;
        }
        $timecompleted = (int) $DB->get_field_select(
            'course_completions',
            'timecompleted',
            'userid = :userid AND course = :courseid AND timecompleted IS NOT NULL',
            ['userid' => $userid, 'courseid' => $courseid]
        );
        $now = compat::now();
        foreach ($records as $asg) {
            $rule = rule::get((int) $asg->ruleid);
            $previous = assignment::previous($asg);
            if ($rule && assignment::completion_counts($rule, $asg, $timecompleted, $previous, $now)) {
                assignment::complete($asg, $timecompleted, 'course', 0, $rule, $previous);
            } else if ((int) ($hook->data->completionstate ?? 0) > 0) {
                assignment::start($asg);
            }
        }
    }

    /**
     * Disable the rules of a course that is being deleted and withdraw their open assignments, so that nobody is
     * assigned, reminded or escalated for a course that no longer exists (07, section 4.5). Completed evidence stays.
     * Runs independent of the feature key, because the data must stay consistent.
     *
     * @param before_course_deleted $hook Hook.
     * @return void
     */
    public static function course_deleted(before_course_deleted $hook): void {
        rule::disable_for_course((int) $hook->course->id);
    }

    /**
     * Remove the assignments, their history and notifications of a deleted account; references as editor or as
     * recipient of escalations are removed (architecture, section 4.3: before_user_deleted). If the profile field of
     * the line manager names the account, its value is remembered, so that an account created later with the same
     * value does not inherit the team (OP-7.Z02, as QA-TV0.1.0-001 in local_ltqteamview).
     *
     * @param before_user_deleted $hook Hook.
     * @return void
     */
    public static function user_deleted(before_user_deleted $hook): void {
        team::retire_account((int) $hook->user->id, compat::now());
        privacy_helper::delete_user((int) $hook->user->id);
    }

    /**
     * Entries "Mandatory trainings" and "Team compliance" in the primary navigation for persons with own trainings
     * or a team, one activation from the dashboard (US-E11-006 AK3). Without the feature or the team view the entries
     * are missing without a gap (AK7). When the team view of local_ltqteamview is effective for the person, its entry
     * "My team" replaces "Team compliance", which stays reachable through the link on the team view (decision D10,
     * OP-7.Z12).
     *
     * @param primary_extend $hook Hook.
     * @return void
     */
    public static function primary_extend(primary_extend $hook): void {
        global $USER;
        if (during_initial_install() || !isloggedin() || isguestuser() || !compat::feature_enabled()) {
            return;
        }
        $state = self::navigation_state((int) $USER->id);
        $view = $hook->get_primaryview();
        $before = $view->get('siteadminnode') ? 'siteadminnode' : null;
        if ($state['own']) {
            $view->add_node(\navigation_node::create(
                get_string('mytrainings', 'local_ltqcompliance'),
                new \moodle_url('/local/ltqcompliance/my.php'),
                \navigation_node::TYPE_ROOTNODE,
                null,
                'local_ltqcompliance_my'
            ), $before);
        }
        if ($state['team']) {
            $view->add_node(\navigation_node::create(
                get_string('teamview', 'local_ltqcompliance'),
                new \moodle_url('/local/ltqcompliance/team.php'),
                \navigation_node::TYPE_ROOTNODE,
                null,
                'local_ltqcompliance_team'
            ), $before);
        }
    }

    /**
     * Whether the person has own trainings and a team without an effective team view of local_ltqteamview, cached for
     * five minutes in the session.
     *
     * @param int $userid Person.
     * @return array Keys own and team (entry "Team compliance" shown).
     */
    public static function navigation_state(int $userid): array {
        global $DB;
        $cache = \cache::make('local_ltqcompliance', 'navigation');
        $state = $cache->get($userid);
        if ($state === false) {
            $context = \context_system::instance();
            $own = has_capability('local/ltqcompliance:viewown', $context)
                && $DB->record_exists_select(
                    assignment::TABLE,
                    'userid = :userid AND status <> :withdrawn',
                    ['userid' => $userid, 'withdrawn' => assignment::WITHDRAWN]
                );
            $team = compat::team_enabled() && has_capability('local/ltqcompliance:viewteam', $context)
                && team::members_of($userid) && !compat::teamview_effective($userid);
            $state = ['own' => $own ? 1 : 0, 'team' => $team ? 1 : 0];
            $cache->set($userid, $state);
        }
        return ['own' => !empty($state['own']), 'team' => !empty($state['team'])];
    }
}
