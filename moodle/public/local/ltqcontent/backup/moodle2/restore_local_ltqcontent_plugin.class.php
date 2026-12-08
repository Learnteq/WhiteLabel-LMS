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
 * Restore of the metadata of courses and activities (EP-08, US-E28-005 AK1 and AK3).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the metadata to the new course and the new course modules.
 *
 * The values are content of the backup, like the restored activities themselves: they are cleaned and checked in
 * their form ({@see \local_ltqcontent\api\metadata::from_backup()}), and values of the origin, role, language or
 * licence that this site does not know stay (ADR-0005). Existing metadata of the target course are replaced only if
 * the restoring person may edit metadata there and the feature is on; otherwise, and always when a backup is added
 * to an existing course, they are kept. A restore therefore never removes or changes a mark of an existing item
 * without the capability local/ltqcontent:editmetadata.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_ltqcontent_plugin extends restore_local_plugin {
    /**
     * Paths of the course part.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [new restore_path_element('ltqcontent_coursemeta', $this->get_pathfor('/ltqcontent_coursemeta'))];
    }

    /**
     * Paths of the activity part.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [new restore_path_element('ltqcontent_modulemeta', $this->get_pathfor('/ltqcontent_modulemeta'))];
    }

    /**
     * Restore the metadata of the course.
     *
     * @param array|object $data Data of the backup.
     * @return void
     */
    public function process_ltqcontent_coursemeta($data) {
        $courseid = (int) $this->task->get_courseid();
        $adding = in_array($this->task->get_target(), [backup::TARGET_CURRENT_ADDING, backup::TARGET_EXISTING_ADDING]);
        $this->store((array) $data, \context_course::instance($courseid), 'course', $courseid, !$adding);
    }

    /**
     * Restore the metadata of the activity.
     *
     * @param array|object $data Data of the backup.
     * @return void
     */
    public function process_ltqcontent_modulemeta($data) {
        $cmid = (int) $this->task->get_moduleid();
        $this->store((array) $data, \context_module::instance($cmid), 'module', $cmid, true);
    }

    /**
     * Insert or replace the record of an item.
     *
     * @param array $data Data of the backup.
     * @param \context $context Context of the new item.
     * @param string $itemtype Item type.
     * @param int $itemid New item id.
     * @param bool $replace Whether an existing record is replaced.
     * @return void
     */
    private function store(array $data, \context $context, string $itemtype, int $itemid, bool $replace): void {
        global $DB;
        $conditions = ['component' => 'core_course', 'itemtype' => $itemtype, 'itemid' => $itemid];
        $existing = $DB->get_record('local_ltqcontent_meta', $conditions);
        $userid = (int) $this->task->get_userid();
        if (
            $existing && (!$replace || !has_capability('local/ltqcontent:editmetadata', $context, $userid)
                || !\local_ltqcontent\local\compat::feature_enabled(\local_ltqcontent\local\form_section::FEATURE, $context))
        ) {
            return;
        }
        $values = \local_ltqcontent\api\metadata::from_backup($data);
        if (array_filter($values, fn($value) => $value !== null) === []) {
            return;
        }
        $record = (object) ($conditions + $values);
        $record->contextid = $context->id;
        $record->usermodified = $userid;
        $timecreated = (int) ($data['timecreated'] ?? 0);
        $record->timecreated = $timecreated > 0 ? $timecreated : time();
        $record->timemodified = time();
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_ltqcontent_meta', $record);
        } else {
            $DB->insert_record('local_ltqcontent_meta', $record);
        }
    }
}
