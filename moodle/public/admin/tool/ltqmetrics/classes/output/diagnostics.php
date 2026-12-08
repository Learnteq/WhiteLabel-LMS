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

namespace tool_ltqmetrics\output;

use tool_ltqmetrics\local\access;
use tool_ltqmetrics\local\collectors\build;
use tool_ltqmetrics\local\format;

/**
 * Diagnostics page: configuration of the endpoint, collectors, metric families and a preview of the output.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class diagnostics implements \renderable, \templatable {
    /**
     * Create the page data.
     *
     * @param array $result Result of {@see \tool_ltqmetrics\local\registry::collect()}.
     * @param int $now Current time.
     */
    public function __construct(
        /** @var array Collected families and status. */
        private readonly array $result,
        /** @var int Current time. */
        private readonly int $now,
    ) {
    }

    /**
     * Data for the template tool_ltqmetrics/diagnostics.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $component = 'tool_ltqmetrics';
        $token = access::token_state();
        $networks = access::allowed_networks();
        $tokenfile = trim((string) get_config($component, 'tokenfile'));
        $enabled = access::is_enabled();
        $ready = $enabled && $token['token'] !== null;

        $config = [
            [
                'label' => get_string('diag_enabled', $component),
                'value' => get_string($enabled ? 'yes' : 'no'),
                'problem' => !$enabled,
            ],
            [
                'label' => get_string('diag_tokensource', $component),
                'value' => get_string('diag_tokensource_' . $token['source'], $component),
                'problem' => false,
            ],
            [
                'label' => get_string('settings_tokenfile', $component),
                'value' => $tokenfile === '' ? get_string('diag_notset', $component) : $tokenfile,
                'problem' => false,
            ],
            [
                'label' => get_string('diag_token', $component),
                'value' => $token['problem'] === null
                    ? get_string('diag_token_ok', $component)
                    : get_string($token['problem'], $component, access::MIN_TOKEN_LENGTH),
                'problem' => $token['problem'] !== null,
            ],
            [
                'label' => get_string('settings_listeneronly', $component),
                'value' => get_string(access::listener_only() ? 'yes' : 'no'),
                'problem' => false,
            ],
            [
                'label' => get_string('settings_allowedips', $component),
                'value' => $networks === '' ? get_string('diag_allnetworks', $component)
                    : implode(', ', array_filter(array_map('trim', preg_split('/[\s,;]+/', $networks)))),
                'problem' => false,
            ],
            [
                'label' => get_string('diag_url', $component),
                'value' => (new \moodle_url('/admin/tool/ltqmetrics/metrics.php'))->out(false),
                'problem' => false,
            ],
            [
                'label' => get_string('diag_suiteversion', $component),
                'value' => build::suite_version(),
                'problem' => false,
            ],
        ];

        $collectors = [];
        foreach ($this->result['status'] as $name => $status) {
            $collectors[] = [
                'name' => $name,
                'ok' => $status['ok'],
                'state' => get_string($status['ok'] ? 'diag_collector_ok' : 'diag_collector_failed', $component),
                'age' => max(0, $this->now - $status['time']),
                'ttl' => $status['ttl'],
                'duration' => format_float($status['duration'] * 1000, 1),
                'rejected' => $status['rejected'],
                'error' => $status['error'],
                'warnings' => array_values($status['warnings']),
            ];
        }

        $families = [];
        $series = 0;
        foreach ($this->result['families'] as $family) {
            $families[] = [
                'name' => $family->name,
                'type' => $family->type,
                'help' => $family->help,
                'series' => $family->count(),
            ];
            $series += $family->count();
        }

        return [
            'ready' => $ready,
            'config' => $config,
            'collectors' => $collectors,
            'families' => $families,
            'familycount' => count($families),
            'seriescount' => $series,
            'preview' => format::render($this->result['families']),
            'refreshurl' => (new \moodle_url('/admin/tool/ltqmetrics/index.php'))->out(false),
            'sesskey' => sesskey(),
        ];
    }
}
