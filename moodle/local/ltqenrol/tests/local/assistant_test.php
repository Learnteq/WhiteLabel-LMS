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

namespace local_ltqenrol\local;

use local_ltqenrol\tests\enrol_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/enrol_testcase.php');

/**
 * Tests of the enrolment assistant (US-E16-005).
 *
 * @package    local_ltqenrol
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(assistant::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class assistant_test extends enrol_testcase {
    /**
     * The assistant offers the enrolment plugins that are enabled on the site and that the person may configure.
     */
    public function test_methods(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');

        $this->setAdminUser();
        $this->assertSame(assistant::METHODS, array_keys(assistant::methods($course)));

        set_config('enrol_plugins_enabled', 'manual,guest,self,cohort');
        $this->assertSame(['self', 'guest', 'cohort'], array_keys(assistant::methods($course)));

        $this->setUser($student);
        $this->assertSame([], assistant::methods($course));
    }

    /**
     * A person without the config capability of an enrolment plugin does not get its section, and data sent for it
     * changes nothing.
     */
    public function test_methods_need_the_capability_of_the_plugin(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        assign_capability('enrol/self:config', CAP_PROHIBIT, $this->role('editingteacher'), $context->id, true);
        $before = $this->instances($course, 'self');

        $this->setUser($teacher);
        $this->assertArrayNotHasKey('self', assistant::methods($course));
        $data = $this->data($course, ['selfenabled' => 1, 'selfkey' => 'secret', 'selfrole' => $this->role('student')]);
        $this->assertNotContains('selfon', assistant::apply($course, (object) $data));
        $this->assertEquals($before, $this->instances($course, 'self'));
    }

    /**
     * Self enrolment with a key becomes an enabled instance of enrol_self, visible to the core as such (AK1).
     */
    public function test_self_enrolment_is_created(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $DB->delete_records('enrol', ['courseid' => $course->id, 'enrol' => 'self']);
        $this->setAdminUser();

        $changes = $this->save($course, ['selfenabled' => 1, 'selfkey' => 'secret', 'selfrole' => $this->role('student')]);

        $this->assertSame(['selfon'], $changes);
        $instances = $this->instances($course, 'self');
        $this->assertCount(1, $instances);
        $this->assertEquals(ENROL_INSTANCE_ENABLED, $instances[0]->status);
        $this->assertSame('secret', $instances[0]->password);
        $this->assertEquals($this->role('student'), $instances[0]->roleid);
        $this->assertArrayHasKey($instances[0]->id, enrol_get_instances($course->id, true));
        $this->assertSame(1, assistant::current($course)['selfenabled']);
        $this->assertSame('secret', assistant::current($course)['selfkey']);
    }

    /**
     * An existing instance is switched on, changed and switched off; no second instance appears and saving the same
     * state again changes nothing.
     */
    public function test_self_enrolment_is_updated(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $DB->delete_records('enrol', ['courseid' => $course->id, 'enrol' => 'self']);
        $plugin = enrol_get_plugin('self');
        $id = $plugin->add_instance($course, ['status' => ENROL_INSTANCE_DISABLED] + $plugin->get_instance_defaults());
        $this->setAdminUser();
        $student = $this->role('student');

        $on = ['selfenabled' => 1, 'selfkey' => 'secret', 'selfrole' => $student];
        $this->assertSame(['selfon'], $this->save($course, $on));
        $this->assertSame([], $this->save($course, $on));
        $this->assertSame(['selfupdated'], $this->save($course, ['selfkey' => 'other'] + $on));
        $this->assertSame(['selfoff'], $this->save($course, ['selfenabled' => 0, 'selfkey' => '']));

        $instances = $this->instances($course, 'self');
        $this->assertCount(1, $instances);
        $this->assertEquals($id, $instances[0]->id);
        $this->assertEquals(ENROL_INSTANCE_DISABLED, $instances[0]->status);
        $this->assertSame('other', $instances[0]->password);
    }

    /**
     * A person enrols with the key the assistant has set.
     */
    public function test_self_enrolment_works_with_the_key(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $this->setAdminUser();
        $this->save($course, ['selfenabled' => 1, 'selfkey' => 'secret', 'selfrole' => $this->role('student')]);

        $instance = assistant::first_instance($course, 'self');
        $this->setUser($user);
        enrol_get_plugin('self')->enrol_self($instance, (object) ['enrolpassword' => 'secret']);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user, '', true));
    }

    /**
     * Guest access is switched on with a key and off again.
     */
    public function test_guest_access(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();

        $this->assertSame(['gueston'], $this->save($course, ['guestenabled' => 1, 'guestkey' => 'visitor']));
        $instances = $this->instances($course, 'guest');
        $this->assertCount(1, $instances);
        $this->assertEquals(ENROL_INSTANCE_ENABLED, $instances[0]->status);
        $this->assertSame('visitor', $instances[0]->password);

        $this->assertSame(['guestupdated'], $this->save($course, ['guestenabled' => 1, 'guestkey' => '']));
        $this->assertSame(['guestoff'], $this->save($course, ['guestenabled' => 0]));
        $this->assertEquals(ENROL_INSTANCE_DISABLED, $this->instances($course, 'guest')[0]->status);
        $this->assertCount(1, $this->instances($course, 'guest'));
    }

    /**
     * A cohort sync enrols the members of the cohort at once and later members without delay (AK2).
     */
    public function test_cohort_sync(): void {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $cohort = $generator->create_cohort();
        $first = $generator->create_user();
        $second = $generator->create_user();
        cohort_add_member($cohort->id, $first->id);
        $this->setAdminUser();

        $changes = $this->save($course, ['cohortid' => $cohort->id, 'cohortrole' => $this->role('student')]);

        $this->assertSame(['cohortadded'], $changes);
        $instances = $this->instances($course, 'cohort');
        $this->assertCount(1, $instances);
        $this->assertEquals($cohort->id, $instances[0]->customint1);
        $this->assertEquals($this->role('student'), $instances[0]->roleid);
        $this->assertTrue(is_enrolled($context, $first, '', true));
        $this->assertFalse(is_enrolled($context, $second, '', true));

        cohort_add_member($cohort->id, $second->id);
        $this->assertTrue(is_enrolled($context, $second, '', true));
    }

    /**
     * The rules of enrol_cohort apply: no second sync of the same cohort with the same role, no unknown cohort.
     */
    public function test_cohort_sync_is_validated(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $cohort = $generator->create_cohort();
        $this->setAdminUser();
        $data = ['cohortid' => $cohort->id, 'cohortrole' => $this->role('student')];
        $this->save($course, $data);

        $errors = assistant::validate($course, $this->data($course, $data));
        $this->assertSame(get_string('instanceexists', 'enrol_cohort'), $errors['cohortid']);

        $errors = assistant::validate($course, $this->data($course, ['cohortid' => $cohort->id + 1000] + $data));
        $this->assertArrayHasKey('cohortid', $errors);

        $errors = assistant::validate($course, $this->data($course, ['cohortid' => $cohort->id, 'cohortrole' => -1]));
        $this->assertArrayHasKey('cohortrole', $errors);
    }

    /**
     * A course meta link enrols the participants of the linked course.
     */
    public function test_meta_link(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $source = $generator->create_course();
        $student = $generator->create_and_enrol($source, 'student');
        $this->setAdminUser();

        $this->assertSame(['metaadded'], $this->save($course, ['metacourse' => $source->id]));

        $instances = $this->instances($course, 'meta');
        $this->assertCount(1, $instances);
        $this->assertEquals($source->id, $instances[0]->customint1);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $student, '', true));
    }

    /**
     * The rules of enrol_meta apply: not the course itself, not the same course twice, not a missing course.
     */
    public function test_meta_link_is_validated(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $source = $generator->create_course();
        $this->setAdminUser();
        $this->save($course, ['metacourse' => $source->id]);

        foreach ([$course->id, $source->id, $source->id + 1000] as $id) {
            $errors = assistant::validate($course, $this->data($course, ['metacourse' => $id]));
            $this->assertArrayHasKey('metacourse', $errors);
        }
    }

    /**
     * The settings of the enrolment plugins for keys apply: required key and password policy.
     *
     * @param string $type Name of the enrolment plugin.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('key_provider')]
    public function test_keys_follow_the_settings_of_the_core(string $type): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $fields = [$type . 'enabled' => 1, 'selfrole' => $this->role('student')];

        set_config('requirepassword', 1, 'enrol_' . $type);
        $errors = assistant::validate($course, $this->data($course, $fields + [$type . 'key' => '']));
        $this->assertSame(get_string('required'), $errors[$type . 'key']);

        set_config('usepasswordpolicy', 1, 'enrol_' . $type);
        set_config('minpasswordlength', 8);
        $errors = assistant::validate($course, $this->data($course, $fields + [$type . 'key' => 'a']));
        $this->assertArrayHasKey($type . 'key', $errors);

        $errors = assistant::validate($course, $this->data($course, $fields + [$type . 'key' => 'Long-Enough-Key-2026!']));
        $this->assertSame([], $errors);

        // A method that stays switched off is not checked.
        $this->assertSame([], assistant::validate($course, $this->data($course, [$type . 'enabled' => 0])));
    }

    /**
     * A key longer than the column of the core is refused instead of failing in the database.
     *
     * @param string $type Name of the enrolment plugin.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('key_provider')]
    public function test_long_key_is_refused(string $type): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $fields = [$type . 'enabled' => 1, 'selfrole' => $this->role('student')];

        $errors = assistant::validate($course, $this->data($course, $fields + [$type . 'key' => str_repeat('k', 51)]));
        $this->assertSame(get_string('maximumchars', '', 50), $errors[$type . 'key']);
        $this->assertSame([], assistant::validate($course, $this->data($course, $fields + [$type . 'key' => str_repeat('k', 50)])));
    }

    /**
     * Enrolment plugins with a key.
     *
     * @return array
     */
    public static function key_provider(): array {
        return ['self enrolment' => ['self'], 'guest access' => ['guest']];
    }

    /**
     * The role of the self enrolment must be one the person may assign in the course.
     */
    public function test_self_role_is_validated(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);

        $data = $this->data($course, ['selfenabled' => 1, 'selfkey' => 'secret', 'selfrole' => $this->role('manager')]);
        $this->assertArrayHasKey('selfrole', assistant::validate($course, $data));
        $data['selfrole'] = $this->role('student');
        $this->assertSame([], assistant::validate($course, $data));
    }

    /**
     * A role the person may not assign stays allowed and visible when the instance already has it, and the default
     * role of the site stays allowed for a new instance, as in the core.
     */
    public function test_self_role_of_the_instance_stays(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $manager = $this->role('manager');
        $DB->set_field('enrol', 'roleid', $manager, ['courseid' => $course->id, 'enrol' => 'self']);
        $this->setUser($teacher);

        $data = $this->data($course, ['selfenabled' => 1, 'selfkey' => 'secret']);
        $this->assertSame($manager, $data['selfrole']);
        $this->assertSame([], assistant::validate($course, $data));

        $form = new \local_ltqenrol\form\assistant_form(null, ['course' => $course, 'selfrole' => $manager]);
        // The option of the role select: "value" alone also matches the checkboxes of the form.
        $this->assertMatchesRegularExpression(
            '~<select[^>]*name="selfrole"(?:(?!</select>).)*<option value="' . $manager . '"~s',
            $form->render()
        );

        $DB->delete_records('enrol', ['courseid' => $course->id, 'enrol' => 'self']);
        set_config('roleid', $manager, 'enrol_self');
        $data = $this->data($course, ['selfenabled' => 1, 'selfkey' => 'secret']);
        $this->assertSame([], assistant::validate($course, $data));
        $this->assertArrayHasKey('selfrole', assistant::validate($course, ['selfrole' => $this->role('coursecreator')] + $data));
    }
}
