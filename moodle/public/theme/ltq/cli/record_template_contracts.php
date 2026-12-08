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
 * Records the contracts of the template overrides from a core code base of one branch.
 *
 * Usage:
 *   php public/theme/ltq/cli/record_template_contracts.php --label=503 --root=<public directory of that branch>
 *       [--fixture=<template_contracts.json to update>]
 *
 * Run it for every supported branch (501, 502, 503) after a review of the overrides against the new core templates.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
define('IGNORE_COMPONENT_CACHE', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params(
    ['help' => false, 'label' => '', 'root' => '', 'fixture' => ''],
    ['h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)), 2);
}

if ($options['help'] || $options['label'] === '' || $options['root'] === '') {
    cli_writeln("Records the context variables of the core templates that theme_ltq overrides.

Options:
  --label=BRANCH   Branch label, for example 503
  --root=DIR       Public directory of the core code base of that branch
  --fixture=FILE   Fixture to update (default: tests/fixtures/template_contracts.json of this theme)
  -h, --help       Print this help");
    exit($options['help'] ? 0 : 2);
}

$fixture = $options['fixture'] !== '' ? $options['fixture'] : \theme_ltq\local\template_contract::fixture_file();
$data = is_readable($fixture) ? json_decode(file_get_contents($fixture), true) : [];
$data = is_array($data) ? $data : [];
foreach (\theme_ltq\local\template_contract::record($options['root']) as $template => $variables) {
    if (!$variables && !\theme_ltq\local\template_contract::may_be_missing($template)) {
        cli_problem("Missing in {$options['root']}: {$template}");
    }
    $data['templates'][$template][$options['label']] = $variables;
    ksort($data['templates'][$template]);
}
ksort($data['templates']);
foreach (\theme_ltq\local\template_contract::record_checksums($options['root']) as $template => $checksum) {
    $data['checksums'][$template][$options['label']] = $checksum;
    ksort($data['checksums'][$template]);
}
ksort($data['checksums']);
file_put_contents($fixture, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
cli_writeln('Recorded branch ' . $options['label'] . ' in ' . $fixture);
