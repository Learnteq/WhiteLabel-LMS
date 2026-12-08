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
 * Derive all line managers from the profile field, for the first run on large sites (US-E16-014), with the progress
 * after every 500 persons. The scheduled task sync_relations does the same every hour with a time limit.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['help' => false], ['h' => 'help']);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}
if ($options['help']) {
    echo "Derive the role assignments of line managers from the profile field for all persons.

Options:
-h, --help    Print this help.

Example:
\$ sudo -u www-data /usr/bin/php local/ltqteamview/cli/sync.php
";
    exit(0);
}

if (!\local_ltqteamview\local\compat::relations_enabled()) {
    cli_error(get_string('relationsdisabled', 'local_ltqteamview'));
}
$problem = \local_ltqteamview\api\relations::source_problem();
if ($problem !== '') {
    cli_error(get_string('error:' . $problem, 'local_ltqteamview'));
}
\core\session\manager::set_user(get_admin());
$start = microtime(true);
$stats = \local_ltqteamview\api\relations::derive_all(0, function (int $done, int $total) use ($start): void {
    cli_writeln(sprintf('%d / %d persons, seconds: %.1f', $done, $total, microtime(true) - $start));
});
cli_writeln(sprintf(
    'persons: %d, added: %d, removed: %d, revoked: %d, seconds: %.1f',
    $stats['persons'],
    $stats['added'],
    $stats['removed'],
    $stats['revoked'],
    microtime(true) - $start
));
exit(0);
