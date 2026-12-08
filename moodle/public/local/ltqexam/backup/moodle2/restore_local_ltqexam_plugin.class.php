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
 * Restore of the exam mode settings of a quiz.
 *
 * @package    local_ltqexam
 * @category   backup
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore of the exam mode settings of a quiz with the Backup API of the core (connection point module).
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_ltqexam_plugin extends restore_local_plugin {
    /**
     * Paths below the course module.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [new restore_path_element('ltqexam', $this->get_pathfor('/ltqexam'))];
    }

    /**
     * Store the settings for the restored course module. The restoring person becomes the person who changed them.
     *
     * @param array $data Settings from the backup.
     * @return void
     */
    public function process_ltqexam($data) {
        global $DB, $USER;
        $data = (object) $data;
        $cmid = (int) $this->task->get_moduleid();
        if (!$cmid || $DB->record_exists('local_ltqexam_quiz', ['cmid' => $cmid])) {
            return;
        }
        $saveinterval = (int) $data->saveinterval;
        $extensionmin = (int) $data->extensionmin;
        $DB->insert_record('local_ltqexam_quiz', (object) [
            'cmid' => $cmid,
            'enabled' => empty($data->enabled) ? 0 : 1,
            'saveinterval' => in_array($saveinterval, \local_ltqexam\local\quiz_settings::SAVEINTERVALS, true)
                ? $saveinterval : \local_ltqexam\local\quiz_settings::DEFAULT_SAVEINTERVAL,
            'extensionmin' => in_array($extensionmin, \local_ltqexam\local\quiz_settings::EXTENSIONMINS, true)
                ? $extensionmin : \local_ltqexam\local\quiz_settings::DEFAULT_EXTENSIONMIN,
            'usermodified' => (int) $USER->id,
            'timecreated' => (int) $data->timecreated,
            'timemodified' => (int) $data->timemodified,
        ]);
    }
}
