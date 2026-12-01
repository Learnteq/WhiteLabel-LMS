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
 * Data generator of local_ltqcontent.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_ltqcontent_generator extends component_generator_base {
    /**
     * Store metadata of a course or an activity.
     *
     * @param array $record Keys courseid or cmid, and the fields of the metadata.
     * @return stdClass|null Stored record.
     */
    public function create_metadata(array $record): ?stdClass {
        global $DB;
        if (!empty($record['activity'])) {
            $record['cmid'] = (int) $DB->get_field('course_modules', 'id', ['idnumber' => $record['activity']], MUST_EXIST);
        }
        if (!empty($record['cmid'])) {
            $context = \context_module::instance((int) $record['cmid']);
        } else if (!empty($record['courseid'])) {
            $context = \context_course::instance((int) $record['courseid']);
        } else {
            throw new coding_exception('Metadata need a course or an activity.');
        }
        if (!empty($record['timereviewed']) && !is_numeric($record['timereviewed'])) {
            $record['timereviewed'] = strtotime($record['timereviewed']);
        }
        $data = array_intersect_key($record, array_flip(\local_ltqcontent\api\metadata::FIELDS));
        return \local_ltqcontent\api\metadata::set($context, $data, 0);
    }
}
