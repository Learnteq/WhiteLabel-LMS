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

namespace local_ltqbuilder\local;

/**
 * Short-lived preview tokens (requirement N5 of ADR-0022, ADR-0015 decision 7).
 *
 * The preview of an unpublished revision runs in an iframe with sandbox="allow-scripts" and without
 * allow-same-origin. The iframe document has an opaque origin and sends no session cookie with its own requests,
 * so the preview address authenticates with a token that is bound to page, revision and user and expires after a
 * few minutes. The token is signed with HMAC-SHA256 and a secret of the site; nothing is stored. Every use checks
 * the person again (not deleted, not suspended, still allowed to edit the page), so withdrawn rights end the
 * preview at once (QA-B0.1.0-018).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview_token {
    /** @var int Lifetime in seconds. */
    public const LIFETIME = 600;

    /**
     * Create a token.
     *
     * @param int $pageid Page id.
     * @param int $revisionid Revision id.
     * @param int $userid User who asked for the preview.
     * @param int|null $now Current time.
     * @param string $draft Key of an unsaved document stored by preview_document, empty to show the revision.
     * @param string $viewas Viewer the preview shows the page for: empty or guest, loggedin, or role:shortname.
     * @return string
     */
    public static function create(
        int $pageid,
        int $revisionid,
        int $userid,
        ?int $now = null,
        string $draft = '',
        string $viewas = ''
    ): string {
        $data = [
            'p' => $pageid,
            'r' => $revisionid,
            'u' => $userid,
            'e' => ($now ?? time()) + self::LIFETIME,
            'n' => random_string(8),
        ];
        if ($draft !== '') {
            $data['d'] = $draft;
        }
        if ($viewas !== '' && $viewas !== 'guest') {
            $data['v'] = $viewas;
        }
        $payload = self::encode(json_encode($data));
        return $payload . '.' . self::sign($payload);
    }

    /**
     * Verify a token.
     *
     * @param string $token Token.
     * @param int|null $now Current time.
     * @return array|null Keys page, revision, user, expires, and only if set draft (key of an unsaved document) and
     *     viewas (loggedin or role:shortname); null if the token is invalid or expired.
     */
    public static function verify(string $token, ?int $now = null): ?array {
        if (!preg_match('/^([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)$/', $token, $m)) {
            return null;
        }
        if (!hash_equals(self::sign($m[1]), $m[2])) {
            return null;
        }
        $data = json_decode((string) self::decode($m[1]), true);
        if (!is_array($data) || !isset($data['p'], $data['r'], $data['u'], $data['e'])) {
            return null;
        }
        if ((int) $data['e'] < ($now ?? time())) {
            return null;
        }
        $payload = ['page' => (int) $data['p'], 'revision' => (int) $data['r'], 'user' => (int) $data['u'],
            'expires' => (int) $data['e']];
        if (isset($data['d']) && is_string($data['d'])) {
            $payload['draft'] = $data['d'];
        }
        if (isset($data['v']) && is_string($data['v'])) {
            $payload['viewas'] = $data['v'];
        }
        return $payload;
    }

    /**
     * Whether a verified token still grants the preview of a page: the token belongs to the page, and the person who
     * asked for it exists, is neither deleted nor suspended and may still edit the page.
     *
     * @param array|null $payload Result of verify().
     * @param \local_ltqbuilder\persistent\page $page Page.
     * @return bool
     */
    public static function authorise(?array $payload, \local_ltqbuilder\persistent\page $page): bool {
        if ($payload === null || $payload['page'] !== (int) $page->get('id') || $payload['user'] <= 0) {
            return false;
        }
        $user = \core_user::get_user($payload['user']);
        if (!$user || !empty($user->deleted) || !empty($user->suspended) || isguestuser($user)) {
            return false;
        }
        return has_capability('local/ltqbuilder:edit', $page->get_context(), $user);
    }

    /**
     * Address of the preview.
     *
     * @param string $token Token.
     * @return \moodle_url
     */
    public static function url(string $token): \moodle_url {
        return new \moodle_url('/local/ltqbuilder/preview.php', ['token' => $token]);
    }

    /**
     * Signature of a payload.
     *
     * @param string $payload Encoded payload.
     * @return string
     */
    private static function sign(string $payload): string {
        return self::encode(hash_hmac('sha256', $payload, self::secret(), true));
    }

    /**
     * Secret of the site, created on first use.
     *
     * @return string
     */
    private static function secret(): string {
        $secret = (string) get_config('local_ltqbuilder', 'previewsecret');
        if (strlen($secret) < 32) {
            $secret = random_string(64);
            set_config('previewsecret', $secret, 'local_ltqbuilder');
        }
        return $secret . get_site_identifier();
    }

    /**
     * URL safe Base64 without padding.
     *
     * @param string $data Data.
     * @return string
     */
    private static function encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode URL safe Base64.
     *
     * @param string $data Encoded data.
     * @return string|false
     */
    private static function decode(string $data): string|false {
        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
