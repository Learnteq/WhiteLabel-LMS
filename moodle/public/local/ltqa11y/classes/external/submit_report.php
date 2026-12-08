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

namespace local_ltqa11y\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqa11y\local\compat;
use local_ltqa11y\local\report;
use local_ltqa11y\local\spam_guard;

/**
 * Web service local_ltqa11y_submit_report (US-E18-006; 07, section 6.2): report a barrier without login.
 *
 * The function has the same protection as the form: the form token of the report page (signed, minimum filling
 * time, at most two hours old), the honeypot, the optional arithmetic task and the rate limit per network address and
 * per site (A-5.D07). Contact details need the consent. Logged-in persons can report anonymously.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_report extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'token' => new external_value(PARAM_RAW_TRIMMED, 'Form token of the report page'),
            'description' => new external_value(PARAM_TEXT, 'Description of the barrier'),
            'page' => new external_value(PARAM_RAW_TRIMMED, 'Address of the concerned page of this site', VALUE_DEFAULT, ''),
            'pagetype' => new external_value(PARAM_ALPHANUMEXT, 'Page type of the concerned page', VALUE_DEFAULT, ''),
            'contactname' => new external_value(PARAM_TEXT, 'Optional name', VALUE_DEFAULT, ''),
            'contactemail' => new external_value(PARAM_RAW_TRIMMED, 'Optional e-mail address', VALUE_DEFAULT, ''),
            'consent' => new external_value(PARAM_BOOL, 'Consent to the storage of the contact details', VALUE_DEFAULT, false),
            'anonymous' => new external_value(PARAM_BOOL, 'Report without the account', VALUE_DEFAULT, false),
            'website' => new external_value(PARAM_RAW, 'Honeypot, must be empty', VALUE_DEFAULT, ''),
            'answer' => new external_value(PARAM_RAW_TRIMMED, 'Answer of the arithmetic task', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Store the report.
     *
     * @param string $token Form token.
     * @param string $description Description.
     * @param string $page Page address.
     * @param string $pagetype Page type.
     * @param string $contactname Name.
     * @param string $contactemail E-mail address.
     * @param bool $consent Consent.
     * @param bool $anonymous Anonymous report.
     * @param string $website Honeypot.
     * @param string $answer Answer of the arithmetic task.
     * @return array
     */
    public static function execute(
        string $token,
        string $description,
        string $page = '',
        string $pagetype = '',
        string $contactname = '',
        string $contactemail = '',
        bool $consent = false,
        bool $anonymous = false,
        string $website = '',
        string $answer = ''
    ): array {
        global $PAGE, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'token' => $token,
            'description' => $description,
            'page' => $page,
            'pagetype' => $pagetype,
            'contactname' => $contactname,
            'contactemail' => $contactemail,
            'consent' => $consent,
            'anonymous' => $anonymous,
            'website' => $website,
            'answer' => $answer,
        ]);
        // The function needs no login (A-5.D07); validate_context() would require one.
        $PAGE->set_context(\context_system::instance());
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqa11y');
        }
        $loggedin = isloggedin() && !isguestuser();
        if (trim($params['page']) !== '' && report::clean_page_url($params['page']) === '') {
            throw new \invalid_parameter_exception('The page must be a page of this site.');
        }
        if ((trim($params['contactname']) !== '' || trim($params['contactemail']) !== '') && !$params['consent']) {
            throw new \invalid_parameter_exception('Contact details need the consent.');
        }
        $error = spam_guard::check_submission($params['token'], $params['website'], $params['answer'], null, $loggedin)
            ?? spam_guard::admit($params['token'], getremoteaddr());
        if ($error !== null) {
            throw new \moodle_exception($error === 'error:ratelimit' ? 'limitreached' : 'reportrejected', 'local_ltqa11y');
        }
        $created = report::create((object) [
            'url' => $params['page'],
            'pagetype' => $params['pagetype'],
            'description' => $params['description'],
            'contactname' => $params['contactname'],
            'contactemail' => $params['contactemail'],
            'anonymous' => $params['anonymous'],
            'lang' => current_language(),
        ], $loggedin ? (int) $USER->id : 0);
        return ['reference' => $created->reference];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'reference' => new external_value(PARAM_ALPHANUMEXT, 'Reference number of the report'),
        ]);
    }
}
