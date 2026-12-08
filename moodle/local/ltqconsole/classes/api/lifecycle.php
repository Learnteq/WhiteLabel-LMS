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

namespace local_ltqconsole\api;

/**
 * Life cycle functions for components of the suite.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lifecycle {
    /** @var int Years after the revocation after which approvals are pseudonymised (05, section 9.3, pattern P5). */
    public const APPROVAL_RETENTION_YEARS = 3;

    /**
     * Remove all flag entries of a component and close its approvals.
     *
     * Plugins call this from their db/uninstall.php. Approvals are evidence of the works agreement or legal basis
     * (pattern P5, docs/phase-5/05-open-source-security-privacy.md section 9.1) and stay, as with purge_context(); an
     * approval still valid is revoked at the time of the uninstallation, so that a new installation needs a new
     * approval (OP-7.Z18). Every closed approval records the person who ran the uninstallation (usermodified, 0 without
     * a session) and triggers approval_revoked with the reason uninstall, as features::revoke_approval() does
     * (QA-C0.1.1-001). The reference to a person is pseudonymised on a deletion request and three years after the
     * revocation (pseudonymise_revoked()).
     *
     * @param string $component Frankenstyle component name.
     * @return int Number of removed flag entries and closed approvals.
     */
    public static function purge(string $component): int {
        global $DB, $USER;
        if (!preg_match('/^[a-z][a-z0-9]*_[a-z][a-z0-9_]*$/', $component)) {
            throw new \coding_exception('Invalid component name');
        }
        $select = 'feature = :component OR ' . $DB->sql_like('feature', ':prefix');
        $params = ['component' => $component, 'prefix' => $DB->sql_like_escape($component . ':') . '%'];
        $now = time();
        $userid = (int) ($USER->id ?? 0);

        $transaction = $DB->start_delegated_transaction();
        $count = $DB->count_records_select('local_ltqconsole_flag', $select, $params);
        $DB->delete_records_select('local_ltqconsole_flag', $select, $params);
        $open = $DB->get_records_select(
            'local_ltqconsole_approval',
            "({$select}) AND (revokedat IS NULL OR revokedat = 0)",
            $params,
            'id',
            'id, feature, contextid'
        );
        foreach ($open as $approval) {
            $DB->update_record('local_ltqconsole_approval', (object) [
                'id' => $approval->id,
                'revokedat' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
        }
        $transaction->allow_commit();
        features::reset_caches();

        foreach ($open as $approval) {
            // Approvals of deleted courses or categories are logged in the system context, as in revoke_approval().
            $context = \context::instance_by_id((int) $approval->contextid, IGNORE_MISSING) ?: \context_system::instance();
            \local_ltqconsole\event\approval_revoked::create([
                'context' => $context,
                'objectid' => (int) $approval->id,
                'other' => ['feature' => (string) $approval->feature, 'reason' => 'uninstall'],
            ])->trigger();
        }
        return $count + count($open);
    }

    /**
     * Pseudonymise approvals revoked longer than the retention period ago (pattern P5, 05 section 9.3: approvals until
     * revocation plus three years, then pseudonym; QA-C0.1.1-002): the reference to the person who recorded or
     * revoked them (usermodified) becomes 0. Legal basis, document reference, function of the responsible body,
     * dates and scope stay as evidence. Called by the scheduled task pseudonymise_approvals.
     *
     * @param int $now Current time.
     * @return int Number of pseudonymised approvals.
     */
    public static function pseudonymise_revoked(int $now): int {
        global $DB;
        $limit = $now - self::APPROVAL_RETENTION_YEARS * YEARSECS;
        $select = 'revokedat > 0 AND revokedat <= :limit AND usermodified <> 0';
        $params = ['limit' => $limit];
        $count = $DB->count_records_select('local_ltqconsole_approval', $select, $params);
        if ($count > 0) {
            $DB->set_field_select('local_ltqconsole_approval', 'usermodified', 0, $select, $params);
        }
        return $count;
    }

    /**
     * Remove flag entries of a deleted context. Approvals stay as evidence.
     *
     * @param int $contextid Id of the deleted context.
     * @return int Number of removed flag entries.
     */
    public static function purge_context(int $contextid): int {
        global $DB;
        $features = $DB->get_fieldset_select('local_ltqconsole_flag', 'feature', 'contextid = ?', [$contextid]);
        if (!$features) {
            return 0;
        }
        $DB->delete_records('local_ltqconsole_flag', ['contextid' => $contextid]);
        foreach (array_unique($features) as $feature) {
            features::invalidate($feature);
        }
        return count($features);
    }

    /**
     * Remove user preferences of this plugin. Called on uninstall.
     *
     * @return void
     */
    public static function remove_user_preferences(): void {
        global $DB;
        $DB->delete_records_select(
            'user_preferences',
            $DB->sql_like('name', ':prefix'),
            ['prefix' => $DB->sql_like_escape('local_ltqconsole_') . '%'],
        );
    }
}
