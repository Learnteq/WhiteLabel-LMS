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
 * Rights of the plugin (US-E05-002 AK4).
 *
 * A template is visible for a person in a category when it is published, released for the category (directly, for
 * all categories or through a parent category with subcategories), the feature is on in the category and the person
 * holds local/ltqtemplates:use and moodle/course:create there. Publishing needs local/ltqtemplates:manage and the
 * backup capability of the core in the course.
 *
 * Releasing is separate from publishing (QA-T0.1.0-001): a release for a category needs local/ltqtemplates:manage in
 * the context of that category, a release for all categories (category id 0) needs it in the system context. A person
 * who holds the capability only in a course can save the template as a draft; a person who manages the categories
 * releases it. Every category that is added to or removed from a template needs this right, and a template with the
 * status published needs it for all of its categories.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'local_ltqtemplates';

    /** @var string Capability to create courses from templates. */
    public const CAP_USE = 'local/ltqtemplates:use';

    /** @var string Capability to publish templates and to maintain the library. */
    public const CAP_MANAGE = 'local/ltqtemplates:manage';

    /**
     * Categories in which the current person can create courses from templates, with the names of the core list.
     *
     * @return array Category id to name with path.
     */
    public static function target_categories(): array {
        $result = [];
        foreach (\core_course_category::make_categories_list('moodle/course:create') as $id => $name) {
            $context = \context_coursecat::instance((int) $id, IGNORE_MISSING);
            if (!$context || !has_capability(self::CAP_USE, $context)) {
                continue;
            }
            if (!compat::feature_enabled(self::FEATURE, $context)) {
                continue;
            }
            $result[(int) $id] = $name;
        }
        return $result;
    }

    /**
     * Released templates that the current person can use, each with the ids of its usable target categories.
     *
     * @param int $categoryid Only templates for this category, 0 for all target categories of the person.
     * @return array Template records with the extra field targets (category ids), indexed by template id.
     */
    public static function available_templates(int $categoryid = 0): array {
        $targets = self::target_categories();
        if ($categoryid) {
            $targets = array_intersect_key($targets, [$categoryid => true]);
        }
        if (!$targets) {
            return [];
        }
        $categories = \core_course_category::get_many(array_keys($targets));
        $result = [];
        foreach (repository::published() as $template) {
            $template->targets = [];
            foreach ($categories as $category) {
                if (repository::released_for($template->categories, $category)) {
                    $template->targets[] = (int) $category->id;
                }
            }
            if ($template->targets) {
                $result[(int) $template->id] = $template;
            }
        }
        return $result;
    }

    /**
     * Check that the current person can create a course from a template in a category.
     *
     * @param int $tplid Template id.
     * @param int $categoryid Category id.
     * @return \stdClass The template with its targets.
     * @throws \required_capability_exception|\moodle_exception
     */
    public static function require_use(int $tplid, int $categoryid): \stdClass {
        $context = \context_coursecat::instance($categoryid);
        if (!compat::feature_enabled(self::FEATURE, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqtemplates');
        }
        require_capability(self::CAP_USE, $context);
        require_capability('moodle/course:create', $context);
        $templates = self::available_templates($categoryid);
        if (!isset($templates[$tplid])) {
            throw new \moodle_exception('templatenotavailable', 'local_ltqtemplates');
        }
        return $templates[$tplid];
    }

    /**
     * Whether the current person can publish a course as a template.
     *
     * @param \stdClass $course Course.
     * @return bool
     */
    public static function can_publish(\stdClass $course): bool {
        if ((int) $course->id === (int) SITEID) {
            return false;
        }
        $context = \context_course::instance((int) $course->id);
        return compat::feature_enabled(self::FEATURE, $context)
            && has_capability(self::CAP_MANAGE, $context)
            && has_capability('moodle/backup:backupcourse', $context);
    }

    /**
     * Check that the current person can publish a course as a template.
     *
     * @param \stdClass $course Course.
     * @return void
     * @throws \required_capability_exception|\moodle_exception
     */
    public static function require_publish(\stdClass $course): void {
        if ((int) $course->id === (int) SITEID) {
            throw new \moodle_exception('invalidcourse', 'error');
        }
        $context = \context_course::instance((int) $course->id);
        if (!compat::feature_enabled(self::FEATURE, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqtemplates');
        }
        require_capability(self::CAP_MANAGE, $context);
        require_capability('moodle/backup:backupcourse', $context);
    }

    /**
     * Whether the current person can release templates for a category.
     *
     * @param int $categoryid Category id, 0 for all categories.
     * @return bool
     */
    public static function can_release_to(int $categoryid): bool {
        if ($categoryid === 0) {
            return has_capability(self::CAP_MANAGE, \context_system::instance());
        }
        $context = \context_coursecat::instance($categoryid, IGNORE_MISSING);
        return $context && has_capability(self::CAP_MANAGE, $context);
    }

    /**
     * Whether the current person can release templates for all of the given categories.
     *
     * @param array $categoryids Category ids, 0 for all categories.
     * @return bool
     */
    public static function can_release_all(array $categoryids): bool {
        foreach (array_unique(array_map('intval', $categoryids)) as $categoryid) {
            if (!self::can_release_to($categoryid)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Categories for which the current person can release templates, with the names of the core list; the entry 0
     * (all categories) only with the right in the system context.
     *
     * @return array Category id to name with path.
     */
    public static function releasable_categories(): array {
        $result = [];
        if (self::can_release_to(0)) {
            $result[0] = get_string('allcategories', 'local_ltqtemplates');
        }
        foreach (\core_course_category::make_categories_list(self::CAP_MANAGE) as $id => $name) {
            $result[(int) $id] = $name;
        }
        return $result;
    }

    /**
     * Check that the current person can release templates for all of the given categories.
     *
     * @param array $categoryids Category ids, 0 for all categories.
     * @return void
     * @throws \required_capability_exception For the first category without the right.
     */
    public static function require_release(array $categoryids): void {
        foreach (array_unique(array_map('intval', $categoryids)) as $categoryid) {
            if (self::can_release_to($categoryid)) {
                continue;
            }
            $context = $categoryid > 0 ? \context_coursecat::instance($categoryid, IGNORE_MISSING) : null;
            throw new \required_capability_exception(
                $context ?: \context_system::instance(),
                self::CAP_MANAGE,
                'nopermissions',
                ''
            );
        }
    }

    /**
     * Check that the current person may change, retire or delete a template at all: a template that is released for
     * categories belongs to the people responsible for every one of them, not only to the manager of its source
     * course. Categories that no longer exist do not lock the template for the administration.
     *
     * @param \stdClass $template Template.
     * @return void
     * @throws \required_capability_exception If a right is missing.
     */
    public static function require_change(\stdClass $template): void {
        if (has_capability(self::CAP_MANAGE, \context_system::instance())) {
            return;
        }
        self::require_release(array_keys(repository::categories((int) $template->id)));
    }

    /**
     * Whether the current person may change, retire or delete a template, see require_change().
     *
     * @param \stdClass $template Template.
     * @return bool
     */
    public static function can_change(\stdClass $template): bool {
        try {
            self::require_change($template);
            return true;
        } catch (\required_capability_exception $e) {
            return false;
        }
    }

    /**
     * Check a change of the category releases and of the status of a template: every added or removed category
     * needs the right to release for it, and the status published needs it for all categories of the template.
     *
     * @param array $old Category ids before the change.
     * @param array $new Category ids after the change.
     * @param string $status Status after the change.
     * @return void
     * @throws \required_capability_exception If a right is missing.
     */
    public static function require_release_change(array $old, array $new, string $status): void {
        $old = array_unique(array_map('intval', $old));
        $new = array_unique(array_map('intval', $new));
        self::require_release(array_merge(array_diff($new, $old), array_diff($old, $new)));
        if ($status === repository::PUBLISHED) {
            self::require_release($new);
        }
    }

    /**
     * Whether a change of the category releases and of the status is allowed for the current person.
     *
     * @param array $old Category ids before the change.
     * @param array $new Category ids after the change.
     * @param string $status Status after the change.
     * @return bool
     */
    public static function can_release_change(array $old, array $new, string $status): bool {
        try {
            self::require_release_change($old, $new, $status);
            return true;
        } catch (\required_capability_exception $e) {
            return false;
        }
    }

    /**
     * Options of the category selection in the template form: the categories the person can release for and the
     * current releases of the template, which the person may keep.
     *
     * @param array $current Category ids of the current releases.
     * @return array Category id to name with path.
     */
    public static function category_options(array $current): array {
        $options = self::releasable_categories();
        $missing = array_diff(array_unique(array_map('intval', $current)), array_keys($options));
        if (in_array(0, $missing, true)) {
            $options = [0 => get_string('allcategories', 'local_ltqtemplates')] + $options;
        }
        $names = $missing ? \core_course_category::make_categories_list() : [];
        foreach ($missing as $categoryid) {
            if ($categoryid > 0) {
                $options[$categoryid] = $names[$categoryid]
                    ?? get_string('unknowncategory', 'local_ltqtemplates', $categoryid);
            }
        }
        return $options;
    }

    /**
     * Whether the current person can maintain a template: with local/ltqtemplates:manage on the site, or in the course
     * the template was published from.
     *
     * @param \stdClass $template Template.
     * @return bool
     */
    public static function can_manage_template(\stdClass $template): bool {
        if (has_capability(self::CAP_MANAGE, \context_system::instance())) {
            return true;
        }
        if (empty($template->sourcecourseid)) {
            return false;
        }
        $context = \context_course::instance((int) $template->sourcecourseid, IGNORE_MISSING);
        return $context && has_capability(self::CAP_MANAGE, $context);
    }

    /**
     * Whether the current person may see the preview image of a template: persons who can use the template (released
     * for one of their target categories) or maintain it; never guests (QA-T0.1.0-005).
     *
     * @param int $tplid Template id.
     * @return bool
     */
    public static function can_view_preview(int $tplid): bool {
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        $template = repository::get($tplid, IGNORE_MISSING);
        if (!$template) {
            return false;
        }
        return self::can_manage_template($template) || isset(self::available_templates()[$tplid]);
    }

    /**
     * Check that the current person can open the library: the feature is on and the person can manage templates on
     * the site or in at least one course.
     *
     * @return void
     * @throws \required_capability_exception|\moodle_exception
     */
    public static function require_library(): void {
        $system = \context_system::instance();
        if (!compat::feature_enabled(self::FEATURE, $system)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqtemplates');
        }
        if (has_capability(self::CAP_MANAGE, $system)) {
            return;
        }
        if (!get_user_capability_course(self::CAP_MANAGE, null, true, '', '', 1)) {
            throw new \required_capability_exception($system, self::CAP_MANAGE, 'nopermissions', '');
        }
    }

    /**
     * Whether the current person can open the library.
     *
     * @return bool
     */
    public static function can_open_library(): bool {
        try {
            self::require_library();
            return true;
        } catch (\moodle_exception $e) {
            return false;
        }
    }
}
