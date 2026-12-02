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

namespace local_ltqtemplates\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var int Number of templates offered directly in the hint of the course form. */
    public const HINT_LIMIT = 5;

    /**
     * Declare the feature key in the control console (ADR-0013). On by default, switchable per category and course.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            access::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_templates',
            description: 'feature_templates_desc',
            datacounter: [self::class, 'count_templates'],
        );
    }

    /**
     * Number of templates in a context, for the confirmation dialogue of the console: all templates of the site,
     * the templates released directly for a category, or the templates published from a course.
     *
     * @param \context $context System, category or course context.
     * @return int
     */
    public static function count_templates(\context $context): int {
        global $DB;
        if ($context->contextlevel == CONTEXT_COURSECAT) {
            return $DB->count_records(repository::CAT, ['categoryid' => $context->instanceid]);
        }
        if ($context->contextlevel == CONTEXT_COURSE) {
            return $DB->count_records(repository::TPL, ['sourcecourseid' => $context->instanceid]);
        }
        return $DB->count_records(repository::TPL);
    }

    /**
     * Show a hint with the released templates at the top of the form "Add a new course" (US-E05-001 AK1). The form
     * stays unchanged for existing courses, without templates and when the feature is off (AK4).
     *
     * @param \core_course\hook\after_form_definition $hook Hook.
     * @return void
     */
    public static function after_course_form_definition(\core_course\hook\after_form_definition $hook): void {
        global $OUTPUT;
        try {
            $context = $hook->formwrapper->get_context();
            if ($context->contextlevel != CONTEXT_COURSECAT || !$hook->mform->elementExists('fullname')) {
                return;
            }
            $categoryid = (int) $context->instanceid;
            if (!compat::feature_enabled(access::FEATURE, $context) || !has_capability(access::CAP_USE, $context)) {
                return;
            }
            $templates = access::available_templates($categoryid);
            if (!$templates) {
                return;
            }
            $links = [];
            foreach (array_slice($templates, 0, self::HINT_LIMIT) as $template) {
                $links[] = [
                    'name' => format_string($template->name, true, ['context' => \context_system::instance()]),
                    'url' => (new \moodle_url('/local/ltqtemplates/create.php', [
                        'category' => $categoryid,
                        'template' => $template->id,
                    ]))->out(false),
                ];
            }
            $html = $OUTPUT->render_from_template('local_ltqtemplates/hint', [
                'links' => $links,
                'more' => count($templates) > self::HINT_LIMIT,
                'allurl' => (new \moodle_url('/local/ltqtemplates/create.php', ['category' => $categoryid]))->out(false),
            ]);
            $element = $hook->mform->createElement('html', $html);
            $hook->mform->insertElementBefore($element, 'fullname');
        } catch (\Throwable $e) {
            debugging('local_ltqtemplates: hint failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
