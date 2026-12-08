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
 * Takes over the design tokens and generates the token stylesheets of the theme.
 *
 * Usage:
 *   php public/theme/ltq/cli/build_tokens.php [--source=<design/tokens/ltq.tokens.json>] [--target=<theme dir>] [--check]
 *
 * --source copies the token file of the design system into tokens/ltq.tokens.json of the target first.
 * --target is the theme directory to write to (default: this theme), for example the source checkout.
 * --check  only verifies that the checked in files are complete and up to date (exit code 1 otherwise).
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
    ['help' => false, 'source' => '', 'target' => '', 'check' => false],
    ['h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)), 2);
}

if ($options['help']) {
    cli_writeln("Generates scss/ltq/_tokens.scss and scss/ltq/_bridge-mds.scss from tokens/ltq.tokens.json.

Options:
  --source=FILE  Copy this DTCG token file into the theme first
  --target=DIR   Theme directory to write to (default: this theme)
  --check        Only check that the generated files are up to date
  -h, --help     Print this help");
    exit(0);
}

$target = $options['target'] !== '' ? rtrim($options['target'], '/') : dirname(__DIR__);
$tokenfile = $target . '/tokens/ltq.tokens.json';

if ($options['source'] !== '') {
    $json = file_get_contents($options['source']);
    if ($json === false || !is_array(json_decode($json, true))) {
        cli_error('Token file cannot be read: ' . $options['source']);
    }
    if (!$options['check']) {
        file_put_contents($tokenfile, $json);
        cli_writeln('Copied: ' . $options['source'] . ' -> ' . $tokenfile);
    } else if ($json !== file_get_contents($tokenfile)) {
        cli_error('tokens/ltq.tokens.json differs from ' . $options['source']);
    }
}

$model = new \theme_ltq\local\tokens\model(json_decode(file_get_contents($tokenfile), true));
$errors = $model->validate();
if ($errors) {
    cli_error("Token schema invalid:\n  " . implode("\n  ", $errors));
}
$fails = array_filter($model->check_contrast($model->get_tokens()), fn($r) => !$r['ok']);
if ($fails) {
    $lines = array_map(fn($f) => sprintf(
        '[%s] %s on %s: %.2f:1 < %.2f:1',
        $f['mode'],
        $f['fg'],
        $f['bg'],
        $f['ratio'],
        $f['min']
    ), $fails);
    cli_error("Contrast check failed:\n  " . implode("\n  ", $lines));
}

$generator = new \theme_ltq\local\tokens\generator($model);
$outdated = [];
foreach ($generator->files() as $relative => $content) {
    $file = $target . '/' . $relative;
    if ($options['check']) {
        if (!is_readable($file) || file_get_contents($file) !== $content) {
            $outdated[] = $relative;
        }
        continue;
    }
    file_put_contents($file, $content);
    cli_writeln('Written: ' . $relative);
}

if ($outdated) {
    cli_error('Generated files are outdated: ' . implode(', ', $outdated));
}
cli_writeln('Tokens: ' . count($model->get_tokens()) . ', contrast pairs: '
    . count($model->check_contrast($model->get_tokens())) . ', all passed.');
