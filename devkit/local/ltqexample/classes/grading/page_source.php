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

namespace local_ltqexample\grading;

use block_ltqgrading\local\source\source;

/**
 * Smallest source of open grading. Pages have nothing to grade, so it never reports an entry.
 *
 * @package    local_ltqexample
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_source extends source {
    #[\Override]
    public function get_modname(): string {
        return 'page';
    }

    #[\Override]
    public function get_capability(): string {
        return 'moodle/course:manageactivities';
    }

    #[\Override]
    public function get_unit(): string {
        return self::UNIT_SUBMISSIONS;
    }

    #[\Override]
    public function count_open(array $cmids, array $restrictedcmids, int $userid): array {
        return [];
    }

    #[\Override]
    public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url {
        return new \moodle_url('/mod/page/view.php', ['id' => $cm->id]);
    }
}
