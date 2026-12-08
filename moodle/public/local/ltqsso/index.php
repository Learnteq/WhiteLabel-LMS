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
 * Single sign-on assistant: provider, connection, login page and summary (US-E16-001, US-E16-002, US-E01-002).
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqsso\local\compat;
use local_ltqsso\local\connection_tester;
use local_ltqsso\local\login_settings;
use local_ltqsso\local\oidc;
use local_ltqsso\local\providers;
use local_ltqsso\local\saml;
use local_ltqsso\local\wizard;

$step = optional_param('step', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);

admin_externalpage_setup('local_ltqsso_wizard');
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$baseurl = new moodle_url('/local/ltqsso/index.php');
$title = get_string('wizard', 'local_ltqsso');
$PAGE->set_title($title);

/**
 * Output the start of a page of the assistant.
 *
 * @param string $step Current step, empty for pages without stepper.
 * @param string $heading Heading of the step.
 * @return void
 */
function local_ltqsso_page_start(string $step, string $heading): void {
    global $OUTPUT;
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('wizard', 'local_ltqsso'));
    if ($step !== '') {
        echo $OUTPUT->render_from_template('local_ltqsso/stepper', wizard::stepper($step));
    }
    echo $OUTPUT->heading($heading, 3);
}

// Restore the previous settings; available also with the feature switched off, so that a change can always be undone.
if ($action === 'rollback') {
    $PAGE->set_url($baseurl, ['action' => 'rollback']);
    $backup = login_settings::get_backup();
    if ($backup === null) {
        redirect($baseurl);
    }
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        login_settings::rollback();
        redirect($baseurl, get_string('rollback_done', 'local_ltqsso'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    local_ltqsso_page_start('', get_string('rollback', 'local_ltqsso'));
    echo $OUTPUT->confirm(
        get_string('rollback_confirm', 'local_ltqsso', userdate((int) ($backup['time'] ?? 0))),
        new moodle_url($baseurl, ['action' => 'rollback', 'confirm' => 1, 'sesskey' => sesskey()]),
        new moodle_url($baseurl, ['step' => 'summary'])
    );
    echo $OUTPUT->footer();
    die();
}

if (!compat::feature_enabled()) {
    $PAGE->set_url($baseurl);
    local_ltqsso_page_start('', get_string('featuredisabled', 'local_ltqsso'));
    echo $OUTPUT->notification(get_string('featuredisabled_desc', 'local_ltqsso'), 'info', false);
    if (login_settings::get_backup() !== null) {
        echo $OUTPUT->single_button(
            new moodle_url($baseurl, ['action' => 'rollback']),
            get_string('rollback', 'local_ltqsso'),
            'get'
        );
    }
    echo $OUTPUT->footer();
    die();
}

if ($step === '' || !in_array($step, wizard::STEPS, true) || !wizard::reachable($step)) {
    $step = wizard::current_step();
}
$stepurl = new moodle_url($baseurl, ['step' => $step]);
$PAGE->set_url($stepurl);

if ($step === 'provider') {
    $form = new \local_ltqsso\form\provider_form($stepurl, ['saml2' => compat::saml2_available()]);
    if ($data = $form->get_data()) {
        wizard::set_template($data->template);
        redirect(new moodle_url($baseurl, ['step' => 'connection']));
    }
    $form->set_data(['template' => wizard::template() ?: 'oidc']);
    local_ltqsso_page_start($step, get_string('step_provider_heading', 'local_ltqsso'));
    echo html_writer::tag('p', get_string('step_provider_intro', 'local_ltqsso'));
    $form->display();
    echo $OUTPUT->footer();
    die();
}

if ($step === 'connection') {
    $template = wizard::template();
    $protocol = providers::protocol($template);
    $result = null;
    $errors = [];
    if ($protocol === providers::SAML && !compat::saml2_available()) {
        local_ltqsso_page_start($step, get_string('step_connection_heading_saml', 'local_ltqsso'));
        echo $OUTPUT->render_from_template('local_ltqsso/saml_missing', [
            'backurl' => (new moodle_url($baseurl, ['step' => 'provider']))->out(false),
        ]);
        echo $OUTPUT->footer();
        die();
    }
    $tester = new connection_tester();
    if ($protocol === providers::OIDC) {
        $issuer = oidc::get_issuer();
        $hassecret = $issuer && $issuer->get('clientsecret') !== '';
        $form = new \local_ltqsso\form\oidc_form($stepurl, [
            'template' => $template,
            'hassecret' => $hassecret,
            'storedbaseurl' => $issuer ? (string) $issuer->get('baseurl') : '',
        ]);
        $defaults = ['template' => $template, 'protocol' => $protocol];
        if ($issuer) {
            $defaults += [
                'name' => $issuer->get('loginpagename') ?: $issuer->get('name'),
                'baseurl' => $issuer->get('baseurl'),
                'clientid' => $issuer->get('clientid'),
                'loginscopes' => $issuer->get('loginscopes'),
                'alloweddomains' => $issuer->get('alloweddomains'),
                'requireconfirmation' => (int) $issuer->get('requireconfirmation'),
                'emailverified' => (int) get_config('local_ltqsso', 'emailverified'),
                'image' => (string) $issuer->get('image'),
            ];
            foreach (oidc::get_mapping($issuer) as $field => $claim) {
                $defaults[$field === 'managerfield' ? 'managerfield' : 'claim_' . $field] = $claim;
            }
        } else {
            $defaults['name'] = get_string('template_' . $template, 'local_ltqsso');
        }
        $form->set_data($defaults);
        // An empty field means the stored secret, but only for the saved address and client ID, and only towards the
        // token endpoint saved by the core.
        $secretfor = function (stdClass $data): array {
            $secret = trim((string) ($data->clientsecret ?? ''));
            if ($secret !== '') {
                return ['secret' => $secret, 'tokenendpoint' => ''];
            }
            return oidc::stored_secret_for((string) $data->baseurl, trim((string) $data->clientid));
        };
        $claimsof = function (stdClass $data): array {
            $claims = [];
            foreach (providers::FIELDS as $field) {
                $claims[] = (string) ($data->{'claim_' . $field} ?? '');
            }
            return $claims;
        };
        if ($form->is_cancelled()) {
            redirect(new moodle_url($baseurl, ['step' => 'provider']));
        }
        if ($form->no_submit_button_pressed()) {
            $submitted = $form->get_submitted_data();
            if ($submitted) {
                $result = $tester->test_oidc(
                    (string) $submitted->baseurl,
                    trim((string) $submitted->clientid),
                    $secretfor($submitted)['secret'],
                    $claimsof($submitted),
                    $secretfor($submitted)['tokenendpoint']
                );
            }
        } else if ($data = $form->get_data()) {
            $result = $tester->test_oidc(
                (string) $data->baseurl,
                trim((string) $data->clientid),
                $secretfor($data)['secret'],
                $claimsof($data),
                $secretfor($data)['tokenendpoint']
            );
            if ($result['ok']) {
                try {
                    oidc::save($data);
                    redirect(
                        new moodle_url($baseurl, ['step' => 'login']),
                        get_string('saved_oidc', 'local_ltqsso'),
                        null,
                        \core\output\notification::NOTIFY_SUCCESS
                    );
                } catch (moodle_exception $e) {
                    $errors[] = $e->getMessage();
                }
            } else {
                $errors[] = get_string('error_notsaved', 'local_ltqsso');
            }
        }
        $heading = get_string('step_connection_heading_oidc', 'local_ltqsso');
    } else {
        $form = new \local_ltqsso\form\saml_form($stepurl, [
            'template' => $template,
            'foreignconfig' => saml::has_foreign_configuration(),
        ]);
        $form->set_data(['template' => $template, 'protocol' => $protocol] + saml::get_values()
            + ['name' => get_string('template_' . $template, 'local_ltqsso')]);
        if (trim((string) get_config('auth_saml2', 'idpmetadata')) === '') {
            $tpl = providers::get($template);
            $defaults = [];
            foreach (providers::FIELDS as $field) {
                if ($field !== 'manager') {
                    $defaults['claim_' . $field] = $tpl[$field];
                }
            }
            $defaults['name'] = get_string('template_' . $template, 'local_ltqsso');
            $form->set_data($defaults);
        }
        if ($form->is_cancelled()) {
            redirect(new moodle_url($baseurl, ['step' => 'provider']));
        }
        if ($form->no_submit_button_pressed()) {
            $submitted = $form->get_submitted_data();
            if ($submitted) {
                $result = $tester->test_saml((string) $submitted->idpmetadata);
            }
        } else if ($data = $form->get_data()) {
            $result = $tester->test_saml((string) $data->idpmetadata);
            if ($result['ok']) {
                try {
                    $rejected = saml::save($data);
                    if (!$rejected) {
                        redirect(
                            new moodle_url($baseurl, ['step' => 'login']),
                            get_string('saved_saml', 'local_ltqsso'),
                            null,
                            \core\output\notification::NOTIFY_SUCCESS
                        );
                    }
                    foreach ($rejected as $name => $message) {
                        // Escaped once, when the notification is printed.
                        $errors[] = get_string('error_samlsetting', 'local_ltqsso', (object) [
                            'name' => $name,
                            'message' => $message,
                        ]);
                    }
                } catch (moodle_exception $e) {
                    $errors[] = $e->getMessage();
                }
            } else {
                $errors[] = get_string('error_notsaved', 'local_ltqsso');
            }
        }
        $heading = get_string('step_connection_heading_saml', 'local_ltqsso');
    }
    $PAGE->requires->js_call_amd('local_ltqsso/connection_test', 'init');
    local_ltqsso_page_start($step, $heading);
    echo html_writer::tag('p', get_string('step_connection_intro_' . $protocol, 'local_ltqsso'));
    foreach ($errors as $error) {
        echo $OUTPUT->notification(s($error), 'error', false);
    }
    echo html_writer::start_div('local-ltqsso-resultregion', ['id' => 'local-ltqsso-result', 'aria-live' => 'polite']);
    if ($result !== null) {
        echo $OUTPUT->render_from_template('local_ltqsso/test_result', $result);
    }
    echo html_writer::end_div();
    $form->display();
    echo $OUTPUT->footer();
    die();
}

if ($step === 'login') {
    $form = new \local_ltqsso\form\login_form($stepurl, ['emergencyurl' => login_settings::emergency_url()->out(false)]);
    $form->set_data([
        'loginmode' => login_settings::get_mode(),
        'emergencyaccess' => login_settings::emergency_enabled() ? 1 : 0,
    ]);
    if ($form->is_cancelled()) {
        redirect(new moodle_url($baseurl, ['step' => 'connection']));
    }
    if ($data = $form->get_data()) {
        $instructions = '';
        if (!empty($data->setinstructions)) {
            $instructions = get_string('instructions_text', 'local_ltqsso', s(wizard::button_name()));
        }
        login_settings::apply($data->loginmode, !empty($data->emergencyaccess), $instructions);
        set_config('logindone', 1, 'local_ltqsso');
        redirect(
            new moodle_url($baseurl, ['step' => 'summary']),
            get_string('saved_login', 'local_ltqsso'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    local_ltqsso_page_start($step, get_string('step_login_heading', 'local_ltqsso'));
    echo html_writer::tag('p', get_string('step_login_intro', 'local_ltqsso'));
    $form->display();
    echo $OUTPUT->footer();
    die();
}

// Summary.
if (optional_param('finish', 0, PARAM_BOOL) && confirm_sesskey()) {
    set_config('completed', 1, 'local_ltqsso');
    redirect($stepurl, get_string('finished', 'local_ltqsso'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$summary = wizard::summary();
$summary['finishform'] = $summary['completed'] ? '' : $OUTPUT->single_button(
    new moodle_url($stepurl, ['finish' => 1, 'sesskey' => sesskey()]),
    get_string('finish', 'local_ltqsso'),
    'post',
    ['type' => \core\output\single_button::BUTTON_PRIMARY]
);
local_ltqsso_page_start($step, get_string('step_summary_heading', 'local_ltqsso'));
echo $OUTPUT->render_from_template('local_ltqsso/summary', $summary);
echo $OUTPUT->footer();
