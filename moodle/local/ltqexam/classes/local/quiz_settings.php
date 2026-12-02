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

namespace local_ltqexam\local;

/**
 * Exam mode settings of quizzes (table local_ltqexam_quiz).
 *
 * A quiz is in exam mode when its row is enabled and the feature key of the plugin is on in its course. The settings
 * are removed with the course module (observer) and by the cleanup task for modules removed together with a course.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quiz_settings {
    /** @var string Table of the settings. */
    public const TABLE = 'local_ltqexam_quiz';

    /** @var int Default interval of the automatic saving in seconds (US-E06-016 AK1). */
    public const DEFAULT_SAVEINTERVAL = 60;

    /** @var int[] Offered intervals of the automatic saving in seconds. */
    public const SAVEINTERVALS = [15, 30, 60, 120];

    /** @var int Default minutes after the end of the attempt during which the session is kept (US-E06-016 AK2). */
    public const DEFAULT_EXTENSIONMIN = 10;

    /** @var int Longest protection after the end of the attempt in minutes (US-E06-016 AK2: end plus 10 minutes). */
    public const MAX_EXTENSIONMIN = 10;

    /** @var int[] Offered minutes after the end of the attempt, at most MAX_EXTENSIONMIN. */
    public const EXTENSIONMINS = [5, 10];

    /**
     * Settings of a quiz, null if never saved.
     *
     * @param int $cmid Course module id.
     * @return \stdClass|null
     */
    public static function get(int $cmid): ?\stdClass {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['cmid' => $cmid]);
        return $record ?: null;
    }

    /**
     * Settings of a quiz in exam mode, null if the exam mode is off for the quiz or the feature is off in its course.
     *
     * @param \cm_info|\stdClass $cm Course module of the quiz.
     * @return \stdClass|null
     */
    public static function get_active($cm): ?\stdClass {
        if (empty($cm->id) || ($cm->modname ?? 'quiz') !== 'quiz') {
            return null;
        }
        $settings = self::get((int) $cm->id);
        if (!$settings || empty($settings->enabled)) {
            return null;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE, \context_course::instance((int) $cm->course))) {
            return null;
        }
        return $settings;
    }

    /**
     * Minutes of the protection after the end of the attempt, limited to MAX_EXTENSIONMIN also for older or restored
     * values.
     *
     * @param \stdClass $settings Exam settings of a quiz.
     * @return int
     */
    public static function extension_minutes(\stdClass $settings): int {
        return max(0, min(self::MAX_EXTENSIONMIN, (int) ($settings->extensionmin ?? self::DEFAULT_EXTENSIONMIN)));
    }

    /**
     * Save the settings of a quiz.
     *
     * @param int $cmid Course module id.
     * @param bool $enabled Exam mode on.
     * @param int $saveinterval Interval of the automatic saving in seconds.
     * @param int $extensionmin Minutes after the end of the attempt.
     * @return \stdClass The saved record.
     * @throws \invalid_parameter_exception For values that are not offered.
     */
    public static function save(int $cmid, bool $enabled, int $saveinterval, int $extensionmin): \stdClass {
        global $DB, $USER;
        if (!in_array($saveinterval, self::SAVEINTERVALS, true)) {
            throw new \invalid_parameter_exception('Unknown save interval.');
        }
        if (!in_array($extensionmin, self::EXTENSIONMINS, true)) {
            throw new \invalid_parameter_exception('Unknown number of minutes.');
        }
        $now = compat::now();
        $record = self::get($cmid);
        if ($record) {
            $record->enabled = (int) $enabled;
            $record->saveinterval = $saveinterval;
            $record->extensionmin = $extensionmin;
            $record->usermodified = (int) $USER->id;
            $record->timemodified = $now;
            $DB->update_record(self::TABLE, $record);
            return $record;
        }
        $record = (object) [
            'cmid' => $cmid,
            'enabled' => (int) $enabled,
            'saveinterval' => $saveinterval,
            'extensionmin' => $extensionmin,
            'usermodified' => (int) $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);
        return $record;
    }

    /**
     * Remove the settings of a quiz.
     *
     * @param int $cmid Course module id.
     * @return void
     */
    public static function delete(int $cmid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['cmid' => $cmid]);
    }

    /**
     * Remove the settings and the log entries of the removed attempts when a quiz is deleted.
     *
     * @param \core\event\course_module_deleted $event Event.
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        if (($event->other['modulename'] ?? '') === 'quiz') {
            self::delete((int) $event->objectid);
            log::delete_orphans();
        }
    }

    /**
     * Remove settings of course modules that no longer exist, for example after the deletion of a course.
     *
     * @return int Number of removed rows.
     */
    public static function delete_orphans(): int {
        global $DB;
        $select = 'cmid NOT IN (SELECT id FROM {course_modules})';
        $count = $DB->count_records_select(self::TABLE, $select);
        if ($count) {
            $DB->delete_records_select(self::TABLE, $select);
        }
        return $count;
    }
}
