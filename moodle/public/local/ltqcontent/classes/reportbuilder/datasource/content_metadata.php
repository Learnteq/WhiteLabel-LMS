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

namespace local_ltqcontent\reportbuilder\datasource;

use core_course\reportbuilder\local\entities\course_category;
use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use local_ltqcontent\api\metadata as metadata_api;
use local_ltqcontent\reportbuilder\local\entities\metadata;

/**
 * Report source "Content metadata": metadata and origin of courses and activities with their course and category
 * (EP-08, US-E28-005 AK2). The origin can be used as a filter and as a condition.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_metadata extends datasource {
    /**
     * Name of the report source.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('datasource_metadata', 'local_ltqcontent');
    }

    /**
     * Initialise the report source.
     *
     * @return void
     */
    protected function initialise(): void {
        $metaentity = new metadata();
        $meta = $metaentity->get_table_alias('local_ltqcontent_meta');
        $cm = $metaentity->get_table_alias('course_modules');
        $this->set_main_table('local_ltqcontent_meta', $meta);
        $this->add_entity($metaentity);

        $courseentity = new course();
        $course = $courseentity->get_table_alias('course');
        $this->add_entity($courseentity
            ->add_join($metaentity->get_module_join())
            ->add_join("LEFT JOIN {course} {$course}
                ON {$course}.id = CASE WHEN {$meta}.itemtype = '" . metadata_api::ITEM_COURSE . "'
                                       THEN {$meta}.itemid ELSE {$cm}.course END"));

        $categoryentity = new course_category();
        $category = $categoryentity->get_table_alias('course_categories');
        $this->add_entity($categoryentity
            ->add_joins($courseentity->get_joins())
            ->add_join("LEFT JOIN {course_categories} {$category} ON {$category}.id = {$course}.category"));

        $this->add_all_from_entity($metaentity->get_entity_name());
        $this->add_all_from_entity($courseentity->get_entity_name());
        $this->add_all_from_entity($categoryentity->get_entity_name());
    }

    /**
     * Columns of a new report.
     *
     * @return string[]
     */
    public function get_default_columns(): array {
        return [
            'course:coursefullnamewithlink',
            'metadata:itemtype',
            'metadata:itemname',
            'metadata:provenance',
            'metadata:timemodified',
        ];
    }

    /**
     * Filters of a new report.
     *
     * @return string[]
     */
    public function get_default_filters(): array {
        return ['metadata:provenance', 'metadata:itemtype', 'course:fullname'];
    }

    /**
     * Conditions of a new report.
     *
     * @return string[]
     */
    public function get_default_conditions(): array {
        return ['metadata:itemtype'];
    }

    /**
     * Sorting of a new report.
     *
     * @return array
     */
    public function get_default_column_sorting(): array {
        return ['course:coursefullnamewithlink' => SORT_ASC];
    }
}
