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

namespace theme_ltq\local;

/**
 * Single sign-on on the login page (US-E01-002).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sso_login {
    /** @var string Script of the core that handles the return from an OAuth 2 provider. */
    public const OAUTH2_SCRIPT = '/auth/oauth2/login.php';

    /**
     * Message for the case that the platform cannot get a token from the identity provider (AK4).
     *
     * Only this failure is replaced: the core reports it with its own error code, for an unreachable token endpoint
     * as well as for any other answer than HTTP 200. An identity provider that the browser cannot reach never leads
     * back to the platform, so no message is possible there.
     *
     * @param string $script Running script, $SCRIPT.
     * @param string $errorcode Error code of the exception.
     * @return string|null Plain text, or null to keep the message of the core.
     */
    public static function outage_message(string $script, string $errorcode): ?string {
        if ($script !== self::OAUTH2_SCRIPT || $errorcode !== 'oauth2upgradetokenerror') {
            return null;
        }
        // Read only here: this runs on every fatal error page, where a parameter like ?id[]=1 must not throw.
        $issuer = \core\oauth2\issuer::get_record(['id' => optional_param('id', 0, PARAM_INT)]);
        if (!$issuer) {
            return null;
        }
        return get_string('ssounreachable', 'theme_ltq', (object) [
            // From 5.3 the name arrives escaped. The message is plain text which fatal_error() of the core escapes.
            'name' => html_entity_decode($issuer->get_display_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'contact' => self::contact(),
        ]);
    }

    /**
     * Support contact of the site. The person is not logged in, so it is only named if the site shows it to everybody.
     *
     * @return string
     */
    private static function contact(): string {
        global $CFG;
        $contact = '';
        if ((int) ($CFG->supportavailability ?? CONTACT_SUPPORT_AUTHENTICATED) === CONTACT_SUPPORT_ANYONE) {
            $contact = trim((string) (($CFG->supportpage ?? '') ?: ($CFG->supportemail ?? '')));
        }
        return $contact !== '' ? $contact : get_string('ssocontactfallback', 'theme_ltq');
    }
}
