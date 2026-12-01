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

namespace local_ltqcontent\form;

use local_ltqcontent\api\fieldprofile;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form of a field profile (EP-07, US-E28-004): positive list of fields and assignments.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fieldprofile_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'shortname', get_string('profile_shortname', 'local_ltqcontent'), ['size' => 30]);
        $mform->setType('shortname', PARAM_RAW_TRIMMED);
        $mform->addRule('shortname', null, 'required', null, 'client');
        $mform->addHelpButton('shortname', 'profile_shortname', 'local_ltqcontent');

        $mform->addElement('text', 'name', get_string('profile_name', 'local_ltqcontent'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $mform->addElement('advcheckbox', 'isdefault', get_string('profile_isdefault', 'local_ltqcontent'));
        $mform->addHelpButton('isdefault', 'profile_isdefault', 'local_ltqcontent');

        $mform->addElement('header', 'fieldsheader', get_string('profile_fields', 'local_ltqcontent'));
        $mform->setExpanded('fieldsheader', true);
        $mform->addElement('static', 'fieldsintro', '', \html_writer::tag(
            'p',
            s(get_string('profile_fields_desc', 'local_ltqcontent'))
        ));
        foreach (fieldprofile::FIELDS as $field) {
            $mform->addElement('advcheckbox', 'field_' . $field, fieldprofile::field_name($field));
        }

        $mform->addElement('header', 'assignheader', get_string('profile_assignments', 'local_ltqcontent'));
        $mform->setExpanded('assignheader', true);
        $mform->addElement('static', 'assignintro', '', \html_writer::tag(
            'p',
            s(get_string('profile_assignments_desc', 'local_ltqcontent'))
        ));

        $services = [];
        foreach ($DB->get_records('external_services', null, 'name ASC', 'id, name, shortname') as $service) {
            $services[$service->id] = format_string($service->name);
        }
        // Plain multiple selects work with the keyboard and screen readers in all supported versions.
        $select = $mform->addElement(
            'select',
            'services',
            get_string('profile_services', 'local_ltqcontent'),
            $services,
            ['size' => min(6, max(2, count($services)))]
        );
        $select->setMultiple(true);
        $mform->addHelpButton('services', 'profile_services', 'local_ltqcontent');

        $users = [];
        foreach (self::service_users() as $user) {
            $users[$user->id] = fullname($user);
        }
        \core_collator::asort($users);
        $select = $mform->addElement(
            'select',
            'users',
            get_string('profile_users', 'local_ltqcontent'),
            $users,
            ['size' => min(6, max(2, count($users)))]
        );
        $select->setMultiple(true);
        $mform->addHelpButton('users', 'profile_users', 'local_ltqcontent');

        $mform->addElement('text', 'components', get_string('profile_components', 'local_ltqcontent'), ['size' => 50]);
        $mform->setType('components', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('components', 'profile_components', 'local_ltqcontent');

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Persons that can be assigned: holders of a token of a service with functions of this plugin or with a list of
     * allowed users, without the mobile app, and every person assigned already, also after the token expired. So
     * the list does not show the learners of the site, and saving the form never drops an assignment.
     *
     * @return \stdClass[] User records with the name fields.
     */
    public static function service_users(): array {
        global $DB;
        $namefields = array_map(fn($field) => 'u.' . $field, \core_user\fields::get_name_fields(true));
        $functions = $DB->sql_like('f.functionname', ':functions');
        $sql = 'SELECT u.id, ' . implode(', ', $namefields) . '
                  FROM {user} u
                 WHERE u.deleted = 0
                   AND (u.id IN (SELECT t.userid
                                   FROM {external_tokens} t
                                   JOIN {external_services} s ON s.id = t.externalserviceid
                                  WHERE COALESCE(s.shortname, \'\') <> :mobile
                                    AND (s.restrictedusers = 1 OR EXISTS (
                                        SELECT 1
                                          FROM {external_services_functions} f
                                         WHERE f.externalserviceid = s.id AND ' . $functions . ')))
                        OR u.id IN (SELECT m.subjectid
                                      FROM {' . fieldprofile::MAP_TABLE . '} m
                                     WHERE m.subjecttype = :subjecttype))';
        return $DB->get_records_sql($sql, [
            'mobile' => MOODLE_OFFICIAL_MOBILE_SERVICE,
            'functions' => $DB->sql_like_escape('local_ltqcontent_') . '%',
            'subjecttype' => fieldprofile::SUBJECT_USER,
        ]);
    }

    /**
     * Check the input.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Element name to error message.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $profile = self::to_profile_data($data);
        foreach (fieldprofile::validate($profile) as $field => $message) {
            $errors[$field === 'fields' ? 'fieldsintro' : $field] = $message;
        }
        return $errors;
    }

    /**
     * Data of the profile API from form data.
     *
     * @param array|\stdClass $data Form data.
     * @return array
     */
    public static function to_profile_data($data): array {
        $data = (array) $data;
        $fields = [];
        foreach (fieldprofile::FIELDS as $field) {
            if (!empty($data['field_' . $field])) {
                $fields[] = $field;
            }
        }
        $components = preg_split('/[\s,]+/', (string) ($data['components'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        return [
            'id' => (int) ($data['id'] ?? 0),
            'shortname' => (string) ($data['shortname'] ?? ''),
            'name' => (string) ($data['name'] ?? ''),
            'fields' => $fields,
            'isdefault' => !empty($data['isdefault']),
            'services' => array_map('intval', (array) ($data['services'] ?? [])),
            'users' => array_map('intval', (array) ($data['users'] ?? [])),
            'components' => $components,
        ];
    }

    /**
     * Form data of a stored profile.
     *
     * @param \stdClass $profile Profile record.
     * @return array
     */
    public static function from_profile(\stdClass $profile): array {
        $data = [
            'id' => (int) $profile->id,
            'shortname' => $profile->shortname,
            'name' => $profile->name,
            'isdefault' => (int) $profile->isdefault,
        ];
        $allowed = fieldprofile::get_fields($profile);
        foreach (fieldprofile::FIELDS as $field) {
            $data['field_' . $field] = in_array($field, $allowed, true) ? 1 : 0;
        }
        $assignments = fieldprofile::get_assignments((int) $profile->id);
        $data['services'] = $assignments['services'];
        $data['users'] = $assignments['users'];
        $data['components'] = implode(', ', $assignments['components']);
        return $data;
    }
}
