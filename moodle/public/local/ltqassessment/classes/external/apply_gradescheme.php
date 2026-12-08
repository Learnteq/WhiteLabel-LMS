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

namespace local_ltqassessment\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqassessment\local\access;
use local_ltqassessment\local\gradescheme\applier;
use local_ltqassessment\local\gradescheme\gradebook;
use local_ltqassessment\local\gradescheme\letters;
use local_ltqassessment\local\gradescheme\preview;
use local_ltqassessment\local\gradescheme\scheme;

/**
 * Web service local_ltqassessment_apply_gradescheme (US-E06-015; 07, section 6.2).
 *
 * Without confirm the function only checks the scheme and returns the preview: three fictitious results with the
 * calculation and the number of participants whose final grade would change. With confirm it writes the scheme to the
 * gradebook (AK2: saved only after confirmation). Errors of the scheme (AK3) are returned as list and change nothing.
 * As an AJAX function it is protected by the session key of the core; it checks the course context, the feature key and
 * the capabilities of the plugin and of the core.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apply_gradescheme extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'type' => new external_value(PARAM_ALPHA, 'Type of the scheme: natural, weighted or passfail'),
            'letters' => new external_value(PARAM_ALPHANUM, 'Grade letters: keep, inherit, university, ihk, points15 or '
                . 'passfail', VALUE_DEFAULT, letters::KEEP),
            'passpercent' => new external_value(PARAM_FLOAT, 'Pass mark in percent', VALUE_DEFAULT, 50),
            'categories' => new external_multiple_structure(
                new external_single_structure([
                    'name' => new external_value(PARAM_TEXT, 'Name of the category'),
                    'weight' => new external_value(PARAM_FLOAT, 'Weight in percent, for weighted categories', VALUE_DEFAULT, 0),
                ]),
                'Categories below the course total, at most ' . scheme::MAX_CATEGORIES,
                VALUE_DEFAULT,
                []
            ),
            'items' => new external_multiple_structure(
                new external_single_structure([
                    'itemid' => new external_value(PARAM_INT, 'Grade item id'),
                    'category' => new external_value(PARAM_INT, 'Index of the category in categories, -1 for none'),
                ]),
                'Assignment of grade items to categories; items not listed have no category',
                VALUE_DEFAULT,
                []
            ),
            'confirm' => new external_value(PARAM_BOOL, 'Write the scheme to the gradebook', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Check, preview or apply a grade scheme.
     *
     * @param int $courseid Course id.
     * @param string $type Type of the scheme.
     * @param string $letters Grade letter scheme.
     * @param float $passpercent Pass mark.
     * @param array $categories Categories with name and weight.
     * @param array $items Item ids with category index.
     * @param bool $confirm Whether to write the scheme.
     * @return array
     */
    public static function execute(
        int $courseid,
        string $type,
        string $letters = letters::KEEP,
        float $passpercent = 50,
        array $categories = [],
        array $items = [],
        bool $confirm = false
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'type' => $type,
            'letters' => $letters,
            'passpercent' => $passpercent,
            'categories' => $categories,
            'items' => $items,
            'confirm' => $confirm,
        ]);
        if ($params['courseid'] <= 0 || $params['courseid'] == SITEID) {
            throw new \invalid_parameter_exception('The course id must be the id of a course.');
        }
        if (!in_array($params['type'], scheme::TYPES, true)) {
            throw new \invalid_parameter_exception('Unknown type of scheme.');
        }
        if (!in_array($params['letters'], letters::SCHEMES, true)) {
            throw new \invalid_parameter_exception('Unknown grade letter scheme.');
        }
        if (count($params['categories']) > scheme::MAX_CATEGORIES) {
            throw new \invalid_parameter_exception('At most ' . scheme::MAX_CATEGORIES . ' categories are allowed.');
        }
        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        access::require_manage_gradescheme($context);
        if ($params['letters'] !== letters::KEEP) {
            require_capability('moodle/grade:manageletters', $context);
        }

        $gradebook = new gradebook($params['courseid']);
        $known = $gradebook->get_items();
        $assignment = [];
        foreach ($params['items'] as $entry) {
            if (!isset($known[$entry['itemid']])) {
                throw new \invalid_parameter_exception('The grade item ' . $entry['itemid'] . ' does not belong to the course.');
            }
            if ($entry['category'] < scheme::NO_CATEGORY || $entry['category'] >= count($params['categories'])) {
                throw new \invalid_parameter_exception('Unknown category index ' . $entry['category'] . '.');
            }
            $assignment[$entry['itemid']] = $entry['category'];
        }
        foreach ($params['categories'] as $category) {
            if (trim($category['name']) === '') {
                throw new \invalid_parameter_exception('Category names must not be empty.');
            }
        }
        $scheme = scheme::from_array([
            'type' => $params['type'],
            'letters' => $params['letters'],
            'passpercent' => $params['passpercent'],
            'categories' => $params['categories'],
            'assignment' => $assignment,
        ]);

        $errors = $scheme->validate($known);
        $result = ['applied' => false, 'affected' => 0, 'graded' => 0, 'examples' => [], 'errors' => []];
        foreach ($errors as $field => $message) {
            $result['errors'][] = ['field' => $field, 'message' => $message];
        }
        if ($errors) {
            return $result;
        }
        $data = preview::build($gradebook, $scheme, $context);
        $result['affected'] = (int) $data['affected'];
        $result['graded'] = (int) $data['graded'];
        foreach ($data['rows'] as $row) {
            $result['examples'][] = [
                'label' => $row['label'],
                'calculation' => $row['calculation'],
                'final' => $row['final'],
                'result' => $row['result'],
            ];
        }
        if ($params['confirm']) {
            foreach (applier::apply($params['courseid'], $scheme) as $field => $message) {
                $result['errors'][] = ['field' => $field, 'message' => $message];
            }
            $result['applied'] = !$result['errors'];
        }
        return $result;
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'applied' => new external_value(PARAM_BOOL, 'Whether the scheme was written to the gradebook'),
            'affected' => new external_value(PARAM_INT, 'Participants whose final grade would change'),
            'graded' => new external_value(PARAM_INT, 'Participants with grades'),
            'examples' => new external_multiple_structure(new external_single_structure([
                'label' => new external_value(PARAM_TEXT, 'Name of the example'),
                'calculation' => new external_value(PARAM_TEXT, 'Calculation as text'),
                'final' => new external_value(PARAM_TEXT, 'Final grade in percent'),
                'result' => new external_value(PARAM_TEXT, 'Grade letter or result'),
            ]), 'Three fictitious results'),
            'errors' => new external_multiple_structure(new external_single_structure([
                'field' => new external_value(PARAM_ALPHANUMEXT, 'Field: category_N, item_ID, weight_N, passpercent or items'),
                'message' => new external_value(PARAM_TEXT, 'Message that names the affected category or activity'),
            ]), 'Errors; the gradebook is unchanged when there are any'),
        ]);
    }
}
