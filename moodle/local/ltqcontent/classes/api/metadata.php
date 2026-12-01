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

namespace local_ltqcontent\api;

use local_ltqcontent\event\metadata_updated;
use local_ltqcontent\local\compat;

/**
 * Metadata and origin of courses and activities (EP-08, US-E28-005).
 *
 * Public PHP interface for other plugins: read, set and clear the metadata of a course or a course module and set
 * the origin of the content. Every change is validated and triggers the event metadata_updated. Metadata are
 * content: they carry no person, the reviewing party is a role. Only the last change records the changing person
 * in usermodified (ADR-0024); a deletion request sets it to 0.
 *
 * Example of another plugin that marks a new activity:
 *
 *     \local_ltqcontent\api\metadata::set_provenance(\context_module::instance($cmid), 'machine_edited',
 *         'Method as free text', 'editingteacher', time());
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class metadata {
    /** @var string Table of the metadata. */
    public const TABLE = 'local_ltqcontent_meta';

    /** @var string Component of courses and course modules. */
    public const COMPONENT = 'core_course';

    /** @var string Item type of a course. */
    public const ITEM_COURSE = 'course';

    /** @var string Item type of a course module. */
    public const ITEM_MODULE = 'module';

    /** @var string[] Stored fields in the order of the form. */
    public const FIELDS = ['objective', 'level', 'durationmin', 'lang', 'license', 'provenance', 'provenancemethod',
        'reviewerrole', 'timereviewed'];

    /** @var string[] Values of the level. */
    public const LEVELS = ['introductory', 'intermediate', 'advanced'];

    /** @var int Maximum length of the learning objectives in characters. */
    public const MAX_OBJECTIVE = 2000;

    /** @var int Maximum length of the method in characters. */
    public const MAX_METHOD = 255;

    /** @var int Maximum learning time in minutes. */
    public const MAX_DURATION = 99999;

    /**
     * Item address of a course or course module context.
     *
     * @param \context $context Course or module context.
     * @return array Item type and item id.
     * @throws \coding_exception For other contexts.
     */
    public static function item_for_context(\context $context): array {
        if ($context->contextlevel == CONTEXT_COURSE && (int) $context->instanceid !== (int) SITEID) {
            return [self::ITEM_COURSE, (int) $context->instanceid];
        }
        if ($context->contextlevel == CONTEXT_MODULE) {
            return [self::ITEM_MODULE, (int) $context->instanceid];
        }
        throw new \coding_exception('Metadata exist for course and course module contexts only.');
    }

    /**
     * Whether metadata can be stored in a context.
     *
     * @param \context $context Context.
     * @return bool
     */
    public static function is_supported_context(\context $context): bool {
        return ($context->contextlevel == CONTEXT_COURSE && (int) $context->instanceid !== (int) SITEID)
            || $context->contextlevel == CONTEXT_MODULE;
    }

    /**
     * Stored metadata of a course or course module.
     *
     * @param \context $context Course or module context.
     * @return \stdClass|null
     */
    public static function get(\context $context): ?\stdClass {
        global $DB;
        [$itemtype, $itemid] = self::item_for_context($context);
        $record = $DB->get_record(self::TABLE, [
            'component' => self::COMPONENT,
            'itemtype' => $itemtype,
            'itemid' => $itemid,
        ]);
        return $record ?: null;
    }

    /**
     * Stored metadata of several course modules.
     *
     * @param int[] $cmids Course module ids.
     * @return array Course module id to record.
     */
    public static function get_for_cms(array $cmids): array {
        global $DB;
        $cmids = array_values(array_unique(array_map('intval', $cmids)));
        if ($cmids === []) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED);
        $params['component'] = self::COMPONENT;
        $params['itemtype'] = self::ITEM_MODULE;
        $records = $DB->get_records_select(
            self::TABLE,
            "component = :component AND itemtype = :itemtype AND itemid {$insql}",
            $params
        );
        $result = [];
        foreach ($records as $record) {
            $result[(int) $record->itemid] = $record;
        }
        return $result;
    }

    /**
     * Keep the known fields of input data and bring them into their stored form.
     *
     * Empty strings and zero values become null, so that a field without value is not set.
     *
     * @param array|\stdClass $data Input data.
     * @return array Field to value, only for fields present in the input.
     */
    public static function normalise($data): array {
        $data = (array) $data;
        $result = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if (in_array($field, ['durationmin', 'timereviewed'], true)) {
                $value = ($value === null || $value === '' || (int) $value === 0) ? null : (int) $value;
            } else {
                $value = $value === null ? '' : trim((string) $value);
                if ($field === 'objective') {
                    $value = trim(str_replace("\r\n", "\n", clean_param($value, PARAM_TEXT)));
                } else if ($field === 'provenancemethod') {
                    $value = trim(preg_replace('/\s+/u', ' ', clean_param($value, PARAM_TEXT)));
                }
                $value = $value === '' ? null : $value;
            }
            $result[$field] = $value;
        }
        return $result;
    }

    /**
     * Values of a backup in their stored form, cleaned and checked like the input of the form, so that a prepared
     * backup can neither break the restore nor store invalid values. Values that the lists of this site do not know
     * but that have a valid form stay, because they may come from another site (ADR-0005): origin, role, language
     * and licence. A level outside of the list, values of an invalid form and numbers out of range are dropped;
     * text is shortened to the length of its column.
     *
     * @param array|\stdClass $data Values of the backup.
     * @return array Field to value for all fields, null for none.
     */
    public static function from_backup($data): array {
        $values = self::normalise($data);
        $result = [];
        foreach (self::FIELDS as $field) {
            $result[$field] = $values[$field] ?? null;
        }
        if ($result['objective'] !== null) {
            $result['objective'] = \core_text::substr($result['objective'], 0, self::MAX_OBJECTIVE);
        }
        if ($result['provenancemethod'] !== null) {
            $result['provenancemethod'] = \core_text::substr($result['provenancemethod'], 0, self::MAX_METHOD);
        }
        if ($result['level'] !== null && !in_array($result['level'], self::LEVELS, true)) {
            $result['level'] = null;
        }
        $patterns = [
            'provenance' => \local_ltqcontent\hook\provenance_values::VALUE_PATTERN,
            'reviewerrole' => '/^[a-z0-9_-]{1,100}$/i',
            'lang' => '/^[a-z][a-z0-9_-]{0,29}$/i',
            'license' => '/^[a-z0-9_.@-]{1,255}$/i',
        ];
        foreach ($patterns as $field => $pattern) {
            if ($result[$field] !== null && !preg_match($pattern, $result[$field])) {
                $result[$field] = null;
            }
        }
        $duration = $result['durationmin'];
        if ($duration !== null && ($duration < 1 || $duration > self::MAX_DURATION)) {
            $result['durationmin'] = null;
        }
        if ($result['timereviewed'] !== null && $result['timereviewed'] < 0) {
            $result['timereviewed'] = null;
        }
        if ($result['provenance'] === null) {
            $result['provenancemethod'] = null;
            $result['reviewerrole'] = null;
            $result['timereviewed'] = null;
        }
        return $result;
    }

    /**
     * Check normalised data.
     *
     * Values equal to the stored ones are not checked against the lists again: an origin of a removed plugin, or a
     * role or language restored from another site, never blocks a change of other fields (ADR-0005).
     *
     * @param array $data Normalised data of all fields, see {@see normalise()}.
     * @param \stdClass|null $stored Stored record, null for none.
     * @return array Field to readable error message, empty if valid.
     */
    public static function validate(array $data, ?\stdClass $stored = null): array {
        $errors = [];
        $kept = [];
        if ($stored !== null) {
            foreach (['level', 'lang', 'license', 'provenance', 'reviewerrole'] as $field) {
                if (($data[$field] ?? null) !== null && (string) ($stored->{$field} ?? '') === $data[$field]) {
                    $kept[$field] = true;
                }
            }
        }
        $objective = $data['objective'] ?? null;
        if ($objective !== null && \core_text::strlen($objective) > self::MAX_OBJECTIVE) {
            $errors['objective'] = get_string('error_objective', 'local_ltqcontent', self::MAX_OBJECTIVE);
        }
        $level = $data['level'] ?? null;
        if ($level !== null && empty($kept['level']) && !in_array($level, self::LEVELS, true)) {
            $errors['level'] = get_string('error_level', 'local_ltqcontent');
        }
        $duration = $data['durationmin'] ?? null;
        if ($duration !== null && ($duration < 1 || $duration > self::MAX_DURATION)) {
            $errors['durationmin'] = get_string('error_duration', 'local_ltqcontent', self::MAX_DURATION);
        }
        $lang = $data['lang'] ?? null;
        if ($lang !== null && empty($kept['lang']) && !array_key_exists($lang, self::language_options())) {
            $errors['lang'] = get_string('error_lang', 'local_ltqcontent');
        }
        $license = $data['license'] ?? null;
        if ($license !== null && empty($kept['license']) && !array_key_exists($license, self::license_options())) {
            $errors['license'] = get_string('error_license', 'local_ltqcontent');
        }
        $value = $data['provenance'] ?? null;
        if ($value !== null && empty($kept['provenance']) && !provenance::is_registered($value)) {
            $errors['provenance'] = get_string('error_provenance', 'local_ltqcontent');
        }
        $method = $data['provenancemethod'] ?? null;
        if ($method !== null && \core_text::strlen($method) > self::MAX_METHOD) {
            $errors['provenancemethod'] = get_string('error_method', 'local_ltqcontent', self::MAX_METHOD);
        }
        $role = $data['reviewerrole'] ?? null;
        if ($role !== null && empty($kept['reviewerrole']) && !array_key_exists($role, self::role_options())) {
            $errors['reviewerrole'] = get_string('error_reviewerrole', 'local_ltqcontent');
        }
        $timereviewed = $data['timereviewed'] ?? null;
        if ($timereviewed !== null && $timereviewed > compat::now() + DAYSECS) {
            $errors['timereviewed'] = get_string('error_timereviewed_future', 'local_ltqcontent');
        }
        if ($value !== null && !isset($errors['provenance']) && provenance::requires_review($value)) {
            if ($role === null) {
                $errors['reviewerrole'] = get_string('error_reviewerrole_required', 'local_ltqcontent');
            }
            if ($timereviewed === null) {
                $errors['timereviewed'] = get_string('error_timereviewed_required', 'local_ltqcontent');
            }
        }
        return $errors;
    }

    /**
     * Set metadata of a course or course module. Fields missing in the input keep their stored value, fields
     * with an empty value are cleared. Without a stated origin, method, role and review date are cleared too.
     *
     * @param \context $context Course or module context.
     * @param array|\stdClass $data Field to value, see {@see FIELDS}.
     * @param int|null $userid Changing person, the current user if null.
     * @return \stdClass|null Stored record, null if no field has a value any more.
     * @throws \invalid_parameter_exception If the data are not valid.
     */
    public static function set(\context $context, $data, ?int $userid = null): ?\stdClass {
        global $DB, $USER;
        [$itemtype, $itemid] = self::item_for_context($context);
        $existing = self::get($context);
        $merged = [];
        foreach (self::FIELDS as $field) {
            $merged[$field] = $existing ? $existing->{$field} : null;
        }
        $merged = self::normalise(array_merge($merged, self::normalise($data)));
        if ($merged['provenance'] === null) {
            $merged['provenancemethod'] = null;
            $merged['reviewerrole'] = null;
            $merged['timereviewed'] = null;
        }
        $errors = self::validate($merged, $existing);
        if ($errors !== []) {
            throw new \invalid_parameter_exception(implode(' ', array_map(
                fn($field, $message) => $field . ': ' . $message,
                array_keys($errors),
                $errors
            )));
        }
        $now = compat::now();
        $userid = $userid ?? (int) $USER->id;
        $empty = array_filter($merged, fn($value) => $value !== null) === [];
        if ($existing && self::is_unchanged($existing, $merged)) {
            return $existing;
        }
        if ($empty) {
            if ($existing) {
                $DB->delete_records(self::TABLE, ['id' => $existing->id]);
                self::trigger_updated($context, $existing, null, $existing);
            }
            return null;
        }
        $record = (object) $merged;
        $record->usermodified = $userid;
        $record->timemodified = $now;
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record(self::TABLE, $record);
        } else {
            $record->contextid = $context->id;
            $record->component = self::COMPONENT;
            $record->itemtype = $itemtype;
            $record->itemid = $itemid;
            $record->timecreated = $now;
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        $record = $DB->get_record(self::TABLE, ['id' => $record->id], '*', MUST_EXIST);
        self::trigger_updated($context, $record, $record, $existing);
        return $record;
    }

    /**
     * Set the origin of a course or course module. Other metadata keep their value.
     *
     * @param \context $context Course or module context.
     * @param string $value Registered value, see {@see provenance}.
     * @param string $method Method as free text without personal data.
     * @param string $reviewerrole Short name of the reviewing role.
     * @param int $timereviewed Date of the review, 0 for none.
     * @param int|null $userid Changing person, the current user if null.
     * @return \stdClass|null Stored record.
     * @throws \invalid_parameter_exception If the data are not valid.
     */
    public static function set_provenance(
        \context $context,
        string $value,
        string $method = '',
        string $reviewerrole = '',
        int $timereviewed = 0,
        ?int $userid = null
    ): ?\stdClass {
        return self::set($context, [
            'provenance' => $value,
            'provenancemethod' => $method,
            'reviewerrole' => $reviewerrole,
            'timereviewed' => $timereviewed,
        ], $userid);
    }

    /**
     * Whether the stored record already has the given values.
     *
     * @param \stdClass $existing Stored record.
     * @param array $merged Normalised values of all fields.
     * @return bool
     */
    private static function is_unchanged(\stdClass $existing, array $merged): bool {
        foreach ($merged as $field => $value) {
            $stored = $existing->{$field};
            if (
                $stored === '' || ($stored !== null && in_array($field, ['durationmin', 'timereviewed'], true)
                    && (int) $stored === 0)
            ) {
                $stored = null;
            }
            if ($value === null ? $stored !== null : (string) $stored !== (string) $value) {
                return false;
            }
        }
        return true;
    }

    /**
     * Trigger the event of a change.
     *
     * @param \context $context Course or module context.
     * @param \stdClass $object Record before a deletion or after the change.
     * @param \stdClass|null $record Record after the change, null if cleared.
     * @param \stdClass|null $previous Record before the change, null if there was none.
     * @return void
     */
    private static function trigger_updated(
        \context $context,
        \stdClass $object,
        ?\stdClass $record,
        ?\stdClass $previous
    ): void {
        $params = [
            'context' => $context,
            'objectid' => (int) $object->id,
            'other' => [
                'component' => (string) $object->component,
                'itemtype' => (string) $object->itemtype,
                'provenance' => $record ? (string) ($record->provenance ?? '') : '',
                'previousprovenance' => $previous ? (string) ($previous->provenance ?? '') : '',
            ],
        ];
        if ($context->contextlevel == CONTEXT_MODULE) {
            $params['courseid'] = (int) $context->get_course_context()->instanceid;
        }
        metadata_updated::create($params)->trigger();
    }

    /**
     * Delete the metadata of a course or course module without event; used when the item itself is deleted.
     *
     * @param \context $context Course or module context.
     * @return void
     */
    public static function delete(\context $context): void {
        global $DB;
        [$itemtype, $itemid] = self::item_for_context($context);
        $DB->delete_records(self::TABLE, ['component' => self::COMPONENT, 'itemtype' => $itemtype, 'itemid' => $itemid]);
    }

    /**
     * Delete the metadata of a course module.
     *
     * @param int $cmid Course module id.
     * @return void
     */
    public static function delete_for_cm(int $cmid): void {
        global $DB;
        $DB->delete_records(self::TABLE, [
            'component' => self::COMPONENT,
            'itemtype' => self::ITEM_MODULE,
            'itemid' => $cmid,
        ]);
    }

    /**
     * Delete the metadata of a course and of all its course modules.
     *
     * @param int $courseid Course id.
     * @return void
     */
    public static function delete_for_course(int $courseid): void {
        global $DB;
        $DB->delete_records(self::TABLE, [
            'component' => self::COMPONENT,
            'itemtype' => self::ITEM_COURSE,
            'itemid' => $courseid,
        ]);
        $DB->delete_records_select(
            self::TABLE,
            'component = :component AND itemtype = :itemtype
             AND itemid IN (SELECT id FROM {course_modules} WHERE course = :courseid)',
            ['component' => self::COMPONENT, 'itemtype' => self::ITEM_MODULE, 'courseid' => $courseid]
        );
    }

    /**
     * Values of a record for interfaces, with the stored keys; missing record gives empty values.
     *
     * @param \stdClass|null $record Stored record.
     * @return array
     */
    public static function export(?\stdClass $record): array {
        return [
            'objective' => (string) ($record->objective ?? ''),
            'level' => (string) ($record->level ?? ''),
            'duration' => (int) ($record->durationmin ?? 0),
            'lang' => (string) ($record->lang ?? ''),
            'license' => (string) ($record->license ?? ''),
            'provenance' => (string) ($record->provenance ?? ''),
            'provenancemethod' => (string) ($record->provenancemethod ?? ''),
            'reviewerrole' => (string) ($record->reviewerrole ?? ''),
            'timereviewed' => (int) ($record->timereviewed ?? 0),
            'timemodified' => (int) ($record->timemodified ?? 0),
        ];
    }

    /**
     * Options of the level: empty choice and readable names.
     *
     * @return array
     */
    public static function level_options(): array {
        $options = ['' => get_string('notset', 'local_ltqcontent')];
        foreach (self::LEVELS as $level) {
            $options[$level] = get_string('level_' . $level, 'local_ltqcontent');
        }
        return $options;
    }

    /**
     * Language codes of the core with their names (not only installed language packs).
     *
     * @return array Code to name.
     */
    public static function language_options(): array {
        $languages = get_string_manager()->get_list_of_languages();
        \core_collator::asort($languages);
        return $languages;
    }

    /**
     * Licences of the core: the active ones and, so that stored values stay valid, the disabled ones.
     *
     * @return array Short name to full name.
     */
    public static function license_options(): array {
        compat::require_licenselib();
        $options = [];
        foreach (\license_manager::get_licenses() as $license) {
            $options[$license->shortname] = $license->fullname;
        }
        return $options;
    }

    /**
     * Roles of the site with their names in the system context. The reviewing party is stored as the short name of
     * a role, never as a person (05, section 9.1).
     *
     * @return array Short name to name.
     */
    public static function role_options(): array {
        $options = [];
        foreach (role_fix_names(get_all_roles(), \context_system::instance(), ROLENAME_ORIGINAL) as $role) {
            $options[$role->shortname] = $role->localname;
        }
        return $options;
    }

    /**
     * Readable name of a stored role short name; a role that no longer exists is shown with its short name.
     *
     * @param string $shortname Short name.
     * @return string
     */
    public static function role_name(string $shortname): string {
        return self::role_options()[$shortname] ?? $shortname;
    }
}
