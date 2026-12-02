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
 * Backup of the exam mode settings of a quiz.
 *
 * @package    local_ltqexam
 * @category   backup
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup of the exam mode settings of a quiz with the Backup API of the core (connection point module).
 *
 * The settings are copied with the quiz (backup, restore, duplicate, import). The log of the session protection is
 * personal data of the attempt and is not part of the backup.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_ltqexam_plugin extends backup_local_plugin {
    /**
     * Structure below the course module.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../modulename', 'quiz');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $settings = new backup_nested_element('ltqexam', ['id'], ['enabled', 'saveinterval', 'extensionmin', 'timecreated',
            'timemodified']);
        $plugin->add_child($wrapper);
        $wrapper->add_child($settings);
        $settings->set_source_table('local_ltqexam_quiz', ['cmid' => backup::VAR_MODID]);
        return $plugin;
    }
}
