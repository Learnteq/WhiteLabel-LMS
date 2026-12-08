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

/**
 * Backup of the metadata of courses and activities (EP-08, US-E28-005 AK1 and AK3).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the metadata to the course and activity parts of a backup. The change author is not written, so that a
 * backup carries no personal data of this plugin.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_ltqcontent_plugin extends backup_local_plugin {
    /** @var string[] Fields written to the backup. */
    private const FIELDS = ['objective', 'level', 'durationmin', 'lang', 'license', 'provenance', 'provenancemethod',
        'reviewerrole', 'timereviewed', 'timecreated', 'timemodified'];

    /**
     * Metadata of the course.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        return $this->define_meta('ltqcontent_coursemeta', 'course', backup::VAR_COURSEID);
    }

    /**
     * Metadata of the activity.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        return $this->define_meta('ltqcontent_modulemeta', 'module', backup::VAR_MODID);
    }

    /**
     * Element with the metadata record of an item.
     *
     * @param string $name Element name.
     * @param string $itemtype Item type.
     * @param int $itemvar Backup variable of the item id.
     * @return backup_plugin_element
     */
    private function define_meta(string $name, string $itemtype, int $itemvar) {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $meta = new backup_nested_element($name, ['id'], self::FIELDS);
        $plugin->add_child($wrapper);
        $wrapper->add_child($meta);
        $meta->set_source_table('local_ltqcontent_meta', [
            'component' => backup_helper::is_sqlparam('core_course'),
            'itemtype' => backup_helper::is_sqlparam($itemtype),
            'itemid' => $itemvar,
        ]);
        return $plugin;
    }
}
