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

namespace local_ltqbuilder\task;

use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;

/**
 * Write documents that were migrated on read back as new system revisions (ADR-0015 decision 2).
 *
 * Reading always migrates in memory. This task makes the migration permanent for the latest and the published
 * revision of every page; existing revisions stay unchanged.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class migrate_documents extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskmigrate', 'local_ltqbuilder');
    }

    /**
     * Run the task.
     *
     * @return void
     */
    public function execute() {
        if (!feature::enabled()) {
            mtrace('local_ltqbuilder is switched off, nothing to do.');
            return;
        }
        $count = 0;
        foreach (page::get_records() as $page) {
            $count += self::migrate_page($page);
        }
        mtrace("Wrote {$count} system revisions.");
    }

    /**
     * Migrate the published and the latest revision of a page.
     *
     * @param page $page Page.
     * @return int Number of system revisions written.
     */
    public static function migrate_page(page $page): int {
        $count = 0;
        $done = [];
        foreach ([page_manager::get_published($page), page_manager::get_draft($page)] as $revision) {
            if ($revision === null || isset($done[$revision->get('id')])) {
                continue;
            }
            $done[$revision->get('id')] = true;
            try {
                $doc = document::decode($revision->get('document'));
                if (!document::migrate($doc)) {
                    continue;
                }
                page_manager::write_system_revision($page, $revision, $doc);
                $page->read();
                $count++;
            } catch (\moodle_exception $e) {
                mtrace('Page ' . $page->get('id') . ' revision ' . $revision->get('id') . ': ' . $e->getMessage());
            }
        }
        return $count;
    }
}
