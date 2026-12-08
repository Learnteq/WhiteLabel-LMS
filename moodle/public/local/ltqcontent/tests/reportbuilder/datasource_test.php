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

namespace local_ltqcontent\reportbuilder;

use core_reportbuilder\local\filters\select;
use core_reportbuilder\tests\core_reportbuilder_testcase;
use local_ltqcontent\api\metadata;
use local_ltqcontent\reportbuilder\datasource\content_metadata;

/**
 * Tests of the report source and the entity of the metadata (US-E28-005 AK2).
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(content_metadata::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\reportbuilder\local\entities\metadata::class)]
final class datasource_test extends core_reportbuilder_testcase {
    /**
     * Two courses with metadata of course and activity.
     *
     * @return array Courses and activities.
     */
    private function create_data(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course1 = $this->getDataGenerator()->create_course(['fullname' => 'Course A']);
        $course2 = $this->getDataGenerator()->create_course(['fullname' => 'Course B']);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course1->id, 'name' => 'Page A']);
        metadata::set(\context_course::instance($course1->id), ['provenance' => 'template', 'level' => 'advanced']);
        metadata::set(\context_module::instance($page->cmid), ['provenance' => 'machine', 'provenancemethod' => 'M1',
            'reviewerrole' => 'editingteacher', 'timereviewed' => 1790000000, 'durationmin' => 20]);
        metadata::set(\context_course::instance($course2->id), ['provenance' => 'imported']);
        return [$course1, $course2, $page];
    }

    /**
     * The default report lists course, kind, name and origin of every item.
     */
    public function test_default_report(): void {
        $this->create_data();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Metadata', 'source' => content_metadata::class, 'default' => 1]);
        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertCount(3, $content);
        $rows = array_map(fn($row) => [strip_tags($row['c0_course']), $row['c1_itemtype'], $row['c2_itemid'],
            $row['c3_provenance']], array_map(fn($row) => array_combine(
                ['c0_course', 'c1_itemtype', 'c2_itemid', 'c3_provenance', 'c4_timemodified'],
                array_values($row)
            ), $content));
        $this->assertContains(['Course A', 'Course', '', 'From a template'], $rows);
        $this->assertContains(['Course A', 'Activity', 'Page A', 'Machine-created'], $rows);
        $this->assertContains(['Course B', 'Course', '', 'Imported'], $rows);
    }

    /**
     * The origin works as a filter and a condition.
     */
    public function test_provenance_filter_and_condition(): void {
        $this->create_data();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Metadata', 'source' => content_metadata::class, 'default' => 0]);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'metadata:provenancemethod']);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'metadata:reviewerrole']);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'metadata:duration']);
        $generator->create_filter(['reportid' => $report->get('id'), 'uniqueidentifier' => 'metadata:provenance']);
        $content = $this->get_custom_report_content($report->get('id'), 30, [
            'metadata:provenance_operator' => select::EQUAL_TO,
            'metadata:provenance_value' => 'machine',
        ]);
        $this->assertCount(1, $content);
        $this->assertSame(['M1', get_string('defaultcourseteacher'), '20'], array_map('strval', array_values($content[0])));

        $condition = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $condition->create_condition(['reportid' => $report->get('id'), 'uniqueidentifier' => 'metadata:provenance']);
        $instance = \core_reportbuilder\manager::get_report_from_id($report->get('id'));
        $instance->set_condition_values([
            'metadata:provenance_operator' => select::EQUAL_TO,
            'metadata:provenance_value' => 'imported',
        ]);
        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertCount(1, $content);
    }

    /**
     * Every column, filter and condition of the source works on its own (stress test of the core).
     */
    public function test_stress_datasource(): void {
        $this->create_data();
        $this->datasource_stress_test_columns(content_metadata::class);
        $this->datasource_stress_test_columns_aggregation(content_metadata::class);
        $this->datasource_stress_test_conditions(content_metadata::class, 'metadata:itemtype');
    }
}
