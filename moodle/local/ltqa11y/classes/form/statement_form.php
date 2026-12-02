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

use local_ltqa11y\local\statement;

/**
 * Editor of the accessibility statement of one language (US-E18-005).
 *
 * Saving stores the draft without checks of the mandatory information; publishing checks them (statement::validate)
 * and shows the errors at the fields. Limitations are repeated groups; empty groups are dropped.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class statement_form extends \moodleform {
    /** @var string[] Form elements of a limitation, by key of the document. */
    private const LIMITATION_ELEMENTS = [
        'title' => 'limitationtitle',
        'description' => 'limitationdescription',
        'reason' => 'limitationreason',
        'alternative' => 'limitationalternative',
        'component' => 'limitationcomponent',
    ];

    /** @var array Simple fields: element name to path in the document. */
    private const FIELDS = [
        'legalbasis' => 'legalbasis',
        'entity' => 'entity',
        'scope' => 'scope',
        'standard' => 'standard',
        'conformance' => 'conformance',
        'preparedmethod' => 'prepared.method',
        'preparedmethoddetails' => 'prepared.methoddetails',
        'feedbackemail' => 'feedback.email',
        'feedbackphone' => 'feedback.phone',
        'feedbackpostaladdress' => 'feedback.postaladdress',
        'feedbackresponsetime' => 'feedback.responsetime',
        'feedbackreportform' => 'feedback.reportform',
        'enforcementbody' => 'enforcement.body',
        'enforcementurl' => 'enforcement.url',
        'enforcementemail' => 'enforcement.email',
        'enforcementphone' => 'enforcement.phone',
        'enforcementpostaladdress' => 'enforcement.postaladdress',
        'enforcementdetails' => 'enforcement.details',
        'marketsurveillance' => 'enforcement.marketsurveillance',
        'marketsurveillanceurl' => 'enforcement.marketsurveillanceurl',
        'marketsurveillanceaddress' => 'enforcement.marketsurveillanceaddress',
        'servicedescription' => 'service.description',
        'servicecompliance' => 'service.compliance',
        'easyreadurl' => 'formats.easyread',
        'signlanguageurl' => 'formats.signlanguage',
        'additional' => 'additional',
    ];

    /** @var string[] Elements with a web address. */
    private const URL_ELEMENTS = ['enforcementurl', 'marketsurveillanceurl', 'easyreadurl', 'signlanguageurl'];

    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $count = (int) ($this->_customdata['limitationcount'] ?? 1);
        $textarea = ['rows' => 4, 'cols' => 60];

        $mform->addElement('hidden', 'lang');
        $mform->setType('lang', PARAM_LANG);

        $mform->addElement('header', 'generalhdr', get_string('section:general', 'local_ltqa11y'));
        $mform->setExpanded('generalhdr');
        $mform->addElement('select', 'legalbasis', get_string('legalbasis', 'local_ltqa11y'), self::options(
            'legalbasis',
            statement::LEGALBASES
        ));
        $mform->addHelpButton('legalbasis', 'legalbasis', 'local_ltqa11y');
        $mform->addElement('text', 'entity', get_string('entity', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('entity', PARAM_TEXT);
        $mform->addElement('textarea', 'scope', get_string('scope', 'local_ltqa11y'), $textarea);
        $mform->setType('scope', PARAM_TEXT);
        $mform->addElement('text', 'standard', get_string('standard', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('standard', PARAM_TEXT);
        $mform->addHelpButton('standard', 'standard', 'local_ltqa11y');
        $mform->addElement('select', 'conformance', get_string('conformance', 'local_ltqa11y'), self::options(
            'conformance',
            statement::CONFORMANCE
        ));

        $mform->addElement('header', 'servicehdr', get_string('section:service', 'local_ltqa11y'));
        $mform->addElement('static', 'servicehelp', '', get_string('service_help', 'local_ltqa11y'));
        $mform->addElement('textarea', 'servicedescription', get_string('servicedescription', 'local_ltqa11y'), $textarea);
        $mform->setType('servicedescription', PARAM_TEXT);
        $mform->addHelpButton('servicedescription', 'servicedescription', 'local_ltqa11y');
        $mform->addElement('textarea', 'servicecompliance', get_string('servicecompliance', 'local_ltqa11y'), $textarea);
        $mform->setType('servicecompliance', PARAM_TEXT);
        $mform->addHelpButton('servicecompliance', 'servicecompliance', 'local_ltqa11y');

        $mform->addElement('header', 'limitationshdr', get_string('section:limitations', 'local_ltqa11y'));
        $mform->setExpanded('limitationshdr');
        $mform->addElement('static', 'limitationshelp', '', get_string('limitations_help', 'local_ltqa11y'));
        $elements = [
            $mform->createElement('text', 'limitationtitle', get_string('limitationtitle', 'local_ltqa11y'), ['size' => 60]),
            $mform->createElement(
                'textarea',
                'limitationdescription',
                get_string('limitationdescription', 'local_ltqa11y'),
                $textarea
            ),
            $mform->createElement(
                'select',
                'limitationreason',
                get_string('limitationreason', 'local_ltqa11y'),
                self::options('statement:reason', statement::REASONS)
            ),
            $mform->createElement(
                'textarea',
                'limitationalternative',
                get_string('limitationalternative', 'local_ltqa11y'),
                $textarea
            ),
            $mform->createElement('hidden', 'limitationcomponent', ''),
        ];
        $this->repeat_elements($elements, max(1, $count), [
            'limitationtitle' => ['type' => PARAM_TEXT],
            'limitationdescription' => ['type' => PARAM_TEXT],
            'limitationalternative' => ['type' => PARAM_TEXT],
            'limitationcomponent' => ['type' => PARAM_COMPONENT],
        ], 'limitationrepeats', 'limitationadd', 1, get_string('addlimitation', 'local_ltqa11y'), true);

        $mform->addElement('header', 'preparedhdr', get_string('section:prepared', 'local_ltqa11y'));
        $mform->setExpanded('preparedhdr');
        $mform->addElement('date_selector', 'prepareddate', get_string('prepareddate', 'local_ltqa11y'));
        $mform->addElement('select', 'preparedmethod', get_string('preparedmethod', 'local_ltqa11y'), self::options(
            'method',
            statement::METHODS
        ));
        $mform->addElement(
            'textarea',
            'preparedmethoddetails',
            get_string('preparedmethoddetails', 'local_ltqa11y'),
            $textarea
        );
        $mform->setType('preparedmethoddetails', PARAM_TEXT);
        $mform->addElement(
            'date_selector',
            'preparedreviewed',
            get_string('preparedreviewed', 'local_ltqa11y'),
            ['optional' => true]
        );

        $mform->addElement('header', 'feedbackhdr', get_string('section:feedback', 'local_ltqa11y'));
        $mform->setExpanded('feedbackhdr');
        $mform->addElement('text', 'feedbackemail', get_string('feedbackemail', 'local_ltqa11y'), ['size' => 40]);
        $mform->setType('feedbackemail', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'feedbackphone', get_string('feedbackphone', 'local_ltqa11y'), ['size' => 30]);
        $mform->setType('feedbackphone', PARAM_TEXT);
        $mform->addElement(
            'textarea',
            'feedbackpostaladdress',
            get_string('feedbackpostaladdress', 'local_ltqa11y'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('feedbackpostaladdress', PARAM_TEXT);
        $mform->addElement(
            'textarea',
            'feedbackresponsetime',
            get_string('feedbackresponsetime', 'local_ltqa11y'),
            ['rows' => 2, 'cols' => 60]
        );
        $mform->setType('feedbackresponsetime', PARAM_TEXT);
        $mform->addHelpButton('feedbackresponsetime', 'feedbackresponsetime', 'local_ltqa11y');
        $mform->addElement('advcheckbox', 'feedbackreportform', get_string('feedbackreportform', 'local_ltqa11y'));

        $mform->addElement('header', 'enforcementhdr', get_string('section:enforcement', 'local_ltqa11y'));
        $mform->setExpanded('enforcementhdr');
        $mform->addElement('text', 'enforcementbody', get_string('enforcementbody', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('enforcementbody', PARAM_TEXT);
        $mform->addHelpButton('enforcementbody', 'enforcementbody', 'local_ltqa11y');
        $mform->addElement('text', 'enforcementurl', get_string('enforcementurl', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('enforcementurl', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'enforcementemail', get_string('enforcementemail', 'local_ltqa11y'), ['size' => 40]);
        $mform->setType('enforcementemail', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'enforcementphone', get_string('enforcementphone', 'local_ltqa11y'), ['size' => 30]);
        $mform->setType('enforcementphone', PARAM_TEXT);
        $mform->addElement(
            'textarea',
            'enforcementpostaladdress',
            get_string('enforcementpostaladdress', 'local_ltqa11y'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('enforcementpostaladdress', PARAM_TEXT);
        $mform->addElement('textarea', 'enforcementdetails', get_string('enforcementdetails', 'local_ltqa11y'), $textarea);
        $mform->setType('enforcementdetails', PARAM_TEXT);
        $mform->addElement('text', 'marketsurveillance', get_string('marketsurveillance', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('marketsurveillance', PARAM_TEXT);
        $mform->addHelpButton('marketsurveillance', 'marketsurveillance', 'local_ltqa11y');
        $mform->addElement(
            'text',
            'marketsurveillanceurl',
            get_string('marketsurveillanceurl', 'local_ltqa11y'),
            ['size' => 60]
        );
        $mform->setType('marketsurveillanceurl', PARAM_RAW_TRIMMED);
        $mform->addElement(
            'textarea',
            'marketsurveillanceaddress',
            get_string('marketsurveillanceaddress', 'local_ltqa11y'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('marketsurveillanceaddress', PARAM_TEXT);

        $mform->addElement('header', 'formatshdr', get_string('section:formats', 'local_ltqa11y'));
        $mform->addElement('static', 'formatshelp', '', get_string('formats_help', 'local_ltqa11y'));
        $mform->addElement('text', 'easyreadurl', get_string('easyreadurl', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('easyreadurl', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'signlanguageurl', get_string('signlanguageurl', 'local_ltqa11y'), ['size' => 60]);
        $mform->setType('signlanguageurl', PARAM_RAW_TRIMMED);

        $mform->addElement('header', 'additionalhdr', get_string('section:additional', 'local_ltqa11y'));
        $mform->addElement('textarea', 'additional', get_string('additional', 'local_ltqa11y'), $textarea);
        $mform->setType('additional', PARAM_TEXT);

        $buttons = [
            $mform->createElement('submit', 'savedraft', get_string('savedraft', 'local_ltqa11y')),
            $mform->createElement('submit', 'publish', get_string('saveandpublish', 'local_ltqa11y')),
            $mform->createElement('cancel'),
        ];
        $mform->addGroup($buttons, 'buttonar', get_string('actions'), [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Options of a select element with the strings prefix:value.
     *
     * @param string $prefix Prefix of the string keys.
     * @param array $values Values.
     * @return array
     */
    private static function options(string $prefix, array $values): array {
        $options = [];
        foreach ($values as $value) {
            $options[$value] = get_string($prefix . ':' . $value, 'local_ltqa11y');
        }
        return $options;
    }

    /**
     * Form data of a document.
     *
     * @param array $doc Normalised document.
     * @return array
     */
    public static function document_to_data(array $doc): array {
        $data = ['lang' => $doc['lang']];
        foreach (self::FIELDS as $element => $path) {
            $parts = explode('.', $path);
            $data[$element] = count($parts) === 1 ? $doc[$parts[0]] : $doc[$parts[0]][$parts[1]];
        }
        $data['feedbackreportform'] = $data['feedbackreportform'] ? 1 : 0;
        $data['prepareddate'] = self::date_to_time($doc['prepared']['date']) ?: time();
        $data['preparedreviewed'] = self::date_to_time($doc['prepared']['reviewed']);
        foreach (array_values($doc['limitations']) as $index => $limitation) {
            foreach (self::LIMITATION_ELEMENTS as $key => $element) {
                $data[$element][$index] = $limitation[$key];
            }
        }
        return $data;
    }

    /**
     * Document of submitted form data.
     *
     * @param \stdClass $data Form data.
     * @param string $lang Language.
     * @return array Normalised document.
     */
    public static function data_to_document(\stdClass $data, string $lang): array {
        $doc = [];
        foreach (self::FIELDS as $element => $path) {
            $parts = explode('.', $path);
            $value = $data->$element ?? '';
            if (count($parts) === 1) {
                $doc[$parts[0]] = $value;
            } else {
                $doc[$parts[0]][$parts[1]] = $value;
            }
        }
        $doc['feedback']['reportform'] = !empty($data->feedbackreportform);
        $doc['prepared']['date'] = !empty($data->prepareddate) ? date('Y-m-d', (int) $data->prepareddate) : '';
        $doc['prepared']['reviewed'] = !empty($data->preparedreviewed) ? date('Y-m-d', (int) $data->preparedreviewed) : '';
        $doc['limitations'] = [];
        foreach ((array) ($data->limitationtitle ?? []) as $index => $title) {
            $limitation = [];
            foreach (self::LIMITATION_ELEMENTS as $key => $element) {
                $limitation[$key] = ((array) ($data->$element ?? []))[$index] ?? '';
            }
            $doc['limitations'][] = $limitation;
        }
        return statement::normalise($doc, $lang);
    }

    /**
     * Unix time of a date in the form YYYY-MM-DD at noon, 0 for an empty date.
     *
     * @param string $date Date.
     * @return int
     */
    private static function date_to_time(string $date): int {
        return $date !== '' ? (int) strtotime($date . ' 12:00:00') : 0;
    }

    /**
     * Element name of a field path of the document.
     *
     * @param string $path Path, for example feedback.email or limitations.2.
     * @return string
     */
    private static function element_of(string $path): string {
        if ($path === 'prepared.date') {
            return 'prepareddate';
        }
        if ($path === 'limitations') {
            return 'limitationtitle[0]';
        }
        if (preg_match('/^limitations\.(\d+)$/', $path, $m)) {
            return 'limitationtitle[' . $m[1] . ']';
        }
        $element = array_search($path, self::FIELDS, true);
        return $element !== false ? $element : 'entity';
    }

    /**
     * Check addresses always and the mandatory information when publishing.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['feedbackemail', 'enforcementemail'] as $element) {
            if (trim((string) ($data[$element] ?? '')) !== '' && !validate_email(trim($data[$element]))) {
                $errors[$element] = get_string('error:email', 'local_ltqa11y');
            }
        }
        foreach (self::URL_ELEMENTS as $element) {
            $url = trim((string) ($data[$element] ?? ''));
            if ($url !== '' && !statement::is_web_address($url)) {
                $errors[$element] = get_string('error:url', 'local_ltqa11y');
            }
        }
        if (!$errors && !empty($data['publish'])) {
            $doc = self::data_to_document((object) $data, (string) $data['lang']);
            foreach (statement::validate($doc) as $path => $identifier) {
                $element = self::element_of($path);
                if (!isset($errors[$element])) {
                    $errors[$element] = get_string($identifier, 'local_ltqa11y');
                }
            }
        }
        return $errors;
    }
}
