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

namespace local_ltqfeedback\local;

/**
 * Feature detection for differences between Moodle versions (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes and methods instead. Unit
 * tests can override single results.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var array|null Overrides for unit tests, indexed by feature name. */
    private static ?array $overrides = null;

    /**
     * Override detected features in unit tests.
     *
     * @param array|null $overrides Feature name to result, null to reset.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function override_for_testing(?array $overrides): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('compat::override_for_testing() is only available in unit tests.');
        }
        self::$overrides = $overrides;
    }

    /**
     * Whether a test override exists for a feature.
     *
     * @param string $feature Feature name.
     * @return bool
     */
    private static function has_override(string $feature): bool {
        return self::$overrides !== null && array_key_exists($feature, self::$overrides);
    }

    /**
     * Whether a feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * feature is then off.
     *
     * @param string $feature Feature key.
     * @param \context|null $context Context, the instance level without one.
     * @return bool
     */
    public static function feature_enabled(string $feature, ?\context $context = null): bool {
        if (self::has_override('feature:' . $feature)) {
            return (bool) self::$overrides['feature:' . $feature];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature, $context);
    }

    /**
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Add a link to the user menu. From 5.3 the hook takes menu item objects (add_menu_item()) and deprecates
     * add_navitem(); 5.1 and 5.2 only take a record with the item type link.
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @param \moodle_url $url Target of the link.
     * @param string $title Text of the link.
     * @return void
     */
    public static function add_user_menu_link(\core_user\hook\extend_user_menu $hook, \moodle_url $url, string $title): void {
        $useitems = self::has_override('usermenuitems')
            ? (bool) self::$overrides['usermenuitems']
            : method_exists($hook, 'add_menu_item') && class_exists('\\core_user\\output\\user_action_menu\\link');
        if ($useitems) {
            $hook->add_menu_item(new \core_user\output\user_action_menu\link($url, $title));
            return;
        }
        $item = new \stdClass();
        $item->itemtype = 'link';
        $item->url = $url;
        $item->title = $title;
        $item->titleidentifier = 'myfeedback,local_ltqfeedback';
        $hook->add_navitem($item);
    }

    /**
     * Items of the user menu that callbacks added to the hook: get_menu_items() from 5.3, get_navitems() before.
     * Used by the tests.
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @return array Links with url and title.
     */
    public static function user_menu_links(\core_user\hook\extend_user_menu $hook): array {
        global $PAGE;
        $result = [];
        if (method_exists($hook, 'get_menu_items')) {
            foreach ($hook->get_menu_items() as $item) {
                if ($item instanceof \core_user\output\user_action_menu\link) {
                    $data = $item->export_for_template($PAGE->get_renderer('core'));
                    $result[] = ['url' => (string) $data['url'], 'title' => (string) $data['title']];
                }
            }
            return $result;
        }
        foreach ($hook->get_navitems() as $item) {
            if (($item->itemtype ?? '') === 'link') {
                $result[] = ['url' => (string) $item->url, 'title' => (string) $item->title];
            }
        }
        return $result;
    }

    /**
     * Delete a course module. From 5.2 the core offers the course format action cmactions::delete and deprecates
     * course_delete_module(); 5.1 only has the function. Used by the tests.
     *
     * @param int $cmid Course module id.
     * @return void
     */
    public static function delete_module(int $cmid): void {
        global $CFG, $DB;
        $class = '\\core_courseformat\\local\\cmactions';
        if (class_exists($class) && method_exists($class, 'delete')) {
            $courseid = (int) $DB->get_field('course_modules', 'course', ['id' => $cmid], MUST_EXIST);
            \core_courseformat\formatactions::cm($courseid)->delete($cmid);
            return;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        course_delete_module($cmid);
    }
}
