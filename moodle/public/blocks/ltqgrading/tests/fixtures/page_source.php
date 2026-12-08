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

namespace block_ltqgrading\tests;

use block_ltqgrading\local\source\source;

/**
 * Source of a plugin of the tests for pages: two open submissions in every page the grader may manage.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_source extends source {
    /**
     * Module name.
     *
     * @return string
     */
    public function get_modname(): string {
        return 'page';
    }

    /**
     * Capability.
     *
     * @return string
     */
    public function get_capability(): string {
        return 'moodle/course:manageactivities';
    }

    /**
     * Unit.
     *
     * @return string
     */
    public function get_unit(): string {
        return self::UNIT_SUBMISSIONS;
    }

    /**
     * Two open submissions in each course module.
     *
     * @param int[] $cmids Course modules.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array
     */
    public function count_open(array $cmids, array $restrictedcmids, int $userid): array {
        $result = [];
        foreach ($cmids as $cmid) {
            $result[$cmid] = ['count' => 2, 'oldest' => 1, 'timedue' => 0];
        }
        return $result;
    }

    /**
     * The page itself.
     *
     * @param \cm_info $cm Course module.
     * @param bool $restricted Whether the grader sees only own groups.
     * @param int $userid Grader.
     * @return \moodle_url
     */
    public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url {
        return new \moodle_url('/mod/page/view.php', ['id' => $cm->id]);
    }
}
