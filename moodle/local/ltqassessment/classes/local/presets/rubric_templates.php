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

namespace local_ltqassessment\local\presets;

/**
 * Shared rubric templates of the instance (US-E06-003 AK3).
 *
 * The templates are ordinary shared templates of the core (grading area of the component core_grading in the system
 * context, gradingform_rubric). Teachers find them in the core dialogue "Create new grading form from a template", and
 * presets can copy them into an assignment. The plugin only creates them; the core owns them afterwards.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rubric_templates {
    /** @var string Configuration key with the definition ids and modification times of the created templates. */
    public const CONFIG = 'rubrictemplates';

    /** @var string[] Keys of the templates; each has a name, a description and four criteria in the language file. */
    public const KEYS = ['essay', 'presentation', 'project'];

    /** @var int[] Points of the four levels of every criterion. */
    public const LEVEL_SCORES = [0, 2, 4, 6];

    /**
     * Create the three templates and remember their definition ids.
     *
     * @return int[] Template key to definition id.
     */
    public static function install(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $manager = get_grading_manager();
        $admin = get_admin();
        $usermodified = $admin ? (int) $admin->id : 0;
        $result = [];
        $stored = [];
        foreach (self::KEYS as $key) {
            $areaid = $manager->create_shared_area('rubric');
            $controller = get_grading_manager($areaid)->get_controller('rubric');
            $controller->update_definition(self::definition($key), $usermodified);
            $definition = $controller->get_definition(true);
            $result[$key] = (int) $definition->id;
            $stored[$definition->id] = (int) $DB->get_field('grading_definitions', 'timemodified', ['id' => $definition->id]);
        }
        set_config(self::CONFIG, json_encode($stored), 'local_ltqassessment');
        return $result;
    }

    /**
     * Definition of a template for gradingform_rubric_controller::update_definition().
     *
     * @param string $key Template key.
     * @return \stdClass
     */
    public static function definition(string $key): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/grade/grading/form/rubric/lib.php');
        $criteria = [];
        $levelid = 1;
        for ($c = 1; $c <= 4; $c++) {
            $levels = [];
            foreach (self::LEVEL_SCORES as $index => $score) {
                $levels['NEWID' . $levelid++] = [
                    'definition' => get_string('rubric_level' . ($index + 1), 'local_ltqassessment'),
                    'score' => $score,
                ];
            }
            $criteria['NEWID' . $c] = [
                'sortorder' => $c,
                'description' => get_string('rubric_' . $key . '_c' . $c, 'local_ltqassessment'),
                'levels' => $levels,
            ];
        }
        return (object) [
            'name' => get_string('rubric_' . $key, 'local_ltqassessment'),
            'description_editor' => [
                'text' => get_string('rubric_' . $key . '_desc', 'local_ltqassessment'),
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ],
            'rubric' => [
                'criteria' => $criteria,
                'options' => \gradingform_rubric_controller::get_default_options(),
            ],
            'status' => \gradingform_controller::DEFINITION_STATUS_READY,
        ];
    }

    /**
     * Shared rubric templates of the instance that are ready to use, for the preset form.
     *
     * @return array Definition id to name.
     */
    public static function get_options(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/form/lib.php');
        $sql = "SELECT gd.id, gd.name
                  FROM {grading_definitions} gd
                  JOIN {grading_areas} ga ON ga.id = gd.areaid
                 WHERE ga.contextid = :contextid AND ga.component = :component AND gd.method = :method
                       AND gd.status = :status
              ORDER BY gd.name, gd.id";
        $records = $DB->get_records_sql_menu($sql, [
            'contextid' => \context_system::instance()->id,
            'component' => 'core_grading',
            'method' => 'rubric',
            'status' => \gradingform_controller::DEFINITION_STATUS_READY,
        ]);
        return array_map(fn($name) => format_string($name, true, ['context' => \context_system::instance()]), $records);
    }

    /**
     * Copy a shared template into the grading area of an activity, unless the area already has a form.
     *
     * @param int $definitionid Definition id of the template.
     * @param \context_module $context Context of the activity.
     * @param string $component Component of the activity, for example mod_assign.
     * @param string $area Grading area, for example submissions.
     * @return bool Whether the template was copied.
     */
    public static function copy_to(int $definitionid, \context_module $context, string $component, string $area): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $sourceareaid = $DB->get_field('grading_definitions', 'areaid', ['id' => $definitionid, 'method' => 'rubric']);
        if (!$sourceareaid) {
            return false;
        }
        $source = get_grading_manager((int) $sourceareaid)->get_controller('rubric');
        if (!$source->is_shared_template() || !$source->is_form_defined()) {
            return false;
        }
        $manager = get_grading_manager($context, $component, $area);
        if ($manager->get_active_method() !== 'rubric') {
            $manager->set_active_method('rubric');
        }
        $target = $manager->get_controller('rubric');
        if ($target->is_form_defined()) {
            return false;
        }
        $target->update_definition($source->get_definition_copy($target));
        return true;
    }

    /**
     * Remove the templates of the installation that nobody changed since. Changed templates belong to the instance.
     *
     * @return int Number of removed templates.
     */
    public static function uninstall(): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $stored = json_decode((string) get_config('local_ltqassessment', self::CONFIG), true);
        if (!is_array($stored)) {
            return 0;
        }
        $removed = 0;
        foreach ($stored as $definitionid => $timemodified) {
            $definition = $DB->get_record('grading_definitions', ['id' => (int) $definitionid]);
            if (!$definition || (int) $definition->timemodified !== (int) $timemodified) {
                continue;
            }
            $controller = get_grading_manager((int) $definition->areaid)->get_controller($definition->method);
            if (!$controller->is_shared_template()) {
                continue;
            }
            $controller->delete_definition();
            $DB->delete_records('grading_areas', ['id' => $definition->areaid]);
            $removed++;
        }
        unset_config(self::CONFIG, 'local_ltqassessment');
        return $removed;
    }
}
