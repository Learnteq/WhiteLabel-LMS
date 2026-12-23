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

namespace local_ltqconsole\local;

use local_ltqconsole\api\features;

/**
 * State and storage of the setup wizard for the first configuration (US-E14-001).
 *
 * Every step writes through the settings, feature flags and starter sites that exist already. The index of the first
 * unfinished step is kept in the plugin configuration, so the wizard continues there (AK3).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class setup {
    /** @var string[] Steps in their order (AK1). */
    public const STEPS = ['organisation', 'branding', 'language', 'login', 'modules', 'starter', 'summary'];

    /** @var array<string, string> Organisation types with the key of their starter site in local_ltqbuilder. */
    public const ORGTYPES = [
        'university' => 'ss01_university',
        'school' => 'ss02_school',
        'corporate' => 'ss03_corporate',
        'provider' => 'ss04_provider',
        'compliance' => 'ss05_compliance',
    ];

    /**
     * Index of the first unfinished step.
     *
     * @return int
     */
    public static function current_step(): int {
        return min((int) get_config('local_ltqconsole', 'setupstep'), count(self::STEPS) - 1);
    }

    /**
     * Step to show: the requested one if it is finished or the first unfinished one.
     *
     * @param int $requested Requested index, a negative value for none.
     * @return int
     */
    public static function step_to_show(int $requested): int {
        $current = self::current_step();
        return $requested >= 0 && $requested < $current ? $requested : $current;
    }

    /**
     * Whether the starter sites of local_ltqbuilder are available.
     *
     * @return bool
     */
    public static function has_builder(): bool {
        return class_exists('\\local_ltqbuilder\\local\\starter\\installer');
    }

    /**
     * Whether the theme of the suite is installed.
     *
     * @return bool
     */
    public static function has_theme(): bool {
        return \core_component::get_plugin_directory('theme', 'ltq') !== null;
    }

    /**
     * Feature keys the wizard can switch: instance level, part of the package, no approval required.
     *
     * @return declaration[] Indexed by key.
     */
    public static function modules(): array {
        return array_filter(features::get_declarations(), fn(declaration $declaration): bool =>
            !$declaration->requiresapproval && $declaration->allows_level(CONTEXT_SYSTEM)
            && features::is_package_allowed($declaration->key));
    }

    /**
     * Stored values of a step, shown again when the wizard is opened later.
     *
     * @param string $step Step.
     * @return array Values indexed by form element.
     */
    public static function values(string $step): array {
        global $CFG, $SITE;
        $orgtype = (string) get_config('local_ltqconsole', 'orgtype');
        switch ($step) {
            case 'organisation':
                return ['orgtype' => $orgtype];
            case 'branding':
                $values = ['fullname' => $SITE->fullname, 'shortname' => $SITE->shortname];
                if (self::has_theme()) {
                    $values['brandcolour'] = (string) get_config('theme_ltq', 'brandcolour');
                    $values['usetheme'] = 1;
                }
                return $values;
            case 'language':
                return ['lang' => $CFG->lang];
            case 'login':
                return ['selfregistration' => empty($CFG->registerauth) ? 0 : 1];
            case 'modules':
                $values = [];
                $context = \context_system::instance();
                foreach (self::modules() as $key => $declaration) {
                    $values[self::module_element($key)] = (int) (features::get_own_state($key, $context)
                        ?? $declaration->default);
                }
                return $values;
            case 'starter':
                return ['starter' => self::ORGTYPES[$orgtype] ?? ''];
            default:
                return [];
        }
    }

    /**
     * Name of the form element of a feature key.
     *
     * @param string $key Feature key.
     * @return string
     */
    public static function module_element(string $key): string {
        return 'module_' . str_replace(':', '__', $key);
    }

    /**
     * Store the values of a step and mark it as finished. The caller checks moodle/site:config and the sesskey.
     *
     * @param int $index Index of the step.
     * @param \stdClass $data Validated form data.
     * @return void
     * @throws \moodle_exception if a value could not be stored; the step then stays unfinished.
     */
    public static function save(int $index, \stdClass $data): void {
        global $CFG, $USER;
        require_once($CFG->libdir . '/adminlib.php');

        $step = self::STEPS[$index];
        switch ($step) {
            case 'organisation':
                add_to_config_log('orgtype', get_config('local_ltqconsole', 'orgtype'), $data->orgtype, 'local_ltqconsole');
                set_config('orgtype', $data->orgtype, 'local_ltqconsole');
                break;
            case 'branding':
                $settings = ['s__fullname' => $data->fullname, 's__shortname' => $data->shortname];
                if (self::has_theme()) {
                    $settings['s_theme_ltq_brandcolour'] = $data->brandcolour;
                }
                self::write($settings);
                if (!empty($data->usetheme) && ($CFG->theme ?? '') !== 'ltq') {
                    add_to_config_log('theme', $CFG->theme ?? '', 'ltq', null);
                    set_config('theme', 'ltq');
                    theme_reset_all_caches();
                }
                break;
            case 'language':
                self::write(['s__lang' => $data->lang]);
                break;
            case 'login':
                if (!empty($data->selfregistration)) {
                    // Self registration by email; another method that is already chosen stays.
                    if (empty($CFG->registerauth)) {
                        \core\plugininfo\auth::enable_plugin('email', 1);
                        admin_get_root(true);
                        self::write(['s__registerauth' => 'email']);
                    }
                } else {
                    self::write(['s__registerauth' => '']);
                }
                break;
            case 'modules':
                $context = \context_system::instance();
                foreach (self::modules() as $key => $declaration) {
                    $state = !empty($data->{self::module_element($key)});
                    if ($state !== (features::get_own_state($key, $context) ?? $declaration->default)) {
                        features::set_state($key, $context, $state);
                    }
                }
                break;
            case 'starter':
                if (!empty($data->starter) && self::has_builder() && \local_ltqbuilder\local\starter\installer::installed() === null) {
                    if (!\local_ltqbuilder\local\feature::enabled(\context_system::instance())) {
                        throw new \moodle_exception('setupbuilderoff', 'local_ltqconsole');
                    }
                    \core_php_time_limit::raise(120);
                    $package = \local_ltqbuilder\local\starter\package::get($data->starter);
                    \local_ltqbuilder\local\starter\installer::install($package, (int) $USER->id);
                }
                break;
            default:
                set_config('setupcompleted', \core\di::get(\core\clock::class)->time(), 'local_ltqconsole');
        }
        set_config('setupstep', max(self::current_step(), min($index + 1, count(self::STEPS) - 1)), 'local_ltqconsole');
    }

    /**
     * Write core settings with their own validation and configuration log.
     *
     * @param array $settings Values indexed by the full setting name (s_plugin_name).
     * @return void
     * @throws \moodle_exception setupnotsaved if a setting does not hold the value afterwards.
     */
    private static function write(array $settings): void {
        admin_write_settings($settings);
        $failed = [];
        foreach ($settings as $fullname => $value) {
            if (!preg_match('/^s_(theme_ltq)?_(.+)$/', $fullname, $matches)) {
                continue;
            }
            [, $plugin, $name] = $matches;
            if (in_array($name, ['fullname', 'shortname'], true)) {
                $stored = get_site()->{$name};
            } else {
                $stored = (string) get_config($plugin === '' ? 'core' : $plugin, $name);
            }
            // The colour is normalised on save, so only an empty result of a given value counts as a failure.
            $ok = $name === 'brandcolour' ? ($value === '') === ($stored === '') : trim($stored) === trim($value);
            if (!$ok) {
                $failed[] = $name;
            }
        }
        if ($failed) {
            throw new \moodle_exception('setupnotsaved', 'local_ltqconsole', '', implode(', ', $failed));
        }
    }

    /**
     * Send the first administrator who logs in after the installation to the wizard, once (AK1).
     *
     * @param \core_user\hook\after_login_completed $hook The hook.
     * @return void
     */
    public static function after_login_completed(\core_user\hook\after_login_completed $hook): void {
        global $SESSION;
        if (WS_SERVER || AJAX_SCRIPT || !get_config('local_ltqconsole', 'setuppending') || !is_siteadmin()) {
            return;
        }
        unset_config('setuppending', 'local_ltqconsole');
        $SESSION->wantsurl = (new \moodle_url('/local/ltqconsole/setup.php'))->out(false);
    }
}
