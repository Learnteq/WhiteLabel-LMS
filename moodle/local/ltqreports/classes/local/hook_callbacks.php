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


namespace local_ltqreports\local;

/**
 * Hook callbacks of local_ltqreports.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'local_ltqreports';

    /**
     * Declare the feature key in the control console (ADR-0013). On by default: the templates only create reports
     * of the core and store no personal data.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_templates',
            description: 'feature_templates_desc',
        );
    }

    /**
     * Put a link to the templates into the header of the page "Custom reports" of the core (US-E10-001 AK1, AK3).
     *
     * The hook runs on every page; everything but a comparison of the address happens on that one page only.
     *
     * @param \core\hook\output\before_http_headers $hook Hook.
     * @return void
     */
    public static function add_templates_link(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        if (during_initial_install() || !$PAGE->has_set_url()) {
            return;
        }
        if (!$PAGE->url->compare(new \moodle_url('/reportbuilder/index.php'), URL_MATCH_BASE)) {
            return;
        }
        if (!access::can_use()) {
            return;
        }
        $PAGE->add_header_action(\html_writer::link(
            new \moodle_url('/local/ltqreports/index.php'),
            get_string('templates', 'local_ltqreports'),
            ['class' => 'btn btn-secondary', 'id' => 'local-ltqreports-link']
        ));
    }
}
