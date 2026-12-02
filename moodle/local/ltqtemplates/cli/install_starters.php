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
 * Create the missing starter templates of local_ltqtemplates, for example during the provisioning of an instance.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['lang' => '', 'help' => false], ['h' => 'help']);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}
if ($options['help']) {
    echo "Create the missing starter templates of the course template library.

Options:
--lang=CODE   Language of the texts (en or de), the default language of the site without it.
-h, --help    Print this help.

Example:
\$ php local/ltqtemplates/cli/install_starters.php --lang=de
";
    exit(0);
}

\core\cron::setup_user();
$templates = \local_ltqtemplates\local\starter\installer::install($options['lang'] !== '' ? $options['lang'] : null);
foreach ($templates as $key => $template) {
    cli_writeln($key . ': ' . $template->name . ' (version ' . $template->currentversion . ')');
}
exit(0);
