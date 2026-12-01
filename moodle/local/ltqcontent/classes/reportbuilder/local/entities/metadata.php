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

namespace local_ltqcontent\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use local_ltqcontent\api\metadata as metadata_api;
use local_ltqcontent\api\provenance;

/**
 * Report Builder entity of the metadata and origin of courses and activities (EP-08, US-E28-005 AK2).
 *
 * The entity defines its columns and filters in {@see initialise()}, which works with the abstract method of
 * Moodle 5.1 and the concrete method of Moodle 5.2 and 5.3 alike. Every filter can also be used as a condition.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class metadata extends base {
    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_ltqcontent_meta',
            'course_modules',
            'modules',
        ];
    }

    /**
     * Default title of the entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entity_metadata', 'local_ltqcontent');
    }

    /**
     * Join of course module and module of an item, for the columns of the activity.
     *
     * @return string
     */
    public function get_module_join(): string {
        $meta = $this->get_table_alias('local_ltqcontent_meta');
        $cm = $this->get_table_alias('course_modules');
        $modules = $this->get_table_alias('modules');
        return "LEFT JOIN {course_modules} {$cm}
                       ON {$meta}.itemtype = '" . metadata_api::ITEM_MODULE . "' AND {$cm}.id = {$meta}.itemid
                LEFT JOIN {modules} {$modules} ON {$modules}.id = {$cm}.module";
    }

    /**
     * Initialise the entity: columns, filters and conditions.
     *
     * @return base
     */
    public function initialise(): base {
        foreach ($this->get_all_columns() as $column) {
            $this->add_column($column);
        }
        foreach ($this->get_all_filters() as $filter) {
            $this
                ->add_filter($filter)
                ->add_condition($filter);
        }
        return $this;
    }

    /**
     * All columns of the entity.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $meta = $this->get_table_alias('local_ltqcontent_meta');
        $cm = $this->get_table_alias('course_modules');
        $modules = $this->get_table_alias('modules');
        $entity = $this->get_entity_name();
        $columns = [];

        $columns[] = (new column('itemtype', new lang_string('rb_itemtype', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.itemtype")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => $value === null ? ''
                : get_string('itemtype_' . $value, 'local_ltqcontent'));

        $columns[] = (new column('itemname', new lang_string('rb_itemname', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->add_join($this->get_module_join())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.itemid")
            ->add_field("{$meta}.itemtype", 'itemtype')
            ->add_field("{$cm}.course", 'cmcourse')
            ->add_callback([self::class, 'format_itemname']);

        $columns[] = (new column('modulename', new lang_string('rb_modulename', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->add_join($this->get_module_join())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$modules}.name")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : get_string('modulename', 'mod_' . $value));

        $columns[] = (new column('objective', new lang_string('objective', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("{$meta}.objective")
            ->add_callback(static fn(?string $value): string => $value === null ? '' : s($value));

        $columns[] = (new column('level', new lang_string('level', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.level")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : (metadata_api::level_options()[$value] ?? s($value)));

        $columns[] = (new column('duration', new lang_string('duration', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$meta}.durationmin")
            ->set_is_sortable(true);

        $columns[] = (new column('lang', new lang_string('lang', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.lang")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : (metadata_api::language_options()[$value] ?? s($value)));

        $columns[] = (new column('license', new lang_string('license', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.license")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : s(metadata_api::license_options()[$value] ?? $value));

        $columns[] = (new column('provenance', new lang_string('provenance', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.provenance")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : s(provenance::title($value)));

        $columns[] = (new column('provenancemethod', new lang_string('provenancemethod', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.provenancemethod")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => $value === null ? '' : s($value));

        $columns[] = (new column('reviewerrole', new lang_string('reviewerrole', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$meta}.reviewerrole")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => ($value === null || $value === '') ? ''
                : s(metadata_api::role_name($value)));

        $columns[] = (new column('timereviewed', new lang_string('timereviewed', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$meta}.timereviewed")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedate', 'langconfig'));

        $columns[] = (new column('timemodified', new lang_string('rb_timemodified', 'local_ltqcontent'), $entity))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$meta}.timemodified")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        return $columns;
    }

    /**
     * Name of the item: formatted name of the activity; for a course the course columns name it.
     *
     * @param int|string|null $value Item id.
     * @param \stdClass $row Row with itemtype and cmcourse.
     * @return string
     */
    public static function format_itemname($value, \stdClass $row): string {
        if ($value === null || ($row->itemtype ?? '') !== metadata_api::ITEM_MODULE || empty($row->cmcourse)) {
            return '';
        }
        try {
            $cm = get_fast_modinfo((int) $row->cmcourse)->get_cm((int) $value);
            return $cm->get_formatted_name();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * All filters of the entity.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $meta = $this->get_table_alias('local_ltqcontent_meta');
        $modules = $this->get_table_alias('modules');
        $entity = $this->get_entity_name();
        $filters = [];

        $filters[] = (new filter(
            select::class,
            'itemtype',
            new lang_string('rb_itemtype', 'local_ltqcontent'),
            $entity,
            "{$meta}.itemtype"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => [
                metadata_api::ITEM_COURSE => get_string('itemtype_course', 'local_ltqcontent'),
                metadata_api::ITEM_MODULE => get_string('itemtype_module', 'local_ltqcontent'),
            ]);

        $filters[] = (new filter(
            select::class,
            'modulename',
            new lang_string('rb_modulename', 'local_ltqcontent'),
            $entity,
            "{$modules}.name"
        ))
            ->add_joins($this->get_joins())
            ->add_join($this->get_module_join())
            ->set_options_callback(static function (): array {
                $options = [];
                foreach (\core_component::get_plugin_list('mod') as $name => $unused) {
                    $options[$name] = get_string('modulename', 'mod_' . $name);
                }
                \core_collator::asort($options);
                return $options;
            });

        $filters[] = (new filter(
            select::class,
            'level',
            new lang_string('level', 'local_ltqcontent'),
            $entity,
            "{$meta}.level"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => array_diff_key(metadata_api::level_options(), ['' => '']));

        $filters[] = (new filter(
            number::class,
            'duration',
            new lang_string('duration', 'local_ltqcontent'),
            $entity,
            "{$meta}.durationmin"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            select::class,
            'lang',
            new lang_string('lang', 'local_ltqcontent'),
            $entity,
            "{$meta}.lang"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => metadata_api::language_options());

        $filters[] = (new filter(
            select::class,
            'license',
            new lang_string('license', 'local_ltqcontent'),
            $entity,
            "{$meta}.license"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => metadata_api::license_options());

        $filters[] = (new filter(
            select::class,
            'provenance',
            new lang_string('provenance', 'local_ltqcontent'),
            $entity,
            "{$meta}.provenance"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback([self::class, 'provenance_options']);

        $filters[] = (new filter(
            text::class,
            'provenancemethod',
            new lang_string('provenancemethod', 'local_ltqcontent'),
            $entity,
            "{$meta}.provenancemethod"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            select::class,
            'reviewerrole',
            new lang_string('reviewerrole', 'local_ltqcontent'),
            $entity,
            "{$meta}.reviewerrole"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback(static fn(): array => metadata_api::role_options());

        $filters[] = (new filter(
            date::class,
            'timereviewed',
            new lang_string('timereviewed', 'local_ltqcontent'),
            $entity,
            "{$meta}.timereviewed"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            date::class,
            'timemodified',
            new lang_string('rb_timemodified', 'local_ltqcontent'),
            $entity,
            "{$meta}.timemodified"
        ))
            ->add_joins($this->get_joins());

        return $filters;
    }

    /**
     * Options of the origin filter: the registered values and values stored by plugins that are no longer present.
     *
     * @return array
     */
    public static function provenance_options(): array {
        global $DB;
        $options = array_diff_key(provenance::options(), ['' => '']);
        $stored = $DB->get_fieldset_sql('SELECT DISTINCT provenance FROM {' . metadata_api::TABLE . '}
            WHERE provenance IS NOT NULL');
        foreach ($stored as $value) {
            if ($value !== '' && !isset($options[$value])) {
                $options[$value] = provenance::title((string) $value);
            }
        }
        return $options;
    }
}
