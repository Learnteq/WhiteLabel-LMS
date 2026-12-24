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

namespace local_ltqteamview\tests;

use local_ltqteamview\api\relations;
use local_ltqteamview\local\compat;

/**
 * Common set-up of the tests of local_ltqteamview: a locked profile field "Line manager", the role of the
 * installation, a frozen clock, helpers for teams, courses and the feature keys.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class teamview_testcase extends \advanced_testcase {
    /** @var int Frozen start time of the tests: 1 March 2027, 12:00 UTC. */
    protected const START = 1803902400;

    /** @var string Short name of the profile field of the line manager. */
    protected const FIELD = 'linemanager';

    /** @var \core\clock|null Frozen clock. */
    protected $clock = null;

    /**
     * Reset the database, freeze the clock, create the locked profile field and act as administrator.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        $CFG->enablecompletion = 1;
        $this->setTimezone('UTC', 'UTC');
        $this->clock = $this->mock_clock_with_frozen(self::START);
        $this->setAdminUser();
        $this->create_profile_field(self::FIELD);
        set_config('managerfield', self::FIELD, 'local_ltqteamview');
        set_config('managermatch', 'username', 'local_ltqteamview');
        \cache::make('local_ltqteamview', 'hasteam')->purge();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        $this->clock = null;
        parent::tearDown();
    }

    /**
     * Custom profile field, locked unless stated otherwise.
     *
     * @param string $shortname Short name.
     * @param bool $locked Whether persons cannot change the field.
     * @return \stdClass
     */
    protected function create_profile_field(string $shortname, bool $locked = true): \stdClass {
        return $this->getDataGenerator()->create_custom_profile_field([
            'shortname' => $shortname,
            'name' => ucfirst($shortname),
            'datatype' => 'text',
            'categoryid' => 1,
            'locked' => $locked ? 1 : 0,
        ]);
    }

    /**
     * Lock or unlock fields of the account for all enabled authentication methods.
     *
     * @param string[] $fields Columns of the table user.
     * @param string $value locked or unlocked.
     * @return void
     */
    protected function lock_user_fields(array $fields, string $value = 'locked'): void {
        foreach (get_enabled_auth_plugins() as $auth) {
            foreach ($fields as $field) {
                set_config('field_lock_' . $field, $value, 'auth_' . $auth);
            }
        }
    }

    /**
     * Set the profile field of the line manager of a person.
     *
     * @param int $userid Person.
     * @param string $value Value.
     * @return void
     */
    protected function set_manager_value(int $userid, string $value): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        profile_save_custom_fields($userid, [self::FIELD => $value]);
    }

    /**
     * A line manager with members, derived from the profile field.
     *
     * @param int $size Number of members.
     * @param array $managerrecord Fields of the account of the line manager.
     * @return array Line manager and list of members.
     */
    protected function create_team(int $size, array $managerrecord = []): array {
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user($managerrecord);
        $members = [];
        for ($i = 1; $i <= $size; $i++) {
            $member = $generator->create_user(['firstname' => 'Member' . $i, 'lastname' => 'Team']);
            $this->set_manager_value((int) $member->id, $manager->username);
            relations::derive((int) $member->id);
            $members[] = $member;
        }
        return [$manager, $members];
    }

    /**
     * Assign the role of line managers by hand (as an administrator does), without component.
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return void
     */
    protected function assign_manually(int $managerid, int $userid): void {
        role_assign(relations::role_id(), $managerid, \context_user::instance($userid)->id);
    }

    /**
     * Derived and manual assignments of the role in the user context of a person.
     *
     * @param int $userid Person.
     * @param bool $derived Derived (true) or manual (false).
     * @return int[] Line managers.
     */
    protected function assignments(int $userid, bool $derived = true): array {
        global $DB;
        $ids = $DB->get_fieldset_select('role_assignments', 'userid', 'contextid = :contextid AND roleid = :roleid AND '
            . 'component = :component', ['contextid' => \context_user::instance($userid)->id, 'roleid' => relations::role_id(),
            'component' => $derived ? relations::COMPONENT : '']);
        $ids = array_map('intval', $ids);
        sort($ids);
        return $ids;
    }

    /**
     * Change an account through the API of the core with event: \core\user::update_user() where it exists (5.3),
     * user_update_user() before (feature detection, no version comparison).
     *
     * @param \stdClass $user Changed fields with id.
     * @return void
     */
    protected function update_user(\stdClass $user): void {
        global $CFG;
        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($user, false);
            return;
        }
        require_once($CFG->dirroot . '/user/lib.php');
        user_update_user($user, false);
    }

    /**
     * Switch a feature key on; keys with approval get one with the given visible fields.
     *
     * @param string $key Feature key.
     * @param string[] $fields Visible fields of the approval.
     * @return void
     */
    protected function enable(string $key, array $fields = ['completionstate', 'duedate']): void {
        $context = \context_system::instance();
        $features = \local_ltqconsole\api\features::class;
        if ($features::get_declaration($key)->requiresapproval) {
            $features::record_approval($key, $context, 'Works agreement 2026/4', 'Works council', 'BV-4', self::START, $fields);
        }
        $features::set_state($key, $context, true);
    }

    /**
     * Switch a feature key off.
     *
     * @param string $key Feature key.
     * @return void
     */
    protected function disable(string $key): void {
        \local_ltqconsole\api\features::set_state($key, \context_system::instance(), false);
    }

    /**
     * Course with completion tracking and one activity with manual completion.
     *
     * @param array $record Fields of the course.
     * @return array Course and course module.
     */
    protected function create_course_with_activity(array $record = []): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1] + $record);
        $page = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        return [$course, get_coursemodule_from_instance('page', $page->id)];
    }

    /**
     * Mark the course as completed by a person.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @return void
     */
    protected function complete_course(int $userid, int $courseid): void {
        global $CFG;
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        (new \completion_completion(['userid' => $userid, 'course' => $courseid]))->mark_complete(self::START);
    }

    /**
     * Complete the activity of a course for a person.
     *
     * @param int $userid Person.
     * @param \stdClass $course Course.
     * @param \stdClass $cm Course module.
     * @return void
     */
    protected function complete_activity(int $userid, \stdClass $course, \stdClass $cm): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $cminfo = get_fast_modinfo($course, $userid)->get_cm((int) $cm->id);
        (new \completion_info($course))->update_state($cminfo, COMPLETION_COMPLETE, $userid);
    }

    /**
     * Assert that other of every captured event of a class has only keys of its JSON schema and all required ones.
     *
     * @param \core\event\base[] $events Captured events.
     * @param string $class Event class.
     * @return void
     */
    protected function assert_other_matches_schema(array $events, string $class): void {
        $events = array_filter($events, fn($event) => $event instanceof $class);
        $this->assertNotEmpty($events, $class);
        $schema = $class::get_other_schema();
        foreach ($events as $event) {
            $keys = array_keys($event->other ?? []);
            $this->assertSame([], array_values(array_diff($keys, array_keys($schema['properties']))), "Undeclared in {$class}");
            $this->assertSame([], array_values(array_diff($schema['required'], $keys)), "Missing in {$class}");
        }
    }
}
