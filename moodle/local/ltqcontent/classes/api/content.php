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

namespace local_ltqcontent\api;

use local_ltqcontent\event\content_retrieved;
use local_ltqcontent\local\compat;

/**
 * Reading content interface (EP-06, US-E28-003, US-E28-006).
 *
 * Course structure and plain text of the activities for integrations, with check of capability and visibility for
 * the calling person, field profile (EP-07), pagination, size limit and a log entry per call. The interface reads
 * content only: it never returns names, e-mail addresses, user ids or grades of persons.
 *
 * Other plugins call {@see get_course_structure()} and {@see get_content_text()} with their component name, so
 * that the profile of the component applies.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class content {
    /** @var string Feature key of the content interface. */
    public const FEATURE = 'local_ltqcontent:contentapi';

    /** @var int Default number of items per page (07, section 6.3). */
    public const PERPAGE_DEFAULT = 50;

    /** @var int Highest number of items per page (07, section 6.3). */
    public const PERPAGE_MAX = 500;

    /** @var int Default maximum length of a text in characters. */
    public const MAXTEXT_DEFAULT = 20000;

    /** @var int Lowest allowed maximum length of a text in characters. */
    public const MAXTEXT_MIN = 1000;

    /** @var int Highest allowed maximum length of a text in characters. */
    public const MAXTEXT_MAX = 100000;

    /** @var int Budget of text characters in one response; texts after it are shortened or left empty. */
    public const RESPONSE_TEXT_BUDGET = 2000000;

    /** @var string[] Modules whose column content holds the text content shown to learners. */
    public const CONTENT_MODULES = ['page'];

    /**
     * Course structure: course, sections and one page of activities.
     *
     * @param int $courseid Course id.
     * @param int $page Page, from 0.
     * @param int $perpage Activities per page, 1 to 500.
     * @param string $component Calling component of the PHP interface; empty for web service calls.
     * @param string $function Name of the calling function for the log.
     * @return array Keys course, sections, total, page, perpage and items.
     */
    public static function get_course_structure(
        int $courseid,
        int $page = 0,
        int $perpage = self::PERPAGE_DEFAULT,
        string $component = '',
        string $function = ''
    ): array {
        [$course, $context, $profile] = self::prepare($courseid, $page, $perpage, $component);
        $modinfo = get_fast_modinfo($course);
        [$sections, $cms] = self::visible_outline($modinfo);
        $total = count($cms);
        $pagecms = array_slice($cms, $page * $perpage, $perpage);
        $maxlength = self::max_text_length();
        $withsummary = fieldprofile::allows($profile, 'summary');

        $coursemeta = metadata::get($context);
        $coursedata = array_merge([
            'id' => (int) $course->id,
            'title' => format_string($course->fullname, true, ['context' => $context]),
            'visible' => (bool) $course->visible,
            'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'summary' => '',
            'competencies' => self::course_competencies((int) $course->id),
        ], self::meta_fields($coursemeta));
        $coursetruncated = null;
        if ($withsummary) {
            [$coursedata['summary'], $coursetruncated] = self::shorten(
                self::plain_text((string) $course->summary, (int) $course->summaryformat, $context),
                $maxlength
            );
        }

        $sectiondata = [];
        foreach ($sections as $entry) {
            $section = $entry['section'];
            $data = [
                'id' => (int) $section->id,
                'number' => (int) $section->section,
                'parent' => $entry['parent'],
                'title' => get_section_name($course, $section),
                'visible' => (bool) $section->visible,
                'summary' => '',
            ];
            $truncated = null;
            if ($withsummary) {
                [$data['summary'], $truncated] = self::shorten(
                    self::plain_text((string) $section->summary, (int) $section->summaryformat, $context),
                    $maxlength
                );
            }
            $sectiondata[] = fieldprofile::apply($profile, $data)
                + ($truncated === null ? [] : ['summarytruncated' => $truncated]);
        }

        $cmids = array_map(fn($cm) => (int) $cm->id, $pagecms);
        $metas = metadata::get_for_cms($cmids);
        $competencies = fieldprofile::allows($profile, 'competencies') ? self::module_competencies($cmids) : [];
        $items = [];
        foreach ($pagecms as $cm) {
            $items[] = fieldprofile::apply($profile, array_merge([
                'id' => (int) $cm->id,
                'section' => (int) $cm->section,
                'title' => $cm->get_formatted_name(),
                'type' => (string) $cm->modname,
                'visible' => (bool) $cm->visible,
                'url' => $cm->url ? $cm->url->out(false) : '',
                'competencies' => $competencies[(int) $cm->id] ?? [],
            ], self::meta_fields($metas[(int) $cm->id] ?? null)));
        }
        self::log($context, $function !== '' ? $function : ($component !== '' ? $component : 'php'), count($items));
        return [
            'course' => fieldprofile::apply($profile, $coursedata)
                + ($coursetruncated === null ? [] : ['summarytruncated' => $coursetruncated]),
            'sections' => $sectiondata,
            'total' => $total,
            'page' => $page,
            'perpage' => $perpage,
            'items' => $items,
        ];
    }

    /**
     * Plain text of the activities: description and, for modules with own text content such as pages, that content.
     *
     * @param int $courseid Course id.
     * @param int[] $cmids Restrict to these course modules; empty for all. Unknown or hidden ones are left out.
     * @param int $page Page, from 0.
     * @param int $perpage Activities per page, 1 to 500.
     * @param string $component Calling component of the PHP interface; empty for web service calls.
     * @param string $function Name of the calling function for the log.
     * @return array Keys total, page, perpage, maxlength and items.
     */
    public static function get_content_text(
        int $courseid,
        array $cmids = [],
        int $page = 0,
        int $perpage = self::PERPAGE_DEFAULT,
        string $component = '',
        string $function = ''
    ): array {
        global $DB;
        if (count($cmids) > self::PERPAGE_MAX) {
            throw new \invalid_parameter_exception('cmids must not list more than ' . self::PERPAGE_MAX . ' activities.');
        }
        [$course, $context, $profile] = self::prepare($courseid, $page, $perpage, $component);
        $modinfo = get_fast_modinfo($course);
        [, $cms] = self::visible_outline($modinfo);
        if ($cmids !== []) {
            $wanted = array_flip(array_map('intval', $cmids));
            $cms = array_values(array_filter($cms, fn($cm) => isset($wanted[(int) $cm->id])));
        }
        $total = count($cms);
        $pagecms = array_slice($cms, $page * $perpage, $perpage);
        $maxlength = self::max_text_length();
        $withtext = fieldprofile::allows($profile, 'text');

        $instances = [];
        if ($withtext) {
            $bymodule = [];
            foreach ($pagecms as $cm) {
                $bymodule[$cm->modname][] = (int) $cm->instance;
            }
            foreach ($bymodule as $modname => $ids) {
                $instances[$modname] = $DB->get_records_list($modname, 'id', $ids);
            }
        }
        $items = [];
        $budget = self::RESPONSE_TEXT_BUDGET;
        foreach ($pagecms as $cm) {
            $item = [
                'id' => (int) $cm->id,
                'section' => (int) $cm->section,
                'title' => $cm->get_formatted_name(),
                'type' => (string) $cm->modname,
            ];
            if ($withtext) {
                $instance = $instances[$cm->modname][(int) $cm->instance] ?? null;
                $text = ($instance && $budget > 0) ? self::instance_text($cm, $instance) : '';
                [$item['text'], $item['truncated']] = self::shorten($text, min($maxlength, $budget));
                $item['truncated'] = $item['truncated'] || ($budget <= 0 && $instance !== null);
                $budget -= \core_text::strlen($item['text']);
            }
            $items[] = fieldprofile::apply($profile, $item) + (isset($item['truncated'])
                ? ['truncated' => $item['truncated']] : []);
        }
        self::log($context, $function !== '' ? $function : ($component !== '' ? $component : 'php'), count($items));
        return [
            'total' => $total,
            'page' => $page,
            'perpage' => $perpage,
            'maxlength' => $maxlength,
            'items' => $items,
        ];
    }

    /**
     * Check the call and find course, context and profile.
     *
     * @param int $courseid Course id.
     * @param int $page Page.
     * @param int $perpage Items per page.
     * @param string $component Calling component, empty for web service calls.
     * @return array Course, course context and profile.
     * @throws \invalid_parameter_exception For invalid paging or the front page.
     * @throws \moodle_exception If the feature is off.
     */
    private static function prepare(int $courseid, int $page, int $perpage, string $component): array {
        if ($page < 0 || $perpage < 1 || $perpage > self::PERPAGE_MAX) {
            throw new \invalid_parameter_exception('page must be 0 or more, perpage between 1 and ' . self::PERPAGE_MAX . '.');
        }
        if ($courseid === (int) SITEID) {
            throw new \invalid_parameter_exception('The front page is not a course of the content interface.');
        }
        $course = get_course($courseid);
        $context = \context_course::instance($course->id);
        if (!compat::feature_enabled(self::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability('local/ltqcontent:read', $context);
        compat::require_courselib();
        $profile = $component !== '' ? fieldprofile::for_component($component) : fieldprofile::for_request();
        return [$course, $context, $profile];
    }

    /**
     * Sections and course modules that the current person can see, in the order of the course page.
     *
     * Hidden activities appear only with the capability to see hidden activities; activities whose access
     * restrictions are not met do not appear. A section delegated to an activity (a subsection) follows its parent
     * section, and its activities follow the activity of the subsection, as on the course page.
     *
     * @param \core_course\modinfo $modinfo Course information of the current person.
     * @return array List of sections (arrays with section and parent id) and list of course modules.
     */
    private static function visible_outline(\core_course\modinfo $modinfo): array {
        $sections = [];
        $cms = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if (compat::section_is_delegated($section) || !$section->uservisible) {
                continue;
            }
            $sections[] = ['section' => $section, 'parent' => 0];
            self::collect_section($modinfo, $section, $sections, $cms, 0);
        }
        return [$sections, $cms];
    }

    /**
     * Add the visible course modules of a section and, after the activity of a subsection, its section and its
     * course modules.
     *
     * @param \core_course\modinfo $modinfo Course information of the current person.
     * @param \core_course\section_info $section Section.
     * @param array $sections List of sections to extend.
     * @param array $cms List of course modules to extend.
     * @param int $depth Depth of nesting, to stop at faulty data.
     * @return void
     */
    private static function collect_section(
        \core_course\modinfo $modinfo,
        \core_course\section_info $section,
        array &$sections,
        array &$cms,
        int $depth
    ): void {
        foreach ($modinfo->get_sections()[(int) $section->section] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            if (!$cm->uservisible || !empty($cm->deletioninprogress)) {
                continue;
            }
            $cms[] = $cm;
            $delegated = $depth < 5 ? compat::delegated_section($cm) : null;
            if ($delegated !== null && $delegated->uservisible) {
                $sections[] = ['section' => $delegated, 'parent' => (int) $section->id];
                self::collect_section($modinfo, $delegated, $sections, $cms, $depth + 1);
            }
        }
    }

    /**
     * Metadata fields of a record for the response.
     *
     * @param \stdClass|null $record Stored metadata.
     * @return array
     */
    private static function meta_fields(?\stdClass $record): array {
        $values = metadata::export($record);
        unset($values['timemodified']);
        $values['timemodified'] = (int) ($record->timemodified ?? 0);
        return $values;
    }

    /**
     * Competency identifiers of a course (EP-09): id number of the competency and short name of the framework.
     *
     * @param int $courseid Course id.
     * @return array List of arrays with idnumber and framework; empty without competencies.
     */
    public static function course_competencies(int $courseid): array {
        global $DB;
        if (!compat::competencies_enabled()) {
            return [];
        }
        $sql = 'SELECT cc.id, c.idnumber, f.shortname
                  FROM {competency_coursecomp} cc
                  JOIN {competency} c ON c.id = cc.competencyid
                  JOIN {competency_framework} f ON f.id = c.competencyframeworkid
                 WHERE cc.courseid = :courseid
              ORDER BY cc.sortorder, cc.id';
        $result = [];
        foreach ($DB->get_records_sql($sql, ['courseid' => $courseid]) as $row) {
            $result[] = ['idnumber' => (string) $row->idnumber, 'framework' => (string) $row->shortname];
        }
        return $result;
    }

    /**
     * Competency identifiers of course modules (EP-09).
     *
     * @param int[] $cmids Course module ids.
     * @return array Course module id to list of arrays with idnumber and framework.
     */
    public static function module_competencies(array $cmids): array {
        global $DB;
        if ($cmids === [] || !compat::competencies_enabled()) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED);
        $sql = "SELECT mc.id, mc.cmid, c.idnumber, f.shortname
                  FROM {competency_modulecomp} mc
                  JOIN {competency} c ON c.id = mc.competencyid
                  JOIN {competency_framework} f ON f.id = c.competencyframeworkid
                 WHERE mc.cmid {$insql}
              ORDER BY mc.cmid, mc.sortorder, mc.id";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $result[(int) $row->cmid][] = ['idnumber' => (string) $row->idnumber, 'framework' => (string) $row->shortname];
        }
        return $result;
    }

    /**
     * Plain text of an activity: its description and, for modules whose column content holds the text shown to
     * learners (for example pages), that content. Links and images are left out. A description that the module
     * hides until a date (assignments with "Always show description" off) is left out until then for persons
     * who cannot manage the activity.
     *
     * @param \core_course\cm_info $cm Course module.
     * @param \stdClass $instance Record of the module instance.
     * @return string
     */
    private static function instance_text(\core_course\cm_info $cm, \stdClass $instance): string {
        $context = \context_module::instance($cm->id);
        $parts = [];
        if (isset($instance->intro) && !self::description_withheld($cm, $instance, $context)) {
            $parts[] = self::plain_text((string) $instance->intro, (int) ($instance->introformat ?? FORMAT_HTML), $context);
        }
        if (
            in_array($cm->modname, self::CONTENT_MODULES, true) && isset($instance->content)
                && property_exists($instance, 'contentformat')
        ) {
            $parts[] = self::plain_text((string) $instance->content, (int) $instance->contentformat, $context);
        }
        return trim(implode("\n\n", array_filter($parts, fn($part) => $part !== '')));
    }

    /**
     * Whether the module withholds its description from the current person at the moment. An assignment with
     * "Always show description" off shows it from the date of the opening of submissions on.
     *
     * @param \core_course\cm_info $cm Course module.
     * @param \stdClass $instance Record of the module instance.
     * @param \context $context Module context.
     * @return bool
     */
    private static function description_withheld(\core_course\cm_info $cm, \stdClass $instance, \context $context): bool {
        if (
            $cm->modname !== 'assign' || !property_exists($instance, 'alwaysshowdescription')
                || !empty($instance->alwaysshowdescription)
        ) {
            return false;
        }
        $opens = (int) ($instance->allowsubmissionsfromdate ?? 0);
        if ($opens === 0 || $opens <= compat::now()) {
            return false;
        }
        return !has_capability('moodle/course:manageactivities', $context);
    }

    /**
     * Shorten a text to a length.
     *
     * @param string $text Text.
     * @param int $length Highest length in characters.
     * @return array The text, shortened if needed, and whether it was shortened.
     */
    private static function shorten(string $text, int $length): array {
        $length = max(0, $length);
        if (\core_text::strlen($text) <= $length) {
            return [$text, false];
        }
        return [\core_text::substr($text, 0, $length), true];
    }

    /**
     * Formatted text as plain text without markup and links. Blocks and line breaks become new lines, list items
     * start with a hyphen; scripts, styles and images are left out. The letters keep their case.
     *
     * The result is plain text, not HTML: characters such as the angle brackets of the text appear unescaped, also
     * where the stored text contained them as entities. A consumer that shows it in HTML must escape it.
     *
     * @param string $text Stored text.
     * @param int $format Text format.
     * @param \context $context Context for filters.
     * @return string
     */
    public static function plain_text(string $text, int $format, \context $context): string {
        if (trim($text) === '') {
            return '';
        }
        $html = format_text($text, $format, ['context' => $context, 'para' => false]);
        $html = preg_replace('~<(script|style|template)\b[^>]*>.*?</\1>~is', '', $html);
        $html = preg_replace('~<li\b[^>]*>~i', "\n- ", $html);
        $html = preg_replace('~<br\s*/?>~i', "\n", $html);
        $html = preg_replace(
            '~</?(p|div|h[1-6]|ul|ol|li|tr|table|section|article|blockquote|pre|dl|dt|dd)\b[^>]*>~i',
            "\n",
            $html
        );
        $html = preg_replace('~</t[dh]>~i', ' ', $html);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace("\u{00A0}", ' ', $plain);
        $plain = preg_replace("/[ \t]+/u", ' ', $plain);
        $plain = preg_replace("/ *\n */", "\n", $plain);
        return trim(preg_replace("/\n{3,}/", "\n\n", $plain));
    }

    /**
     * Highest length of a text in a response.
     *
     * @return int
     */
    public static function max_text_length(): int {
        $value = (int) get_config('local_ltqcontent', 'maxtextlength');
        if ($value <= 0) {
            return self::MAXTEXT_DEFAULT;
        }
        return min(self::MAXTEXT_MAX, max(self::MAXTEXT_MIN, $value));
    }

    /**
     * Log the call with the calling person, function, service and number of items (US-E28-003, AK3).
     *
     * @param \context $context Course context.
     * @param string $function Function or component name.
     * @param int $itemcount Number of returned items.
     * @return void
     */
    private static function log(\context $context, string $function, int $itemcount): void {
        content_retrieved::create([
            'context' => $context,
            'courseid' => (int) $context->instanceid,
            'other' => [
                'function' => \core_text::substr($function, 0, 100),
                'serviceid' => compat::current_service_id(),
                'itemcount' => $itemcount,
            ],
        ])->trigger();
    }
}
