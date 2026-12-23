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
 * Report sources of the audit centre (US-E28-008): all reports of installed plugins the person may see, or a single
 * one with the parameter "source".
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqaudit\local\auditors;
use local_ltqaudit\local\compat;
use local_ltqaudit\local\sources;

// Only compared with the registered class names, never used to load a class.
$source = optional_param('source', '', PARAM_RAW_TRIMMED);
$url = new moodle_url('/local/ltqaudit/sources.php', $source === '' ? [] : ['source' => $source]);

require_login(null, false);
// An access as auditor that has run out ends before the page checks the capability (US-E25-001 AK2).
auditors::expire((int) $USER->id);
admin_externalpage_setup('local_ltqaudit_sources', '', null, $url);
$context = context_system::instance();
require_capability(auditors::VIEW, $context);
$PAGE->add_body_class('local-ltqaudit-page');

$enabled = compat::feature_enabled();
$list = [];
if ($enabled && $source !== '') {
    $all = sources::all();
    if (!isset($all[$source])) {
        throw new moodle_exception('source:unknown', 'local_ltqaudit');
    }
    // A direct call without the capability ends with a permission message and no data.
    require_capability($all[$source]['capability'], $context);
    if (!sources::can_view($source)) {
        throw new \core_reportbuilder\exception\report_access_exception();
    }
    $list = [$all[$source]];
} else if ($enabled) {
    $list = sources::visible();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('sources', 'local_ltqaudit'));
if (!$enabled) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqaudit'), \core\output\notification::NOTIFY_INFO);
}
foreach ($list as $entry) {
    $link = new moodle_url('/local/ltqaudit/sources.php', ['source' => $entry['report']]);
    echo $OUTPUT->heading(html_writer::link($link, s((string) $entry['title'])), 3);
    echo sources::render($entry);
}
echo $OUTPUT->footer();
