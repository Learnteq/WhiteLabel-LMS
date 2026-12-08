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

namespace local_ltqa11y\local;

use local_ltqa11y\event\statement_published;

/**
 * Versions of the accessibility statement per language and the document format ltq-a11y-statement 1.1.0
 * (US-E18-005; 07, sections 4.10 and 10).
 *
 * Each language has at most one draft and any number of published versions. Saving changes the draft or creates it
 * as the next version; publishing turns the draft into the current version and keeps the earlier versions unchanged
 * (immutable history). The page shows the published version with the highest number.
 *
 * The document holds the information that the EU directive 2016/2102 (article 7), the implementing decision
 * (EU) 2018/1523, section 12b of the German BGG with section 7 of the BITV 2.0, and for private service providers
 * section 14 and annex 3 of the BFSG ask for: the state of compliance with the standard, the content that is not
 * accessible with the reason and alternatives, date and method of the preparation, the feedback mechanism with
 * contact, and the enforcement procedure (conciliation body). Version 1.1.0 adds optional information: for the BFSG
 * the description of the service, how it meets the accessibility requirements and the market surveillance
 * authority; for federal public bodies the pages in easy language and German sign language (section 4 BITV 2.0).
 * Documents of version 1.0.0 are read without change. The texts are plain text.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class statement {
    /** @var string Table of the versions. */
    public const TABLE = 'local_ltqa11y_statement';

    /** @var string Status of a draft. */
    public const DRAFT = 'draft';

    /** @var string Status of a published version. */
    public const PUBLISHED = 'published';

    /** @var string Name of the format. */
    public const SCHEMA_NAME = 'ltq-a11y-statement';

    /** @var string Version of the format that is written. */
    public const SCHEMA_VERSION = '1.1.0';

    /** @var string Path of the schema relative to the plugin directory. */
    public const SCHEMA_FILE = '/schema/ltq-a11y-statement-1.1.0.schema.json';

    /** @var string[] Legal bases: public bodies (BGG, BITV 2.0), private services (BFSG), other law. */
    public const LEGALBASES = ['bitv', 'bfsg', 'other'];

    /** @var string[] States of compliance as in the model statement of the implementing decision (EU) 2018/1523. */
    public const CONFORMANCE = ['full', 'partial', 'none'];

    /** @var string[] Reasons for content that is not accessible. */
    public const REASONS = ['noncompliance', 'disproportionate', 'outofscope'];

    /** @var string[] Methods of the preparation. */
    public const METHODS = ['selfassessment', 'thirdparty', 'mixed'];

    /** @var int Largest number of limitations in a document. */
    public const MAX_LIMITATIONS = 50;

    /** @var array Text fields with their largest length in characters, as path to length. */
    public const TEXTS = [
        'entity' => 255,
        'scope' => 2000,
        'standard' => 255,
        'prepared.methoddetails' => 2000,
        'feedback.email' => 254,
        'feedback.phone' => 50,
        'feedback.postaladdress' => 500,
        'feedback.responsetime' => 500,
        'enforcement.body' => 255,
        'enforcement.url' => 1333,
        'enforcement.email' => 254,
        'enforcement.phone' => 50,
        'enforcement.postaladdress' => 500,
        'enforcement.details' => 2000,
        'enforcement.marketsurveillance' => 255,
        'enforcement.marketsurveillanceurl' => 1333,
        'enforcement.marketsurveillanceaddress' => 500,
        'service.description' => 2000,
        'service.compliance' => 2000,
        'formats.easyread' => 1333,
        'formats.signlanguage' => 1333,
        'additional' => 5000,
    ];

    /** @var string[] Fields with a web address, as paths. */
    public const URLS = ['enforcement.url', 'enforcement.marketsurveillanceurl', 'formats.easyread', 'formats.signlanguage'];

    /** @var array Fields of a limitation with their largest length. */
    public const LIMITATION_TEXTS = [
        'component' => 100,
        'title' => 255,
        'description' => 2000,
        'alternative' => 2000,
    ];

    /**
     * Empty document of the current format with the defaults of the site.
     *
     * @param string $lang Language.
     * @return array
     */
    public static function new_document(string $lang): array {
        global $SITE;
        $sm = get_string_manager();
        return [
            '$schema' => self::SCHEMA_NAME . '/' . self::SCHEMA_VERSION . '/schema.json',
            'schemaVersion' => self::SCHEMA_VERSION,
            'lang' => $lang,
            'legalbasis' => 'bitv',
            'entity' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            'scope' => $sm->get_string('default:scope', 'local_ltqa11y', (new \moodle_url('/'))->out(false), $lang),
            'conformance' => 'partial',
            'standard' => $sm->get_string('default:standard', 'local_ltqa11y', null, $lang),
            'limitations' => [],
            'prepared' => [
                'date' => '',
                'method' => 'selfassessment',
                'methoddetails' => '',
                'reviewed' => '',
            ],
            'feedback' => [
                'email' => '',
                'phone' => '',
                'postaladdress' => '',
                'responsetime' => $sm->get_string('default:responsetime', 'local_ltqa11y', null, $lang),
                'reportform' => true,
            ],
            'enforcement' => [
                'body' => $sm->get_string('default:enforcementbody', 'local_ltqa11y', null, $lang),
                'url' => 'https://www.schlichtungsstelle-bgg.de',
                'email' => '',
                'phone' => '',
                'postaladdress' => '',
                'details' => $sm->get_string('default:enforcementdetails', 'local_ltqa11y', null, $lang),
                'marketsurveillance' => '',
                'marketsurveillanceurl' => '',
                'marketsurveillanceaddress' => '',
            ],
            'service' => [
                'description' => '',
                'compliance' => '',
            ],
            'formats' => [
                'easyread' => '',
                'signlanguage' => '',
            ],
            'additional' => '',
        ];
    }

    /**
     * Bring a document into the current format: unknown properties are dropped, values are cast and trimmed and
     * texts are cut to their largest length. Dates that are no valid calendar date become empty.
     *
     * @param array $doc Document, for example decoded JSON or form data.
     * @param string $lang Language.
     * @return array
     */
    public static function normalise(array $doc, string $lang): array {
        $result = self::new_document($lang);
        $result['legalbasis'] = in_array($doc['legalbasis'] ?? '', self::LEGALBASES, true) ? $doc['legalbasis'] : 'bitv';
        $result['conformance'] = in_array($doc['conformance'] ?? '', self::CONFORMANCE, true)
            ? $doc['conformance'] : 'partial';
        foreach (self::TEXTS as $path => $length) {
            $parts = explode('.', $path);
            $value = count($parts) === 1 ? ($doc[$parts[0]] ?? '') : ($doc[$parts[0]][$parts[1]] ?? '');
            $value = self::clean_text(is_scalar($value) ? (string) $value : '', $length);
            if (count($parts) === 1) {
                $result[$parts[0]] = $value;
            } else {
                $result[$parts[0]][$parts[1]] = $value;
            }
        }
        foreach (['feedback.email', 'enforcement.email'] as $path) {
            [$group, $key] = explode('.', $path);
            if ($result[$group][$key] !== '' && !validate_email($result[$group][$key])) {
                $result[$group][$key] = '';
            }
        }
        foreach (self::URLS as $path) {
            [$group, $key] = explode('.', $path);
            if ($result[$group][$key] !== '' && !self::is_web_address($result[$group][$key])) {
                $result[$group][$key] = '';
            }
        }
        $result['prepared']['method'] = in_array($doc['prepared']['method'] ?? '', self::METHODS, true)
            ? $doc['prepared']['method'] : 'selfassessment';
        foreach (['date', 'reviewed'] as $key) {
            $result['prepared'][$key] = self::clean_date((string) ($doc['prepared'][$key] ?? ''));
        }
        $result['feedback']['reportform'] = !array_key_exists('reportform', (array) ($doc['feedback'] ?? []))
            || !empty($doc['feedback']['reportform']);
        $result['limitations'] = [];
        foreach (array_slice(array_values((array) ($doc['limitations'] ?? [])), 0, self::MAX_LIMITATIONS) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $limitation = [];
            foreach (self::LIMITATION_TEXTS as $key => $length) {
                $value = $entry[$key] ?? '';
                $limitation[$key] = self::clean_text(is_scalar($value) ? (string) $value : '', $length);
            }
            $limitation['component'] = clean_param($limitation['component'], PARAM_COMPONENT);
            $limitation['reason'] = in_array($entry['reason'] ?? '', self::REASONS, true) ? $entry['reason'] : 'noncompliance';
            if ($limitation['title'] === '' && $limitation['description'] === '') {
                continue;
            }
            $result['limitations'][] = $limitation;
        }
        return $result;
    }

    /**
     * Check the mandatory information for a publication.
     *
     * @param array $doc Normalised document.
     * @return array Field path to string identifier of the error; empty when the document can be published.
     */
    public static function validate(array $doc): array {
        $errors = [];
        foreach (['entity', 'scope', 'standard'] as $key) {
            if (($doc[$key] ?? '') === '') {
                $errors[$key] = 'error:required';
            }
        }
        if (($doc['prepared']['date'] ?? '') === '') {
            $errors['prepared.date'] = 'error:required';
        }
        if (($doc['feedback']['email'] ?? '') === '') {
            $errors['feedback.email'] = 'error:feedbackemail';
        }
        if (($doc['enforcement']['body'] ?? '') === '') {
            $errors['enforcement.body'] = 'error:required';
        }
        if (
            ($doc['enforcement']['url'] ?? '') === '' && ($doc['enforcement']['email'] ?? '') === ''
                && ($doc['enforcement']['postaladdress'] ?? '') === ''
        ) {
            $errors['enforcement.url'] = 'error:enforcementcontact';
        }
        if (($doc['legalbasis'] ?? '') === 'bfsg') {
            // Section 14 with annex 3 BFSG: description of the service, how it meets the requirements, authority.
            foreach (['service.description', 'service.compliance', 'enforcement.marketsurveillance'] as $path) {
                [$group, $key] = explode('.', $path);
                if (($doc[$group][$key] ?? '') === '') {
                    $errors[$path] = 'error:required';
                }
            }
        }
        if (($doc['conformance'] ?? '') !== 'full' && empty($doc['limitations'])) {
            $errors['limitations'] = 'error:limitationsrequired';
        }
        foreach ($doc['limitations'] ?? [] as $index => $limitation) {
            if ($limitation['title'] === '' || $limitation['description'] === '') {
                $errors['limitations.' . $index] = 'error:limitationincomplete';
            }
        }
        return $errors;
    }

    /**
     * Encode a document as JSON for storage and export.
     *
     * @param array $doc Normalised document.
     * @return string
     */
    public static function encode(array $doc): string {
        return json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Decode the document of a version. Documents of another major version of the format are rejected.
     *
     * @param \stdClass $record Version.
     * @return array Normalised document.
     * @throws \moodle_exception schemaversionunsupported for another major version.
     */
    public static function decode(\stdClass $record): array {
        $doc = json_decode((string) $record->content, true);
        if (!is_array($doc)) {
            $doc = [];
        }
        $version = (string) ($doc['schemaVersion'] ?? self::SCHEMA_VERSION);
        if (strtok($version, '.') !== strtok(self::SCHEMA_VERSION, '.')) {
            throw new \moodle_exception('schemaversionunsupported', 'local_ltqa11y', '', $version);
        }
        return self::normalise($doc, (string) $record->lang);
    }

    /**
     * Published version with the highest number in a language, optionally falling back to the default language of
     * the site and then to any language.
     *
     * @param string $lang Language.
     * @param bool $fallback Whether to fall back to other languages.
     * @return \stdClass|null
     */
    public static function get_current(string $lang, bool $fallback = true): ?\stdClass {
        global $CFG, $DB;
        $candidates = [$lang];
        if ($fallback) {
            $candidates[] = $CFG->lang;
            $candidates[] = 'en';
        }
        foreach (array_unique($candidates) as $candidate) {
            $conditions = ['lang' => $candidate, 'status' => self::PUBLISHED];
            $records = $DB->get_records(self::TABLE, $conditions, 'version DESC', '*', 0, 1);
            if ($records) {
                return reset($records);
            }
        }
        if ($fallback) {
            $records = $DB->get_records(self::TABLE, ['status' => self::PUBLISHED], 'timepublished DESC, id DESC', '*', 0, 1);
            if ($records) {
                return reset($records);
            }
        }
        return null;
    }

    /**
     * Whether any published version exists.
     *
     * @return bool
     */
    public static function has_published(): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, ['status' => self::PUBLISHED]);
    }

    /**
     * Draft of a language.
     *
     * @param string $lang Language.
     * @return \stdClass|null
     */
    public static function get_draft(string $lang): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['lang' => $lang, 'status' => self::DRAFT]) ?: null;
    }

    /**
     * One version of a language.
     *
     * @param string $lang Language.
     * @param int $version Number of the version.
     * @return \stdClass|null
     */
    public static function get_version(string $lang, int $version): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['lang' => $lang, 'version' => $version]) ?: null;
    }

    /**
     * All versions of a language, newest first.
     *
     * @param string $lang Language.
     * @return \stdClass[]
     */
    public static function get_versions(string $lang): array {
        global $DB;
        return array_values($DB->get_records(self::TABLE, ['lang' => $lang], 'version DESC'));
    }

    /**
     * Document for the editor: the draft, else the current published version, else the defaults.
     *
     * @param string $lang Language.
     * @return array
     */
    public static function get_working_document(string $lang): array {
        $record = self::get_draft($lang) ?? self::get_current($lang, false);
        return $record ? self::decode($record) : self::new_document($lang);
    }

    /**
     * Save the draft of a language; without a draft the next version is created as draft.
     *
     * @param string $lang Language.
     * @param array $doc Document.
     * @param int $userid Acting person.
     * @return \stdClass Draft.
     */
    public static function save_draft(string $lang, array $doc, int $userid): \stdClass {
        global $DB;
        self::require_language($lang);
        $content = self::encode(self::normalise($doc, $lang));
        $now = compat::now();
        $transaction = $DB->start_delegated_transaction();
        $draft = self::get_draft($lang);
        if ($draft) {
            $draft->content = $content;
            $draft->usermodified = $userid;
            $draft->timemodified = $now;
            $DB->update_record(self::TABLE, $draft);
        } else {
            $max = (int) $DB->get_field_sql('SELECT MAX(version) FROM {' . self::TABLE . '} WHERE lang = ?', [$lang]);
            $draft = (object) [
                'version' => $max + 1,
                'lang' => $lang,
                'status' => self::DRAFT,
                'content' => $content,
                'usermodified' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
                'timepublished' => 0,
            ];
            $draft->id = $DB->insert_record(self::TABLE, $draft);
        }
        $transaction->allow_commit();
        return $DB->get_record(self::TABLE, ['id' => $draft->id], '*', MUST_EXIST);
    }

    /**
     * Publish the draft of a language as the new current version and trigger statement_published.
     *
     * @param string $lang Language.
     * @param int $userid Acting person.
     * @return \stdClass Published version.
     * @throws \moodle_exception nodraft without a draft, incomplete when mandatory information is missing.
     */
    public static function publish(string $lang, int $userid): \stdClass {
        global $DB;
        $draft = self::get_draft($lang);
        if (!$draft) {
            throw new \moodle_exception('nodraft', 'local_ltqa11y');
        }
        $doc = self::decode($draft);
        if (self::validate($doc)) {
            throw new \moodle_exception('incomplete', 'local_ltqa11y');
        }
        $now = compat::now();
        $draft->content = self::encode($doc);
        $draft->status = self::PUBLISHED;
        $draft->usermodified = $userid;
        $draft->timemodified = $now;
        $draft->timepublished = $now;
        $DB->update_record(self::TABLE, $draft);
        set_config('haspublished', 1, 'local_ltqa11y');
        statement_published::create_from_statement($draft)->trigger();
        return $draft;
    }

    /**
     * Discard the draft of a language.
     *
     * @param string $lang Language.
     * @return bool Whether a draft existed.
     */
    public static function discard_draft(string $lang): bool {
        global $DB;
        $draft = self::get_draft($lang);
        if (!$draft) {
            return false;
        }
        $DB->delete_records(self::TABLE, ['id' => $draft->id]);
        return true;
    }

    /**
     * Suggestion for the editor: the given document with the known limitations of the active components added,
     * without duplicates. Nothing is saved.
     *
     * @param array $doc Document.
     * @param string $lang Language.
     * @return array Document with the suggestion and the number of added entries under the key added.
     */
    public static function suggest(array $doc, string $lang): array {
        $doc = self::normalise($doc, $lang);
        $known = [];
        foreach ($doc['limitations'] as $limitation) {
            $known[$limitation['component'] . '|' . $limitation['title']] = true;
        }
        $added = 0;
        foreach (limitations::collect($lang) as $limitation) {
            $key = $limitation['component'] . '|' . $limitation['title'];
            if (!isset($known[$key]) && count($doc['limitations']) < self::MAX_LIMITATIONS) {
                $doc['limitations'][] = $limitation;
                $known[$key] = true;
                $added++;
            }
        }
        if ($doc['limitations'] && $doc['conformance'] === 'full') {
            $doc['conformance'] = 'partial';
        }
        if ($doc['prepared']['date'] === '') {
            $doc['prepared']['date'] = date('Y-m-d', compat::now());
        }
        $doc['added'] = $added;
        return $doc;
    }

    /**
     * Throw an exception for a language that is not installed.
     *
     * @param string $lang Language.
     * @return void
     * @throws \invalid_parameter_exception
     */
    public static function require_language(string $lang): void {
        if (!array_key_exists($lang, compat::languages())) {
            throw new \invalid_parameter_exception('Unknown language ' . $lang . '.');
        }
    }

    /**
     * Trim a text, normalise line breaks, remove control characters and cut it to a length.
     *
     * @param string $value Text.
     * @param int $length Largest length in characters.
     * @return string
     */
    private static function clean_text(string $value, int $length): string {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', $value) ?? '';
        return \core_text::substr(trim($value), 0, $length);
    }

    /**
     * Valid calendar date in the form YYYY-MM-DD, else an empty string.
     *
     * @param string $value Date.
     * @return string
     */
    private static function clean_date(string $value): string {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }
        return $value;
    }

    /**
     * Whether a value is an absolute http or https address.
     *
     * @param string $value Address.
     * @return bool
     */
    public static function is_web_address(string $value): bool {
        return (bool) preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $value)
            && clean_param($value, PARAM_URL) === $value;
    }
}
