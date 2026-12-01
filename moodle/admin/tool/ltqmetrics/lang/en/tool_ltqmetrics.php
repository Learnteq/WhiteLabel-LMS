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
 * Language strings of tool_ltqmetrics (English).
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cli_collectorfailed'] = 'Collector {$a->name} failed: {$a->error}';
$string['cli_collectorwarning'] = 'Collector {$a->name}: {$a->warning}';
$string['cli_failed'] = 'The metrics could not be collected: {$a}';
$string['cli_formatproblem'] = 'Format problem: {$a}';
$string['cli_help'] = 'Write the metrics of this site in the Prometheus text format 0.0.4.

Options:
--refresh     Collect all values again instead of using cached values.
--check       Check the output strictly; problems lead to exit code 1.
--json        Write one JSON object in the format ltq-cli-result 1.0.0 with metrics and collectors.
-h, --help    Print this help.

Exit codes: 0 success, 1 a collector failed or the check found a problem (metrics are still written),
3 unexpected failure, 4 invalid call. Warnings of collectors go to standard error and do not change the exit code.

Example:
$ sudo -u www-data /usr/bin/php public/admin/tool/ltqmetrics/cli/metrics.php --check

Run it from the root directory of Moodle; the plugin lies below public/, the core scripts below admin/cli.';
$string['cli_unknownoption'] = 'Unknown option: {$a}';
$string['diag_allnetworks'] = 'All networks (only the token is checked)';
$string['diag_col_age'] = 'Age (s)';
$string['diag_col_collector'] = 'Collector';
$string['diag_col_duration'] = 'Duration (ms)';
$string['diag_col_error'] = 'Error or warnings';
$string['diag_col_help'] = 'Meaning';
$string['diag_col_name'] = 'Metric';
$string['diag_col_rejected'] = 'Rejected samples';
$string['diag_col_series'] = 'Series';
$string['diag_col_state'] = 'State';
$string['diag_col_ttl'] = 'Cached for (s)';
$string['diag_col_type'] = 'Type';
$string['diag_collector_failed'] = 'Failed';
$string['diag_collector_ok'] = 'OK';
$string['diag_collectors'] = 'Collectors';
$string['diag_collectors_caption'] = 'State of the collectors';
$string['diag_config'] = 'Configuration';
$string['diag_enabled'] = 'Endpoint switched on';
$string['diag_families'] = 'Metrics';
$string['diag_families_caption'] = 'Metric families of the endpoint';
$string['diag_families_summary'] = '{$a->families} metric families with {$a->series} series in total.';
$string['diag_notready'] = 'The endpoint does not answer: it is switched off or no usable token is configured. Requests get the status 404.';
$string['diag_notset'] = 'Not set';
$string['diag_preview'] = 'Preview of the output';
$string['diag_preview_desc'] = 'This is what an authorised request receives. The preview needs no token and is only shown to site administrators.';
$string['diag_ready'] = 'The endpoint answers requests with the configured token.';
$string['diag_refresh'] = 'Collect all values again';
$string['diag_refreshed'] = 'The cached values were removed and collected again.';
$string['diag_suiteversion'] = 'Suite version (setting suiteversion)';
$string['diag_token'] = 'State of the token';
$string['diag_token_ok'] = 'Configured and usable';
$string['diag_tokensource'] = 'Source of the token';
$string['diag_tokensource_file'] = 'Token file';
$string['diag_tokensource_none'] = 'None';
$string['diag_tokensource_setting'] = 'Encrypted setting';
$string['diag_url'] = 'Address of the endpoint';
$string['diagnostics'] = 'Metrics diagnostics';
$string['pluginname'] = 'Metrics endpoint';
$string['privacy:metadata'] = 'The metrics endpoint stores no personal data. It only exposes counts and timestamps for the whole site, for example the number of accounts or the length of the task queue. Active accounts are counted once per hour and numbers below 5 are reported as 0, so that the values do not show when a single person uses the site.';
$string['settings_allowedips'] = 'Allowed networks';
$string['settings_allowedips_desc'] = 'Addresses or networks that may call the endpoint, one per line, for example 10.42.0.0/16. Leave empty to allow all addresses; the token is always required. In the platform, a network policy additionally limits the metrics port to the monitoring namespace.';
$string['settings_enabled'] = 'Switch on the endpoint';
$string['settings_enabled_desc'] = 'The endpoint admin/tool/ltqmetrics/metrics.php answers only when it is switched on and a token is configured. Otherwise it answers with status 404.';
$string['settings_listeneronly'] = 'Only through the internal listener';
$string['settings_listeneronly_desc'] = 'Answer only requests that arrive through the internal listener of the web server, which sets the server variable {$a} to 1. Requests through the public web server then get the status 404, even if a path rule of the ingress is missing. In the platform this is set in config.php; without such a listener leave it switched off.';
$string['settings_page'] = 'Metrics endpoint settings';
$string['settings_token'] = 'Token';
$string['settings_token_desc'] = 'Token for requests with the header "Authorization: Bearer ...", at least {$a} characters. It is stored encrypted. It is only used if no token file is configured.';
$string['settings_tokenfile'] = 'Token file';
$string['settings_tokenfile_set'] = 'The token is read from the file <code>{$a}</code>. The path is set in config.php and cannot be changed here. For a rotation the file may hold two tokens on separate lines, the current and the next one.';
$string['settings_tokenfile_unset'] = 'No token file is configured. In the platform the path is set in config.php: <code>$CFG->forced_plugin_settings[\'tool_ltqmetrics\'][\'tokenfile\'] = \'/run/secrets/ltqmetrics/token\';</code>';
$string['task_refresh'] = 'Collect the values of the metrics endpoint';
$string['token_fileunreadable'] = 'The token file cannot be read. The endpoint stays off; the encrypted setting is not used as replacement.';
$string['token_none'] = 'No token is configured.';
$string['token_toomany'] = 'The token file holds more than two tokens. It may hold the current and the next token on separate lines.';
$string['token_tooshort'] = 'The token is shorter than {$a} characters or contains white space.';
$string['token_undecryptable'] = 'The stored token cannot be decrypted, for example because the encryption key of the site changed.';
