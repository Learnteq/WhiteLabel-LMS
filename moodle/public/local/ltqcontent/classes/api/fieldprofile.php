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

use local_ltqcontent\event\fieldprofile_deleted;
use local_ltqcontent\event\fieldprofile_updated;
use local_ltqcontent\local\compat;

/**
 * Field profiles of the content interface (EP-07, US-E28-004).
 *
 * A profile is a positive list of fields. It is assigned to services, service users or calling components;
 * {@see apply()} removes every field that is not listed. Identifiers of the structure (id, section, number) are
 * always kept, because without them a response cannot be read. The catalogue contains no field with personal
 * data: names, e-mail addresses, user ids and grades are never part of a response, whatever the profile says.
 *
 * Order of resolution for a call: profile of the service user, then of the service. Calls of the PHP interface use
 * the profile of the calling component. The positive list fails closed: a web service call with a token and a call
 * of a component without an assigned profile get the empty profile, which keeps the identifiers of the structure
 * only. The default profile applies to calls in a session of the instance (AJAX) without a token.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fieldprofile {
    /** @var string Table of the profiles. */
    public const TABLE = 'local_ltqcontent_profile';

    /** @var string Table of the assignments. */
    public const MAP_TABLE = 'local_ltqcontent_profmap';

    /** @var string Assignment to an external service. */
    public const SUBJECT_SERVICE = 'service';

    /** @var string Assignment to a service user. */
    public const SUBJECT_USER = 'user';

    /** @var string Assignment to a calling component. */
    public const SUBJECT_COMPONENT = 'component';

    /** @var string Short name of the standard profile "content only". */
    public const DEFAULT_CONTENT = 'contentonly';

    /** @var string Short name of the standard profile "structure only". */
    public const DEFAULT_STRUCTURE = 'structureonly';

    /** @var string[] Keys that every response keeps: identifiers and the parent section of a subsection. */
    public const STRUCTURAL = ['id', 'section', 'number', 'parent'];

    /** @var string[] Catalogue of fields that a profile can allow, in the order of the form. */
    public const FIELDS = ['title', 'type', 'visible', 'url', 'summary', 'text', 'objective', 'level', 'duration', 'lang',
        'license', 'provenance', 'provenancemethod', 'reviewerrole', 'timereviewed', 'competencies', 'timemodified'];

    /** @var string[] Fields of the profile "structure only". */
    public const STRUCTURE_FIELDS = ['title', 'type', 'visible'];

    /** @var string Short name of the empty profile that applies to a caller without an assigned profile. */
    public const EMPTY_PROFILE = '';

    /** @var string Pattern of a short name. */
    public const SHORTNAME_PATTERN = '/^[a-z][a-z0-9_]{1,99}$/';

    /**
     * Create the two standard profiles if they are missing.
     *
     * @return void
     */
    public static function install_defaults(): void {
        global $DB;
        $now = time();
        if (!$DB->record_exists(self::TABLE, ['shortname' => self::DEFAULT_CONTENT])) {
            $DB->insert_record(self::TABLE, (object) [
                'shortname' => self::DEFAULT_CONTENT,
                'name' => get_string('profile_contentonly', 'local_ltqcontent'),
                'fields' => json_encode(self::FIELDS),
                'isdefault' => $DB->record_exists(self::TABLE, ['isdefault' => 1]) ? 0 : 1,
                'usermodified' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
        if (!$DB->record_exists(self::TABLE, ['shortname' => self::DEFAULT_STRUCTURE])) {
            $DB->insert_record(self::TABLE, (object) [
                'shortname' => self::DEFAULT_STRUCTURE,
                'name' => get_string('profile_structureonly', 'local_ltqcontent'),
                'fields' => json_encode(self::STRUCTURE_FIELDS),
                'isdefault' => 0,
                'usermodified' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
    }

    /**
     * Readable name of a field.
     *
     * @param string $field Field key.
     * @return string
     */
    public static function field_name(string $field): string {
        return get_string('field_' . $field, 'local_ltqcontent');
    }

    /**
     * Allowed fields of a profile, restricted to the catalogue.
     *
     * @param \stdClass $profile Profile record.
     * @return string[]
     */
    public static function get_fields(\stdClass $profile): array {
        $fields = json_decode((string) ($profile->fields ?? '[]'), true);
        if (!is_array($fields)) {
            return [];
        }
        return array_values(array_intersect(self::FIELDS, $fields));
    }

    /**
     * All profiles, sorted by name.
     *
     * @return \stdClass[]
     */
    public static function get_all(): array {
        global $DB;
        return $DB->get_records(self::TABLE, null, 'name ASC, id ASC');
    }

    /**
     * One profile.
     *
     * @param int $id Profile id.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * One profile by short name.
     *
     * @param string $shortname Short name.
     * @return \stdClass|null
     */
    public static function get_by_shortname(string $shortname): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['shortname' => $shortname]) ?: null;
    }

    /**
     * The default profile. If none is marked, the most restrictive answer is given: structure only.
     *
     * @return \stdClass
     */
    public static function get_default(): \stdClass {
        global $DB;
        $records = $DB->get_records(self::TABLE, ['isdefault' => 1], 'id ASC', '*', 0, 1);
        if ($records) {
            return reset($records);
        }
        return (object) ['id' => 0, 'shortname' => '', 'name' => '', 'fields' => json_encode(self::STRUCTURE_FIELDS),
            'isdefault' => 0];
    }

    /**
     * The empty profile: no field of the catalogue, only the identifiers of the structure. It applies to callers
     * without an assigned profile, so that a missing assignment never widens a response (fail closed).
     *
     * @return \stdClass
     */
    public static function get_empty(): \stdClass {
        return (object) ['id' => 0, 'shortname' => self::EMPTY_PROFILE, 'name' => '', 'fields' => json_encode([]),
            'isdefault' => 0];
    }

    /**
     * Profile that applies to a call.
     *
     * @param int $userid Calling person (the service user), 0 for none.
     * @param int $serviceid External service of the token, 0 for none.
     * @param string $component Calling component of the PHP interface, empty for none.
     * @param \stdClass|null $fallback Profile without an assignment, the default profile if null.
     * @return \stdClass Profile record.
     */
    public static function resolve(
        int $userid = 0,
        int $serviceid = 0,
        string $component = '',
        ?\stdClass $fallback = null
    ): \stdClass {
        global $DB;
        $candidates = [];
        if ($userid > 0) {
            $candidates[] = ['subjecttype' => self::SUBJECT_USER, 'subjectid' => $userid];
        }
        if ($serviceid > 0) {
            $candidates[] = ['subjecttype' => self::SUBJECT_SERVICE, 'subjectid' => $serviceid];
        }
        if ($component !== '') {
            $candidates[] = ['subjecttype' => self::SUBJECT_COMPONENT, 'subjectname' => $component];
        }
        foreach ($candidates as $conditions) {
            $maps = $DB->get_records(self::MAP_TABLE, $conditions, 'id ASC', 'id, profileid', 0, 1);
            if ($maps) {
                $profile = self::get((int) reset($maps)->profileid);
                if ($profile) {
                    return $profile;
                }
            }
        }
        return $fallback ?? self::get_default();
    }

    /**
     * Profile of the current request. A web service request (token, or name and password of the service user)
     * gets the profile of the person, then of the service, and the empty profile without an assignment; the
     * assignment of the person applies even if the service cannot be found. A call in a session of the instance
     * (AJAX) gets the default profile.
     *
     * @return \stdClass
     */
    public static function for_request(): \stdClass {
        global $USER;
        if (!compat::is_web_service_request()) {
            return self::get_default();
        }
        return self::resolve((int) ($USER->id ?? 0), compat::current_service_id(), '', self::get_empty());
    }

    /**
     * Profile of a calling component of the PHP interface; the empty profile without an assignment.
     *
     * @param string $component Component name.
     * @return \stdClass
     */
    public static function for_component(string $component): \stdClass {
        return self::resolve(0, 0, $component, self::get_empty());
    }

    /**
     * Remove every field of a record that the profile does not allow.
     *
     * @param \stdClass|array $profile Profile record or list of allowed fields.
     * @param array $data Record of the response, field to value.
     * @return array The filtered record.
     */
    public static function apply($profile, array $data): array {
        $allowed = is_array($profile) ? array_values(array_intersect(self::FIELDS, $profile)) : self::get_fields($profile);
        $keep = array_flip(array_merge(self::STRUCTURAL, $allowed));
        return array_intersect_key($data, $keep);
    }

    /**
     * Whether a profile allows a field.
     *
     * @param \stdClass $profile Profile record.
     * @param string $field Field key.
     * @return bool
     */
    public static function allows(\stdClass $profile, string $field): bool {
        return in_array($field, self::get_fields($profile), true);
    }

    /**
     * Assignments of a profile.
     *
     * @param int $profileid Profile id.
     * @return array Keys services (ids), users (ids) and components (names).
     */
    public static function get_assignments(int $profileid): array {
        global $DB;
        $result = ['services' => [], 'users' => [], 'components' => []];
        foreach ($DB->get_records(self::MAP_TABLE, ['profileid' => $profileid], 'id ASC') as $map) {
            if ($map->subjecttype === self::SUBJECT_SERVICE) {
                $result['services'][] = (int) $map->subjectid;
            } else if ($map->subjecttype === self::SUBJECT_USER) {
                $result['users'][] = (int) $map->subjectid;
            } else if ($map->subjecttype === self::SUBJECT_COMPONENT) {
                $result['components'][] = (string) $map->subjectname;
            }
        }
        return $result;
    }

    /**
     * Check the data of a profile.
     *
     * @param array $data Keys shortname, name, fields, components and optionally id.
     * @return array Field to readable error message, empty if valid.
     */
    public static function validate(array $data): array {
        global $DB;
        $errors = [];
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0 && empty($data['isdefault']) && (int) $DB->get_field(self::TABLE, 'isdefault', ['id' => $id]) === 1) {
            $errors['isdefault'] = get_string('error_keepdefault', 'local_ltqcontent');
        }
        $shortname = (string) ($data['shortname'] ?? '');
        if (!preg_match(self::SHORTNAME_PATTERN, $shortname)) {
            $errors['shortname'] = get_string('error_shortname', 'local_ltqcontent');
        } else {
            $existing = $DB->get_field(self::TABLE, 'id', ['shortname' => $shortname]);
            if ($existing && (int) $existing !== (int) ($data['id'] ?? 0)) {
                $errors['shortname'] = get_string('error_shortname_taken', 'local_ltqcontent');
            }
        }
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || \core_text::strlen($name) > 255) {
            $errors['name'] = get_string('error_name', 'local_ltqcontent');
        }
        $unknown = array_diff((array) ($data['fields'] ?? []), self::FIELDS);
        if ($unknown) {
            $errors['fields'] = get_string('error_fields', 'local_ltqcontent', implode(', ', $unknown));
        }
        foreach ((array) ($data['components'] ?? []) as $component) {
            [$type, $plugin] = \core_component::normalize_component((string) $component);
            if (
                $plugin === null || \core_component::normalize_componentname((string) $component) !== $component
                    || ($type !== 'core' && !\core_component::is_valid_plugin_name($type, $plugin))
            ) {
                $errors['components'] = get_string('error_component', 'local_ltqcontent', s((string) $component));
                break;
            }
        }
        return $errors;
    }

    /**
     * Create or change a profile with its assignments. An assignment of a subject to another profile moves to this
     * profile, so that every subject has exactly one profile.
     *
     * @param array $data Keys id (0 for new), shortname, name, fields, isdefault, services, users, components.
     * @return \stdClass Stored profile.
     * @throws \invalid_parameter_exception If the data are not valid.
     */
    public static function save(array $data): \stdClass {
        global $DB, $USER;
        $data['fields'] = array_values(array_unique(array_map('strval', (array) ($data['fields'] ?? []))));
        $data['components'] = array_values(array_unique(array_filter(array_map(
            fn($c) => trim((string) $c),
            (array) ($data['components'] ?? [])
        ))));
        $errors = self::validate($data);
        if ($errors !== []) {
            throw new \invalid_parameter_exception(implode(' ', $errors));
        }
        $now = compat::now();
        $id = (int) ($data['id'] ?? 0);
        $record = (object) [
            'shortname' => (string) $data['shortname'],
            'name' => trim((string) $data['name']),
            'fields' => json_encode(array_values(array_intersect(self::FIELDS, $data['fields']))),
            'isdefault' => empty($data['isdefault']) ? 0 : 1,
            'usermodified' => (int) $USER->id,
            'timemodified' => $now,
        ];
        $transaction = $DB->start_delegated_transaction();
        if ($id > 0) {
            $existing = self::get($id);
            if (!$existing) {
                throw new \invalid_parameter_exception('Unknown field profile.');
            }
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
        } else {
            $record->timecreated = $now;
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        if ($record->isdefault) {
            $DB->set_field_select(self::TABLE, 'isdefault', 0, 'id <> :id', ['id' => $record->id]);
        }
        $subjects = [];
        foreach (array_unique(array_map('intval', (array) ($data['services'] ?? []))) as $serviceid) {
            if ($serviceid > 0) {
                $subjects[] = ['subjecttype' => self::SUBJECT_SERVICE, 'subjectid' => $serviceid, 'subjectname' => null];
            }
        }
        foreach (array_unique(array_map('intval', (array) ($data['users'] ?? []))) as $userid) {
            if ($userid > 0) {
                $subjects[] = ['subjecttype' => self::SUBJECT_USER, 'subjectid' => $userid, 'subjectname' => null];
            }
        }
        foreach ($data['components'] as $component) {
            $subjects[] = ['subjecttype' => self::SUBJECT_COMPONENT, 'subjectid' => 0, 'subjectname' => $component];
        }
        $DB->delete_records(self::MAP_TABLE, ['profileid' => $record->id]);
        foreach ($subjects as $subject) {
            if ($subject['subjecttype'] === self::SUBJECT_COMPONENT) {
                $DB->delete_records(self::MAP_TABLE, ['subjecttype' => self::SUBJECT_COMPONENT,
                    'subjectname' => $subject['subjectname']]);
            } else {
                $DB->delete_records(self::MAP_TABLE, ['subjecttype' => $subject['subjecttype'],
                    'subjectid' => $subject['subjectid']]);
            }
            $DB->insert_record(self::MAP_TABLE, (object) ($subject + ['profileid' => $record->id, 'timecreated' => $now]));
        }
        $transaction->allow_commit();
        $stored = self::get((int) $record->id);
        fieldprofile_updated::create([
            'context' => \context_system::instance(),
            'objectid' => (int) $stored->id,
            'other' => ['shortname' => (string) $stored->shortname],
        ])->trigger();
        return $stored;
    }

    /**
     * Delete a profile with its assignments. The default profile cannot be deleted.
     *
     * @param int $id Profile id.
     * @return void
     * @throws \moodle_exception For the default profile.
     */
    public static function delete(int $id): void {
        global $DB;
        $profile = self::get($id);
        if (!$profile) {
            return;
        }
        if (!empty($profile->isdefault)) {
            throw new \moodle_exception('error_deletedefault', 'local_ltqcontent');
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records(self::MAP_TABLE, ['profileid' => $id]);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        $transaction->allow_commit();
        fieldprofile_deleted::create([
            'context' => \context_system::instance(),
            'objectid' => $id,
            'other' => ['shortname' => (string) $profile->shortname],
        ])->trigger();
    }

    /**
     * Example response of the course structure with exactly the fields of a profile (US-E28-004, AK2).
     *
     * @param \stdClass|array $profile Profile record or list of allowed fields.
     * @return array Example response.
     */
    public static function example($profile): array {
        $course = [
            'id' => 12,
            'title' => get_string('example_course', 'local_ltqcontent'),
            'visible' => true,
            'url' => 'https://lms.example.org/course/view.php?id=12',
            'summary' => get_string('example_summary', 'local_ltqcontent'),
            'objective' => get_string('example_objective', 'local_ltqcontent'),
            'level' => 'introductory',
            'duration' => 90,
            'lang' => 'de',
            'license' => 'cc-4.0',
            'provenance' => provenance::TEMPLATE,
            'provenancemethod' => '',
            'reviewerrole' => '',
            'timereviewed' => 0,
            'competencies' => [['idnumber' => 'K-1.2', 'framework' => 'K-RAHMEN']],
            'timemodified' => 1796000000,
        ];
        $section = [
            'id' => 101,
            'number' => 1,
            'parent' => 0,
            'title' => get_string('example_section', 'local_ltqcontent'),
            'visible' => true,
            'summary' => get_string('example_sectionsummary', 'local_ltqcontent'),
        ];
        $activity = [
            'id' => 345,
            'section' => 101,
            'title' => get_string('example_activity', 'local_ltqcontent'),
            'type' => 'page',
            'visible' => true,
            'url' => 'https://lms.example.org/mod/page/view.php?id=345',
            'text' => get_string('example_text', 'local_ltqcontent'),
            'objective' => get_string('example_objective', 'local_ltqcontent'),
            'level' => 'introductory',
            'duration' => 15,
            'lang' => 'de',
            'license' => 'cc-4.0',
            'provenance' => provenance::MACHINE_EDITED,
            'provenancemethod' => get_string('example_method', 'local_ltqcontent'),
            'reviewerrole' => 'editingteacher',
            'timereviewed' => 1796000000,
            'competencies' => [],
            'timemodified' => 1796000000,
        ];
        return [
            'course' => self::apply($profile, $course),
            'sections' => [self::apply($profile, $section)],
            'total' => 1,
            'items' => [self::apply($profile, $activity)],
        ];
    }

    /**
     * Remove the assignments of a deleted service.
     *
     * @param int $serviceid Service id.
     * @return void
     */
    public static function remove_service(int $serviceid): void {
        global $DB;
        $DB->delete_records(self::MAP_TABLE, ['subjecttype' => self::SUBJECT_SERVICE, 'subjectid' => $serviceid]);
    }

    /**
     * Remove the assignments of a deleted person. A deletion request of the privacy interface keeps them: they
     * are the access configuration of a service account, and removing them would widen its responses.
     *
     * @param int $userid User id.
     * @return void
     */
    public static function remove_user(int $userid): void {
        global $DB;
        $DB->delete_records(self::MAP_TABLE, ['subjecttype' => self::SUBJECT_USER, 'subjectid' => $userid]);
    }
}
