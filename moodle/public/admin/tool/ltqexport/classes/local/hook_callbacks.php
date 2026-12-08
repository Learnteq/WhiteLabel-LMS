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

namespace tool_ltqexport\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Declare the feature key in the control console (ADR-0013). On by default and only at the instance level, because
     * the portability of the data is a promise to the whole customer (US-E20-002).
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            compat::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_export',
            description: 'feature_export_desc',
            datacounter: [self::class, 'count_packages'],
        );
    }

    /**
     * Number of export packages that can still be downloaded, for the confirmation dialogue of the console.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_packages(\context $context): int {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return 0;
        }
        return $DB->count_records(job::TABLE, ['status' => job::STATUS_DONE]);
    }
}
