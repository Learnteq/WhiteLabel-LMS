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

namespace tool_ltqpresets\task;

/**
 * Daily cleanup of the preset log (storage limitation, Art. 5 (1) e GDPR; 07 section 4.3 and section 7).
 *
 * The preset file of a run is deleted after 90 days. After the retention period, the person who started a run or
 * imported a preset is removed from the records (userid 0); the runs themselves stay as proof of the configuration
 * changes. The retention period is 1095 days (three years, 07 section 7) and can be changed by the operator with
 * $CFG->forced_plugin_settings['tool_ltqpresets']['userretentiondays'].
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_runs extends \core\task\scheduled_task {
    /** @var int Days after which the preset file of a run is deleted. */
    public const FILE_DAYS = 90;

    /** @var int Default days after which the person is removed from runs and imports. */
    public const DEFAULT_USER_DAYS = 1095;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_cleanup', 'tool_ltqpresets');
    }

    /**
     * Days after which the person is removed from runs and imports.
     *
     * @return int
     */
    public static function user_days(): int {
        $days = (int) get_config('tool_ltqpresets', 'userretentiondays');
        return $days > 0 ? $days : self::DEFAULT_USER_DAYS;
    }

    /**
     * Delete old preset files and remove the person from old records.
     *
     * @return void
     */
    public function execute() {
        global $DB;
        $now = time();
        $filecutoff = $now - self::FILE_DAYS * DAYSECS;
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            \context_system::instance()->id,
            'tool_ltqpresets',
            \tool_ltqpresets\local\engine::FILEAREA_RUN,
            false,
            'itemid',
            false
        );
        $deleted = 0;
        foreach ($files as $file) {
            if ($file->get_timecreated() < $filecutoff) {
                $file->delete();
                $deleted++;
            }
        }

        $usercutoff = $now - self::user_days() * DAYSECS;
        $select = 'userid <> 0 AND timecreated < :cutoff';
        $runs = $DB->count_records_select('tool_ltqpresets_run', $select, ['cutoff' => $usercutoff]);
        $DB->set_field_select('tool_ltqpresets_run', 'userid', 0, $select, ['cutoff' => $usercutoff]);
        $imports = $DB->count_records_select(
            'tool_ltqpresets_preset',
            'userid <> 0 AND timemodified < :cutoff',
            ['cutoff' => $usercutoff]
        );
        $DB->set_field_select(
            'tool_ltqpresets_preset',
            'userid',
            0,
            'userid <> 0 AND timemodified < :cutoff',
            ['cutoff' => $usercutoff]
        );
        mtrace("tool_ltqpresets: {$deleted} preset files deleted, person removed from {$runs} runs and {$imports} imports.");
    }
}
