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

namespace local_ltqassessment\local\gradescheme;

/**
 * Grade letter schemes of the assistant and their storage in the grade letters of the core.
 *
 * Grade letters are the mechanism of the core for grading scales on the course and category level (table
 * grade_letters, cache core/grade_letters, events core\event\grade_letter_*). The core has no API function for
 * writing them; the assistant writes them exactly like the core page grade/edit/letter/index.php.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class letters {
    /** @var string Keep the grade letters of the course as they are. */
    public const KEEP = 'keep';

    /** @var string Remove the own letters of the course; the letters of the category or instance apply. */
    public const INHERIT = 'inherit';

    /** @var string[] Schemes that can be chosen, in this order. */
    public const SCHEMES = [self::KEEP, self::INHERIT, 'university', 'ihk', 'points15', 'passfail'];

    /**
     * Lower boundaries in percent and letters of a fixed scheme, highest first.
     *
     * @param string $scheme Scheme key.
     * @param float $passpercent Boundary of "passed" for the scheme passfail.
     * @return array Boundary (string with five decimals) to letter; empty for keep and inherit.
     */
    public static function boundaries(string $scheme, float $passpercent = 50.0): array {
        switch ($scheme) {
            case 'university':
                // German university grades 1,0 to 5,0; passed from 50 percent.
                $list = [95 => '1,0', 90 => '1,3', 85 => '1,7', 80 => '2,0', 75 => '2,3', 70 => '2,7', 65 => '3,0',
                    60 => '3,3', 55 => '3,7', 50 => '4,0', 0 => '5,0'];
                break;
            case 'ihk':
                // Grades 1 to 6 of the chambers of industry and commerce (IHK) on the scale of 100 points.
                $list = [92 => '1', 81 => '2', 67 => '3', 50 => '4', 30 => '5', 0 => '6'];
                break;
            case 'points15':
                // Points 15 to 0 of the German upper secondary level.
                $list = [95 => '15', 90 => '14', 85 => '13', 80 => '12', 75 => '11', 70 => '10', 65 => '9', 60 => '8',
                    55 => '7', 50 => '6', 45 => '5', 40 => '4', 33 => '3', 27 => '2', 20 => '1', 0 => '0'];
                break;
            case 'passfail':
                // Stored for everybody, so in the default language of the site.
                $list = \local_ltqassessment\local\site_language::call(function () use ($passpercent): array {
                    $list = [];
                    if ($passpercent > 0) {
                        $list[(string) $passpercent] = get_string('letter_passed', 'local_ltqassessment');
                    }
                    $list[0] = get_string('letter_failed', 'local_ltqassessment');
                    return $list;
                });
                break;
            default:
                return [];
        }
        $result = [];
        foreach ($list as $boundary => $letter) {
            $result[number_format((float) $boundary, 5, '.', '')] = $letter;
        }
        krsort($result, SORT_NUMERIC);
        return $result;
    }

    /**
     * Letters that apply in a course after the scheme was applied, highest boundary first.
     *
     * @param \context_course $context Course context.
     * @param string $scheme Scheme key.
     * @param float $passpercent Boundary of "passed".
     * @return array Boundary to letter.
     */
    public static function effective(\context_course $context, string $scheme, float $passpercent = 50.0): array {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        if ($scheme === self::KEEP) {
            $result = grade_get_letters($context);
        } else if ($scheme === self::INHERIT) {
            $result = grade_get_letters($context->get_parent_context());
        } else {
            $result = self::boundaries($scheme, $passpercent);
        }
        krsort($result, SORT_NUMERIC);
        return $result;
    }

    /**
     * Letter for a percentage.
     *
     * @param array $letters Boundary to letter, highest first.
     * @param float $percent Percentage.
     * @return string Letter, empty if none matches.
     */
    public static function letter_for(array $letters, float $percent): string {
        // As grade_format_gradevalue_letter() of the core: bounded to 0 to 100 and compared without rounding.
        $percent = max(0.0, min(100.0, $percent));
        foreach ($letters as $boundary => $letter) {
            if ($percent >= (float) $boundary) {
                return (string) $letter;
            }
        }
        return '';
    }

    /**
     * Own letters of a context, highest boundary first; null if the context has none.
     *
     * @param \context $context Context.
     * @return array|null Boundary to letter.
     */
    public static function get_own(\context $context): ?array {
        global $DB;
        $records = $DB->get_records('grade_letters', ['contextid' => $context->id], 'lowerboundary DESC');
        if (!$records) {
            return null;
        }
        $result = [];
        foreach ($records as $record) {
            $result[number_format((float) $record->lowerboundary, 5, '.', '')] = $record->letter;
        }
        return $result;
    }

    /**
     * Replace the own letters of a context. With null the context inherits the letters again.
     *
     * @param \context $context Context.
     * @param array|null $letters Boundary to letter, or null.
     * @return void
     */
    public static function set_own(\context $context, ?array $letters): void {
        global $DB;
        foreach ($DB->get_records('grade_letters', ['contextid' => $context->id]) as $record) {
            $DB->delete_records('grade_letters', ['id' => $record->id]);
            \core\event\grade_letter_deleted::create(['objectid' => $record->id, 'context' => $context])->trigger();
        }
        foreach ($letters ?? [] as $boundary => $letter) {
            $id = $DB->insert_record('grade_letters', (object) [
                'contextid' => $context->id,
                'lowerboundary' => (float) $boundary,
                'letter' => (string) $letter,
            ]);
            \core\event\grade_letter_created::create(['objectid' => $id, 'context' => $context])->trigger();
        }
        \cache::make('core', 'grade_letters')->delete($context->id);
    }

    /**
     * Apply a scheme to a course: fixed schemes replace the own letters, inherit removes them, keep changes nothing.
     *
     * @param \context_course $context Course context.
     * @param string $scheme Scheme key.
     * @param float $passpercent Boundary of "passed".
     * @return bool Whether the letters changed.
     */
    public static function apply(\context_course $context, string $scheme, float $passpercent = 50.0): bool {
        if ($scheme === self::KEEP) {
            return false;
        }
        $new = $scheme === self::INHERIT ? null : self::boundaries($scheme, $passpercent);
        if ($new === self::get_own($context)) {
            return false;
        }
        self::set_own($context, $new);
        return true;
    }
}
