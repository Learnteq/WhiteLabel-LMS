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

use local_ltqa11y\event\barrier_report_updated;
use local_ltqa11y\event\barrier_reported;

/**
 * Reports of barriers (US-E18-006): creation with reference number, handling with status and answer, retention.
 *
 * The concerned page is only stored as an address of this site. Addresses of other sites are dropped, so that the
 * form can never forward to them and the list never links to them; parameters with secrets (session key, tokens) are
 * removed. A report without account (userid 0) is anonymous; contact details are optional and need the consent of the
 * person.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report {
    /** @var string Table of the reports. */
    public const TABLE = 'local_ltqa11y_report';

    /** @var string New report. */
    public const STATUS_NEW = 'new';

    /** @var string Report in progress. */
    public const STATUS_INPROGRESS = 'inprogress';

    /** @var string Barrier removed or question answered. */
    public const STATUS_RESOLVED = 'resolved';

    /** @var string Report rejected, for example because it is no barrier. */
    public const STATUS_REJECTED = 'rejected';

    /** @var string[] All states in the order of the handling. */
    public const STATES = [self::STATUS_NEW, self::STATUS_INPROGRESS, self::STATUS_RESOLVED, self::STATUS_REJECTED];

    /** @var string[] States of a completed report. */
    public const COMPLETED = [self::STATUS_RESOLVED, self::STATUS_REJECTED];

    /** @var int Largest length of a description in characters. */
    public const MAX_DESCRIPTION = 5000;

    /** @var int Largest length of an answer in characters. */
    public const MAX_RESOLUTION = 5000;

    /** @var int Default retention after the completion in seconds (two years, 05 section 9.3). */
    public const DEFAULT_RETENTION = 730 * DAYSECS;

    /** @var string Stored instead of the description after the person asked for the deletion of her data. */
    public const DESCRIPTION_REMOVED = '[removed]';

    /** @var string[] Query parameters that are removed from page addresses because they can carry secrets. */
    public const SECRET_PARAMS = ['sesskey', 'token', 'wstoken', 'key', 'secret', 'password', 'code', 'state',
        'confirm', 'data', 'ticket', 'authtoken'];

    /** @var string Characters of the reference numbers, without the confusable 0, 1, I, L and O. */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /**
     * Address of a page of this site without secret parameters, or an empty string for any other address.
     *
     * @param string $url Absolute address or path relative to the site.
     * @return string
     */
    public static function clean_page_url(string $url): string {
        global $CFG;
        $url = trim($url);
        if ($url === '' || \core_text::strlen($url) > 2000 || preg_match('/[\x00-\x1F\x7F\\\\]/', $url)) {
            return '';
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $url = $CFG->wwwroot . $url;
        }
        $wwwroot = rtrim($CFG->wwwroot, '/');
        if ($url !== $wwwroot && !str_starts_with($url, $wwwroot . '/') && !str_starts_with($url, $wwwroot . '?')) {
            return '';
        }
        if (clean_param($url, PARAM_LOCALURL) === '') {
            return '';
        }
        try {
            $moodleurl = new \moodle_url($url);
        } catch (\Throwable $e) {
            return '';
        }
        foreach (array_keys($moodleurl->params()) as $param) {
            if (in_array(strtolower($param), self::SECRET_PARAMS, true)) {
                $moodleurl->remove_params($param);
            }
        }
        $result = $moodleurl->out(false);
        return \core_text::strlen($result) <= 1333 ? $result : '';
    }

    /**
     * Page type of the concerned page: letters, digits, hyphen and underscore.
     *
     * @param string $pagetype Page type.
     * @return string
     */
    public static function clean_pagetype(string $pagetype): string {
        return \core_text::substr(clean_param($pagetype, PARAM_ALPHANUMEXT), 0, 100);
    }

    /**
     * New unique reference number, for example A11Y-7K3Q-X9MZ.
     *
     * @return string
     */
    public static function generate_reference(): string {
        global $DB;
        $max = strlen(self::ALPHABET) - 1;
        do {
            $chars = '';
            for ($i = 0; $i < 8; $i++) {
                $chars .= self::ALPHABET[random_int(0, $max)];
            }
            $reference = 'A11Y-' . substr($chars, 0, 4) . '-' . substr($chars, 4);
        } while ($DB->record_exists(self::TABLE, ['reference' => $reference]));
        return $reference;
    }

    /**
     * Store a report, trigger barrier_reported and send the confirmation and the notifications.
     *
     * @param \stdClass $data url, pagetype, description, contactname, contactemail, anonymous, lang.
     * @param int $userid Reporting account, 0 without login.
     * @return \stdClass Report.
     * @throws \invalid_parameter_exception For an empty or too long description or an invalid e-mail address.
     */
    public static function create(\stdClass $data, int $userid): \stdClass {
        global $DB;
        $description = trim(str_replace(["\r\n", "\r"], "\n", (string) ($data->description ?? '')));
        if ($description === '' || \core_text::strlen($description) > self::MAX_DESCRIPTION) {
            throw new \invalid_parameter_exception('The description must have 1 to ' . self::MAX_DESCRIPTION . ' characters.');
        }
        $email = trim((string) ($data->contactemail ?? ''));
        if ($email !== '' && (!validate_email($email) || \core_text::strlen($email) > 254)) {
            throw new \invalid_parameter_exception('Invalid e-mail address.');
        }
        $name = \core_text::substr(trim(clean_param((string) ($data->contactname ?? ''), PARAM_NOTAGS)), 0, 255);
        if (!empty($data->anonymous) || isguestuser($userid)) {
            $userid = 0;
        }
        $lang = clean_param((string) ($data->lang ?? current_language()), PARAM_LANG) ?: current_language();
        $now = compat::now();
        $record = (object) [
            'reference' => self::generate_reference(),
            'url' => self::clean_page_url((string) ($data->url ?? '')) ?: null,
            'pagetype' => self::clean_pagetype((string) ($data->pagetype ?? '')) ?: null,
            'description' => $description,
            'contactname' => $name !== '' ? $name : null,
            'contactemail' => $email !== '' ? $email : null,
            'lang' => $lang,
            'userid' => $userid,
            'status' => self::STATUS_NEW,
            'resolution' => null,
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'timeresolved' => 0,
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);
        $report = $DB->get_record(self::TABLE, ['id' => $record->id], '*', MUST_EXIST);
        barrier_reported::create_from_report($report)->trigger();
        notifier::report_received($report, spam_guard::notification_mode($report, $now));
        return $report;
    }

    /**
     * Change status and answer of a report, trigger barrier_report_updated and optionally answer the person.
     *
     * @param int $id Report.
     * @param string $status New status.
     * @param string $resolution Answer to the reporting person.
     * @param bool $notify Whether to send the status and answer to the reporting person.
     * @param int $userid Acting person.
     * @return \stdClass Report.
     * @throws \invalid_parameter_exception For an unknown status or a too long answer.
     */
    public static function update(int $id, string $status, string $resolution, bool $notify, int $userid): \stdClass {
        global $DB;
        if (!in_array($status, self::STATES, true)) {
            throw new \invalid_parameter_exception('Unknown status ' . $status . '.');
        }
        $resolution = trim(str_replace(["\r\n", "\r"], "\n", $resolution));
        if (\core_text::strlen($resolution) > self::MAX_RESOLUTION) {
            throw new \invalid_parameter_exception('The answer is too long.');
        }
        $report = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $now = compat::now();
        $completed = in_array($status, self::COMPLETED, true);
        if ($completed && !in_array($report->status, self::COMPLETED, true)) {
            $report->timeresolved = $now;
        } else if (!$completed) {
            $report->timeresolved = 0;
        }
        $report->status = $status;
        $report->resolution = $resolution !== '' ? $resolution : null;
        $report->usermodified = $userid;
        $report->timemodified = $now;
        $DB->update_record(self::TABLE, $report);
        barrier_report_updated::create_from_report($report)->trigger();
        if ($notify) {
            notifier::report_updated($report);
        }
        return $report;
    }

    /**
     * One report.
     *
     * @param int $id Report.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Reports for the list, newest first.
     *
     * @param string $status Status filter, empty for all, open for new and in progress.
     * @param int $page Page from 0.
     * @param int $perpage Reports per page.
     * @return array total and items.
     */
    public static function search(string $status, int $page, int $perpage): array {
        global $DB;
        [$where, $params] = self::filter($status);
        return [
            'total' => $DB->count_records_select(self::TABLE, $where, $params),
            'items' => array_values($DB->get_records_select(
                self::TABLE,
                $where,
                $params,
                'timecreated DESC, id DESC',
                '*',
                $page * $perpage,
                $perpage
            )),
        ];
    }

    /**
     * Condition of a status filter.
     *
     * @param string $status Status filter.
     * @return array SQL and parameters.
     */
    private static function filter(string $status): array {
        global $DB;
        if ($status === 'open') {
            [$insql, $params] = $DB->get_in_or_equal([self::STATUS_NEW, self::STATUS_INPROGRESS]);
            return ['status ' . $insql, $params];
        }
        if (in_array($status, self::STATES, true)) {
            return ['status = ?', [$status]];
        }
        return ['1 = 1', []];
    }

    /**
     * Delete reports whose retention ended (05, section 9.3): completed reports two years after the completion, reports
     * that were never completed (new or in progress, for example spam) two years after the receipt
     * (QA-Y0.1.0-003). The retention is the setting retention.
     *
     * @param int|null $now Current time, the clock when null.
     * @return int Number of deleted reports.
     */
    public static function delete_expired(?int $now = null): int {
        global $DB;
        $now = $now ?? compat::now();
        $retention = (int) get_config('local_ltqa11y', 'retention');
        if ($retention <= 0) {
            $retention = self::DEFAULT_RETENTION;
        }
        $cutoff = $now - $retention;
        [$insql, $params] = $DB->get_in_or_equal(self::COMPLETED);
        $completed = "status {$insql} AND timeresolved > 0 AND timeresolved < ?";
        $params[] = $cutoff;
        [$openinsql, $openparams] = $DB->get_in_or_equal([self::STATUS_NEW, self::STATUS_INPROGRESS]);
        $open = "status {$openinsql} AND timecreated < ?";
        $openparams[] = $cutoff;
        $count = 0;
        foreach ([[$completed, $params], [$open, $openparams]] as [$where, $whereparams]) {
            $found = $DB->count_records_select(self::TABLE, $where, $whereparams);
            if ($found) {
                $DB->delete_records_select(self::TABLE, $where, $whereparams);
                $count += $found;
            }
        }
        return $count;
    }

    /**
     * Text of the description for display: the stored text, or a note when the person had it removed.
     *
     * @param \stdClass $report Report.
     * @return string
     */
    public static function description_text(\stdClass $report): string {
        if ((string) $report->description === self::DESCRIPTION_REMOVED) {
            return get_string('descriptionremoved', 'local_ltqa11y');
        }
        return (string) $report->description;
    }

    /**
     * Remove the data of a person from her own reports (deletion request, deleted account): completed reports are
     * deleted; open reports lose the account link, the contact details and the description, which can tell the
     * assistive technology and so data on health (Art. 9 GDPR); they stay as anonymous reports with page and status
     * for the improvement of the accessibility (07, section 5; QA-Y0.1.0-003).
     *
     * @param string $where SQL condition of the own reports with named parameters.
     * @param array $params Named parameters of the condition.
     * @return void
     */
    public static function remove_own_reports(string $where, array $params): void {
        global $DB;
        [$insql, $inparams] = $DB->get_in_or_equal(self::COMPLETED, SQL_PARAMS_NAMED, 'ltqst');
        $DB->delete_records_select(self::TABLE, "({$where}) AND status {$insql}", $params + $inparams);
        $DB->execute(
            'UPDATE {' . self::TABLE . '} SET contactname = NULL, contactemail = NULL, userid = 0, description = :removed
              WHERE ' . $where,
            $params + ['removed' => self::DESCRIPTION_REMOVED]
        );
    }

    /**
     * Remove a deleted account from all reports: own reports as in remove_own_reports() and the person as last
     * editor.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function anonymise_user(int $userid): void {
        global $DB;
        self::remove_own_reports('userid = :ownerid', ['ownerid' => $userid]);
        $DB->set_field(self::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
    }
}
