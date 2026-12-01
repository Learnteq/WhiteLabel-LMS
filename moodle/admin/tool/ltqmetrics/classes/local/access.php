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

namespace tool_ltqmetrics\local;

/**
 * Access rules of the endpoint: switch, token and network allow list.
 *
 * The token comes from the file named by the setting tokenfile (set in config.php through forced_plugin_settings,
 * mounted from OpenBao) or, if no file is configured, from the encrypted setting token. A configured but unreadable
 * file switches the endpoint off instead of falling back to the setting. The file may hold two tokens on separate
 * lines, the current and the next one, so that a rotation works without failed requests. Tokens are compared in
 * constant time. Refused requests are counted per reason, without the presented token.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var int Shortest accepted token. */
    public const MIN_TOKEN_LENGTH = 16;

    /** @var int Largest accepted token file in bytes. */
    public const MAX_TOKEN_FILE_SIZE = 4096;

    /** @var string Token source: file. */
    public const SOURCE_FILE = 'file';

    /** @var string Token source: encrypted setting. */
    public const SOURCE_SETTING = 'setting';

    /** @var string Token source: none configured. */
    public const SOURCE_NONE = 'none';

    /** @var int Largest number of tokens in the token file (current and next). */
    public const MAX_TOKENS = 2;

    /** @var string Reason of a refused request: address outside of the allow list. */
    public const FAILURE_ADDRESS = 'address';

    /** @var string Reason of a refused request: token missing or wrong. */
    public const FAILURE_TOKEN = 'token';

    /** @var string Server variable that the internal listener of the web server sets to 1. */
    public const LISTENER_VARIABLE = 'LTQMETRICS_LISTENER';

    /** @var string Cache key of the counters of refused requests. */
    private const FAILURES_KEY = 'authfailures';

    /**
     * Whether the endpoint is switched on.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return !empty(get_config('tool_ltqmetrics', 'enabled'));
    }

    /**
     * Whether the endpoint only answers requests that arrive through the internal listener of the web server.
     *
     * @return bool
     */
    public static function listener_only(): bool {
        return !empty(get_config('tool_ltqmetrics', 'listeneronly'));
    }

    /**
     * Whether a request arrived through the internal listener.
     *
     * The listener sets the server variable {@see self::LISTENER_VARIABLE} (nginx: fastcgi_param, Apache: SetEnv).
     * Clients cannot set it: request headers reach PHP only as variables with the prefix HTTP_.
     *
     * @param array $server Server variables.
     * @return bool
     */
    public static function via_listener(array $server): bool {
        return ($server[self::LISTENER_VARIABLE] ?? null) === '1';
    }

    /**
     * Configured token and where it comes from.
     *
     * @return array With keys source (one of the SOURCE constants), token (first accepted token or null), tokens (all
     *     accepted tokens, empty if there is none) and problem (null or the identifier of a language string that
     *     explains why there is no usable token).
     */
    public static function token_state(): array {
        $path = trim((string) get_config('tool_ltqmetrics', 'tokenfile'));
        if ($path !== '') {
            $content = self::read_token_file($path);
            if ($content === null) {
                return self::unusable(self::SOURCE_FILE, 'token_fileunreadable');
            }
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $content)), fn($line) => $line !== ''));
            if (count($lines) > self::MAX_TOKENS) {
                return self::unusable(self::SOURCE_FILE, 'token_toomany');
            }
            return self::checked(self::SOURCE_FILE, $lines ?: ['']);
        }
        $stored = (string) get_config('tool_ltqmetrics', 'token');
        if ($stored === '') {
            return self::unusable(self::SOURCE_NONE, 'token_none');
        }
        $token = compat::decrypt($stored);
        if ($token === null) {
            return self::unusable(self::SOURCE_SETTING, 'token_undecryptable');
        }
        return self::checked(self::SOURCE_SETTING, [trim($token)]);
    }

    /**
     * Token state without a usable token.
     *
     * @param string $source Source.
     * @param string $problem Identifier of the language string that explains the problem.
     * @return array Token state.
     */
    private static function unusable(string $source, string $problem): array {
        return ['source' => $source, 'token' => null, 'tokens' => [], 'problem' => $problem];
    }

    /**
     * Read the token file.
     *
     * @param string $path Absolute path.
     * @return string|null Content without surrounding white space, null if the file cannot be read.
     */
    public static function read_token_file(string $path): ?string {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size > self::MAX_TOKEN_FILE_SIZE) {
            return null;
        }
        $content = @file_get_contents($path);
        return $content === false ? null : trim($content);
    }

    /**
     * Check the length and characters of the tokens; one invalid token makes the whole source unusable.
     *
     * @param string $source Source.
     * @param string[] $tokens Tokens.
     * @return array Token state.
     */
    private static function checked(string $source, array $tokens): array {
        foreach ($tokens as $token) {
            if (strlen($token) < self::MIN_TOKEN_LENGTH || preg_match('/[\x00-\x20\x7f]/', $token)) {
                return self::unusable($source, 'token_tooshort');
            }
        }
        return ['source' => $source, 'token' => $tokens[0], 'tokens' => array_values($tokens), 'problem' => null];
    }

    /**
     * Value of the Authorization header.
     *
     * Web servers pass the header under different names in the server variables. Apache with mod_php, and with
     * PHP-FPM without CGIPassAuth, passes it only to getallheaders(), whose result is the second source.
     *
     * @param array $server Server variables.
     * @param array $headers Request headers as returned by getallheaders(), header name to value.
     * @return string|null
     */
    public static function authorization_header(array $server, array $headers = []): ?string {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            if (isset($server[$key]) && is_string($server[$key]) && $server[$key] !== '') {
                return $server[$key];
            }
        }
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value) && $value !== '') {
                return $value;
            }
        }
        return null;
    }

    /**
     * Token of a Bearer header.
     *
     * @param string|null $header Header value.
     * @return string|null
     */
    public static function bearer_token(?string $header): ?string {
        if ($header === null || !preg_match('/^Bearer[ \t]+(\S+)[ \t]*$/iD', $header, $matches)) {
            return null;
        }
        return $matches[1];
    }

    /**
     * Compare a presented token with the expected one in constant time.
     *
     * Both values are hashed first, so that the comparison does not reveal the length of the expected token.
     *
     * @param string|null $presented Presented token.
     * @param string $expected Expected token.
     * @return bool
     */
    public static function token_matches(?string $presented, string $expected): bool {
        if ($presented === null || $expected === '') {
            return false;
        }
        return hash_equals(hash('sha256', $expected), hash('sha256', $presented));
    }

    /**
     * Compare a presented token with all accepted tokens; every token is compared, also after a match.
     *
     * @param string|null $presented Presented token.
     * @param string[] $accepted Accepted tokens.
     * @return bool
     */
    public static function token_matches_any(?string $presented, array $accepted): bool {
        $match = false;
        foreach ($accepted as $expected) {
            $match = self::token_matches($presented, (string) $expected) || $match;
        }
        return $match;
    }

    /**
     * Count a refused request. Only the reason is stored, never the token or the address.
     *
     * The counters live in the application cache: they start again at 0 when the cache is purged, which Prometheus
     * treats as a counter reset. Concurrent requests may lose single increments.
     *
     * @param string $reason One of the FAILURE constants.
     * @return void
     */
    public static function record_failure(string $reason): void {
        $cache = \cache::make('tool_ltqmetrics', 'snapshot');
        $counts = self::failure_counts();
        $counts[$reason] = ($counts[$reason] ?? 0) + 1;
        $cache->set(self::FAILURES_KEY, $counts);
    }

    /**
     * Number of refused requests per reason since the cache was last purged.
     *
     * @return int[] Reason to count, with an entry for every reason.
     */
    public static function failure_counts(): array {
        $stored = \cache::make('tool_ltqmetrics', 'snapshot')->get(self::FAILURES_KEY);
        $counts = [self::FAILURE_ADDRESS => 0, self::FAILURE_TOKEN => 0];
        if (is_array($stored)) {
            foreach (array_keys($counts) as $reason) {
                $counts[$reason] = max(0, (int) ($stored[$reason] ?? 0));
            }
        }
        return $counts;
    }

    /**
     * Configured networks, empty if every address may call the endpoint.
     *
     * @return string
     */
    public static function allowed_networks(): string {
        return trim((string) get_config('tool_ltqmetrics', 'allowedips'));
    }

    /**
     * Whether an address may call the endpoint.
     *
     * @param string $address Remote address as determined by the core (respects the reverse proxy settings).
     * @return bool
     */
    public static function address_allowed(string $address): bool {
        $networks = self::allowed_networks();
        if ($networks === '') {
            return true;
        }
        return compat::address_in_networks($address, $networks);
    }
}
