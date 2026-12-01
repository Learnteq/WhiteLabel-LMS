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

namespace tool_ltqmetrics\local\collectors;

use tool_ltqmetrics\local\collector;
use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\family;

/**
 * Versions of Moodle, PHP, database, theme and suite (US-E23-006).
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class build extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'build';
    }

    /**
     * Versions change with deployments only.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Collect the build information.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $CFG;
        $family = new family('ltq_build_info', 'gauge', 'Versions of Moodle, PHP, database, default theme and suite; always 1.');
        $family->add(1, [
            'moodle_version' => self::text((string) ($CFG->version ?? '')),
            'moodle_release' => self::text((string) ($CFG->release ?? '')),
            'moodle_branch' => self::text((string) ($CFG->branch ?? '')),
            'php_version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
            'db_type' => self::text((string) ($CFG->dbtype ?? '')),
            'db_version' => self::text(compat::db_server_version()),
            'theme' => self::text((string) ($CFG->theme ?? '')),
            'suite_version' => self::suite_version(),
        ]);
        return [$family];
    }

    /**
     * Version of the suite from the forced setting suiteversion, "unknown" if missing or invalid.
     *
     * @return string
     */
    public static function suite_version(): string {
        $value = trim((string) get_config('tool_ltqmetrics', 'suiteversion'));
        return preg_match('/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,31}$/D', $value) ? $value : 'unknown';
    }

    /**
     * Shorten a version text to one line of at most 100 characters.
     *
     * @param string $value Text.
     * @return string
     */
    private static function text(string $value): string {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        return \core_text::substr($value, 0, 100);
    }
}
