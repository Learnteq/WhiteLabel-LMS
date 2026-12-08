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

namespace local_ltqtemplates\local\starter;

use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

/**
 * Create the five starter templates with the APIs of the core (US-E05-002 AK3).
 *
 * The source courses are built with create_course(), course_update_section() and add_moduleinfo() in a hidden
 * category "Starter templates" and published with the Backup API like any other template. The source courses stay,
 * so that the administration can adapt a starter template and publish a new version. The installer is idempotent:
 * existing starter templates and source courses are kept.
 *
 * Tests and feedback activities are created without questions, because questions belong to the subject. They are
 * hidden from learners, and the description of the template tells the teaching staff to add the questions and then
 * make the activities visible.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class installer {
    /** @var string Id number of the category of the source courses. */
    public const CATEGORY_IDNUMBER = 'ltq_starter_templates';

    /** @var string Prefix of the id numbers of templates and source courses. */
    public const PREFIX = 'ltq_starter_';

    /**
     * Whether the plugin is installed for PHPUnit or Behat. These installations skip the starter templates; the tests
     * of the plugin create them on purpose.
     *
     * @return bool
     */
    public static function is_test_installation(): bool {
        return (defined('PHPUNIT_UTIL') && PHPUNIT_UTIL) || (defined('PHPUNIT_TEST') && PHPUNIT_TEST)
            || (defined('BEHAT_UTIL') && BEHAT_UTIL) || (defined('BEHAT_SITE_RUNNING') && BEHAT_SITE_RUNNING);
    }

    /**
     * Whether the creation of the starter templates after the installation is still pending.
     *
     * @return bool
     */
    public static function is_pending(): bool {
        return (bool) get_config('local_ltqtemplates', 'starterspending');
    }

    /**
     * Create the missing starter templates.
     *
     * @param string|null $lang Language of the texts, the default language of the site without one.
     * @param array|null $keys Keys to install, all without them.
     * @return array Templates indexed by key.
     */
    public static function install(?string $lang = null, ?array $keys = null): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        $lang = $lang ?? (string) ($CFG->lang ?? 'en');
        $definitions = definitions::get($lang);
        $admin = get_admin();
        $userid = $admin ? (int) $admin->id : 0;
        $result = [];
        foreach (definitions::KEYS as $key) {
            if ($keys !== null && !in_array($key, $keys, true)) {
                continue;
            }
            $idnumber = self::PREFIX . $key;
            $template = self::find_template($idnumber);
            if ($template) {
                $result[$key] = $template;
                continue;
            }
            $definition = $definitions[$key];
            $course = self::source_course($key, $definition, $lang);
            $template = publisher::store($course, (object) [
                'name' => $definition['name'],
                'description' => $definition['description'] . ' ' . definitions::empty_activities_note($lang),
                'idnumber' => $idnumber,
                'previewdecorative' => 1,
                'categoryids' => [0],
                'includesub' => 1,
                'status' => repository::PUBLISHED,
                'changelog' => '',
            ], $userid, null);
            self::add_preview((int) $template->id, $key);
            $result[$key] = $template;
        }
        if ($keys === null) {
            unset_config('starterspending', 'local_ltqtemplates');
        }
        return $result;
    }

    /**
     * Template with an id number.
     *
     * @param string $idnumber Id number.
     * @return \stdClass|null
     */
    private static function find_template(string $idnumber): ?\stdClass {
        global $DB;
        return $DB->get_record(repository::TPL, ['idnumber' => $idnumber]) ?: null;
    }

    /**
     * Hidden category of the source courses, created when missing.
     *
     * @param string $lang Language.
     * @return \core_course_category
     */
    private static function category(string $lang): \core_course_category {
        global $DB;
        $id = $DB->get_field('course_categories', 'id', ['idnumber' => self::CATEGORY_IDNUMBER]);
        if ($id) {
            return \core_course_category::get((int) $id, MUST_EXIST, true);
        }
        $name = str_starts_with($lang, 'de') ? 'Startvorlagen' : 'Starter templates';
        $description = str_starts_with($lang, 'de')
            ? 'Quellkurse der Startvorlagen. Ändern Sie einen Kurs und veröffentlichen Sie ihn als neue Version der Vorlage.'
            : 'Source courses of the starter templates. Change a course and publish it as a new version of the template.';
        return \core_course_category::create([
            'name' => $name,
            'idnumber' => self::CATEGORY_IDNUMBER,
            'description' => $description,
            'descriptionformat' => FORMAT_PLAIN,
            'visible' => 0,
        ]);
    }

    /**
     * Source course of a starter template, built when missing.
     *
     * @param string $key Key of the starter template.
     * @param array $definition Definition.
     * @param string $lang Language.
     * @return \stdClass Course record.
     */
    public static function source_course(string $key, array $definition, string $lang): \stdClass {
        global $DB;
        $idnumber = self::PREFIX . $key;
        if ($existing = $DB->get_record('course', ['idnumber' => $idnumber])) {
            return $existing;
        }
        $category = self::category($lang);
        $shortname = 'ltq-starter-' . $key;
        $i = 1;
        while ($DB->record_exists('course', ['shortname' => $shortname])) {
            $i++;
            $shortname = 'ltq-starter-' . $key . '-' . $i;
        }
        $sections = $definition['sections'];
        $course = create_course((object) [
            'fullname' => $definition['name'],
            'shortname' => $shortname,
            'idnumber' => $idnumber,
            'category' => $category->id,
            'summary' => $definition['summary'],
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => count($sections) - 1,
            'enablecompletion' => 1,
            'showcompletionconditions' => 1,
            'visible' => 0,
            'startdate' => usergetmidnight(time()),
        ]);
        self::add_course_image((int) $course->id, $key);

        foreach ($sections as $number => [$name, $summary, $activities]) {
            if ($number > 0) {
                $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $number], '*', MUST_EXIST);
                course_update_section($course, $section, [
                    'name' => $name,
                    'summary' => $summary,
                    'summaryformat' => FORMAT_HTML,
                ]);
            }
            foreach ($activities as $activity) {
                self::add_activity($course, $number, $activity);
            }
        }
        rebuild_course_cache((int) $course->id, true);
        return get_course((int) $course->id);
    }

    /**
     * Add an activity with the module API of the core.
     *
     * @param \stdClass $course Course.
     * @param int $section Section number.
     * @param array $activity Definition [type, name, intro, completion, extra].
     * @return int Course module id.
     */
    private static function add_activity(\stdClass $course, int $section, array $activity): int {
        global $CFG, $DB;
        [$type, $name, $intro, $completion, $extra] = $activity;
        $moduleinfo = (object) [
            'modulename' => $type,
            'module' => (int) $DB->get_field('modules', 'id', ['name' => $type], MUST_EXIST),
            'course' => $course->id,
            'section' => $section,
            // Tests and feedback activities have no questions yet: hidden from learners (QA-T0.1.0-003).
            'visible' => in_array($type, definitions::EMPTY_TYPES, true) ? 0 : 1,
            'visibleoncoursepage' => 1,
            'cmidnumber' => '',
            'groupmode' => 0,
            'groupingid' => 0,
            'availability' => null,
            'name' => $name,
            'intro' => $intro,
            'introformat' => FORMAT_HTML,
            'showdescription' => 0,
            'completion' => $completion === 'manual' ? COMPLETION_TRACKING_MANUAL : COMPLETION_TRACKING_AUTOMATIC,
            'completionview' => $completion === 'view' ? 1 : 0,
            'completionexpected' => 0,
            'completionpassgrade' => 0,
            'conditiongradegroup' => [],
            'conditionfieldgroup' => [],
            'conditioncompletiongroup' => [],
        ];
        foreach (self::module_defaults($type, $completion, $extra) as $field => $value) {
            $moduleinfo->$field = $value;
        }
        require_once($CFG->dirroot . '/course/modlib.php');
        return (int) add_moduleinfo($moduleinfo, $course)->coursemodule;
    }

    /**
     * Settings of a module type, as the settings form of the module would send them.
     *
     * @param string $type Module type.
     * @param string $completion Completion rule.
     * @param mixed $extra Page content, poll options or pass mark.
     * @return array
     */
    private static function module_defaults(string $type, string $completion, mixed $extra): array {
        global $CFG;
        require_once($CFG->libdir . '/resourcelib.php');
        switch ($type) {
            case 'page':
                return [
                    'content' => (string) $extra,
                    'contentformat' => FORMAT_HTML,
                    'display' => RESOURCELIB_DISPLAY_AUTO,
                    'printintro' => 0,
                    'printlastmodified' => 0,
                ];
            case 'forum':
                require_once($CFG->dirroot . '/mod/forum/lib.php');
                return [
                    'type' => 'general',
                    'assessed' => 0,
                    'scale' => 0,
                    'forcesubscribe' => FORUM_CHOOSESUBSCRIBE,
                    'grade_forum' => 0,
                ];
            case 'assign':
                return [
                    'alwaysshowdescription' => 1,
                    'submissiondrafts' => 0,
                    'requiresubmissionstatement' => 0,
                    'sendnotifications' => 0,
                    'sendstudentnotifications' => 1,
                    'sendlatenotifications' => 0,
                    'duedate' => 0,
                    'allowsubmissionsfromdate' => 0,
                    'grade' => 100,
                    'cutoffdate' => 0,
                    'gradingduedate' => 0,
                    'teamsubmission' => 0,
                    'requireallteammemberssubmit' => 0,
                    'teamsubmissiongroupingid' => 0,
                    'blindmarking' => 0,
                    'attemptreopenmethod' => 'untilpass',
                    'maxattempts' => 1,
                    'markingworkflow' => 0,
                    'markingallocation' => 0,
                    'markercount' => 0,
                    'optionalmarkercount' => 0,
                    'multimarkmethod' => null,
                    'multimarkrounding' => null,
                    'markinganonymous' => 0,
                    'activityformat' => 0,
                    'timelimit' => 0,
                    'submissionattachments' => 0,
                    'completionsubmit' => $completion === 'submit' ? 1 : 0,
                    'assignsubmission_onlinetext_enabled' => 1,
                    'assignsubmission_onlinetext_wordlimit' => 0,
                    'assignsubmission_onlinetext_wordlimit_enabled' => 0,
                    'assignsubmission_file_enabled' => 1,
                    'assignsubmission_file_maxfiles' => 5,
                    'assignsubmission_file_maxsizebytes' => 0,
                    'assignsubmission_file_filetypes' => '',
                    'assignfeedback_comments_enabled' => 1,
                    'assignfeedback_comments_commentinline' => 0,
                ];
            case 'quiz':
                return self::quiz_defaults($completion, $extra);
            case 'choice':
                return [
                    'option' => (array) $extra,
                    // Horizontal: the label text separates the radio buttons, so the targets keep enough space (WCAG 2.5.8).
                    'display' => 0,
                    'allowupdate' => 1,
                    'showresults' => 0,
                    'publish' => 0,
                    'showunanswered' => 0,
                    'includeinactive' => 0,
                    'allowmultiple' => 0,
                    'limitanswers' => 0,
                    'showpreview' => 0,
                    'showavailable' => 0,
                    'timeopen' => 0,
                    'timeclose' => 0,
                    'completionsubmit' => $completion === 'submit' ? 1 : 0,
                ];
            case 'feedback':
                return [
                    'anonymous' => 1,
                    'email_notification' => 0,
                    'multiple_submit' => 0,
                    'autonumbering' => 1,
                    'site_after_submit' => '',
                    'page_after_submit' => '',
                    'page_after_submitformat' => FORMAT_HTML,
                    'page_after_submit_editor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => false],
                    'publish_stats' => 0,
                    'timeopen' => 0,
                    'timeclose' => 0,
                    'completionsubmit' => $completion === 'submit' ? 1 : 0,
                ];
        }
        throw new \coding_exception('Unknown module type ' . $type);
    }

    /**
     * Settings of a quiz: deferred feedback, unlimited attempts, review after the attempt; a pass mark for tests that
     * prove the completion of a mandatory training.
     *
     * @param string $completion Completion rule.
     * @param mixed $extra Pass mark in percent or null.
     * @return array
     */
    private static function quiz_defaults(string $completion, mixed $extra): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $settings = [
            'timeopen' => 0,
            'timeclose' => 0,
            'preferredbehaviour' => 'deferredfeedback',
            'attempts' => 0,
            'attemptonlast' => 0,
            'grademethod' => QUIZ_GRADEHIGHEST,
            'decimalpoints' => 2,
            'questiondecimalpoints' => -1,
            'questionsperpage' => 1,
            'shuffleanswers' => 1,
            'sumgrades' => 0,
            'grade' => 100,
            'timelimit' => 0,
            'overduehandling' => 'autosubmit',
            'graceperiod' => 0,
            'quizpassword' => '',
            'subnet' => '',
            'browsersecurity' => '-',
            'delay1' => 0,
            'delay2' => 0,
            'showuserpicture' => 0,
            'showblocks' => 0,
            'navmethod' => QUIZ_NAVMETHOD_FREE,
            'canredoquestions' => 0,
            'completionattemptsexhausted' => 0,
            'completionminattempts' => 0,
        ];
        foreach (
            ['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback', 'rightanswer',
                'overallfeedback'] as $option
        ) {
            foreach (['during', 'immediately', 'open', 'closed'] as $when) {
                $settings[$option . $when] = ($when === 'during' && $option === 'overallfeedback') ? 0 : 1;
            }
        }
        if ($completion === 'pass') {
            $settings['gradepass'] = (float) $extra;
            $settings['completionusegrade'] = 1;
            $settings['completionpassgrade'] = 1;
        }
        return $settings;
    }

    /**
     * Decorative course image of a starter template (US-E05-001 AK2: the course image is copied into new courses).
     *
     * @param int $courseid Course id.
     * @param string $key Key of the starter template.
     * @return void
     */
    private static function add_course_image(int $courseid, string $key): void {
        global $CFG;
        $path = $CFG->dirroot . '/local/ltqtemplates/pix/starter/' . $key . '.png';
        if (!is_readable($path)) {
            return;
        }
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_course::instance($courseid)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $key . '.png',
        ], $path);
    }

    /**
     * Decorative preview image of a starter template.
     *
     * @param int $tplid Template id.
     * @param string $key Key of the starter template.
     * @return void
     */
    private static function add_preview(int $tplid, string $key): void {
        global $CFG;
        $path = $CFG->dirroot . '/local/ltqtemplates/pix/starter/' . $key . '.png';
        if (!is_readable($path)) {
            return;
        }
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $fs->delete_area_files($contextid, repository::COMPONENT, repository::AREA_PREVIEW, $tplid);
        $fs->create_file_from_pathname([
            'contextid' => $contextid,
            'component' => repository::COMPONENT,
            'filearea' => repository::AREA_PREVIEW,
            'itemid' => $tplid,
            'filepath' => '/',
            'filename' => $key . '.png',
        ], $path);
    }
}
