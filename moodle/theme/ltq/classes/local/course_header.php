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

namespace theme_ltq\local;

/**
 * Progress and "Continue learning" in the course header (US-E03-001, OP-7.N02).
 *
 * The data come from block_ltqnext (\block_ltqnext\local\store::course()), so the header and the block show the same
 * progress and the same next activity. block_ltqnext is a soft dependency: it is detected by its classes (ADR-0012).
 * Without the block, with the block disabled, with its feature switched off in the control console or for people
 * without a learner role in the course, there is no output and the header is the one of Boost.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_header {
    /** @var string Store of block_ltqnext. */
    private const STORE = '\\block_ltqnext\\local\\store';

    /** @var string Finder of block_ltqnext with the constants of states and sources. */
    private const FINDER = '\\block_ltqnext\\local\\finder';

    /** @var string Feature switch of block_ltqnext. */
    private const COMPAT = '\\block_ltqnext\\local\\compat';

    /** @var string Hook callbacks of block_ltqnext with the feature key. */
    private const CALLBACKS = '\\block_ltqnext\\local\\hook_callbacks';

    /** @var bool|null Test override of the detection of block_ltqnext. */
    private static ?bool $available = null;

    /**
     * Override the detection of block_ltqnext in unit tests.
     *
     * @param bool|null $available True or false to force the detection, null to detect.
     * @return void
     */
    public static function override_available(?bool $available): void {
        self::$available = $available;
    }

    /**
     * Whether block_ltqnext is installed and enabled (feature detection).
     *
     * @return bool
     */
    public static function is_available(): bool {
        if (self::$available !== null) {
            return self::$available;
        }
        if (!class_exists(self::STORE) || !class_exists(self::FINDER)) {
            return false;
        }
        $enabled = \core\plugininfo\block::get_enabled_plugins();
        return is_array($enabled) && isset($enabled['ltqnext']);
    }

    /**
     * Whether the page is the course page of a course (not the site, not a single section page).
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function is_course_page(\moodle_page $page): bool {
        $course = $page->course;
        return $page->pagelayout === 'course' && !empty($course->id) && (int) $course->id !== (int) SITEID
            && $page->pagetype === 'course-view-' . $course->format;
    }

    /**
     * Whether the current person learns in the course: enrolled with an active enrolment and with completion tracked
     * (the capability the core uses for tracked people). Admins and teachers without a learner role are excluded.
     *
     * @param \context_course $context Course context.
     * @return bool
     */
    public static function is_learner(\context_course $context): bool {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        return is_enrolled($context, $USER, 'moodle/course:isincompletionreports', true);
    }

    /**
     * Context for theme_ltq/course_header on a page, null when nothing is shown.
     *
     * @param \moodle_page $page Page.
     * @return array|null
     */
    public static function export(\moodle_page $page): ?array {
        if (!self::is_course_page($page) || !self::is_available()) {
            return null;
        }
        $course = $page->course;
        $context = \context_course::instance($course->id);
        if (!self::is_learner($context)) {
            return null;
        }
        $compat = self::COMPAT;
        $callbacks = self::CALLBACKS;
        if (class_exists($compat) && class_exists($callbacks) && !$compat::feature_enabled($callbacks::FEATURE, $context)) {
            return null;
        }
        try {
            $store = self::STORE;
            $data = $store::course($course);
        } catch (\moodle_exception $e) {
            debugging('theme_ltq: the course header could not be determined: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
        $result = self::context_from_data((int) $course->id, $data);
        if ($result !== null && $result['progress'] !== null) {
            $result['progress']['cmids'] = implode(',', self::counted_cmids($course));
        }
        return $result;
    }

    /**
     * Activities that block_ltqnext counts for the progress of the current person, with the rules of
     * \block_ltqnext\local\finder::counts_for_progress() (QA-TH0.2.0-008). Empty when block_ltqnext does not
     * provide that method (feature detection); the course header then updates its progress only with a page load.
     *
     * @param \stdClass $course Course.
     * @return int[] Course module ids.
     */
    public static function counted_cmids(\stdClass $course): array {
        $finder = self::FINDER;
        if (!method_exists($finder, 'counts_for_progress')) {
            return [];
        }
        $modinfo = get_fast_modinfo($course);
        $cmids = [];
        foreach ($modinfo->get_cms() as $cm) {
            if ((int) $cm->completion === COMPLETION_TRACKING_NONE || $cm->deletioninprogress) {
                continue;
            }
            if ($finder::counts_for_progress($cm, $modinfo)) {
                $cmids[] = (int) $cm->id;
            }
        }
        return $cmids;
    }

    /**
     * Context for theme_ltq/course_header from the entries of block_ltqnext for one course.
     *
     * @param int $courseid Course id.
     * @param array $data Result of \block_ltqnext\local\store::course().
     * @return array|null
     */
    public static function context_from_data(int $courseid, array $data): ?array {
        $summary = $data['courses'][$courseid] ?? null;
        $progress = null;
        if ($summary && !empty($summary['tracking']) && (int) $summary['total'] > 0) {
            $a = (object) [
                'percent' => (int) $summary['percent'],
                'completed' => (int) $summary['completed'],
                'total' => (int) $summary['total'],
            ];
            $progress = [
                'percent' => $a->percent,
                'completed' => $a->completed,
                'total' => $a->total,
                'percenttext' => get_string('courseheader:percent', 'theme_ltq', $a->percent),
                'counttext' => get_string('courseheader:count', 'theme_ltq', $a),
            ];
        }
        $main = null;
        $item = $data['items'][0] ?? null;
        if ($item && !empty($item['url'])) {
            $finder = self::FINDER;
            $isstart = defined($finder . '::SOURCE_START') && ($item['source'] ?? '') === $finder::SOURCE_START;
            $main = [
                'url' => $item['url'],
                'name' => $item['name'],
                'buttontext' => get_string($isstart ? 'courseheader:start' : 'courseheader:continue', 'theme_ltq'),
            ];
        }
        if ($progress === null && $main === null) {
            return null;
        }
        return ['progress' => $progress, 'main' => $main];
    }
}
