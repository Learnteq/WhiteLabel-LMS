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

use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/content_testcase.php');

/**
 * Tests of the field profiles (EP-07, US-E28-004).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(fieldprofile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\event\fieldprofile_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\event\fieldprofile_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\observer::class)]
final class fieldprofile_test extends content_testcase {
    /**
     * The installation creates "content only" as default and "structure only".
     */
    public function test_defaults(): void {
        $content = fieldprofile::get_by_shortname(fieldprofile::DEFAULT_CONTENT);
        $structure = fieldprofile::get_by_shortname(fieldprofile::DEFAULT_STRUCTURE);
        $this->assertEquals(1, $content->isdefault);
        $this->assertEquals(0, $structure->isdefault);
        $this->assertSame(fieldprofile::FIELDS, fieldprofile::get_fields($content));
        $this->assertSame(fieldprofile::STRUCTURE_FIELDS, fieldprofile::get_fields($structure));
        $this->assertEquals($content->id, fieldprofile::get_default()->id);
        $this->assertEquals($content->id, fieldprofile::resolve()->id);
        fieldprofile::install_defaults();
        $this->assertCount(2, fieldprofile::get_all());
    }

    /**
     * The catalogue contains no field with personal data.
     */
    public function test_catalogue_has_no_personal_fields(): void {
        $personal = ['userid', 'usermodified', 'email', 'fullname', 'firstname', 'lastname', 'grade', 'grades', 'user'];
        $this->assertSame([], array_intersect($personal, fieldprofile::FIELDS));
    }

    /**
     * Apply keeps the identifiers and the allowed fields only, also with unknown keys in the data.
     */
    public function test_apply(): void {
        $data = ['id' => 4, 'section' => 2, 'title' => 'T', 'objective' => 'O', 'email' => 'x@example.org',
            'userid' => 3, 'text' => 'Text'];
        $this->assertSame(['id' => 4, 'section' => 2, 'title' => 'T'], fieldprofile::apply(['title', 'email'], $data));
        $profile = (object) ['fields' => json_encode(['objective', 'text', 'userid'])];
        $expected = ['id' => 4, 'section' => 2, 'objective' => 'O', 'text' => 'Text'];
        $this->assertSame($expected, fieldprofile::apply($profile, $data));
        $this->assertSame([], fieldprofile::get_fields((object) ['fields' => 'not json']));
    }

    /**
     * The profile of a call: service user before service before component before default.
     */
    public function test_resolve_order(): void {
        global $DB;
        $this->setAdminUser();
        $serviceid = (int) $DB->get_field('external_services', 'id', ['shortname' => 'ltq_integration']);
        $user = $this->getDataGenerator()->create_user();
        $forservice = fieldprofile::save(['shortname' => 'forservice', 'name' => 'Service', 'fields' => ['title'],
            'services' => [$serviceid]]);
        $foruser = fieldprofile::save(['shortname' => 'foruser', 'name' => 'User', 'fields' => ['type'],
            'users' => [$user->id]]);
        $forcomponent = fieldprofile::save(['shortname' => 'forcomponent', 'name' => 'Component', 'fields' => ['text'],
            'components' => ['local_example']]);
        $default = fieldprofile::get_default();

        $this->assertEquals($foruser->id, fieldprofile::resolve((int) $user->id, $serviceid, 'local_example')->id);
        $this->assertEquals($forservice->id, fieldprofile::resolve(99999, $serviceid, 'local_example')->id);
        $this->assertEquals($forcomponent->id, fieldprofile::resolve(0, 0, 'local_example')->id);
        $this->assertEquals($default->id, fieldprofile::resolve(0, 0, 'local_other')->id);

        \local_ltqcontent\local\compat::override_for_testing(['serviceid' => $serviceid]);
        $this->setUser($user);
        $this->assertEquals($foruser->id, fieldprofile::for_request()->id);
        \local_ltqcontent\local\compat::override_for_testing(['serviceid' => 0]);
        $this->assertEquals($default->id, fieldprofile::for_request()->id);
    }

    /**
     * The positive list fails closed: a web service request and a component without an assigned profile get the
     * empty profile; the assignment of the service user applies also when the service of the request is unknown,
     * for example with name and password instead of a token (QA-C0.1.0-003).
     */
    public function test_fail_closed(): void {
        global $DB;
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $serviceid = (int) $DB->get_field('external_services', 'id', ['shortname' => 'ltq_integration']);
        $this->setUser($user);

        \local_ltqcontent\local\compat::override_for_testing(['wsserver' => true, 'serviceid' => $serviceid]);
        $profile = fieldprofile::for_request();
        $this->assertSame(fieldprofile::EMPTY_PROFILE, $profile->shortname);
        $this->assertSame([], fieldprofile::get_fields($profile));
        $this->assertSame(['id' => 1, 'section' => 2], fieldprofile::apply($profile, ['id' => 1, 'section' => 2,
            'title' => 'T', 'text' => 'Secret text', 'objective' => 'O']));

        \local_ltqcontent\local\compat::override_for_testing(['wsserver' => true, 'serviceid' => 0]);
        $this->assertSame(fieldprofile::EMPTY_PROFILE, fieldprofile::for_request()->shortname);
        $this->setAdminUser();
        $foruser = fieldprofile::save(['shortname' => 'foruser', 'name' => 'User', 'fields' => ['title'],
            'users' => [$user->id]]);
        $this->setUser($user);
        $this->assertEquals($foruser->id, fieldprofile::for_request()->id);

        \local_ltqcontent\local\compat::override_for_testing(['wsserver' => false]);
        $this->assertEquals(fieldprofile::get_default()->id, fieldprofile::for_request()->id);

        $this->assertSame(fieldprofile::EMPTY_PROFILE, fieldprofile::for_component('local_unassigned')->shortname);
    }

    /**
     * The form offers holders of a token of a content service and assigned persons, not users of the mobile app
     * (QA-C0.1.0-010).
     */
    public function test_form_service_users(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/webservice/lib.php');
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $wsgenerator = $generator->get_plugin_generator('core_webservice');
        $integration = $generator->create_user();
        $mobile = $generator->create_user();
        $assigned = $generator->create_user();
        $wsgenerator->create_token(['userid' => $integration->id, 'service' => 'ltq_integration']);
        $DB->set_field('external_services', 'enabled', 1, ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE]);
        $wsgenerator->create_token(['userid' => $mobile->id, 'service' => MOODLE_OFFICIAL_MOBILE_SERVICE]);
        fieldprofile::save(['shortname' => 'assigned', 'name' => 'Assigned', 'fields' => ['title'],
            'users' => [$assigned->id]]);

        $ids = array_map('intval', array_keys(\local_ltqcontent\form\fieldprofile_form::service_users()));
        $this->assertContains((int) $integration->id, $ids);
        $this->assertContains((int) $assigned->id, $ids);
        $this->assertNotContains((int) $mobile->id, $ids);
    }

    /**
     * The default profile cannot lose its mark; another profile must become the default instead.
     */
    public function test_keep_default(): void {
        global $DB;
        $this->setAdminUser();
        $default = fieldprofile::get_default();
        $data = ['id' => $default->id, 'shortname' => $default->shortname, 'name' => $default->name,
            'fields' => fieldprofile::get_fields($default), 'isdefault' => false];
        $this->assertArrayHasKey('isdefault', fieldprofile::validate($data));
        try {
            fieldprofile::save($data);
            $this->fail('The default profile must keep its mark.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame(1, $DB->count_records(fieldprofile::TABLE, ['isdefault' => 1]));
        }
        $structure = fieldprofile::get_by_shortname(fieldprofile::DEFAULT_STRUCTURE);
        fieldprofile::save(['id' => $structure->id, 'shortname' => $structure->shortname, 'name' => $structure->name,
            'fields' => fieldprofile::get_fields($structure), 'isdefault' => true]);
        $this->assertEquals($structure->id, fieldprofile::get_default()->id);
        $this->assertSame(1, $DB->count_records(fieldprofile::TABLE, ['isdefault' => 1]));
    }

    /**
     * Saving moves an assignment to the new profile and keeps one default profile; events are triggered.
     */
    public function test_save_moves_assignments_and_default(): void {
        global $DB;
        $this->setAdminUser();
        $sink = $this->redirectEvents();
        $first = fieldprofile::save(['shortname' => 'first', 'name' => 'First', 'fields' => ['title'],
            'components' => ['local_example']]);
        $second = fieldprofile::save(['shortname' => 'second', 'name' => 'Second', 'fields' => ['title'],
            'components' => ['local_example'], 'isdefault' => true]);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(2, $events);
        $this->assertInstanceOf(\local_ltqcontent\event\fieldprofile_updated::class, $events[1]);
        $this->assertSame('second', $events[1]->other['shortname']);
        $this->assertSame([], fieldprofile::get_assignments((int) $first->id)['components']);
        $this->assertSame(['local_example'], fieldprofile::get_assignments((int) $second->id)['components']);
        $this->assertSame(1, $DB->count_records(fieldprofile::TABLE, ['isdefault' => 1]));
        $this->assertEquals($second->id, fieldprofile::get_default()->id);
        $this->assertEquals(get_admin()->id, $second->usermodified);
    }

    /**
     * Data for the validation test.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'short name' => [['shortname' => 'Bad Name', 'name' => 'N', 'fields' => []], 'shortname'],
            'short name taken' => [['shortname' => 'contentonly', 'name' => 'N', 'fields' => []], 'shortname'],
            'name' => [['shortname' => 'ok', 'name' => ' ', 'fields' => []], 'name'],
            'field' => [['shortname' => 'ok', 'name' => 'N', 'fields' => ['email']], 'fields'],
            'component' => [['shortname' => 'ok', 'name' => 'N', 'fields' => [], 'components' => ['not a component']],
                'components'],
        ];
    }

    /**
     * Invalid profiles are refused.
     *
     * @param array $data Input.
     * @param string $field Field with an error.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_validation(array $data, string $field): void {
        $this->assertArrayHasKey($field, fieldprofile::validate($data));
        $this->expectException(\invalid_parameter_exception::class);
        fieldprofile::save($data);
    }

    /**
     * Deleting a profile removes its assignments; the default profile cannot be deleted.
     */
    public function test_delete(): void {
        global $DB;
        $this->setAdminUser();
        $profile = fieldprofile::save(['shortname' => 'temp', 'name' => 'Temp', 'fields' => ['title'],
            'components' => ['local_example']]);
        $sink = $this->redirectEvents();
        fieldprofile::delete((int) $profile->id);
        $this->assertInstanceOf(\local_ltqcontent\event\fieldprofile_deleted::class, $sink->get_events()[0]);
        $sink->close();
        $this->assertNull(fieldprofile::get((int) $profile->id));
        $this->assertSame(0, $DB->count_records(fieldprofile::MAP_TABLE, ['profileid' => $profile->id]));
        fieldprofile::delete((int) $profile->id);

        $this->expectException(\moodle_exception::class);
        fieldprofile::delete((int) fieldprofile::get_default()->id);
    }

    /**
     * The preview contains exactly the chosen fields plus the identifiers (US-E28-004, AK2).
     */
    public function test_example(): void {
        $example = fieldprofile::example(['title', 'provenance']);
        $this->assertSame(['id', 'title', 'provenance'], array_keys($example['course']));
        $this->assertSame(['id', 'number', 'parent', 'title'], array_keys($example['sections'][0]));
        $this->assertSame(['id', 'section', 'title', 'provenance'], array_keys($example['items'][0]));
        $full = fieldprofile::example(fieldprofile::FIELDS);
        foreach (fieldprofile::FIELDS as $field) {
            $this->assertArrayHasKey($field, $full['items'][0] + $full['course']);
        }
    }

    /**
     * Deleting a person or a service removes its assignments.
     */
    public function test_observers(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/webservice/lib.php');
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $serviceid = (new \webservice())->add_external_service((object) ['name' => 'Test', 'shortname' => 'testservice',
            'enabled' => 1, 'restrictedusers' => 0, 'component' => null, 'timecreated' => time()]);
        $profile = fieldprofile::save(['shortname' => 'assigned', 'name' => 'Assigned', 'fields' => ['title'],
            'users' => [$user->id], 'services' => [$serviceid]]);
        $this->assertSame(2, $DB->count_records(fieldprofile::MAP_TABLE, ['profileid' => $profile->id]));
        delete_user($user);
        $this->assertSame(1, $DB->count_records(fieldprofile::MAP_TABLE, ['profileid' => $profile->id]));
        $service = $DB->get_record('external_services', ['id' => $serviceid]);
        (new \webservice())->delete_service($serviceid);
        $event = \core\event\webservice_service_deleted::create(['objectid' => $serviceid]);
        $event->add_record_snapshot('external_services', $service);
        $event->trigger();
        $this->assertSame(0, $DB->count_records(fieldprofile::MAP_TABLE, ['profileid' => $profile->id]));
    }
}
