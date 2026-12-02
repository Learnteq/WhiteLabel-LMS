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
 * Manifest in the format ltq-export-manifest 1.0.0 (07, section 9.3): source of the export, files with SHA-256
 * checksums, personal data and expiry.
 *
 * The source names the release of Moodle, the version of the suite, PHP, the database and the plugins with version
 * and licence. The manifest of a course export goes to people without rights on the site; it names PHP only with major
 * and minor version, no version of the database, and only the additional plugins that the exported courses use. The
 * manifest of the instance part (command line, operator) names the exact versions and all plugins.
 *
 * The licence of a plugin comes from its metadata: plugins of the standard distribution are under the licence of
 * Moodle (GPL-3.0-or-later); for other plugins the field license of a composer.json in the plugin
 * directory or the tag license in the file comment of version.php is read. A licence that cannot be read is given as
 * NOASSERTION (SPDX).
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class manifest {
    /** @var string Name of the format. */
    public const FORMAT = 'ltq-export-manifest';

    /** @var string Version of the format written by this plugin. */
    public const SCHEMA_VERSION = '1.0.0';

    /** @var string Schema URI of the format (07, section 10; the base URI follows with OP-5.DA-02). */
    public const SCHEMA_URI = 'ltq-export-manifest/1.0.0/schema.json';

    /** @var string Name of the manifest in a package. */
    public const FILENAME = 'manifest.json';

    /** @var string Licence of Moodle and of the plugins of the standard distribution. */
    public const CORE_LICENSE = 'GPL-3.0-or-later';

    /** @var string SPDX value for a licence that cannot be read. */
    public const NOASSERTION = 'NOASSERTION';

    /**
     * Time as text in UTC (ISO 8601).
     *
     * @param int $time Unix time.
     * @return string
     */
    public static function iso_time(int $time): string {
        return gmdate('Y-m-d\TH:i:s\Z', $time);
    }

    /**
     * Source of the export: Moodle, suite, PHP, database and plugins.
     *
     * @param bool $additionalonly Whether only plugins outside of the standard distribution are listed.
     * @param bool $detail Whether the exact versions of PHP and the database are given (instance part only).
     * @param string[]|null $components Only these plugins (components), null for all.
     * @return array
     */
    public static function source(bool $additionalonly, bool $detail = true, ?array $components = null): array {
        global $CFG, $DB;
        $plugins = self::plugins($additionalonly);
        if ($components !== null) {
            $plugins = array_values(array_filter($plugins, fn($plugin) => in_array($plugin['component'], $components, true)));
        }
        $source = [
            'moodleRelease' => compat::moodle_release(),
            'moodleVersion' => (string) $CFG->version,
            'suiteVersion' => compat::suite_version(),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            'database' => (string) $DB->get_dbfamily(),
            'plugins' => $plugins,
        ];
        if ($detail) {
            $server = $DB->get_server_info();
            $source['phpVersion'] = PHP_VERSION;
            $source['databaseVersion'] = (string) ($server['version'] ?? '');
        }
        return $source;
    }

    /**
     * Installed plugins with version, release, licence and whether they belong to the standard distribution, ordered
     * by component.
     *
     * @param bool $additionalonly Whether only plugins outside of the standard distribution are listed.
     * @return array
     */
    public static function plugins(bool $additionalonly): array {
        $result = [];
        foreach (\core_plugin_manager::instance()->get_plugins() as $type => $plugins) {
            foreach ($plugins as $name => $info) {
                if ($info->versiondb === null && $info->versiondisk === null) {
                    continue;
                }
                $standard = compat::is_standard_plugin($type, $name);
                if ($additionalonly && $standard) {
                    continue;
                }
                [$license, $source] = self::plugin_license($info, $standard);
                $result[$type . '_' . $name] = [
                    'component' => $type . '_' . $name,
                    'version' => (string) ($info->versiondb ?? $info->versiondisk),
                    'release' => (string) ($info->release ?? ''),
                    'license' => $license,
                    'licenseSource' => $source,
                    'standard' => $standard,
                ];
            }
        }
        ksort($result);
        return array_values($result);
    }

    /**
     * Licence of a plugin from its metadata.
     *
     * @param \core\plugininfo\base $info Plugin information.
     * @param bool $standard Whether the plugin belongs to the standard distribution.
     * @return array SPDX expression and its source: core, composer, versionfile or none.
     */
    public static function plugin_license(\core\plugininfo\base $info, bool $standard): array {
        if ($standard) {
            return [self::CORE_LICENSE, 'core'];
        }
        $dir = (string) ($info->rootdir ?? '');
        if ($dir !== '' && is_readable($dir . '/composer.json')) {
            $composer = json_decode((string) file_get_contents($dir . '/composer.json'), true);
            $license = $composer['license'] ?? null;
            if (is_array($license)) {
                $license = implode(' OR ', array_filter($license, 'is_string'));
            }
            if (is_string($license) && preg_match('/^[A-Za-z0-9.+ ()-]{1,100}$/', $license)) {
                return [$license, 'composer'];
            }
        }
        if ($dir !== '' && is_readable($dir . '/version.php')) {
            $head = (string) file_get_contents($dir . '/version.php', false, null, 0, 8192);
            if (preg_match('/^\s*\*\s*@license\s+(.+)$/mi', $head, $matches)) {
                $license = self::spdx_from_text($matches[1]);
                if ($license !== null) {
                    return [$license, 'versionfile'];
                }
            }
        }
        return [self::NOASSERTION, 'none'];
    }

    /**
     * SPDX expression for the text of a licence tag, for the common forms in Moodle plugins.
     *
     * @param string $text Text after the tag, for example an address and GNU GPL v3 or later.
     * @return string|null
     */
    public static function spdx_from_text(string $text): ?string {
        $text = trim($text);
        if (
            preg_match('/\b((?:GPL|LGPL|AGPL|MIT|Apache|BSD|MPL)[A-Za-z0-9.+-]*)\s*$/', $text, $matches)
                && str_contains($matches[1], '-')
        ) {
            return $matches[1];
        }
        $lower = strtolower($text);
        if (str_contains($lower, 'gpl')) {
            $prefix = str_contains($lower, 'lgpl') ? 'LGPL' : (str_contains($lower, 'agpl') ? 'AGPL' : 'GPL');
            $version = preg_match('/v?\s*([23])(?:\.0)?\b/', preg_replace('/https?:\/\/\S+/', '', $lower), $v) ? $v[1] : null;
            if ($version === null) {
                return null;
            }
            $later = str_contains($lower, 'later') || str_contains($lower, '+');
            return $prefix . '-' . $version . '.0' . ($later ? '-or-later' : '-only');
        }
        if (preg_match('/\bmit\b/', $lower)) {
            return 'MIT';
        }
        if (str_contains($lower, 'apache')) {
            return 'Apache-2.0';
        }
        return null;
    }

    /**
     * Manifest of a course export.
     *
     * @param \stdClass $job Job.
     * @param \stdClass[] $items Items of the job.
     * @param int $expires Expiry of the package.
     * @return array
     */
    public static function for_job(\stdClass $job, array $items, int $expires): array {
        global $DB;
        $params = job::params($job);
        $files = [];
        $skipped = [];
        $courses = [];
        $ids = array_map(fn($item) => (int) $item->itemid, $items);
        if ($ids) {
            [$insql, $inparams] = $DB->get_in_or_equal($ids);
            $courses = $DB->get_records_select('course', "id $insql", $inparams, '', 'id, shortname, fullname, idnumber');
        }
        $backuprelease = compat::backup_release();
        $components = [];
        $personaldata = false;
        foreach ($items as $item) {
            $course = $courses[$item->itemid] ?? null;
            $coursedata = [
                'id' => (int) $item->itemid,
                'shortname' => $course ? (string) $course->shortname : '',
                'fullname' => $course ? format_string($course->fullname, true, ['escape' => false,
                    'context' => \context_course::instance((int) $course->id)]) : '',
                'idnumber' => $course ? (string) $course->idnumber : '',
            ];
            if ($item->status === job::STATUS_DONE) {
                $plugins = json_decode((string) ($item->plugins ?? ''), true);
                $plugins = is_array($plugins) ? $plugins : [];
                foreach ($plugins as $plugin) {
                    $components[] = (string) ($plugin['component'] ?? '');
                }
                $userdata = job::item_has_userdata($job, $item);
                $personaldata = $personaldata || $userdata;
                $files[] = [
                    'path' => (string) $item->filename,
                    'format' => 'application/vnd.moodle.backup',
                    'schema' => 'moodle-backup',
                    'schemaVersion' => $backuprelease,
                    'size' => (int) $item->filesize,
                    'sha256' => (string) $item->sha256,
                    'course' => $coursedata,
                    'userData' => $userdata,
                    'additionalPlugins' => $plugins,
                ];
            } else {
                $skipped[] = [
                    'course' => $coursedata,
                    'status' => (string) $item->status,
                    'reason' => job::message_text($item->message ?? null, 'en'),
                    'reasonCodes' => job::message_codes($item->message ?? null),
                ];
            }
        }
        return [
            '$schema' => self::SCHEMA_URI,
            'schemaVersion' => self::SCHEMA_VERSION,
            'createdAt' => self::iso_time(compat::now()),
            'kind' => (string) $job->kind,
            'job' => [
                'uuid' => (string) $job->uuid,
                'scope' => (string) ($params['scope'] ?? ''),
                'userData' => !empty($params['userdata']),
            ],
            'source' => self::source(true, false, array_values(array_unique($components))),
            'files' => $files,
            'skipped' => $skipped,
            'personalData' => $personaldata,
            'expiresAt' => self::iso_time($expires),
        ];
    }

    /**
     * Manifest of the instance part of a full export (US-E20-001 AK2): source with all plugins and, optionally, the
     * files of the operator (database dump, archive of moodledata) with SHA-256 checksums.
     *
     * @param string[] $paths Paths of files to describe.
     * @param bool $additionalonly Whether only plugins outside of the standard distribution are listed.
     * @return array
     */
    public static function for_instance(array $paths, bool $additionalonly): array {
        $files = [];
        foreach ($paths as $path) {
            $files[] = [
                'path' => basename($path),
                'format' => self::media_type($path),
                'size' => (int) filesize($path),
                'sha256' => (string) hash_file('sha256', $path),
            ];
        }
        return [
            '$schema' => self::SCHEMA_URI,
            'schemaVersion' => self::SCHEMA_VERSION,
            'createdAt' => self::iso_time(compat::now()),
            'kind' => 'instance',
            'source' => self::source($additionalonly),
            'files' => $files,
            'personalData' => true,
        ];
    }

    /**
     * Media type of a file of the operator from its name.
     *
     * @param string $path Path.
     * @return string
     */
    public static function media_type(string $path): string {
        $name = strtolower(basename($path));
        return match (true) {
            str_ends_with($name, '.sql.gz'), str_ends_with($name, '.gz'), str_ends_with($name, '.tgz') => 'application/gzip',
            str_ends_with($name, '.sql') => 'application/sql',
            str_ends_with($name, '.tar') => 'application/x-tar',
            str_ends_with($name, '.zst') => 'application/zstd',
            str_ends_with($name, '.zip') => 'application/zip',
            str_ends_with($name, '.dump') => 'application/octet-stream',
            default => 'application/octet-stream',
        };
    }

    /**
     * Manifest as JSON text.
     *
     * @param array $manifest Manifest.
     * @return string
     */
    public static function to_json(array $manifest): string {
        return json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }
}
