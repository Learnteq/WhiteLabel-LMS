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

namespace local_ltqterms\local;

/**
 * Terminology sets of the suite (US-E15-006). A set names, per language, the language strings of the core it replaces
 * and the search words that find further strings a later update of the core may add.
 *
 * Every set is maintained for German and English (AK3). The texts are fixed here and not translated through
 * get_string(), because they are the content the plugin writes into the local language pack.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sets {
    /** @var string[] Languages every set has to cover. */
    public const LANGUAGES = ['de', 'en'];

    /**
     * All sets by name.
     *
     * @return array[] Name to definition with the keys strings (language to component to string id to text) and
     *      keywords (language to search words, lower case) and scan (further components searched for new strings).
     */
    public static function all(): array {
        return [
            'corporate' => [
                'strings' => [
                    'en' => [
                        'core' => [
                            'allparticipants' => 'All employees',
                            'availablecourses' => 'Available trainings',
                            'categories' => 'Training categories',
                            'course' => 'Training',
                            'coursecategory' => 'Training category',
                            'courses' => 'Trainings',
                            'mycourses' => 'My trainings',
                            'participants' => 'Employees',
                        ],
                    ],
                    'de' => [
                        'core' => [
                            'allparticipants' => 'Alle Mitarbeitenden',
                            'availablecourses' => 'Verfügbare Schulungen',
                            'categories' => 'Schulungsbereiche',
                            'course' => 'Schulung',
                            'coursecategory' => 'Schulungsbereich',
                            'courses' => 'Schulungen',
                            'mycourses' => 'Meine Schulungen',
                            'participants' => 'Mitarbeitende',
                        ],
                    ],
                ],
                // Components whose strings are watched for new ones, beyond those the set replaces (AK2).
                'scan' => [
                    'core_backup', 'core_badges', 'core_calendar', 'core_cohort', 'core_competency', 'core_completion',
                    'core_enrol', 'core_grades', 'core_group', 'core_message', 'mod_assign', 'mod_forum', 'mod_quiz',
                ],
                'keywords' => [
                    'en' => ['course', 'participant'],
                    'de' => ['kurs', 'teilnehm'],
                ],
            ],
        ];
    }

    /**
     * Definition of a set.
     *
     * @param string $name Name of the set.
     * @return array
     * @throws \moodle_exception For an unknown set.
     */
    public static function get(string $name): array {
        $sets = self::all();
        if (!isset($sets[$name])) {
            throw new \moodle_exception('unknownset', 'local_ltqterms', '', s($name));
        }
        return $sets[$name];
    }

    /**
     * Number of strings a set replaces in a language.
     *
     * @param array $definition Definition of the set.
     * @param string $lang Language.
     * @return int
     */
    public static function count(array $definition, string $lang): int {
        return array_sum(array_map('count', $definition['strings'][$lang] ?? []));
    }
}
