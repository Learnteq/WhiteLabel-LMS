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

namespace local_ltqa11y\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqa11y\local\report;
use local_ltqa11y\local\spam_guard;

/**
 * Form for reporting a barrier, also without an account (US-E18-006).
 *
 * The address of the concerned page is filled in from the link in the footer and only accepted for pages of this
 * site. Contact details are optional and need the consent; a person with an account can report anonymously. The
 * form carries the protection of spam_guard: signed token, honeypot and the optional arithmetic task; the session key
 * of the Forms API protects against cross-site request forgery.
 *
 * Custom data: loggedin (bool), token (string, form token of this request).
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $loggedin = !empty($this->_customdata['loggedin']);
        $mform->updateAttributes(['id' => 'local-ltqa11y-reportform']);

        // A missing, invalid or expired token is replaced, so that a person can send the form again.
        $submitted = optional_param('token', '', PARAM_RAW_TRIMMED);
        $parts = $submitted !== '' ? spam_guard::parse_token($submitted) : null;
        $mform->addElement('hidden', 'token');
        $mform->setType('token', PARAM_RAW_TRIMMED);
        if ($parts === null || \local_ltqa11y\local\compat::now() - $parts['time'] > spam_guard::MAX_AGE) {
            $mform->setConstant('token', (string) $this->_customdata['token']);
            $parts = spam_guard::parse_token((string) $this->_customdata['token']);
        } else {
            $mform->setDefault('token', $submitted);
        }
        $mform->addElement('hidden', 'pagetype');
        $mform->setType('pagetype', PARAM_ALPHANUMEXT);

        $mform->addElement('static', 'intro', '', get_string('reportintro', 'local_ltqa11y'));

        $mform->addElement('text', 'page', get_string('reportpage', 'local_ltqa11y'), ['size' => 60, 'maxlength' => 1333,
            'autocomplete' => 'url']);
        $mform->setType('page', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('page', 'reportpage', 'local_ltqa11y');

        $mform->addElement(
            'textarea',
            'description',
            get_string('reportdescription', 'local_ltqa11y'),
            ['rows' => 6, 'cols' => 60, 'maxlength' => report::MAX_DESCRIPTION]
        );
        $mform->setType('description', PARAM_TEXT);
        $mform->addRule('description', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('description', 'reportdescription', 'local_ltqa11y');

        // Honeypot: hidden from people and assistive technology, filled in by many bots.
        $mform->addElement('html', '<div class="local-ltqa11y-hp" aria-hidden="true">');
        $mform->addElement('text', 'website', get_string('honeypot', 'local_ltqa11y'), ['tabindex' => '-1',
            'autocomplete' => 'off']);
        $mform->setType('website', PARAM_RAW);
        $mform->addElement('html', '</div>');

        if ($loggedin) {
            $mform->addElement(
                'advcheckbox',
                'anonymous',
                get_string('reportanonymous', 'local_ltqa11y'),
                get_string('reportanonymous_label', 'local_ltqa11y')
            );
        }

        $mform->addElement('header', 'contacthdr', get_string('reportcontact', 'local_ltqa11y'));
        $mform->setExpanded('contacthdr');
        $mform->addElement('static', 'contactinfo', '', get_string($loggedin ? 'reportcontact_account' :
            'reportcontact_guest', 'local_ltqa11y'));
        $mform->addElement('text', 'contactname', get_string('reportcontactname', 'local_ltqa11y'), ['size' => 40,
            'autocomplete' => 'name']);
        $mform->setType('contactname', PARAM_TEXT);
        $mform->addElement('text', 'contactemail', get_string('reportcontactemail', 'local_ltqa11y'), ['size' => 40,
            'autocomplete' => 'email', 'inputmode' => 'email']);
        $mform->setType('contactemail', PARAM_RAW_TRIMMED);
        $mform->addElement(
            'advcheckbox',
            'consent',
            get_string('reportconsent', 'local_ltqa11y'),
            get_string('reportconsent_label', 'local_ltqa11y')
        );

        if (spam_guard::math_enabled(!empty($this->_customdata['loggedin'])) && $parts !== null) {
            $mform->addElement('text', 'answer', get_string('mathquestion', 'local_ltqa11y', (object) [
                'a' => $parts['a'],
                'b' => $parts['b'],
            ]), ['size' => 4, 'inputmode' => 'numeric', 'autocomplete' => 'off']);
            $mform->setType('answer', PARAM_RAW_TRIMMED);
        }

        $mform->closeHeaderBefore('submitbutton');
        $mform->addElement('submit', 'submitbutton', get_string('reportsend', 'local_ltqa11y'));
    }

    /**
     * Check the page address, contact, consent, spam protection and rate limit.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $page = trim((string) ($data['page'] ?? ''));
        if ($page !== '' && report::clean_page_url($page) === '') {
            $errors['page'] = get_string('error:pageurl', 'local_ltqa11y');
        }
        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            $errors['description'] = get_string('required');
        } else if (\core_text::strlen($description) > report::MAX_DESCRIPTION) {
            $errors['description'] = get_string('error:toolong', 'local_ltqa11y', report::MAX_DESCRIPTION);
        }
        $email = trim((string) ($data['contactemail'] ?? ''));
        if ($email !== '' && !validate_email($email)) {
            $errors['contactemail'] = get_string('error:email', 'local_ltqa11y');
        }
        $name = trim((string) ($data['contactname'] ?? ''));
        if (($email !== '' || $name !== '') && empty($data['consent'])) {
            $errors['consent'] = get_string('error:consent', 'local_ltqa11y');
        }
        $loggedin = !empty($this->_customdata['loggedin']);
        $spam = spam_guard::check_submission(
            (string) ($data['token'] ?? ''),
            (string) ($data['website'] ?? ''),
            (string) ($data['answer'] ?? ''),
            null,
            $loggedin
        );
        if ($spam === 'error:mathwrong') {
            $errors['answer'] = get_string($spam, 'local_ltqa11y');
        } else if ($spam !== null && !isset($errors['description'])) {
            $errors['description'] = spam_guard::error_text($spam);
        }
        if (!$errors) {
            // Last check: token once and limit per network, atomic; counts the report.
            $rate = spam_guard::admit((string) ($data['token'] ?? ''), getremoteaddr());
            if ($rate !== null) {
                $errors['description'] = spam_guard::error_text($rate);
            }
        }
        return $errors;
    }
}
