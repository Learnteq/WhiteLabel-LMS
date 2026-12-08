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
 * Public accessibility statement (US-E18-005), also as machine-readable JSON of the format ltq-a11y-statement.
 *
 * The page needs no login, also when the site forces a login: section 12b of the BGG and article 7 of the directive
 * (EU) 2016/2102 ask for a statement that everybody can reach. It shows only content that admins published.
 * The statement is shown in the language of the page with a fallback to the default language of the site. Persons
 * who maintain the statement can preview drafts and earlier versions with edlang and version.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public statement, required by law for everybody.
require(__DIR__ . '/../../config.php');

use local_ltqa11y\local\compat;
use local_ltqa11y\local\statement;

$edlang = optional_param('edlang', '', PARAM_LANG);
$version = optional_param('version', 0, PARAM_INT);
$format = optional_param('format', 'html', PARAM_ALPHA);

$context = context_system::instance();
$PAGE->set_context($context);
$params = array_filter(['edlang' => $edlang, 'version' => $version ?: null]);
$PAGE->set_url(new moodle_url('/local/ltqa11y/statement.php', $params));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('statementtitle', 'local_ltqa11y'));
$PAGE->set_heading(get_string('statementtitle', 'local_ltqa11y'));

$preview = false;
if ($edlang !== '' && $version > 0) {
    require_login();
    require_capability('local/ltqa11y:managestatement', $context);
    $record = statement::get_version($edlang, $version);
    if (!$record) {
        throw new moodle_exception('statementnotfound', 'local_ltqa11y');
    }
    $preview = true;
} else {
    if (!compat::feature_enabled()) {
        throw new moodle_exception('featuredisabled', 'local_ltqa11y');
    }
    $record = statement::get_current(current_language());
}

if ($format === 'json') {
    if (!$record) {
        throw new moodle_exception('statementnotfound', 'local_ltqa11y');
    }
    $doc = statement::decode($record);
    $doc['version'] = (int) $record->version;
    $doc['published'] = $record->timepublished ? date('c', (int) $record->timepublished) : null;
    $doc['url'] = (new moodle_url('/local/ltqa11y/statement.php'))->out(false);
    \core\session\manager::write_close();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: inline; filename="accessibility-statement-' . $record->lang . '.json"');
    header('X-Content-Type-Options: nosniff');
    echo statement::encode($doc);
    die();
}

$PAGE->navbar->add(get_string('statementtitle', 'local_ltqa11y'));
echo $OUTPUT->header();
if ($record) {
    echo $OUTPUT->render_from_template(
        'local_ltqa11y/statement',
        (new \local_ltqa11y\output\statement_page($record, $preview))->export_for_template($OUTPUT)
    );
} else {
    echo html_writer::tag('p', get_string('nostatement', 'local_ltqa11y'));
    echo html_writer::tag('p', html_writer::link(
        new moodle_url('/local/ltqa11y/report.php'),
        get_string('reportbarrier', 'local_ltqa11y')
    ));
}
echo $OUTPUT->footer();
