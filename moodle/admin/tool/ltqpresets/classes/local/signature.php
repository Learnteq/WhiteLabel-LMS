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

namespace tool_ltqpresets\local;

/**
 * Detached Ed25519 signatures of preset files (ADR-0013 point 7, requirement N7 of ADR-0022).
 *
 * The operator configures the trusted public keys and the signature duty in config.php:
 *
 *     $CFG->forced_plugin_settings['tool_ltqpresets'] = [
 *         'trustedkeys' => '<base64 public key>[,<base64 public key>]',
 *         'requiresignature' => 1,
 *     ];
 *
 * With requiresignature, files given on the command line and imports on the admin page are only accepted with a valid
 * signature of one of the trusted keys. Without it, a signature that is given is still checked. Shipped presets are
 * part of the code base and need no signature.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class signature {
    /** @var string Suffix of the signature file next to a preset file. */
    public const FILE_SUFFIX = '.sig';

    /**
     * Whether presets from files and imports need a valid signature (SaaS operation).
     *
     * @return bool
     */
    public static function is_required(): bool {
        return !empty(get_config('tool_ltqpresets', 'requiresignature'));
    }

    /**
     * Whether the sodium functions for Ed25519 are available.
     *
     * @return bool
     */
    public static function is_supported(): bool {
        return function_exists('sodium_crypto_sign_verify_detached') && defined('SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES');
    }

    /**
     * Trusted public keys in binary form. Keys of the wrong length are ignored.
     *
     * @return string[]
     */
    public static function trusted_keys(): array {
        if (!self::is_supported()) {
            return [];
        }
        $keys = [];
        foreach (explode(',', (string) get_config('tool_ltqpresets', 'trustedkeys')) as $encoded) {
            $key = base64_decode(trim($encoded), true);
            if ($key !== false && strlen($key) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * Check a detached signature over the exact bytes of a preset file.
     *
     * @param string $content Content of the preset file.
     * @param string $signature Signature, base64 encoded.
     * @return bool Whether one of the trusted keys made the signature.
     */
    public static function verify(string $content, string $signature): bool {
        $binary = base64_decode(trim($signature), true);
        if ($binary === false || !self::is_supported() || strlen($binary) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }
        // Pasted text loses the final line break of the signed file, so the content with it is checked as well.
        $variants = array_unique([$content, rtrim($content, "\r\n") . "\n"]);
        foreach (self::trusted_keys() as $key) {
            foreach ($variants as $variant) {
                if (sodium_crypto_sign_verify_detached($binary, $variant, $key)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Check the signature of a preset if one is given or required.
     *
     * @param string $content Content of the preset file.
     * @param string|null $signature Signature, base64 encoded, null or empty if none was given.
     * @return string|null Null if the preset may be used, otherwise the message why not.
     */
    public static function check(string $content, ?string $signature): ?string {
        $given = $signature !== null && trim($signature) !== '';
        if (!$given) {
            return self::is_required() ? get_string('signature_missing', 'tool_ltqpresets') : null;
        }
        if (!self::trusted_keys()) {
            return get_string('signature_nokeys', 'tool_ltqpresets');
        }
        return self::verify($content, (string) $signature) ? null : get_string('signature_invalid', 'tool_ltqpresets');
    }
}
