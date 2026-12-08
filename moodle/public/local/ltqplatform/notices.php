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
 * Notices of the platform for the administration, with the read state of the current person.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqplatform\local\compat;
use local_ltqplatform\local\notices;

admin_externalpage_setup('local_ltqplatform_notices');
$url = new moodle_url('/local/ltqplatform/notices.php');
$enabled = compat::feature_enabled(notices::FEATURE);

$action = optional_param('action', '', PARAM_ALPHA);
if ($enabled && ($action === 'read' || $action === 'readall')) {
    require_sesskey();
    if ($action === 'readall') {
        notices::mark_read();
    } else {
        // Identifiers may contain dots, which PARAM_ALPHANUMEXT would remove; they are checked against the pattern.
        $id = notices::clean_id(optional_param('id', '', PARAM_RAW));
        if ($id !== null) {
            notices::mark_read([$id]);
        }
    }
    redirect($url, get_string('notices_marked', 'local_ltqplatform'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$read = array_flip(notices::read_ids());
$items = [];
foreach ($enabled ? notices::all() : [] as $notice) {
    $date = '';
    if ($notice['date'] !== '') {
        $time = DateTimeImmutable::createFromFormat('!Y-m-d', $notice['date'], core_date::get_user_timezone_object());
        $date = $time ? userdate($time->getTimestamp(), get_string('strftimedate', 'langconfig')) : '';
    }
    $body = notices::localised($notice['body']);
    $items[] = [
        'id' => $notice['id'],
        'headingid' => 'local-ltqplatform-notice-' . $notice['id'],
        'title' => notices::localised($notice['title']),
        'date' => $date,
        'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $body)), 'strlen')),
        'url' => $notice['url'],
        'read' => isset($read[$notice['id']]),
    ];
}
$errors = [];
if (has_capability('moodle/site:config', context_system::instance())) {
    foreach (notices::parse()['errors'] as [$identifier, $detail]) {
        $errors[] = get_string($identifier, 'local_ltqplatform', $detail);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('noticespage', 'local_ltqplatform'));
if (!$enabled) {
    echo $OUTPUT->notification(get_string('feature_off', 'local_ltqplatform'), \core\output\notification::NOTIFY_INFO);
}
echo $OUTPUT->render_from_template('local_ltqplatform/notices', [
    'hasnotices' => $items !== [],
    'notices' => $items,
    'hasunread' => count(array_filter($items, fn($item) => !$item['read'])) > 0,
    'errors' => $errors,
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
