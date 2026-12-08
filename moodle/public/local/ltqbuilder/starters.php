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
 * Starter sites: selection with preview, installation in at most three clicks and removal of the example content
 * (US-E12-007, US-E12-011).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\starter\installer;
use local_ltqbuilder\local\starter\package;
use local_ltqbuilder\output\admin;

require_login();

$url = new moodle_url('/local/ltqbuilder/starters.php');
if (!admin::setup($url, null, 'local/ltqbuilder:managetemplates', 'local_ltqbuilder_starters')) {
    exit;
}
$context = context_system::instance();
$action = optional_param('action', '', PARAM_ALPHA);
$installed = installer::installed();
$capabilities = installer::CAPABILITIES;

if ($action === 'install' || $action === 'confirm') {
    $package = package::get(required_param('key', PARAM_ALPHANUMEXT));
    require_all_capabilities($capabilities, $context);
    if ($installed !== null) {
        redirect($url, get_string('starterinstalled', 'local_ltqbuilder'), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($action === 'install') {
        require_sesskey();
        core_php_time_limit::raise(120);
        $starter = installer::install($package, (int) $USER->id);
        $a = (object) [
            'title' => package::text($package->manifest->title),
            'seconds' => format_float(installer::seconds($starter), 1),
        ];
        redirect(
            $url,
            get_string('starterdone', 'local_ltqbuilder', $a),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('starterconfirm', 'local_ltqbuilder', package::text($package->manifest->title)));
    $continue = new single_button(
        new moodle_url($url, ['action' => 'install', 'key' => $package->get_key()]),
        get_string('starterinstallnow', 'local_ltqbuilder'),
        'post',
        single_button::BUTTON_PRIMARY
    );
    echo $OUTPUT->confirm(
        $OUTPUT->render_from_template('local_ltqbuilder/admin/starter_summary', admin::starter_context($package)),
        $continue,
        $url
    );
    echo $OUTPUT->footer();
    exit;
}

if ($action === 'remove' || $action === 'confirmremove') {
    require_all_capabilities($capabilities, $context);
    if ($installed === null) {
        redirect($url);
    }
    if ($action === 'remove') {
        require_sesskey();
        core_php_time_limit::raise(120);
        $report = installer::remove($installed, (int) $USER->id);
        $message = get_string('starterremoved', 'local_ltqbuilder', $report['deleted']);
        if ($report['kept']) {
            $message .= html_writer::alist(array_map('s', $report['kept']));
        }
        redirect($url, $message, null, $report['kept'] ? \core\output\notification::NOTIFY_WARNING
            : \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('starterremove', 'local_ltqbuilder'));
    $continue = new single_button(
        new moodle_url($url, ['action' => 'remove']),
        get_string('starterremovenow', 'local_ltqbuilder'),
        'post',
        single_button::BUTTON_DANGER
    );
    echo $OUTPUT->confirm(get_string('starterremoveconfirm', 'local_ltqbuilder'), $continue, $url);
    echo $OUTPUT->footer();
    exit;
}

$packages = [];
foreach (package::all() as $package) {
    $packages[] = admin::starter_context($package) + [
        'previewurl' => (new moodle_url('/local/ltqbuilder/starterpreview.php', ['key' => $package->get_key()]))->out(false),
        'installurl' => (new moodle_url($url, ['action' => 'confirm', 'key' => $package->get_key()]))->out(false),
        'caninstall' => $installed === null,
    ];
}
$current = null;
if ($installed !== null) {
    $title = $installed->get('starterkey');
    try {
        $title = package::text(package::get($installed->get('starterkey'))->manifest->title);
    } catch (moodle_exception $e) {
        // The package may be gone after an update; the key names it.
        $title = $installed->get('starterkey');
    }
    $current = [
        'title' => $title,
        'version' => $installed->get('version'),
        'installedat' => userdate($installed->get('installedat')),
        'seconds' => format_float(installer::seconds($installed), 1),
        'removeurl' => (new moodle_url($url, ['action' => 'confirmremove']))->out(false),
    ];
}

$PAGE->requires->js_call_amd('local_ltqbuilder/starter_preview', 'init', ['[data-region="ltq-starters"]']);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('starters', 'local_ltqbuilder'));
echo $OUTPUT->render_from_template('local_ltqbuilder/admin/starters', [
    'packages' => $packages,
    'installed' => $current,
]);
echo $OUTPUT->footer();
