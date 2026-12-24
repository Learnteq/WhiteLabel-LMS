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

namespace local_ltqterms\local;

/**
 * Access to the terminology of the site.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to change the terminology. */
    public const CAPABILITY = 'local/ltqterms:manage';

    /**
     * Check the access of the current person and throw the matching exception of the core.
     *
     * @return void
     * @throws \moodle_exception With the feature switched off (featuredisabled of local_ltqconsole).
     * @throws \required_capability_exception Without the capability.
     */
    public static function require_manage(): void {
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(self::CAPABILITY, \context_system::instance());
    }
}
