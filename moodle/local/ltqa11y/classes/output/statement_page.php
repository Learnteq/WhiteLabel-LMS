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

namespace local_ltqa11y\output;

use local_ltqa11y\local\statement;

/**
 * Renderable of the accessibility statement (US-E18-005 AK1, AK3): one heading of level 1 from the page, sections
 * with headings of level 2 and limitations with headings of level 3. All texts are escaped plain text.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class statement_page implements \renderable, \templatable {
    /** @var \stdClass Version of the statement. */
    protected \stdClass $record;

    /** @var bool Whether the version is shown as preview to an editor. */
    protected bool $preview;

    /**
     * Constructor.
     *
     * @param \stdClass $record Version of the statement.
     * @param bool $preview Whether the version is shown as preview.
     */
    public function __construct(\stdClass $record, bool $preview = false) {
        $this->record = $record;
        $this->preview = $preview;
    }

    /**
     * Escaped plain text with line breaks.
     *
     * @param string $text Text.
     * @return string
     */
    protected static function text(string $text): string {
        return nl2br(s($text), false);
    }

    /**
     * Date of the document in the form YYYY-MM-DD as localised date.
     *
     * @param string $date Date.
     * @param string $lang Language.
     * @return string
     */
    protected static function date(string $date, string $lang): string {
        if ($date === '') {
            return '';
        }
        $format = get_string_manager()->get_string('strftimedate', 'langconfig', null, $lang);
        return userdate((int) strtotime($date . ' 12:00:00'), $format, 99, false);
    }

    /**
     * Context of the template.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $doc = statement::decode($this->record);
        $lang = (string) $this->record->lang;
        $sm = get_string_manager();
        $str = fn(string $key, $a = null): string => $sm->get_string($key, 'local_ltqa11y', $a, $lang);
        $basis = $doc['legalbasis'];

        $limitations = [];
        foreach ($doc['limitations'] as $index => $limitation) {
            $limitations[] = [
                'id' => 'local-ltqa11y-limitation-' . ($index + 1),
                'title' => $limitation['title'],
                'description' => self::text($limitation['description']),
                'reason' => $str('statement:reason:' . $limitation['reason']),
                'alternative' => self::text($limitation['alternative']),
                'hasalternative' => $limitation['alternative'] !== '',
            ];
        }
        $prepared = (object) [
            'date' => self::date($doc['prepared']['date'], $lang),
            'method' => $str('method:' . $doc['prepared']['method']),
        ];
        $published = (int) $this->record->timepublished ?: (int) $this->record->timemodified;
        $reportform = $doc['feedback']['reportform'] && \local_ltqa11y\local\compat::feature_enabled();
        return [
            'lang' => $lang,
            'preview' => $this->preview,
            'previewtext' => $str('previewnotice', (int) $this->record->version),
            'intro' => $str('statement:intro:' . $basis, (object) ['entity' => s($doc['entity'])]),
            'scope' => self::text($doc['scope']),
            'conformance' => $str('statement:conformance:' . $doc['conformance'], s($doc['standard'])),
            'haslimitations' => !empty($limitations),
            'limitations' => $limitations,
            'prepared' => $str('statement:prepared', $prepared),
            'methoddetails' => self::text($doc['prepared']['methoddetails']),
            'reviewed' => $doc['prepared']['reviewed'] !== ''
                ? $str('statement:reviewed', self::date($doc['prepared']['reviewed'], $lang)) : '',
            'version' => $str('statement:version', (object) [
                'version' => (int) $this->record->version,
                'date' => userdate($published, $sm->get_string('strftimedate', 'langconfig', null, $lang), 99, false),
            ]),
            'feedbackintro' => $str('statement:feedbackintro'),
            'feedbackemail' => $doc['feedback']['email'],
            'feedbackphone' => $doc['feedback']['phone'],
            'feedbackpostaladdress' => self::text($doc['feedback']['postaladdress']),
            'responsetime' => self::text($doc['feedback']['responsetime']),
            'reportformurl' => $reportform ? (new \moodle_url('/local/ltqa11y/report.php'))->out(false) : '',
            'enforcementheading' => $str('statement:enforcementheading:' . $basis),
            'enforcementintro' => $str('statement:enforcementintro:' . $basis),
            'enforcementbody' => $doc['enforcement']['body'],
            'enforcementurl' => $doc['enforcement']['url'],
            'enforcementemail' => $doc['enforcement']['email'],
            'enforcementphone' => $doc['enforcement']['phone'],
            'enforcementpostaladdress' => self::text($doc['enforcement']['postaladdress']),
            'enforcementdetails' => self::text($doc['enforcement']['details']),
            'hasservice' => $doc['service']['description'] !== '' || $doc['service']['compliance'] !== '',
            'servicedescription' => self::text($doc['service']['description']),
            'servicecompliance' => self::text($doc['service']['compliance']),
            'marketsurveillance' => $doc['enforcement']['marketsurveillance'],
            'marketsurveillanceurl' => $doc['enforcement']['marketsurveillanceurl'],
            'marketsurveillanceaddress' => self::text($doc['enforcement']['marketsurveillanceaddress']),
            'hasformats' => $doc['formats']['easyread'] !== '' || $doc['formats']['signlanguage'] !== '',
            'easyreadurl' => $doc['formats']['easyread'],
            'signlanguageurl' => $doc['formats']['signlanguage'],
            'additional' => self::text($doc['additional']),
            'jsonurl' => (new \moodle_url('/local/ltqa11y/statement.php', ['lang' => $lang, 'format' => 'json']))->out(false),
            'str' => [
                'scopeheading' => $str('statement:scopeheading'),
                'conformanceheading' => $str('statement:conformanceheading'),
                'limitationsheading' => $str('statement:limitationsheading'),
                'nolimitations' => $str('statement:nolimitations'),
                'reasonlabel' => $str('statement:reasonlabel'),
                'alternativelabel' => $str('statement:alternativelabel'),
                'preparedheading' => $str('statement:preparedheading'),
                'feedbackheading' => $str('statement:feedbackheading'),
                'emaillabel' => $str('statement:emaillabel'),
                'phonelabel' => $str('statement:phonelabel'),
                'postallabel' => $str('statement:postallabel'),
                'responselabel' => $str('statement:responselabel'),
                'reportlink' => $str('reportbarrier'),
                'websitelabel' => $str('statement:websitelabel'),
                'additionalheading' => $str('statement:additionalheading'),
                'serviceheading' => $str('statement:serviceheading'),
                'servicecompliancelabel' => $str('statement:servicecompliancelabel'),
                'marketsurveillancelabel' => $str('statement:marketsurveillancelabel'),
                'formatsheading' => $str('statement:formatsheading'),
                'easyreadlink' => $str('statement:easyreadlink'),
                'signlanguagelink' => $str('statement:signlanguagelink'),
                'jsonlink' => $str('statement:jsonlink'),
            ],
        ];
    }
}
