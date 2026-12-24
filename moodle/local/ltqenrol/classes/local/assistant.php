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

namespace local_ltqenrol\local;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/enrollib.php');

/**
 * Enrolment assistant (US-E16-005): sets up self enrolment with a key, guest access, cohort sync and course meta link
 * of a course through the enrolment plugins of the core. The assistant creates and changes only enrolment instances
 * of the core, so the enrolment methods page of the core shows the same state and the uninstallation of the plugin
 * changes nothing.
 *
 * @package    local_ltqenrol
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assistant {
    /** @var string[] Enrolment plugins of the core the assistant covers, in the order of the page. */
    public const METHODS = ['self', 'guest', 'cohort', 'meta'];

    /** @var int Longest key the enrolment plugins of the core accept. */
    public const KEY_MAXLENGTH = 50;

    /**
     * Enrolment plugins the current person may configure in the course: the plugin is enabled on the site and the
     * person has moodle/course:enrolconfig and the config capability of the plugin.
     *
     * @param \stdClass $course Course.
     * @return \enrol_plugin[] Plugins indexed by their name.
     */
    public static function methods(\stdClass $course): array {
        $context = \context_course::instance($course->id);
        $methods = [];
        if (!has_capability(access::ENROLCONFIG, $context)) {
            return $methods;
        }
        foreach (self::METHODS as $type) {
            if (
                enrol_is_enabled($type) && has_capability("enrol/$type:config", $context)
                && ($plugin = enrol_get_plugin($type))
            ) {
                $methods[$type] = $plugin;
            }
        }
        return $methods;
    }

    /**
     * First instance of an enrolment plugin in a course, in the order of the enrolment methods page of the core.
     *
     * @param \stdClass $course Course.
     * @param string $type Name of the enrolment plugin.
     * @return \stdClass|null
     */
    public static function first_instance(\stdClass $course, string $type): ?\stdClass {
        global $DB;
        $instances = $DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => $type], 'sortorder, id', '*', 0, 1);
        return $instances ? reset($instances) : null;
    }

    /**
     * Roles the current person may choose for an enrolment method of the course.
     *
     * @param \stdClass $course Course.
     * @return string[] Role id to name.
     */
    public static function roles(\stdClass $course): array {
        return get_assignable_roles(\context_course::instance($course->id), ROLENAME_BOTH);
    }

    /**
     * Cohorts the current person may use in the course.
     *
     * @param \stdClass $course Course.
     * @return string[] Cohort id to name.
     */
    public static function cohorts(\stdClass $course): array {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $cohorts = [];
        foreach (cohort_get_available_cohorts(\context_course::instance($course->id), 0, 0, 0) as $cohort) {
            $cohorts[(int) $cohort->id] = format_string($cohort->name);
        }
        return $cohorts;
    }

    /**
     * Current state of the course as data of the form.
     *
     * @param \stdClass $course Course.
     * @return array
     */
    public static function current(\stdClass $course): array {
        $data = ['id' => $course->id];
        foreach (['self', 'guest'] as $type) {
            $plugin = enrol_get_plugin($type);
            $instance = self::first_instance($course, $type);
            $data[$type . 'enabled'] = $instance && $instance->status == ENROL_INSTANCE_ENABLED ? 1 : 0;
            $data[$type . 'key'] = $instance ? (string) $instance->password : '';
            if ($type === 'self') {
                $data['selfrole'] = $instance ? (int) $instance->roleid : (int) ($plugin ? $plugin->get_config('roleid') : 0);
            }
        }
        $cohort = enrol_get_plugin('cohort');
        $data['cohortrole'] = (int) ($cohort ? $cohort->get_config('roleid') : 0);
        return $data;
    }

    /**
     * Check the data of the form with the rules of the enrolment plugins of the core.
     *
     * @param \stdClass $course Course.
     * @param array $data Data of the form.
     * @return string[] Errors indexed by the field of the form.
     */
    public static function validate(\stdClass $course, array $data): array {
        $context = \context_course::instance($course->id);
        $methods = self::methods($course);
        $roles = self::roles($course);
        $errors = [];

        foreach (['self', 'guest'] as $type) {
            if (!isset($methods[$type]) || empty($data[$type . 'enabled'])) {
                continue;
            }
            $instance = self::first_instance($course, $type);
            $key = (string) ($data[$type . 'key'] ?? '');
            if ($error = self::key_error($methods[$type], $course, $instance, $key)) {
                $errors[$type . 'key'] = $error;
            }
            if ($type === 'self') {
                $roleid = (int) ($data['selfrole'] ?? 0);
                // As in the core: the role of the instance, or the default role of the site for a new one, stays allowed.
                $allowed = $instance ? (int) $instance->roleid : (int) $methods[$type]->get_config('roleid');
                if (!isset($roles[$roleid]) && $roleid !== $allowed) {
                    $errors['selfrole'] = get_string('invaliddata', 'error');
                }
            }
        }

        if (isset($methods['cohort']) && !empty($data['cohortid'])) {
            $roleid = (int) ($data['cohortrole'] ?? 0);
            $found = $methods['cohort']->edit_instance_validation(
                [
                    'id' => 0,
                    'courseid' => $course->id,
                    'customint1' => (int) $data['cohortid'],
                    'customint2' => 0,
                    'roleid' => $roleid,
                    'status' => ENROL_INSTANCE_ENABLED,
                ],
                [],
                (object) ['id' => null, 'courseid' => $course->id, 'customint1' => null, 'roleid' => $roleid],
                $context
            );
            if (isset($found['roleid'])) {
                $errors['cohortrole'] = $found['roleid'];
                unset($found['roleid']);
            }
            if ($found) {
                $errors['cohortid'] = reset($found);
            }
        }

        if (isset($methods['meta']) && !empty($data['metacourse'])) {
            $found = $methods['meta']->edit_instance_validation(
                ['id' => 0, 'courseid' => $course->id, 'customint1' => (int) $data['metacourse'], 'customint2' => 0],
                [],
                (object) ['id' => null, 'courseid' => $course->id, 'customint1' => null],
                $context
            );
            if ($found) {
                $errors['metacourse'] = reset($found);
            }
        }
        return $errors;
    }

    /**
     * Check a key with the rules of the enrolment plugin: required key, password policy and, for self enrolment with
     * group keys, no collision with a group key. As in the core, an unchanged key of an enabled instance is not
     * checked again.
     *
     * @param \enrol_plugin $plugin Enrolment plugin (self or guest).
     * @param \stdClass $course Course.
     * @param \stdClass|null $instance Existing instance.
     * @param string $key Key.
     * @return string Error message, empty without an error.
     */
    private static function key_error(\enrol_plugin $plugin, \stdClass $course, ?\stdClass $instance, string $key): string {
        global $CFG;
        if ($instance && $instance->status == ENROL_INSTANCE_ENABLED && (string) $instance->password === $key) {
            return '';
        }
        if ($plugin->get_config('requirepassword') && trim($key) === '') {
            return get_string('required');
        }
        if ($key === '') {
            return '';
        }
        if (\core_text::strlen($key) > self::KEY_MAXLENGTH) {
            return get_string('maximumchars', '', self::KEY_MAXLENGTH);
        }
        if ($plugin->get_config('usepasswordpolicy')) {
            $message = '';
            if (!compat::check_password_policy($key, $message)) {
                return $message;
            }
        }
        $groupkeys = $instance ? $instance->customint1 : $plugin->get_config('groupkey');
        if ($plugin->get_name() === 'self' && $groupkeys) {
            require_once($CFG->dirroot . '/enrol/self/locallib.php');
            if (enrol_self_check_group_enrolment_key($course->id, $key)) {
                return get_string('passwordmatchesgroupkey', 'enrol_self');
            }
        }
        return '';
    }

    /**
     * Apply the data of the form. Call validate() first.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $data Data of the form.
     * @return string[] What changed, as keys: selfon, selfoff, selfupdated, gueston, guestoff, guestupdated,
     *      cohortadded, metaadded.
     */
    public static function apply(\stdClass $course, \stdClass $data): array {
        $methods = self::methods($course);
        $changes = [];

        foreach (['self', 'guest'] as $type) {
            if (!isset($methods[$type])) {
                continue;
            }
            $plugin = $methods[$type];
            $enable = !empty($data->{$type . 'enabled'});
            $key = (string) ($data->{$type . 'key'} ?? '');
            $instance = self::first_instance($course, $type);
            if (!$instance) {
                if ($enable) {
                    $fields = ['status' => ENROL_INSTANCE_ENABLED, 'password' => $key] + $plugin->get_instance_defaults();
                    if ($type === 'self') {
                        $fields['roleid'] = (int) $data->selfrole;
                    }
                    $plugin->add_instance($course, $fields);
                    $changes[] = $type . 'on';
                }
                continue;
            }
            if ($enable) {
                $update = new \stdClass();
                if ((string) $instance->password !== $key) {
                    $update->password = $key;
                }
                if ($type === 'self' && $instance->roleid != (int) $data->selfrole) {
                    $update->roleid = (int) $data->selfrole;
                }
                if ((array) $update) {
                    if ($type === 'self') {
                        // The plugin of the core expects the fields of its own form.
                        $update->expirynotify = $instance->notifyall ? 2 : (int) $instance->expirynotify;
                        $update->expirythreshold = $instance->expirythreshold;
                        $update->customint6 = $instance->customint6;
                    }
                    $plugin->update_instance($instance, $update);
                    if ($instance->status == ENROL_INSTANCE_ENABLED) {
                        $changes[] = $type . 'updated';
                    }
                }
            }
            $status = $enable ? ENROL_INSTANCE_ENABLED : ENROL_INSTANCE_DISABLED;
            if ($instance->status != $status) {
                $plugin->update_status($instance, $status);
                $changes[] = $type . ($enable ? 'on' : 'off');
            }
        }

        if (isset($methods['cohort']) && !empty($data->cohortid)) {
            $methods['cohort']->add_instance($course, [
                'name' => '',
                'status' => ENROL_INSTANCE_ENABLED,
                'customint1' => (int) $data->cohortid,
                'customint2' => 0,
                'roleid' => (int) $data->cohortrole,
            ]);
            $changes[] = 'cohortadded';
        }

        if (isset($methods['meta']) && !empty($data->metacourse)) {
            $methods['meta']->add_instance($course, ['customint1' => (int) $data->metacourse, 'customint2' => 0]);
            $changes[] = 'metaadded';
        }
        return $changes;
    }
}
