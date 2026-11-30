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
    /**
     * Remove all flag entries and approvals of a component.
     *
     * Plugins call this from their db/uninstall.php.
     *
     * @param string $component Frankenstyle component name.
     * @return int Number of removed records.
     */
    public static function purge(string $component): int {
        global $DB;
        if (!preg_match('/^[a-z][a-z0-9]*_[a-z][a-z0-9_]*$/', $component)) {
            throw new \coding_exception('Invalid component name');
        }
        $select = 'feature = :component OR ' . $DB->sql_like('feature', ':prefix');
        $params = ['component' => $component, 'prefix' => $DB->sql_like_escape($component . ':') . '%'];
        $count = $DB->count_records_select('local_ltqconsole_flag', $select, $params)
            + $DB->count_records_select('local_ltqconsole_approval', $select, $params);
        $DB->delete_records_select('local_ltqconsole_flag', $select, $params);
        $DB->delete_records_select('local_ltqconsole_approval', $select, $params);
        features::reset_caches();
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
