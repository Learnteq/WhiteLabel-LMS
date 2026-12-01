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
 * Command line: validate (see the option --help and the README).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use tool_ltqpresets\local\cli\command;
use tool_ltqpresets\local\compat;

[$options, $unrecognised] = cli_get_params(command::long_options('validate'), command::short_options());

// The commands need the full admin tree, which is only built for administrators.
compat::become_admin_for_cli();

$result = command::run('validate', $options, $unrecognised, function (string $prompt): bool {
    $answer = cli_input($prompt . ' [y/N]', 'n', ['y', 'n', 'Y', 'N']);
    return strtolower($answer) === 'y';
});
echo $result['output'];
exit($result['exitcode']);
