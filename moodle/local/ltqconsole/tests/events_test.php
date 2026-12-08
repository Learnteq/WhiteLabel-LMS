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

namespace local_ltqconsole;

use local_ltqconsole\api\features;
use local_ltqconsole\event\approval_recorded;
use local_ltqconsole\event\approval_revoked;
use local_ltqconsole\event\feature_state_updated;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of the events of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(feature_state_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(approval_recorded::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(approval_revoked::class)]
final class events_test extends \advanced_testcase {
    use fixture_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->use_fixture_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        features::reset_caches();
        parent::tearDown();
    }

    public function test_feature_state_updated(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $category = $this->getDataGenerator()->create_category();
        $context = \context_coursecat::instance($category->id);

        $sink = $this->redirectEvents();
        features::set_state('local_ltqfixture:reports', $context, false, 'Pilot');
        features::set_state('local_ltqfixture:reports', $context, true);
        features::set_state('local_ltqfixture:reports', $context, null);
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(3, $events);
        $flagid = $events[0]->objectid;
        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', ['id' => $flagid]));
        [$created, $updated, $removed] = $events;

        $this->assertInstanceOf(feature_state_updated::class, $created);
        $this->assertSame($context->id, (int) $created->contextid);
        $this->assertSame((int) $user->id, (int) $created->userid);
        $this->assertSame('u', $created->crud);
        $this->assertSame(\core\event\base::LEVEL_OTHER, $created->edulevel);
        $this->assertSame('local_ltqconsole_flag', $created->objecttable);
        $this->assertSame(
            ['feature' => 'local_ltqfixture:reports', 'oldstate' => null, 'newstate' => 0, 'level' => 'category'],
            $created->other,
        );
        $this->assertSame(
            ['feature' => 'local_ltqfixture:reports', 'oldstate' => 0, 'newstate' => 1, 'level' => 'category'],
            $updated->other
        );
        $this->assertSame(
            ['feature' => 'local_ltqfixture:reports', 'oldstate' => 1, 'newstate' => null, 'level' => 'category'],
            $removed->other
        );
        $this->assertSame($flagid, $removed->objectid);
        $this->assertSame(get_string('eventfeaturestateupdated', 'local_ltqconsole'), $created->get_name());
        $this->assertStringContainsString("'local_ltqfixture:reports' to 'inherit'", $removed->get_description());
        $this->assertStringContainsString("to '0'", $created->get_description());
        $this->assertEventContextNotUsed($created);
    }

    public function test_approval_events(): void {
        $this->setAdminUser();
        $system = \context_system::instance();
        $sink = $this->redirectEvents();
        $approval = features::record_approval('local_ltqfixture:teamview', $system, 'Works agreement', 'Works council', 'BV-7');
        features::revoke_approval($approval->get('id'));
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(2, $events);
        [$recorded, $revoked] = $events;
        $this->assertInstanceOf(approval_recorded::class, $recorded);
        $this->assertSame('c', $recorded->crud);
        $this->assertSame('local_ltqconsole_approval', $recorded->objecttable);
        $this->assertSame((int) $approval->get('id'), (int) $recorded->objectid);
        $this->assertSame(['feature' => 'local_ltqfixture:teamview', 'legalbasis' => 'Works agreement'], $recorded->other);
        $this->assertSame($system->id, (int) $recorded->contextid);
        $this->assertStringContainsString("approval with id '{$approval->get('id')}'", $recorded->get_description());

        $this->assertInstanceOf(approval_revoked::class, $revoked);
        $this->assertSame('u', $revoked->crud);
        $this->assertSame(['feature' => 'local_ltqfixture:teamview'], $revoked->other);
        $this->assertSame(get_string('eventapprovalrevoked', 'local_ltqconsole'), $revoked->get_name());
        $this->assertSame(get_string('eventapprovalrecorded', 'local_ltqconsole'), $recorded->get_name());
        $this->assertStringContainsString('revoked', $revoked->get_description());
    }

    public function test_other_must_contain_documented_keys(): void {
        $this->expectException(\coding_exception::class);
        feature_state_updated::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['feature' => 'local_ltqfixture:reports'],
        ]);
    }

    public function test_feature_must_be_a_string(): void {
        $this->expectException(\coding_exception::class);
        approval_revoked::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['feature' => ''],
        ]);
    }

    /**
     * The optional reason of a revocation accepts only uninstall and appears in the description (QA-C0.1.1-001).
     */
    public function test_revocation_reason(): void {
        $event = approval_revoked::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['feature' => 'local_ltqfixture:reports', 'reason' => 'uninstall'],
        ]);
        $this->assertStringContainsString('on the uninstallation of the component', $event->get_description());
        $this->assertSame(['uninstall'], approval_revoked::get_other_schema()['properties']['reason']['enum']);
        $this->expectException(\coding_exception::class);
        approval_revoked::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['feature' => 'local_ltqfixture:reports', 'reason' => 'other'],
        ]);
    }

    public function test_documented_schema_matches_validation(): void {
        foreach ([feature_state_updated::class, approval_recorded::class, approval_revoked::class] as $class) {
            $this->assertTrue(is_subclass_of($class, \local_ltqconsole\event\documented::class));
            $schema = $class::get_other_schema();
            $this->assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema']);
            $this->assertFalse($schema['additionalProperties']);
            // Every property is required, except the optional reason of a revocation (from 0.1.1 on, QA-C0.1.1-001).
            $optional = $class === approval_revoked::class ? ['reason'] : [];
            $this->assertSame(array_values(array_diff(array_keys($schema['properties']), $optional)), $schema['required']);
            $info = $class::get_catalog_info();
            $this->assertSame(['personaldata' => false, 'auditcategory' => 'feature', 'since' => '0.1.0'], $info);
            $this->assertSame(
                'local_ltqconsole_' . ($class === feature_state_updated::class ? 'flag' : 'approval'),
                $class::get_objectid_mapping()['db']
            );
            $this->assertFalse($class::get_other_mapping());
        }
    }
}
