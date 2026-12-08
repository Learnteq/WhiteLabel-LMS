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

namespace local_ltqsso\privacy;

/**
 * Privacy provider of local_ltqsso (pattern P0; 05, section 9.3; 07, section 5).
 *
 * The plugin stores only configuration in config_plugins: chosen template, protocol, id of the issuer, backup of
 * three settings of the core and the emergency access switch. It stores no data about persons. Accounts, profile fields
 * and linked logins that arise from single sign-on are data of the core (auth_oauth2, user) or of auth_saml2, whose
 * privacy providers describe them.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Reason why the plugin stores no personal data.
     *
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
