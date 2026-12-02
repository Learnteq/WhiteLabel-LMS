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

namespace factor_ltqrecovery\privacy;

/**
 * Privacy provider of factor_ltqrecovery (pattern P2 through the core; 05, section 9.3; 07, section 5; A-5.D04).
 *
 * The plugin has no table and no user preferences. The hashed recovery codes are rows of the core table tool_mfa
 * (factor "ltqrecovery"); the privacy provider of tool_mfa exports these rows and deletes all rows of a person in
 * tool_mfa, tool_mfa_secrets and tool_mfa_auth, independent of the factor. Messages about used or new codes are data
 * of the Messaging API of the core. The codes are kept until the next set or the deletion of the account.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Reason why the plugin itself stores no personal data.
     *
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
