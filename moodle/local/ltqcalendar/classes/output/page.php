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

namespace local_ltqcalendar\output;

use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;

/**
 * Page "Subscribe to calendar": state of the subscription, the new address right after its creation, and the
 * instructions for common calendar applications (US-E09-003 AK1).
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page implements named_templatable, renderable {
    /**
     * Constructor.
     *
     * @param \stdClass|null $record Record of the subscription of the person, null without one.
     * @param string|null $newurl Subscription address that was created with this request, null otherwise.
     */
    public function __construct(
        /** @var \stdClass|null Record of the subscription. */
        private readonly ?\stdClass $record,
        /** @var string|null New subscription address. */
        private readonly ?string $newurl = null,
    ) {
    }

    /**
     * Name of the template.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'local_ltqcalendar/page';
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $hastoken = $this->record !== null;
        $used = $hastoken && (int) $this->record->timelastused > 0;
        return [
            'actionurl' => (new \moodle_url('/local/ltqcalendar/index.php'))->out(false),
            'sesskey' => sesskey(),
            'hasnewurl' => $this->newurl !== null,
            'newurl' => (string) $this->newurl,
            'hastoken' => $hastoken,
            'created' => $hastoken ? userdate($this->record->timecreated) : '',
            'used' => $used,
            'lastused' => $used ? userdate($this->record->timelastused, get_string('strftimedatetimeshort', 'langconfig')) : '',
            'calendarurl' => (new \moodle_url('/calendar/view.php', ['view' => 'month']))->out(false),
        ];
    }
}
