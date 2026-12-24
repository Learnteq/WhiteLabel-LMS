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

use tool_ltqpresets\event\preset_applied;
use tool_ltqpresets\event\preset_failed;
use tool_ltqpresets\event\preset_undone;

/**
 * Engine of the presets: dry run, apply, undo, export and comparison.
 *
 * A run applies plugin switches first, because they can change the choices of settings (for example the
 * authentication method of the self-registration), then settings, theme settings and feature flags. All changes of a
 * run happen in one database transaction. If one change fails, the transaction is rolled back, the values kept in
 * memory are restored and the run is recorded as failed.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class engine {
    /** @var string The entry changes a value. */
    public const STATUS_CHANGE = 'change';

    /** @var string The entry already has the wanted value. */
    public const STATUS_UNCHANGED = 'unchanged';

    /** @var string The entry cannot be applied here and is skipped. */
    public const STATUS_SKIPPED = 'skipped';

    /** @var string The value is rejected by the setting; the run cannot start. */
    public const STATUS_INVALID = 'invalid';

    /** @var string Origin of runs from the admin page. */
    public const ORIGIN_UI = 'ui';

    /** @var string Origin of runs from the command line. */
    public const ORIGIN_CLI = 'cli';

    /** @var string[] Order in which sections are applied. */
    private const APPLY_ORDER = ['plugin', 'setting', 'theme', 'feature'];

    /** @var int|null Number of changes after which a test failure is raised, null for none. */
    private static ?int $failafter = null;

    /** @var bool Whether the test failure is an error instead of a Moodle exception. */
    private static bool $failwitherror = false;

    /** @var bool Whether tests simulate a lock held by another process. */
    private static bool $simulatelocked = false;

    /** @var int Seconds to wait for the lock of a run. */
    private const LOCK_TIMEOUT = 10;

    /** @var string File area that keeps the preset file of each run (07, section 4.3). */
    public const FILEAREA_RUN = 'run';

    /**
     * Raise an exception after a number of changes, to test the rollback. Unit tests only.
     *
     * @param int|null $changes Number of successful changes before the failure, null to switch off.
     * @param bool $error Raise a PHP error instead of a Moodle exception, like an unexpected defect.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function inject_failure_for_testing(?int $changes, bool $error = false): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('engine::inject_failure_for_testing() is only available in unit tests.');
        }
        self::$failafter = $changes;
        self::$failwitherror = $error;
    }

    /**
     * Simulate that another process holds the lock of the runs. Unit tests only.
     *
     * @param bool $locked Whether the lock is taken.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function simulate_lock_for_testing(bool $locked): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('engine::simulate_lock_for_testing() is only available in unit tests.');
        }
        self::$simulatelocked = $locked;
    }

    /**
     * Check that the current user may change the site configuration with presets.
     *
     * Presets change site wide configuration, so the capability of the plugin alone is not enough: the person also
     * needs moodle/site:config. The command line runs as the main administrator.
     *
     * @return void
     * @throws \required_capability_exception If a capability is missing.
     */
    public static function require_manage(): void {
        $context = \context_system::instance();
        require_capability('moodle/site:config', $context);
        require_capability('tool/ltqpresets:manage', $context);
    }

    /**
     * Take the lock that serialises runs from the admin page and the command line.
     *
     * @return \core\lock\lock|null Null if another run holds the lock.
     */
    private static function get_run_lock(): ?\core\lock\lock {
        if (self::$simulatelocked) {
            return null;
        }
        $factory = \core\lock\lock_config::get_lock_factory('tool_ltqpresets');
        $lock = $factory->get_lock('run', self::LOCK_TIMEOUT);
        return $lock ?: null;
    }

    /**
     * Stored value with secrets masked, for outputs that show preset contents.
     *
     * @param string $component Component, core for the main configuration.
     * @param string $name Setting name.
     * @param string|null $value Value.
     * @return string|null
     */
    public static function mask_value(string $component, string $name, ?string $value): ?string {
        if ($value === null) {
            return null;
        }
        if (
            secrets::is_secret_setting($component, $name) || secrets::is_critical_setting($component, $name)
                || secrets::looks_like_secret($value)
        ) {
            return secrets::PROTECTED_VALUE;
        }
        return $value;
    }

    /**
     * Stored form of a value from a preset.
     *
     * @param mixed $value String, number or boolean.
     * @return string
     */
    public static function normalise_value(mixed $value): string {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value) && floor($value) === $value && abs($value) < PHP_INT_MAX) {
            return (string) (int) $value;
        }
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Portable address of a feature flag.
     *
     * @param string $key Feature key.
     * @param string $level system, category or course.
     * @param string $idnumber Idnumber of the category or course.
     * @return string For example local_ltqbuilder@system or local_x@category:school-a.
     */
    public static function feature_target(string $key, string $level, string $idnumber): string {
        return $level === 'system' ? "{$key}@system" : "{$key}@{$level}:{$idnumber}";
    }

    /**
     * Entry without the internal fields, for the JSON output.
     *
     * @param array $entry Entry of a plan.
     * @return array
     */
    public static function public_entry(array $entry): array {
        return array_intersect_key($entry, array_flip([
            'kind', 'target', 'label', 'current', 'new', 'currentdisplay', 'newdisplay', 'status', 'reason', 'reasontext',
            'note', 'warning',
        ]));
    }

    /**
     * Dry run: compare a preset with the site without writing anything.
     *
     * @param preset $preset Preset.
     * @return array With keys entries (list of entries) and conflicts (list of messages).
     */
    public function plan(preset $preset): array {
        $missing = $this->missing_dependencies($preset);
        $conflicts = [];
        foreach ($missing as $component => $optional) {
            if (!$optional) {
                $conflicts[] = get_string('conflict_dependency', 'tool_ltqpresets', $component);
            }
        }
        $plugins = $this->plan_plugins($preset, $missing);
        $restore = $this->simulate_plugins($plugins);
        try {
            $index = new settings_index();
            $settings = $this->plan_settings($preset, $missing, $index);
            $theme = $this->plan_theme($preset, $missing, $index);
        } finally {
            $restore();
        }
        $features = $this->plan_features($preset, $missing);
        return [
            'entries' => array_merge($settings, $plugins, $theme, $features),
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Dry run with validation, as result for the command line and the admin page.
     *
     * @param preset $preset Preset.
     * @return result
     */
    public function dry_run(preset $preset): result {
        $result = $this->check($preset);
        if (!$result->is_ok()) {
            return $result;
        }
        $plan = $this->plan($preset);
        $this->fill_counts($result, $plan);
        return $result;
    }

    /**
     * Apply a preset.
     *
     * @param preset $preset Preset.
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line, empty otherwise.
     * @param int $userid Person who started the run, 0 for the command line.
     * @return result
     */
    public function apply(preset $preset, string $origin, string $processid = '', int $userid = 0): result {
        self::require_manage();
        $lock = self::get_run_lock();
        if ($lock === null) {
            return result::fail(result::EXIT_CONFLICT, get_string('error_locked', 'tool_ltqpresets'));
        }
        try {
            return $this->apply_locked($preset, $origin, $processid, $userid);
        } finally {
            $lock->release();
        }
    }

    /**
     * Apply a preset while the lock of the runs is held.
     *
     * @param preset $preset Preset.
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line, empty otherwise.
     * @param int $userid Person who started the run, 0 for the command line.
     * @return result
     */
    private function apply_locked(preset $preset, string $origin, string $processid, int $userid): result {
        global $DB;
        $result = $this->check($preset);
        if (!$result->is_ok()) {
            return $result;
        }
        $plan = $this->plan($preset);
        $this->fill_counts($result, $plan, false);
        if ($result->exitcode !== result::EXIT_OK) {
            return $result;
        }

        $done = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $done = $this->apply_entries($plan['entries']);
            $skipped = array_filter($plan['entries'], fn($entry) => $entry['status'] === self::STATUS_SKIPPED);
            $run = $this->record_run('apply', $origin, $processid, $userid, $preset, 'applied', $done, $skipped, [
                'unchanged' => $result->unchanged,
            ]);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $this->rollback($transaction, $e, $done);
            return $this->record_failure('apply', $origin, $processid, $userid, $preset, $e);
        }

        $this->reset_caches_after($done);
        preset_applied::create([
            'context' => \context_system::instance(),
            'objectid' => $run->id,
            'other' => [
                'runuuid' => $run->uuid,
                'presetid' => $preset->get_id(),
                'presetversion' => $preset->get_version(),
                'schemaversion' => $preset->get_schema_version(),
                'origin' => $origin,
                'processid' => $processid,
                'changecount' => count($done),
                'skippedcount' => count($skipped),
            ],
        ])->trigger();

        $result->runid = (int) $run->id;
        $result->runuuid = $run->uuid;
        $result->changes = count($done);
        $result->messages[] = get_string('result_applied', 'tool_ltqpresets', (object) [
            'changes' => $result->changes,
            'skipped' => $result->skipped,
            'unchanged' => $result->unchanged,
        ]);
        return $result;
    }

    /**
     * The run that undo would revert, null if there is none.
     *
     * Only the most recent run that changed something can be reverted, and only once.
     *
     * @return \stdClass|null
     */
    public static function get_undoable_run(): ?\stdClass {
        global $DB;
        $runs = $DB->get_records_select(
            'tool_ltqpresets_run',
            "action = :action AND changecount > 0 AND status <> :failed",
            ['action' => 'apply', 'failed' => 'failed'],
            'timecreated DESC, id DESC',
            '*',
            0,
            1
        );
        $run = reset($runs);
        return $run && $run->status === 'applied' ? $run : null;
    }

    /**
     * Revert the most recent run, or show what would be reverted.
     *
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line, empty otherwise.
     * @param int $userid Person who started the run, 0 for the command line.
     * @param bool $dryrun Only compute the entries, write nothing.
     * @return result
     */
    public function undo(string $origin, string $processid = '', int $userid = 0, bool $dryrun = false): result {
        if ($dryrun) {
            return $this->undo_locked($origin, $processid, $userid, true);
        }
        self::require_manage();
        $lock = self::get_run_lock();
        if ($lock === null) {
            return result::fail(result::EXIT_CONFLICT, get_string('error_locked', 'tool_ltqpresets'));
        }
        try {
            return $this->undo_locked($origin, $processid, $userid, false);
        } finally {
            $lock->release();
        }
    }

    /**
     * Revert the most recent run, or show what would be reverted, while the lock is held.
     *
     * Nothing to undo is no error: the result has exit code 0, no changes and a message, so that a repeated call of
     * the command line stays idempotent.
     *
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line, empty otherwise.
     * @param int $userid Person who started the run, 0 for the command line.
     * @param bool $dryrun Only compute the entries, write nothing.
     * @return result
     */
    private function undo_locked(string $origin, string $processid, int $userid, bool $dryrun): result {
        global $DB;
        $run = self::get_undoable_run();
        if ($run === null) {
            $result = new result();
            $result->messages[] = get_string('undo_nothing', 'tool_ltqpresets');
            return $result;
        }
        $changes = $DB->get_records('tool_ltqpresets_change', ['runid' => $run->id, 'result' => 'applied'], 'sortorder DESC');
        $index = new settings_index();
        $entries = [];
        $conflicts = [];
        foreach ($changes as $change) {
            $entry = $this->undo_entry($change, $index);
            if ($entry['status'] === self::STATUS_INVALID) {
                $conflicts[] = get_string('conflict_undo', 'tool_ltqpresets', (object) [
                    'target' => $entry['target'],
                    'reason' => $entry['reasontext'],
                ]);
            }
            $entries[] = $entry;
        }

        $result = new result();
        $result->entries = $entries;
        $result->changes = count(array_filter($entries, fn($entry) => $entry['status'] === self::STATUS_CHANGE));
        $result->skipped = count(array_filter($entries, fn($entry) => $entry['status'] === self::STATUS_SKIPPED));
        if ($conflicts) {
            $result->exitcode = result::EXIT_CONFLICT;
            $result->changes = 0;
            $result->messages = $conflicts;
            return $result;
        }
        if ($dryrun) {
            foreach (self::warnings($entries) as $warning) {
                $result->messages[] = $warning;
            }
            $result->messages[] = get_string('undo_preview', 'tool_ltqpresets', (object) [
                'name' => $run->presetname ?: $run->presetid,
                'changes' => $result->changes,
            ]);
            if ($result->skipped) {
                $result->messages[] = get_string('undo_skipped', 'tool_ltqpresets', $result->skipped);
            }
            return $result;
        }

        $preset = (object) ['id' => $run->presetid, 'version' => $run->presetversion, 'name' => $run->presetname,
            'schemaversion' => $run->schemaversion, 'sha256' => $run->sha256];
        $done = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $done = $this->apply_entries($entries);
            $undoskipped = array_filter($entries, fn($entry) => $entry['status'] === self::STATUS_SKIPPED);
            $undorun = $this->record_run(
                'undo',
                $origin,
                $processid,
                $userid,
                $preset,
                'applied',
                $done,
                $undoskipped,
                ['undoneRunUuid' => $run->uuid],
                (int) $run->id
            );
            $DB->set_field('tool_ltqpresets_run', 'status', 'undone', ['id' => $run->id]);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $this->rollback($transaction, $e, $done);
            return $this->record_failure('undo', $origin, $processid, $userid, $preset, $e, (int) $run->id);
        }

        $this->reset_caches_after($done);
        preset_undone::create([
            'context' => \context_system::instance(),
            'objectid' => $undorun->id,
            'other' => [
                'runuuid' => $undorun->uuid,
                'undonerunuuid' => $run->uuid,
                'presetid' => $run->presetid,
                'origin' => $origin,
                'changecount' => count($done),
            ],
        ])->trigger();

        $result->runid = (int) $undorun->id;
        $result->runuuid = $undorun->uuid;
        $result->changes = count($done);
        $result->messages[] = get_string('result_undone', 'tool_ltqpresets', (object) [
            'name' => $run->presetname ?: $run->presetid,
            'changes' => count($done),
        ]);
        if ($result->skipped) {
            $result->messages[] = get_string('undo_skipped', 'tool_ltqpresets', $result->skipped);
        }
        return $result;
    }

    /**
     * Export the current configuration as preset, limited to the allowlist.
     *
     * @param string $id Identifier of the new preset.
     * @param string $name Name of the new preset.
     * @param string $version Version of the new preset.
     * @param string $description Description.
     * @return array With keys json (the preset) and skipped (messages about values that were left out).
     */
    public function export(string $id, string $name, string $version = '1.0.0', string $description = ''): array {
        $skipped = [];
        $index = new settings_index();
        $settings = [];
        foreach (allowlist::settings() as $address) {
            $setting = $index->get($address['component'], $address['name']);
            if ($setting === null || secrets::is_secret_setting($address['component'], $address['name'], $setting)) {
                continue;
            }
            $value = settings_index::read($setting);
            if ($value === null) {
                continue;
            }
            if (secrets::looks_like_secret($value)) {
                $skipped[] = get_string('export_secretvalue', 'tool_ltqpresets', $address['component'] . '/' . $address['name']);
                continue;
            }
            if (!allowlist::allows_value($address['component'], $address['name'], $value)) {
                $target = $address['component'] . '/' . $address['name'];
                $skipped[] = get_string('export_notallowedvalue', 'tool_ltqpresets', $target);
                continue;
            }
            $settings[] = ['component' => $address['component'], 'name' => $address['name'], 'value' => $value];
        }

        $plugins = [];
        foreach (allowlist::plugins() as $component) {
            $state = $this->plugin_state($component);
            if ($state === null) {
                continue;
            }
            if ($state && restrictions::plugin_is_offonly($component)) {
                $skipped[] = get_string('export_offonly', 'tool_ltqpresets', $component);
                continue;
            }
            $plugins[] = ['component' => $component, 'enabled' => $state];
        }

        $theme = [];
        if (compat::has_theme_ltq()) {
            foreach (allowlist::theme_settings() as $name) {
                $setting = $index->get(allowlist::THEME_COMPONENT, $name);
                $value = $setting === null ? null : settings_index::read($setting);
                if ($value === null) {
                    continue;
                }
                if (secrets::looks_like_secret($value)) {
                    $skipped[] = get_string('export_secretvalue', 'tool_ltqpresets', allowlist::THEME_COMPONENT . '/' . $name);
                    continue;
                }
                $theme[] = ['name' => $name, 'value' => $value];
            }
        }

        $features = compat::has_console() ? $this->export_features($skipped) : [];

        $document = [
            'schemaVersion' => preset::SCHEMA_VERSION,
            'preset' => array_filter([
                'id' => $id,
                'name' => $name,
                'description' => $description,
                'version' => $version,
                'minEngineVersion' => compat::engine_release(),
            ], fn($value) => $value !== ''),
            'source' => [
                'moodleRelease' => compat::moodle_release(),
                'engineRelease' => compat::engine_release(),
                'exportedAt' => gmdate('Y-m-d\TH:i:s\Z'),
            ],
        ];
        $dependencies = [];
        if ($features) {
            $dependencies[] = ['component' => 'local_ltqconsole', 'optional' => true];
        }
        if ($theme) {
            $dependencies[] = ['component' => allowlist::THEME_COMPONENT, 'optional' => true];
        }
        if ($dependencies) {
            $document['dependencies'] = $dependencies;
        }
        foreach (['settings' => $settings, 'plugins' => $plugins, 'theme' => $theme, 'features' => $features] as $key => $list) {
            if ($list) {
                $document[$key] = $list;
            }
        }
        $json = json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        return ['json' => $json, 'skipped' => $skipped];
    }

    /**
     * Compare two presets entry by entry.
     *
     * @param preset $a First preset.
     * @param preset $b Second preset.
     * @return array[] Rows with kind, target, a, b and status (same, different, onlya, onlyb). Secrets are masked.
     */
    public static function compare(preset $a, preset $b): array {
        $left = self::flatten($a);
        $right = self::flatten($b);
        $rows = [];
        foreach (array_unique(array_merge(array_keys($left), array_keys($right))) as $key) {
            $va = $left[$key]['value'] ?? null;
            $vb = $right[$key]['value'] ?? null;
            if (!array_key_exists($key, $left)) {
                $status = 'onlyb';
            } else if (!array_key_exists($key, $right)) {
                $status = 'onlya';
            } else {
                $status = $va === $vb ? 'same' : 'different';
            }
            $rows[] = [
                'kind' => ($left[$key] ?? $right[$key])['kind'],
                'target' => ($left[$key] ?? $right[$key])['target'],
                'a' => $va,
                'b' => $vb,
                'status' => $status,
            ];
        }
        usort($rows, fn($x, $y) => [array_search($x['kind'], self::APPLY_ORDER), $x['target']]
            <=> [array_search($y['kind'], self::APPLY_ORDER), $y['target']]);
        return $rows;
    }

    /**
     * Entries of a preset as comparable values, indexed by kind and target.
     *
     * @param preset $preset Preset.
     * @return array
     */
    private static function flatten(preset $preset): array {
        $result = [];
        foreach ($preset->get_entries('settings') as $entry) {
            $component = (string) ($entry->component ?? '');
            $name = (string) ($entry->name ?? '');
            $target = $component . '/' . $name;
            $result['setting:' . $target] = ['kind' => 'setting', 'target' => $target,
                'value' => self::mask_value($component, $name, self::normalise_value($entry->value ?? ''))];
        }
        foreach ($preset->get_entries('plugins') as $entry) {
            $target = (string) ($entry->component ?? '');
            $result['plugin:' . $target] = ['kind' => 'plugin', 'target' => $target,
                'value' => !empty($entry->enabled) ? 'enabled' : 'disabled'];
        }
        foreach ($preset->get_entries('theme') as $entry) {
            $name = (string) ($entry->name ?? '');
            $target = allowlist::THEME_COMPONENT . '/' . $name;
            $result['theme:' . $target] = ['kind' => 'theme', 'target' => $target,
                'value' => self::mask_value(allowlist::THEME_COMPONENT, $name, self::normalise_value($entry->value ?? ''))];
        }
        foreach ($preset->get_entries('features') as $entry) {
            $target = self::feature_target(
                (string) ($entry->key ?? ''),
                (string) ($entry->level ?? 'system'),
                (string) ($entry->idnumber ?? '')
            );
            $result['feature:' . $target] = ['kind' => 'feature', 'target' => $target, 'value' => (string) ($entry->state ?? '')];
        }
        return $result;
    }

    /**
     * Validate the preset and turn errors into a result.
     *
     * @param preset $preset Preset.
     * @return result Exit code 1 if the preset has errors.
     */
    private function check(preset $preset): result {
        $result = new result();
        $validation = preset_validator::validate($preset);
        foreach ($validation['errors'] as $error) {
            $result->issues[] = $error + ['severity' => 'error'];
        }
        foreach ($validation['warnings'] as $warning) {
            $result->issues[] = $warning + ['severity' => 'warning'];
        }
        if ($validation['errors']) {
            $result->exitcode = result::EXIT_SCHEMA;
            $result->messages[] = get_string('result_invalid', 'tool_ltqpresets', count($validation['errors']));
        }
        return $result;
    }

    /**
     * Copy the plan into the result and set the exit code for conflicts.
     *
     * @param result $result Result.
     * @param array $plan Plan.
     * @param bool $dryrun Whether the result reports a dry run; only then the message says that nothing was written.
     * @return void
     */
    private function fill_counts(result $result, array $plan, bool $dryrun = true): void {
        $result->entries = $plan['entries'];
        $counts = array_count_values(array_column($plan['entries'], 'status'));
        $result->changes = $counts[self::STATUS_CHANGE] ?? 0;
        $result->unchanged = $counts[self::STATUS_UNCHANGED] ?? 0;
        $result->skipped = $counts[self::STATUS_SKIPPED] ?? 0;
        $invalid = $counts[self::STATUS_INVALID] ?? 0;
        foreach ($plan['conflicts'] as $conflict) {
            $result->messages[] = $conflict;
        }
        if ($plan['conflicts'] || $invalid) {
            $result->exitcode = result::EXIT_CONFLICT;
            if ($invalid) {
                $result->messages[] = get_string('result_conflict', 'tool_ltqpresets', $invalid);
            }
            return;
        }
        foreach (self::warnings($plan['entries']) as $warning) {
            $result->messages[] = $warning;
        }
        if (!$dryrun) {
            return;
        }
        $result->messages[] = get_string('result_planned', 'tool_ltqpresets', (object) [
            'changes' => $result->changes,
            'skipped' => $result->skipped,
            'unchanged' => $result->unchanged,
        ]);
    }

    /**
     * Warnings of the entries that change something and cannot be fully undone.
     *
     * @param array[] $entries Entries of a plan.
     * @return string[] Messages, each naming the entry.
     */
    public static function warnings(array $entries): array {
        $warnings = [];
        foreach ($entries as $entry) {
            if ($entry['status'] === self::STATUS_CHANGE && ($entry['warning'] ?? '') !== '') {
                $warnings[] = $entry['target'] . ': ' . $entry['warning'];
            }
        }
        return $warnings;
    }

    /**
     * Dependencies that are missing or too old.
     *
     * @param preset $preset Preset.
     * @return array Component mapped to whether the dependency is optional.
     */
    private function missing_dependencies(preset $preset): array {
        $missing = [];
        foreach ($preset->get_dependencies() as $dependency) {
            $component = $dependency->component;
            $installed = compat::is_installed($component);
            $minversion = $dependency->minVersion ?? null;
            if ($installed && is_int($minversion) && $component !== 'core') {
                $installed = (int) get_config($component, 'version') >= $minversion;
            }
            if (!$installed) {
                $missing[$component] = !empty($dependency->optional);
            }
        }
        return $missing;
    }

    /**
     * Plan of the core and plugin settings.
     *
     * @param preset $preset Preset.
     * @param array $missing Missing dependencies.
     * @param settings_index $index Index of the admin settings.
     * @return array[]
     */
    private function plan_settings(preset $preset, array $missing, settings_index $index): array {
        $entries = [];
        foreach ($preset->get_entries('settings') as $entry) {
            if (!is_string($entry->component ?? null) || !is_string($entry->name ?? null)) {
                continue;
            }
            $component = $entry->component;
            $entries[] = $this->plan_setting(
                'setting',
                $component,
                $entry->name,
                $entry,
                $missing,
                $index,
                allowlist::allows_setting($component, $entry->name)
            );
        }
        return $entries;
    }

    /**
     * Plan of the settings of theme_ltq.
     *
     * @param preset $preset Preset.
     * @param array $missing Missing dependencies.
     * @param settings_index $index Index of the admin settings.
     * @return array[]
     */
    private function plan_theme(preset $preset, array $missing, settings_index $index): array {
        $entries = [];
        foreach ($preset->get_entries('theme') as $entry) {
            if (!is_string($entry->name ?? null)) {
                continue;
            }
            $planned = $this->plan_setting(
                'theme',
                allowlist::THEME_COMPONENT,
                $entry->name,
                $entry,
                $missing,
                $index,
                allowlist::allows_theme_setting($entry->name)
            );
            if ($planned['status'] !== self::STATUS_SKIPPED && !compat::has_theme_ltq()) {
                $planned = $this->skip($planned, 'thememissing');
            }
            $entries[] = $planned;
        }
        return $entries;
    }

    /**
     * Plan of one setting.
     *
     * @param string $kind setting or theme.
     * @param string $component Component.
     * @param string $name Setting name.
     * @param \stdClass $entry Entry of the preset.
     * @param array $missing Missing dependencies.
     * @param settings_index $index Index of the admin settings.
     * @param bool $allowed Whether the allowlist contains the setting.
     * @return array
     */
    private function plan_setting(
        string $kind,
        string $component,
        string $name,
        \stdClass $entry,
        array $missing,
        settings_index $index,
        bool $allowed
    ): array {
        $address = $component . '/' . $name;
        $new = self::normalise_value($entry->value ?? '');
        $setting = $index->get($component, $name);
        $planned = [
            'kind' => $kind,
            'target' => $address,
            'label' => settings_index::label($setting, $address),
            'current' => null,
            'new' => $new,
            'currentdisplay' => '',
            'newdisplay' => settings_index::display($setting, $new),
            'status' => self::STATUS_CHANGE,
            'reason' => '',
            'reasontext' => '',
            'note' => preset::localise($entry->reason ?? null),
            'warning' => '',
            'component' => $component,
            'name' => $name,
        ];
        if (
            secrets::is_secret_setting($component, $name, $setting) || secrets::is_critical_setting($component, $name)
                || secrets::looks_like_secret($new)
        ) {
            $planned['new'] = secrets::PROTECTED_VALUE;
            $planned['newdisplay'] = get_string('value_protected', 'tool_ltqpresets');
            return $this->invalid($planned, get_string('validation_secret', 'tool_ltqpresets', $address));
        }
        if (!$allowed) {
            return $this->skip($planned, 'notallowed');
        }
        if (array_key_exists($component, $missing)) {
            return $this->skip($planned, 'dependencymissing', $component);
        }
        if ($kind === 'setting' && !compat::is_installed($component)) {
            return $this->skip($planned, 'pluginmissing', $component);
        }
        if ($setting === null) {
            return $this->skip($planned, 'unknownsetting');
        }
        $current = settings_index::read($setting);
        $planned['current'] = $current;
        $planned['currentdisplay'] = settings_index::display($setting, $current);
        if ($setting->is_readonly()) {
            return $this->skip($planned, 'forced');
        }
        // Items of a list that this version does not offer are left out (feature detection, ADR-0012).
        $dropped = settings_index::unoffered_items($setting, $new);
        if ($dropped) {
            $new = settings_index::without_items($new, $dropped);
            $planned['new'] = $new;
            $planned['newdisplay'] = settings_index::display($setting, $new);
            $planned['reasontext'] = get_string('note_itemsdropped', 'tool_ltqpresets', implode(', ', $dropped));
        }
        if (settings_index::canonical($setting, $current) === settings_index::canonical($setting, $new)) {
            $planned['status'] = self::STATUS_UNCHANGED;
            return $planned;
        }
        $error = settings_index::validate($setting, $new);
        if ($error !== null) {
            return $this->invalid($planned, $error);
        }
        if (allowlist::is_grow_only($component, $name)) {
            $removed = array_diff(settings_index::items($current), settings_index::items($new));
            if ($removed) {
                return $this->invalid($planned, get_string('invalid_weakens', 'tool_ltqpresets', implode(', ', $removed)));
            }
        }
        $warning = allowlist::irreversible_warning($component, $name);
        if ($warning !== null && self::shortens_lifetime($current, $new)) {
            $planned['warning'] = get_string($warning, 'tool_ltqpresets');
        }
        return $planned;
    }

    /**
     * Whether a new lifetime in days deletes data that the current lifetime keeps; 0 means keep forever.
     *
     * @param string|null $current Current value.
     * @param string $new New value.
     * @return bool
     */
    private static function shortens_lifetime(?string $current, string $new): bool {
        $old = (int) ($current ?? 0);
        $next = (int) $new;
        return $next > 0 && ($old === 0 || $next < $old);
    }

    /**
     * Plan of the plugin switches.
     *
     * @param preset $preset Preset.
     * @param array $missing Missing dependencies.
     * @return array[]
     */
    private function plan_plugins(preset $preset, array $missing): array {
        $entries = [];
        foreach ($preset->get_entries('plugins') as $entry) {
            if (!is_string($entry->component ?? null)) {
                continue;
            }
            $component = $entry->component;
            $enabled = !empty($entry->enabled);
            $planned = [
                'kind' => 'plugin',
                'target' => $component,
                'label' => $this->plugin_label($component),
                'current' => null,
                'new' => $enabled ? '1' : '0',
                'currentdisplay' => '',
                'newdisplay' => get_string($enabled ? 'value_enabled' : 'value_disabled', 'tool_ltqpresets'),
                'status' => self::STATUS_CHANGE,
                'reason' => '',
                'reasontext' => '',
                'note' => preset::localise($entry->reason ?? null),
                'warning' => '',
                'component' => $component,
            ];
            if ($enabled && restrictions::plugin_is_offonly($component)) {
                $entries[] = $this->invalid($planned, get_string('validation_offonly', 'tool_ltqpresets', $component));
                continue;
            }
            if (!allowlist::allows_plugin($component)) {
                $entries[] = $this->skip($planned, 'notallowed');
                continue;
            }
            if (array_key_exists($component, $missing)) {
                $entries[] = $this->skip($planned, 'dependencymissing', $component);
                continue;
            }
            if (!compat::is_installed($component)) {
                $entries[] = $this->skip($planned, 'pluginmissing', $component);
                continue;
            }
            $state = $this->plugin_state($component);
            if ($state === null) {
                $entries[] = $this->skip($planned, 'notswitchable');
                continue;
            }
            $planned['current'] = $state ? '1' : '0';
            $planned['currentdisplay'] = get_string($state ? 'value_enabled' : 'value_disabled', 'tool_ltqpresets');
            if ($state === $enabled) {
                $planned['status'] = self::STATUS_UNCHANGED;
                $entries[] = $planned;
                continue;
            }
            // Filters have more states than on and off; the exact state is recorded so that undo restores it.
            $exact = compat::exact_plugin_state($component);
            if ($exact !== null) {
                $planned['restore'] = $exact;
                $planned['currentdisplay'] = self::plugin_value_display($exact);
            }
            if (!$enabled && str_starts_with($component, 'auth_')) {
                $planned['warning'] = get_string('warning_authsessions', 'tool_ltqpresets');
            }
            $entries[] = $planned;
        }
        return $entries;
    }

    /**
     * Plan of the feature flags.
     *
     * @param preset $preset Preset.
     * @param array $missing Missing dependencies.
     * @return array[]
     */
    private function plan_features(preset $preset, array $missing): array {
        $entries = [];
        foreach ($preset->get_entries('features') as $entry) {
            if (!is_string($entry->key ?? null) || !is_string($entry->state ?? null)) {
                continue;
            }
            $key = $entry->key;
            $level = is_string($entry->level ?? null) ? $entry->level : 'system';
            $idnumber = is_string($entry->idnumber ?? null) ? $entry->idnumber : '';
            $state = $entry->state;
            $planned = [
                'kind' => 'feature',
                'target' => self::feature_target($key, $level, $idnumber),
                'label' => $key,
                'current' => null,
                'new' => $state,
                'currentdisplay' => '',
                'newdisplay' => get_string('state_' . $state, 'tool_ltqpresets'),
                'status' => self::STATUS_CHANGE,
                'reason' => '',
                'reasontext' => '',
                'note' => preset::localise($entry->reason ?? null),
                'warning' => '',
                'component' => explode(':', $key, 2)[0],
                'key' => $key,
                'contextid' => null,
            ];
            if ($state === 'on' && restrictions::feature_is_offonly($key)) {
                $entries[] = $this->invalid($planned, get_string('validation_offonly', 'tool_ltqpresets', $key));
                continue;
            }
            if (!compat::has_console()) {
                $entries[] = $this->skip($planned, 'consolemissing');
                continue;
            }
            if (array_key_exists($planned['component'], $missing)) {
                $entries[] = $this->skip($planned, 'dependencymissing', $planned['component']);
                continue;
            }
            $entries[] = $this->plan_feature($planned, $key, $level, $idnumber, $state);
        }
        return $entries;
    }

    /**
     * Plan of one feature flag with the flag service of the control console.
     *
     * @param array $planned Entry so far.
     * @param string $key Feature key.
     * @param string $level system, category or course.
     * @param string $idnumber Idnumber of the category or course.
     * @param string $state on, off or inherit.
     * @return array
     */
    private function plan_feature(array $planned, string $key, string $level, string $idnumber, string $state): array {
        $features = '\\local_ltqconsole\\api\\features';
        $declaration = $features::get_declaration($key);
        if ($declaration === null) {
            return $this->skip($planned, 'featureunknown');
        }
        $planned['label'] = $declaration->get_title();
        $context = self::resolve_context($level, $idnumber);
        if ($context === null) {
            return $this->skip($planned, 'contextmissing', $idnumber);
        }
        $planned['contextid'] = $context->id;
        if (!$declaration->allows_level($context->contextlevel)) {
            return $this->skip($planned, 'levelnotallowed');
        }
        // Keys outside the booked package cannot be stored; the flag service resolves them as off anyway.
        if (!$features::is_package_allowed($key)) {
            return $this->skip($planned, 'packagerestricted');
        }
        if ($state === 'on' && $declaration->requiresapproval && !$features::has_valid_approval($key, $context)) {
            return $this->skip($planned, 'approvalmissing');
        }
        $own = $features::get_own_state($key, $context);
        $current = $own === null ? 'inherit' : ($own ? 'on' : 'off');
        $planned['current'] = $current;
        $planned['currentdisplay'] = get_string('state_' . $current, 'tool_ltqpresets');
        if ($current === $state) {
            $planned['status'] = self::STATUS_UNCHANGED;
        }
        return $planned;
    }

    /**
     * Context of a feature flag.
     *
     * @param string $level system, category or course.
     * @param string $idnumber Idnumber of the category or course.
     * @return \context|null
     */
    private static function resolve_context(string $level, string $idnumber): ?\context {
        global $DB;
        if ($level === 'system') {
            return \context_system::instance();
        }
        if ($level === 'category') {
            $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber]);
            return $id ? \context_coursecat::instance((int) $id) : null;
        }
        if ($level === 'course') {
            $id = $DB->get_field('course', 'id', ['idnumber' => $idnumber]);
            return $id && (int) $id !== SITEID ? \context_course::instance((int) $id) : null;
        }
        return null;
    }

    /**
     * Whether a plugin is enabled, null if it cannot be switched.
     *
     * @param string $component Frankenstyle component.
     * @return bool|null
     */
    private function plugin_state(string $component): ?bool {
        if (!compat::is_installed($component)) {
            return null;
        }
        [$type, $name] = \core_component::normalize_component($component);
        $class = compat::switchable_plugininfo($type);
        if ($class === null) {
            return null;
        }
        $enabled = $class::get_enabled_plugins();
        return is_array($enabled) && array_key_exists($name, $enabled);
    }

    /**
     * Readable name of a plugin.
     *
     * @param string $component Frankenstyle component.
     * @return string
     */
    private function plugin_label(string $component): string {
        if (get_string_manager()->string_exists('pluginname', $component)) {
            return get_string('pluginname', $component) . ' (' . $component . ')';
        }
        return $component;
    }

    /**
     * Readable form of a recorded plugin state: enabled, disabled or for filters off but available.
     *
     * @param string|null $value 1, 0 or an exact filter state of {@see compat::exact_plugin_state()}.
     * @return string
     */
    public static function plugin_value_display(?string $value): string {
        if ($value === null) {
            return get_string('value_notset', 'tool_ltqpresets');
        }
        $filter = compat::parse_filter_state($value);
        if ($filter !== null && $filter['state'] === compat::FILTER_OFF) {
            return get_string('value_filteroff', 'tool_ltqpresets');
        }
        return get_string(compat::plugin_value_enabled($value) ? 'value_enabled' : 'value_disabled', 'tool_ltqpresets');
    }

    /**
     * Change the enabled authentication methods in memory for the dry run.
     *
     * The choices of the self-registration setting depend on the enabled authentication methods. The value of
     * $CFG->auth is changed for the duration of the dry run only and restored by the returned function.
     *
     * @param array[] $plugins Planned plugin entries.
     * @return callable Function that restores the original value.
     */
    private function simulate_plugins(array $plugins): callable {
        global $CFG;
        $original = $CFG->auth ?? '';
        $auths = array_filter(explode(',', (string) $original), fn($name) => $name !== '');
        $changed = false;
        foreach ($plugins as $entry) {
            if ($entry['status'] !== self::STATUS_CHANGE || !str_starts_with($entry['component'], 'auth_')) {
                continue;
            }
            $name = substr($entry['component'], strlen('auth_'));
            $auths = array_diff($auths, [$name]);
            if ($entry['new'] === '1') {
                $auths[] = $name;
            }
            $changed = true;
        }
        if (!$changed) {
            return function (): void {
            };
        }
        $CFG->auth = implode(',', $auths);
        return function () use ($original): void {
            global $CFG;
            $CFG->auth = $original;
        };
    }

    /**
     * Mark an entry as skipped.
     *
     * @param array $entry Entry.
     * @param string $reason Reason code.
     * @param string $param Parameter of the reason text.
     * @return array
     */
    private function skip(array $entry, string $reason, string $param = ''): array {
        $entry['status'] = self::STATUS_SKIPPED;
        $entry['reason'] = $reason;
        $entry['reasontext'] = get_string('reason_' . $reason, 'tool_ltqpresets', $param);
        return $entry;
    }

    /**
     * Mark an entry as invalid.
     *
     * @param array $entry Entry.
     * @param string $message Message of the setting.
     * @return array
     */
    private function invalid(array $entry, string $message): array {
        $entry['status'] = self::STATUS_INVALID;
        $entry['reason'] = 'invalid';
        $entry['reasontext'] = $message;
        return $entry;
    }

    /**
     * Write all entries with status change, plugins first.
     *
     * @param array[] $entries Entries.
     * @return array[] Entries that were written, in the order of writing.
     * @throws \moodle_exception If a change fails.
     */
    private function apply_entries(array $entries): array {
        $done = [];
        $index = null;
        $planned = array_column(array_filter($entries, fn($entry) => $entry['status'] === self::STATUS_CHANGE), 'target');
        foreach (self::APPLY_ORDER as $kind) {
            foreach ($entries as $entry) {
                if ($entry['kind'] !== $kind || $entry['status'] !== self::STATUS_CHANGE) {
                    continue;
                }
                if (self::$failafter !== null && count($done) >= self::$failafter) {
                    if (self::$failwitherror) {
                        throw new \Error('Failure raised by a test.');
                    }
                    throw new \moodle_exception('error_testfailure', 'tool_ltqpresets');
                }
                if ($kind === 'plugin') {
                    $before = (string) get_config('core', 'registerauth');
                    $this->write_plugin($entry);
                    $done[] = $entry;
                    // Switching off an authentication method also ends the self-registration that uses it. The
                    // change is recorded, so that undo restores it after the method is switched on again.
                    $after = (string) get_config('core', 'registerauth');
                    if ($after !== $before && !in_array('core/registerauth', $planned, true)) {
                        $done[] = $this->side_effect_entry('core', 'registerauth', $before, $after);
                    }
                    continue;
                } else if ($kind === 'feature') {
                    $this->write_feature($entry);
                } else {
                    // Plugin switches can change the choices of settings, so the index is built after them.
                    $index = $index ?? new settings_index();
                    $this->write_setting($index, $entry);
                }
                $done[] = $entry;
            }
        }
        return $done;
    }

    /**
     * Entry for a change that the core made as a consequence of another change.
     *
     * @param string $component Component.
     * @param string $name Setting name.
     * @param string $old Value before.
     * @param string $new Value after.
     * @return array
     */
    private function side_effect_entry(string $component, string $name, string $old, string $new): array {
        return [
            'kind' => 'setting',
            'target' => $component . '/' . $name,
            'label' => $component . '/' . $name,
            'current' => $old,
            'new' => $new,
            'currentdisplay' => $old,
            'newdisplay' => $new,
            'status' => self::STATUS_CHANGE,
            'reason' => 'sideeffect',
            'reasontext' => get_string('reason_sideeffect', 'tool_ltqpresets'),
            'note' => '',
            'warning' => '',
            'component' => $component,
            'name' => $name,
        ];
    }

    /**
     * Write one setting.
     *
     * @param settings_index $index Index built after the plugin switches.
     * @param array $entry Entry.
     * @return void
     * @throws \moodle_exception If the value is rejected.
     */
    private function write_setting(settings_index $index, array $entry): void {
        $setting = $index->get($entry['component'], $entry['name']);
        if ($setting === null) {
            throw new \moodle_exception('error_writefailed', 'tool_ltqpresets', '', (object) [
                'setting' => $entry['target'],
                'error' => get_string('reason_unknownsetting', 'tool_ltqpresets'),
            ]);
        }
        if ($entry['new'] === null) {
            unset_config($entry['name'], $entry['component'] === 'core' ? null : $entry['component'], true);
            return;
        }
        $error = settings_index::validate($setting, $entry['new']);
        if ($error !== null) {
            throw new \moodle_exception('error_writefailed', 'tool_ltqpresets', '', (object) [
                'setting' => $entry['target'],
                'error' => $error,
            ]);
        }
        settings_index::write($setting, $entry['new']);
    }

    /**
     * Switch one plugin.
     *
     * @param array $entry Entry.
     * @return void
     * @throws \moodle_exception If the plugin cannot be switched.
     */
    private function write_plugin(array $entry): void {
        [$type, $name] = \core_component::normalize_component($entry['component']);
        $class = compat::switchable_plugininfo($type);
        if ($class === null) {
            throw new \moodle_exception('error_pluginfailed', 'tool_ltqpresets', '', $entry['component']);
        }
        $enabled = compat::plugin_value_enabled((string) $entry['new']);
        $filter = $type === 'filter' ? compat::parse_filter_state((string) $entry['new']) : null;
        if ($filter !== null && !in_array((string) $entry['new'], ['0', '1'], true)) {
            // Undo of a filter: restore the exact state, including the filtering of strings.
            compat::set_filter_state($name, $filter['state'], $filter['strings']);
        } else {
            $class::enable_plugin($name, compat::plugin_switch_value($type, $enabled));
        }
        \core_plugin_manager::reset_caches();
        if ($this->plugin_state($entry['component']) !== $enabled) {
            throw new \moodle_exception('error_pluginfailed', 'tool_ltqpresets', '', $entry['component']);
        }
    }

    /**
     * Store one feature flag through the flag service.
     *
     * @param array $entry Entry.
     * @return void
     * @throws \moodle_exception If the flag service rejects the state.
     */
    private function write_feature(array $entry): void {
        $features = '\\local_ltqconsole\\api\\features';
        $context = \context::instance_by_id((int) $entry['contextid']);
        $state = match ($entry['new']) {
            'on' => true,
            'off' => false,
            default => null,
        };
        $features::set_state($entry['key'], $context, $state, get_string('flagreason', 'tool_ltqpresets'));
    }

    /**
     * Entry that restores the old value of a recorded change.
     *
     * @param \stdClass $change Record of tool_ltqpresets_change.
     * @param settings_index $index Index of the admin settings.
     * @return array
     */
    private function undo_entry(\stdClass $change, settings_index $index): array {
        $entry = [
            'kind' => $change->kind,
            'target' => $change->target,
            'label' => $change->target,
            'current' => null,
            'new' => $change->oldvalue,
            'currentdisplay' => '',
            'newdisplay' => '',
            'status' => self::STATUS_CHANGE,
            'reason' => '',
            'reasontext' => '',
            'note' => '',
            'warning' => '',
        ];
        if (secrets::is_protected_marker($change->oldvalue) || secrets::is_protected_marker($change->newvalue)) {
            return $this->invalid($entry, get_string('reason_protected', 'tool_ltqpresets'));
        }
        if ($change->kind === 'setting' || $change->kind === 'theme') {
            [$component, $name] = explode('/', $change->target, 2);
            $entry['component'] = $component;
            $entry['name'] = $name;
            $setting = $index->get($component, $name);
            if ($setting === null) {
                return $this->invalid($entry, get_string('reason_unknownsetting', 'tool_ltqpresets'));
            }
            $entry['label'] = settings_index::label($setting, $change->target);
            $current = settings_index::read($setting);
            $entry['current'] = $current;
            $entry['currentdisplay'] = settings_index::display($setting, $current);
            $entry['newdisplay'] = settings_index::display($setting, $change->oldvalue);
            if (settings_index::canonical($setting, $current) !== settings_index::canonical($setting, $change->newvalue)) {
                return $this->invalid($entry, get_string('reason_changedsince', 'tool_ltqpresets'));
            }
            // Restoring a shorter period deletes data just as setting one does.
            $warning = allowlist::irreversible_warning($component, $name);
            if ($warning !== null && self::shortens_lifetime($current, (string) $change->oldvalue)) {
                $entry['warning'] = get_string($warning, 'tool_ltqpresets');
            }
            return $entry;
        }
        if ($change->kind === 'plugin') {
            $entry['component'] = $change->target;
            $entry['label'] = $this->plugin_label($change->target);
            $state = $this->plugin_state($change->target);
            $entry['current'] = $state === null ? null : ($state ? '1' : '0');
            $entry['newdisplay'] = self::plugin_value_display($change->oldvalue);
            if ($state === null || $entry['current'] !== $change->newvalue) {
                return $this->invalid($entry, get_string('reason_changedsince', 'tool_ltqpresets'));
            }
            $entry['currentdisplay'] = get_string($state ? 'value_enabled' : 'value_disabled', 'tool_ltqpresets');
            // Functions that presets may only switch off are not switched on again by an undo (ADR-0004, ADR-0006).
            if (compat::plugin_value_enabled((string) $change->oldvalue) && restrictions::plugin_is_offonly($change->target)) {
                return $this->skip($entry, 'offonlyundo');
            }
            return $entry;
        }
        // Feature flag: key@system or key@level:idnumber.
        if (!compat::has_console()) {
            return $this->invalid($entry, get_string('reason_consolemissing', 'tool_ltqpresets'));
        }
        if (!preg_match('/^([^@]+)@(system|category|course)(?::(.+))?$/', $change->target, $matches)) {
            return $this->invalid($entry, get_string('reason_contextmissing', 'tool_ltqpresets', ''));
        }
        $key = $matches[1];
        $context = self::resolve_context($matches[2], $matches[3] ?? '');
        $features = '\\local_ltqconsole\\api\\features';
        if ($context === null || !$features::is_declared($key)) {
            return $this->invalid($entry, get_string('reason_contextmissing', 'tool_ltqpresets', $matches[3] ?? ''));
        }
        $entry['key'] = $key;
        $entry['contextid'] = $context->id;
        $entry['component'] = explode(':', $key, 2)[0];
        $own = $features::get_own_state($key, $context);
        $entry['current'] = $own === null ? 'inherit' : ($own ? 'on' : 'off');
        $entry['currentdisplay'] = get_string('state_' . $entry['current'], 'tool_ltqpresets');
        $entry['newdisplay'] = get_string('state_' . $change->oldvalue, 'tool_ltqpresets');
        if ($entry['current'] !== $change->newvalue) {
            return $this->invalid($entry, get_string('reason_changedsince', 'tool_ltqpresets'));
        }
        if ($change->oldvalue === 'on') {
            // The same rules as for applying: functions that may only be switched off, the booked package and the
            // documented approval (ADR-0007) are checked before a flag is switched on again.
            if (restrictions::feature_is_offonly($key)) {
                return $this->skip($entry, 'offonlyundo');
            }
            if (!$features::is_package_allowed($key)) {
                return $this->skip($entry, 'packagerestricted');
            }
            $declaration = $features::get_declaration($key);
            if ($declaration !== null && $declaration->requiresapproval && !$features::has_valid_approval($key, $context)) {
                return $this->skip($entry, 'approvalmissing');
            }
        }
        return $entry;
    }

    /**
     * Feature flags of the console that a preset can carry, as entries of the section features.
     *
     * @param string[] $skipped Messages about left out flags, extended by reference.
     * @return array[]
     */
    private function export_features(array &$skipped): array {
        $features = '\\local_ltqconsole\\api\\features';
        $entries = [];
        $system = \context_system::instance();
        foreach ($features::get_declarations() as $key => $declaration) {
            $own = $features::get_own_state($key, $system);
            if ($own === null) {
                continue;
            }
            if ($own && restrictions::feature_is_offonly($key)) {
                $skipped[] = get_string('export_offonly', 'tool_ltqpresets', $key);
                continue;
            }
            $entries[] = ['key' => $key, 'state' => $own ? 'on' : 'off'];
        }
        foreach ($features::get_deviations() as $flag) {
            $key = $flag->get('feature');
            if (!$features::is_declared($key)) {
                continue;
            }
            $context = \context::instance_by_id((int) $flag->get('contextid'), IGNORE_MISSING);
            $address = $context ? self::context_address($context) : null;
            if ($address === null) {
                $skipped[] = get_string('export_noidnumber', 'tool_ltqpresets', $key);
                continue;
            }
            $state = (bool) $flag->get('state');
            if ($state && restrictions::feature_is_offonly($key)) {
                $skipped[] = get_string('export_offonly', 'tool_ltqpresets', $key);
                continue;
            }
            $entries[] = ['key' => $key, 'state' => $state ? 'on' : 'off'] + $address;
        }
        return $entries;
    }

    /**
     * Portable address of a category or course context.
     *
     * @param \context $context Context.
     * @return array|null With keys level and idnumber, null without idnumber.
     */
    private static function context_address(\context $context): ?array {
        global $DB;
        if ($context->contextlevel === CONTEXT_COURSECAT) {
            $idnumber = (string) $DB->get_field('course_categories', 'idnumber', ['id' => $context->instanceid]);
            return $idnumber === '' ? null : ['level' => 'category', 'idnumber' => $idnumber];
        }
        if ($context->contextlevel === CONTEXT_COURSE) {
            $idnumber = (string) $DB->get_field('course', 'idnumber', ['id' => $context->instanceid]);
            return $idnumber === '' ? null : ['level' => 'course', 'idnumber' => $idnumber];
        }
        return null;
    }

    /**
     * Record a run with its changes.
     *
     * @param string $action apply or undo.
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line.
     * @param int $userid Person, 0 for the command line.
     * @param preset|\stdClass $preset Preset, or for undo runs the data of the reverted run.
     * @param string $status applied or failed.
     * @param array[] $done Written entries.
     * @param array[] $skipped Skipped entries.
     * @param array $extra Additional fields of the summary.
     * @param int|null $targetrunid Reverted run.
     * @return \stdClass The run record.
     */
    private function record_run(
        string $action,
        string $origin,
        string $processid,
        int $userid,
        preset|\stdClass $preset,
        string $status,
        array $done,
        array $skipped,
        array $extra = [],
        ?int $targetrunid = null
    ): \stdClass {
        global $DB;
        $now = time();
        $isfile = $preset instanceof preset;
        $run = (object) [
            'uuid' => \core\uuid::generate(),
            'action' => $action,
            'origin' => $origin,
            'processid' => $processid === '' ? null : \core_text::substr($processid, 0, 100),
            'presetid' => \core_text::substr($isfile ? $preset->get_id() : (string) $preset->id, 0, 64),
            'presetversion' => $isfile ? $preset->get_version() : $preset->version,
            'presetname' => \core_text::substr($isfile ? $preset->get_name('en') : (string) $preset->name, 0, 255),
            'schemaversion' => $isfile ? $preset->get_schema_version() : $preset->schemaversion,
            'sha256' => $isfile ? $preset->get_sha256() : $preset->sha256,
            'status' => $status,
            'changecount' => count($done),
            'skippedcount' => count($skipped),
            'targetrunid' => $targetrunid,
            'userid' => $userid,
            'timecreated' => $now,
            'timefinished' => $now,
        ];
        $reasons = array_count_values(array_column($skipped, 'reason'));
        $run->summary = json_encode([
            'schemaVersion' => '1.0.0',
            'runUuid' => $run->uuid,
            'action' => $action,
            'presetId' => $run->presetid,
            'presetVersion' => $run->presetversion,
            'changes' => count($done),
            'skipped' => count($skipped),
            'skippedReasons' => (object) $reasons,
        ] + $extra);
        $run->id = $DB->insert_record('tool_ltqpresets_run', $run);
        if ($isfile && $action === 'apply') {
            self::store_preset_file((int) $run->id, $preset);
        }

        $sortorder = 0;
        foreach ($done as $entry) {
            $DB->insert_record('tool_ltqpresets_change', $this->change_record(
                $run->id,
                ++$sortorder,
                $entry,
                $action === 'undo' ? 'reverted' : 'applied'
            ));
        }
        foreach ($skipped as $entry) {
            $DB->insert_record('tool_ltqpresets_change', $this->change_record($run->id, ++$sortorder, $entry, 'skipped'));
        }
        return $run;
    }

    /**
     * Keep the preset file of a run in the file area of the runs; the cleanup task deletes it after 90 days.
     *
     * The file passed the validation, so it holds no secrets.
     *
     * @param int $runid Run.
     * @param preset $preset Preset.
     * @return void
     */
    private static function store_preset_file(int $runid, preset $preset): void {
        get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'tool_ltqpresets',
            'filearea' => self::FILEAREA_RUN,
            'itemid' => $runid,
            'filepath' => '/',
            'filename' => 'preset.json',
        ], $preset->get_json());
    }

    /**
     * Stored preset file of a run, null if there is none (undo runs, or deleted after 90 days).
     *
     * @param int $runid Run.
     * @return \stored_file|null
     */
    public static function get_preset_file(int $runid): ?\stored_file {
        $file = get_file_storage()->get_file(
            \context_system::instance()->id,
            'tool_ltqpresets',
            self::FILEAREA_RUN,
            $runid,
            '/',
            'preset.json'
        );
        return $file ?: null;
    }

    /**
     * Record of one change, with protected values masked.
     *
     * @param int $runid Run.
     * @param int $sortorder Position.
     * @param array $entry Entry.
     * @param string $result applied, reverted or skipped.
     * @return \stdClass
     */
    private function change_record(int $runid, int $sortorder, array $entry, string $result): \stdClass {
        $protected = false;
        if (in_array($entry['kind'], ['setting', 'theme'], true) && isset($entry['component'], $entry['name'])) {
            $protected = secrets::is_secret_setting($entry['component'], $entry['name']);
        }
        $mask = function (?string $value) use ($protected): ?string {
            if ($value === null) {
                return null;
            }
            return $protected || secrets::looks_like_secret($value) ? secrets::PROTECTED_VALUE : $value;
        };
        return (object) [
            'runid' => $runid,
            'sortorder' => $sortorder,
            'kind' => $entry['kind'],
            'target' => \core_text::substr($entry['target'], 0, 255),
            'oldvalue' => $mask($entry['restore'] ?? $entry['current']),
            'newvalue' => $mask($entry['new']),
            'result' => $result,
            'reason' => $entry['reason'] === '' ? null : $entry['reason'],
        ];
    }

    /**
     * Roll back the transaction and restore the values kept in memory.
     *
     * @param \moodle_transaction $transaction Open transaction.
     * @param \Throwable $error Cause.
     * @param array[] $done Entries written before the failure.
     * @return void
     */
    private function rollback(\moodle_transaction $transaction, \Throwable $error, array $done): void {
        global $CFG;
        try {
            $transaction->rollback($error);
        } catch (\Throwable $rethrown) {
            // The rollback throws the cause again; the failure is reported by the caller.
            unset($rethrown);
        }
        // Configuration values were changed in $CFG and in the caches before the rollback.
        \cache_helper::purge_by_definition('core', 'config');
        foreach ($done as $entry) {
            if (($entry['component'] ?? '') === 'core' && isset($entry['name'])) {
                if ($entry['current'] === null) {
                    unset($CFG->{$entry['name']});
                } else {
                    $CFG->{$entry['name']} = $entry['current'];
                }
            }
        }
        initialise_cfg();
        \core_plugin_manager::reset_caches();
        if (compat::has_console()) {
            $features = '\\local_ltqconsole\\api\\features';
            $features::reset_caches();
        }
    }

    /**
     * Record a failed run and build the result.
     *
     * @param string $action apply or undo.
     * @param string $origin ORIGIN_UI or ORIGIN_CLI.
     * @param string $processid Host and process of the command line.
     * @param int $userid Person, 0 for the command line.
     * @param preset|\stdClass $preset Preset or data of the reverted run.
     * @param \Throwable $error Cause.
     * @param int|null $targetrunid Reverted run.
     * @return result
     */
    private function record_failure(
        string $action,
        string $origin,
        string $processid,
        int $userid,
        preset|\stdClass $preset,
        \Throwable $error,
        ?int $targetrunid = null
    ): result {
        $message = $error instanceof \moodle_exception ? $error->getMessage() : get_string('error_unexpected', 'tool_ltqpresets');
        // The cause goes to the server log without values of settings: class, message and place of the error.
        $logline = 'tool_ltqpresets: ' . $action . ' failed with ' . get_class($error) . ': ' . $error->getMessage()
            . ' in ' . $error->getFile() . ':' . $error->getLine();
        if (!$error instanceof \moodle_exception) {
            debugging($logline . "\n" . $error->getTraceAsString(), DEBUG_DEVELOPER);
        }
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            // The server log is the documented place for the cause; debugging() only reaches people with debugging on.
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
            error_log($logline);
        }
        $run = $this->record_run(
            $action,
            $origin,
            $processid,
            $userid,
            $preset,
            'failed',
            [],
            [],
            ['error' => $message, 'errorClass' => get_class($error)],
            $targetrunid
        );
        preset_failed::create([
            'context' => \context_system::instance(),
            'objectid' => $run->id,
            'other' => [
                'runuuid' => $run->uuid,
                'presetid' => $run->presetid,
                'origin' => $origin,
                'exitcode' => result::EXIT_FAILED,
            ],
        ])->trigger();
        $result = result::fail(result::EXIT_FAILED, get_string('result_failed', 'tool_ltqpresets', $message));
        $result->runid = (int) $run->id;
        $result->runuuid = $run->uuid;
        return $result;
    }

    /**
     * Reset the caches that the written entries affect.
     *
     * Configuration values invalidate their cache in set_config(), feature flags in the flag service and theme
     * settings through their update callback. Plugin switches need the caches of the plugin manager reset.
     *
     * @param array[] $done Written entries.
     * @return void
     */
    private function reset_caches_after(array $done): void {
        $kinds = array_unique(array_column($done, 'kind'));
        if (in_array('plugin', $kinds, true)) {
            \core_plugin_manager::reset_caches();
        }
        if (in_array('theme', $kinds, true)) {
            theme_reset_all_caches();
        }
    }
}
