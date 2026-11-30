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

namespace local_ltqconsole\api;

use local_ltqconsole\event\approval_recorded;
use local_ltqconsole\event\approval_revoked;
use local_ltqconsole\event\feature_state_updated;
use local_ltqconsole\hook\feature_registration;
use local_ltqconsole\local\declaration;
use local_ltqconsole\persistent\approval;
use local_ltqconsole\persistent\flag;

/**
 * Feature flag service of the suite (ADR-0013).
 *
 * Resolution order: course, categories from bottom to top, instance, declared default.
 * Afterwards the package restriction, the approval requirement (ADR-0007) and the
 * dependencies are applied. Exceptions per key are kept in an application cache,
 * results per key and context in the request cache.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class features {
    /** @var declaration[]|null Declarations of the current request, indexed by key. */
    private static ?array $declarations = null;

    /** @var array<string, bool> Keys that are currently being resolved, used to detect dependency cycles. */
    private static array $resolving = [];

    /** @var string[]|null Keys and components of the booked package, empty for all, null until read. */
    private static ?array $package = null;

    /** @var string Prefix of the cache keys that hold the generation of a feature key. */
    private const GENERATION_PREFIX = 'generation:';

    /**
     * Whether a feature is enabled in the given context.
     *
     * Unknown keys return false and emit a debugging message.
     *
     * @param string $feature Feature key.
     * @param \context|null $context Context to resolve in, the system context if null.
     * @return bool
     */
    public static function enabled(string $feature, ?\context $context = null): bool {
        $declaration = self::get_declaration($feature);
        if ($declaration === null) {
            debugging("Unknown feature key '{$feature}'.", DEBUG_DEVELOPER);
            return false;
        }
        $context = $context ?? \context_system::instance();

        $requestcache = \cache::make('local_ltqconsole', 'resolved');
        $requestkey = md5($feature . '@' . $context->id);
        $cached = $requestcache->get($requestkey);
        if ($cached !== false) {
            return (bool) $cached;
        }

        if (isset(self::$resolving[$feature])) {
            debugging("Dependency cycle detected for feature key '{$feature}'.", DEBUG_DEVELOPER);
            return false;
        }
        self::$resolving[$feature] = true;
        try {
            $result = self::resolve($declaration, $context);
        } finally {
            unset(self::$resolving[$feature]);
        }
        $requestcache->set($requestkey, $result ? 1 : 0);
        return $result;
    }

    /**
     * All declarations, indexed and sorted by key.
     *
     * @return declaration[]
     */
    public static function get_declarations(): array {
        if (self::$declarations === null) {
            self::$declarations = self::collect_declarations();
        }
        return self::$declarations;
    }

    /**
     * Declaration of one key or null if the key is unknown.
     *
     * @param string $feature Feature key.
     * @return declaration|null
     */
    public static function get_declaration(string $feature): ?declaration {
        return self::get_declarations()[$feature] ?? null;
    }

    /**
     * Whether the key is declared.
     *
     * @param string $feature Feature key.
     * @return bool
     */
    public static function is_declared(string $feature): bool {
        return self::get_declaration($feature) !== null;
    }

    /**
     * Store the state of a feature in a context.
     *
     * Capability and sesskey checks are the duty of the caller.
     *
     * @param string $feature Feature key.
     * @param \context $context System, category or course context.
     * @param bool|null $state True on, false off, null removes the entry so that the value is inherited.
     * @param string $reason Optional reason.
     * @return bool True if something was changed.
     * @throws \moodle_exception unknownfeature, levelnotallowed, packagerestricted, approvalrequired.
     */
    public static function set_state(string $feature, \context $context, ?bool $state, string $reason = ''): bool {
        $declaration = self::require_declaration($feature);
        if (!$declaration->allows_level($context->contextlevel)) {
            throw new \moodle_exception('levelnotallowed', 'local_ltqconsole', '', $feature);
        }
        if (!self::is_package_allowed($feature)) {
            throw new \moodle_exception('packagerestricted', 'local_ltqconsole', '', $feature);
        }
        if ($state === true && $declaration->requiresapproval && !self::has_valid_approval($feature, $context)) {
            throw new \moodle_exception('approvalrequired', 'local_ltqconsole', '', $feature);
        }

        $record = flag::get_record(['feature' => $feature, 'contextid' => $context->id]);
        $oldstate = $record ? (int) $record->get('state') : null;
        $newstate = $state === null ? null : (int) $state;
        if ($oldstate === $newstate) {
            return false;
        }

        $reason = \core_text::substr(trim($reason), 0, 255);
        if ($newstate === null) {
            $objectid = (int) $record->get('id');
            $record->delete();
        } else {
            $record = self::save_flag($record ?: null, $feature, $context, $newstate, $reason === '' ? null : $reason);
            $objectid = (int) $record->get('id');
        }
        self::invalidate($feature);

        feature_state_updated::create([
            'context' => $context,
            'objectid' => $objectid,
            'other' => [
                'feature' => $feature,
                'oldstate' => $oldstate,
                'newstate' => $newstate,
                'level' => declaration::level_name($context->contextlevel),
            ],
        ])->trigger();
        return true;
    }

    /**
     * Insert or update the entry of a key in a context.
     *
     * If a parallel request inserted the entry after it was read, the unique index rejects
     * the insert. The entry is then read again and updated instead.
     *
     * @param flag|null $record Entry read before, null if none existed.
     * @param string $feature Feature key.
     * @param \context $context Context.
     * @param int $state 1 on, 0 off.
     * @param string|null $reason Reason or null.
     * @return flag
     */
    private static function save_flag(?flag $record, string $feature, \context $context, int $state, ?string $reason): flag {
        if ($record === null) {
            $record = new flag(0, (object) [
                'feature' => $feature,
                'contextid' => $context->id,
                'state' => $state,
                'reason' => $reason,
            ]);
            try {
                return $record->create();
            } catch (\dml_write_exception $e) {
                // The drivers keep an open transaction usable after a failed statement (savepoint on PostgreSQL).
                $record = flag::get_record(['feature' => $feature, 'contextid' => $context->id]);
                if (!$record) {
                    throw $e;
                }
            }
        }
        $record->set('state', $state);
        $record->set('reason', $reason);
        $record->update();
        return $record;
    }

    /**
     * State stored directly in the context, null if the context inherits.
     *
     * @param string $feature Feature key.
     * @param \context $context Context.
     * @return bool|null
     */
    public static function get_own_state(string $feature, \context $context): ?bool {
        $flags = self::get_feature_data($feature)['flags'];
        return array_key_exists($context->id, $flags) ? (bool) $flags[$context->id] : null;
    }

    /**
     * Configured state the context would have without an own entry.
     *
     * Only the stored values and the default are considered, not approvals, package or dependencies.
     *
     * @param string $feature Feature key.
     * @param \context $context Context.
     * @return bool
     */
    public static function get_inherited_state(string $feature, \context $context): bool {
        $declaration = self::require_declaration($feature);
        return self::get_configured_state($declaration, $context, false);
    }

    /**
     * Whether a valid approval exists in the context, one of its parents or the system context.
     *
     * @param string $feature Feature key.
     * @param \context $context Context.
     * @return bool
     */
    public static function has_valid_approval(string $feature, \context $context): bool {
        $approvals = self::get_feature_data($feature)['approvals'];
        if (!$approvals) {
            return false;
        }
        foreach ($context->get_parent_context_ids(true) as $contextid) {
            if (isset($approvals[(int) $contextid])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the booked package contains the key.
     *
     * The list is the forced plugin setting `packagefeatures`, a JSON list of keys or components
     * (07, section 8.2). An empty setting or an empty list allows all keys. A setting that is not
     * a JSON list of strings is a configuration error: all keys are blocked and a debugging
     * message is emitted.
     *
     * @param string $feature Feature key.
     * @return bool
     */
    public static function is_package_allowed(string $feature): bool {
        if (self::$package === null) {
            self::$package = self::read_package();
        }
        if (self::$package === []) {
            return true;
        }
        $component = explode(':', $feature, 2)[0];
        return in_array($feature, self::$package, true) || in_array($component, self::$package, true);
    }

    /**
     * Read the setting packagefeatures.
     *
     * @return string[] Allowed keys and components, empty if all are allowed. An invalid setting yields an entry
     *     that matches no key.
     */
    private static function read_package(): array {
        $value = trim((string) get_config('local_ltqconsole', 'packagefeatures'));
        if ($value === '') {
            return [];
        }
        try {
            $list = json_decode($value, true, 4, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $list = null;
        }
        if (!is_array($list) || !array_is_list($list) || array_filter($list, fn($entry) => !is_string($entry))) {
            debugging('The setting local_ltqconsole/packagefeatures is not a JSON list of feature keys, ' .
                'all features are blocked.', DEBUG_DEVELOPER);
            return [':invalid'];
        }
        return array_values(array_filter(array_map('trim', $list), fn(string $entry) => $entry !== ''));
    }

    /**
     * Record a documented approval for a feature with personal evaluations.
     *
     * @param string $feature Feature key.
     * @param \context $context Context the approval applies to.
     * @param string $legalbasis Legal basis, for example a works agreement.
     * @param string $responsible Function of the responsible body.
     * @param string $documentref Reference to the approval document.
     * @param int $approvedat Date of the approval, now if 0.
     * @param string[] $scope Identifiers of the fields the approval makes visible (US-E19-015 AK2), empty for none.
     * @return approval
     * @throws \moodle_exception unknownfeature, approvalnotrequired, levelnotallowed.
     */
    public static function record_approval(
        string $feature,
        \context $context,
        string $legalbasis,
        string $responsible,
        string $documentref = '',
        int $approvedat = 0,
        array $scope = [],
    ): approval {
        $declaration = self::require_declaration($feature);
        if (!$declaration->requiresapproval) {
            throw new \moodle_exception('approvalnotrequired', 'local_ltqconsole', '', $feature);
        }
        if (!$declaration->allows_level($context->contextlevel)) {
            throw new \moodle_exception('levelnotallowed', 'local_ltqconsole', '', $feature);
        }
        $legalbasis = trim($legalbasis);
        $responsible = trim($responsible);
        if ($legalbasis === '' || $responsible === '') {
            throw new \invalid_parameter_exception('legalbasis and responsible are required');
        }
        $documentref = trim($documentref);
        $scope = approval::normalise_scope($scope);
        $approval = new approval(0, (object) [
            'feature' => $feature,
            'contextid' => $context->id,
            'legalbasis' => \core_text::substr($legalbasis, 0, 255),
            'responsible' => \core_text::substr($responsible, 0, 255),
            'documentref' => $documentref === '' ? null : \core_text::substr($documentref, 0, 255),
            'approvedat' => $approvedat > 0 ? $approvedat : time(),
            'scope' => json_encode($scope),
        ]);
        $approval->create();
        self::invalidate($feature);

        approval_recorded::create([
            'context' => $context,
            'objectid' => $approval->get('id'),
            'other' => [
                'feature' => $feature,
                'legalbasis' => $approval->get('legalbasis'),
            ],
        ])->trigger();
        return $approval;
    }

    /**
     * Revoke an approval. The record is kept as evidence.
     *
     * @param int $approvalid Approval id.
     * @return approval
     * @throws \moodle_exception approvalrevoked if the approval was revoked before.
     */
    public static function revoke_approval(int $approvalid): approval {
        $approval = new approval($approvalid);
        if (!$approval->is_active()) {
            throw new \moodle_exception('approvalrevoked', 'local_ltqconsole');
        }
        $approval->set('revokedat', time());
        $approval->update();
        $feature = $approval->get('feature');
        self::invalidate($feature);

        // Approvals of deleted courses or categories stay as evidence and can still be revoked.
        $context = \context::instance_by_id($approval->get('contextid'), IGNORE_MISSING) ?: \context_system::instance();
        approval_revoked::create([
            'context' => $context,
            'objectid' => $approval->get('id'),
            'other' => [
                'feature' => $feature,
            ],
        ])->trigger();
        return $approval;
    }

    /**
     * Approvals, optionally limited to one key, newest first.
     *
     * @param string|null $feature Feature key or null for all keys.
     * @return approval[]
     */
    public static function get_approvals(?string $feature = null): array {
        $conditions = $feature === null ? [] : ['feature' => $feature];
        return approval::get_records($conditions, 'timecreated', 'DESC');
    }

    /**
     * All stored entries below the instance level, for the overview of deviations.
     *
     * @return flag[]
     */
    public static function get_deviations(): array {
        return flag::get_records_select('contextid <> :syscontextid', ['syscontextid' => SYSCONTEXTID], 'feature, contextid');
    }

    /**
     * Number of stored records a feature holds in a context, null if the declaration does not count.
     *
     * @param string $feature Feature key.
     * @param \context $context Context.
     * @return int|null
     */
    public static function count_data(string $feature, \context $context): ?int {
        return self::require_declaration($feature)->count_data($context);
    }

    /**
     * Remove the cached exceptions of one key and the results of the current request.
     *
     * @param string $feature Feature key.
     * @return void
     */
    public static function invalidate(string $feature): void {
        $cache = \cache::make('local_ltqconsole', 'flags');
        // A new generation makes entries stale that a parallel request read before this change
        // and writes to the cache afterwards.
        $current = (int) $cache->get(self::GENERATION_PREFIX . $feature);
        $cache->set(self::GENERATION_PREFIX . $feature, max(self::new_generation(), $current + 1));
        $cache->delete($feature);
        \cache::make('local_ltqconsole', 'resolved')->purge();
    }

    /**
     * Forget declarations and cached states. Used after installing plugins and in tests.
     *
     * @return void
     */
    public static function reset_caches(): void {
        self::$declarations = null;
        self::$resolving = [];
        self::$package = null;
        \cache::make('local_ltqconsole', 'flags')->purge();
        \cache::make('local_ltqconsole', 'resolved')->purge();
    }

    /**
     * Resolve a declared key in a context.
     *
     * @param declaration $declaration Declaration.
     * @param \context $context Context.
     * @return bool
     */
    private static function resolve(declaration $declaration, \context $context): bool {
        if (!self::is_package_allowed($declaration->key)) {
            return false;
        }
        if (!self::get_configured_state($declaration, $context, true)) {
            return false;
        }
        if ($declaration->requiresapproval && !self::has_valid_approval($declaration->key, $context)) {
            return false;
        }
        foreach ($declaration->dependencies as $dependency) {
            // A dependency on a key of a plugin that is not installed is simply not met.
            // The console shows it as missing requirement, so no debugging message is needed.
            if (!self::is_declared($dependency) || !self::enabled($dependency, $context)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Stored state along the context path, then the default.
     *
     * @param declaration $declaration Declaration.
     * @param \context $context Context.
     * @param bool $includeself Whether the entry of the context itself counts.
     * @return bool
     */
    private static function get_configured_state(declaration $declaration, \context $context, bool $includeself): bool {
        $flags = self::get_feature_data($declaration->key)['flags'];
        if ($flags) {
            foreach ($context->get_parent_context_ids($includeself) as $contextid) {
                if (array_key_exists((int) $contextid, $flags)) {
                    return (bool) $flags[(int) $contextid];
                }
            }
        }
        return $declaration->default;
    }

    /**
     * Stored exceptions and valid approvals of one key, from the application cache.
     *
     * @param string $feature Feature key.
     * @return array{flags: array<int, int>, approvals: array<int, bool>}
     */
    private static function get_feature_data(string $feature): array {
        global $DB;
        $cache = \cache::make('local_ltqconsole', 'flags');
        $generation = $cache->get(self::GENERATION_PREFIX . $feature);
        if ($generation === false) {
            // Lost or never set: start a new generation so that no older entry is trusted.
            $generation = self::new_generation();
            $cache->set(self::GENERATION_PREFIX . $feature, $generation);
        }
        $data = $cache->get_versioned($feature, (int) $generation);
        if ($data !== false) {
            return $data;
        }
        $flags = $DB->get_records_menu('local_ltqconsole_flag', ['feature' => $feature], '', 'contextid, state');
        $approvals = $DB->get_fieldset_select(
            'local_ltqconsole_approval',
            'DISTINCT contextid',
            'feature = :feature AND (revokedat IS NULL OR revokedat = 0)',
            ['feature' => $feature],
        );
        $data = [
            'flags' => array_map('intval', $flags),
            'approvals' => array_fill_keys(array_map('intval', $approvals), true),
        ];
        $cache->set_versioned($feature, (int) $generation, $data);
        return $data;
    }

    /**
     * New generation number for the cache entries of a key, increasing over time.
     *
     * @return int Microseconds since the epoch.
     */
    private static function new_generation(): int {
        return (int) floor(microtime(true) * 1000000);
    }

    /**
     * Declaration of a key or an exception.
     *
     * @param string $feature Feature key.
     * @return declaration
     * @throws \moodle_exception unknownfeature.
     */
    private static function require_declaration(string $feature): declaration {
        $declaration = self::get_declaration($feature);
        if ($declaration === null) {
            throw new \moodle_exception('unknownfeature', 'local_ltqconsole', '', $feature);
        }
        return $declaration;
    }

    /**
     * Collect declarations from all callbacks of the registration hook.
     *
     * Every callback runs in its own error boundary, so one faulty plugin cannot hide the others.
     *
     * @return declaration[]
     */
    private static function collect_declarations(): array {
        $hook = new feature_registration();
        $manager = \core\di::get(\core\hook\manager::class);
        foreach ($manager->get_callbacks_for_hook(feature_registration::class) as $definition) {
            if (!empty($definition['disabled'])) {
                continue;
            }
            self::run_registration($hook, (string) $definition['component'], $definition['callback']);
        }
        if (defined('BEHAT_SITE_RUNNING') && BEHAT_SITE_RUNNING) {
            // Acceptance tests run against declarations of the test fixture instead of real plugins.
            // Distributions without the tests folder skip this step.
            global $CFG;
            $fixture = $CFG->dirroot . '/local/ltqconsole/tests/fixtures/feature_fixture.php';
            if (file_exists($fixture)) {
                require_once($fixture);
                self::run_registration($hook, 'local_ltqfixture', [\local_ltqconsole\feature_fixture::class, 'register']);
            }
        }
        $hook->set_component(null);
        $declarations = $hook->get_declarations();
        ksort($declarations);
        return $declarations;
    }

    /**
     * Run one registration callback inside an error boundary.
     *
     * @param feature_registration $hook Hook instance.
     * @param string $component Component of the callback.
     * @param callable|string|array $callback Callback.
     * @return void
     */
    private static function run_registration(feature_registration $hook, string $component, $callback): void {
        if (!is_callable($callback)) {
            debugging("Feature registration callback of '{$component}' is not callable.", DEBUG_DEVELOPER);
            return;
        }
        $hook->set_component($component);
        try {
            call_user_func($callback, $hook);
        } catch (\Throwable $e) {
            debugging("Feature registration of '{$component}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
