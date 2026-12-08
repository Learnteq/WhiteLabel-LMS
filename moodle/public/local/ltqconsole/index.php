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
 * Control console: feature flags on instance, category or course level.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqconsole\api\features;
use local_ltqconsole\local\contexts;
use local_ltqconsole\local\declaration;

$contextid = optional_param('contextid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$context = contexts::get_flag_context($contextid);
$issystem = $context->contextlevel === CONTEXT_SYSTEM;
$urlparams = $issystem ? [] : ['contextid' => $context->id];
$url = new moodle_url('/local/ltqconsole/index.php', $urlparams);

if ($issystem) {
    // Reject users without the capability with required_capability_exception (US-E14-004 AK4).
    require_login(null, false);
    require_capability('local/ltqconsole:view', $context);
    admin_externalpage_setup('local_ltqconsole_features', '', null, $url);
    $canmanage = has_capability('local/ltqconsole:manageflags', $context);
} else {
    if ($context->contextlevel === CONTEXT_COURSE) {
        require_login($context->instanceid, false);
    } else {
        require_login();
        $PAGE->set_category_by_id($context->instanceid);
    }
    require_capability('local/ltqconsole:manageflags', $context);
    $canmanage = true;
    $PAGE->set_context($context);
    $PAGE->set_url($url);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('featureflags', 'local_ltqconsole'));
    $PAGE->set_heading($context->get_context_name(false));
}

if ($action === 'setstate') {
    require_sesskey();
    require_capability('local/ltqconsole:manageflags', $context);
    $feature = required_param('feature', PARAM_RAW_TRIMMED);
    $statename = required_param('state', PARAM_ALPHA);
    $confirm = optional_param('confirm', 0, PARAM_BOOL);
    $declaration = features::get_declaration($feature);
    if ($declaration === null) {
        throw new moodle_exception('unknownfeature', 'local_ltqconsole', $url, s($feature));
    }
    $state = contexts::state_value($statename);

    if ($state === false && !$confirm) {
        // Confirmation without JavaScript.
        // The message is shown as markup, the title comes from another component.
        $title = s($declaration->get_title());
        $count = $declaration->count_data($context);
        $message = $count === null
            ? get_string('confirmoff', 'local_ltqconsole', $title)
            : get_string('confirmoffcount', 'local_ltqconsole', (object) ['title' => $title, 'count' => $count]);
        $params = $urlparams + ['action' => 'setstate', 'feature' => $feature, 'state' => 'off', 'confirm' => 1,
            'contextid' => $context->id];
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            $message,
            new single_button(
                new moodle_url('/local/ltqconsole/index.php', $params),
                get_string('turnoff', 'local_ltqconsole'),
                'post',
                single_button::BUTTON_DANGER
            ),
            $url,
        );
        echo $OUTPUT->footer();
        die();
    }

    try {
        features::set_state($feature, $context, $state);
        // Return to the switch so that keyboard users keep their position.
        $returnurl = new moodle_url($url, null, \local_ltqconsole\output\console_page::dom_id($feature) . '-switch');
        redirect($returnurl, get_string('statesaved', 'local_ltqconsole'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

$PAGE->requires->js_call_amd('local_ltqconsole/console', 'init', ['[data-region="ltq-console"]']);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string(
    'featureflagslevel',
    'local_ltqconsole',
    get_string('level' . declaration::level_name($context->contextlevel), 'local_ltqconsole')
));
echo $OUTPUT->render_from_template(
    'local_ltqconsole/console',
    (new \local_ltqconsole\output\console_page($context, $canmanage))->export_for_template($OUTPUT)
);
if ($issystem && has_capability('local/ltqconsole:approve', $context)) {
    echo html_writer::link(new moodle_url('/local/ltqconsole/approvals.php'), get_string('approvals', 'local_ltqconsole'));
}
echo $OUTPUT->footer();
