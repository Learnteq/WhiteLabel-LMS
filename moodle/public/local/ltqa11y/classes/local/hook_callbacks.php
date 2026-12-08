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

namespace local_ltqa11y\local;

use core\hook\output\before_footer_html_generation;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string[] Page layouts without footer links. */
    private const SKIPPED_LAYOUTS = ['embedded', 'popup', 'print', 'redirect', 'maintenance', 'frametop'];

    /**
     * Declare the feature key in the control console (ADR-0013). On by default and only at the instance level,
     * because statement and feedback mechanism are duties of the whole site.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            compat::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_a11y',
            description: 'feature_a11y_desc',
            datacounter: [self::class, 'count_reports'],
        );
    }

    /**
     * Number of open reports, for the confirmation dialogue of the console.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_reports(\context $context): int {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return 0;
        }
        return $DB->count_records_select(report::TABLE, 'status IN (?, ?)', [report::STATUS_NEW, report::STATUS_INPROGRESS]);
    }

    /**
     * Add the links to the statement and to the report form at the end of the content of every page (US-E18-005 AK3,
     * US-E18-006 AK1). The hook before_footer_html_generation places them before the footer of the theme, so that they
     * are visible without opening the footer area of Boost and theme_ltq: one activation reaches the statement at
     * every width (QA-Y0.1.0-006). The link to the statement needs a published statement; both need the feature.
     *
     * @param before_footer_html_generation $hook Hook.
     * @return void
     */
    public static function add_footer_links(before_footer_html_generation $hook): void {
        global $CFG, $PAGE;
        if (during_initial_install() || !empty($CFG->upgraderunning) || !compat::feature_enabled()) {
            return;
        }
        if (in_array($PAGE->pagelayout, self::SKIPPED_LAYOUTS, true)) {
            return;
        }
        $hook->add_html(self::footer_html($hook->renderer));
    }

    /**
     * HTML of the footer links for the current page.
     *
     * @param \renderer_base $output Renderer.
     * @return string
     */
    public static function footer_html(\renderer_base $output): string {
        global $PAGE;
        $params = [];
        if ($PAGE->has_set_url() && !str_starts_with((string) $PAGE->pagetype, 'local-ltqa11y')) {
            $page = report::clean_page_url($PAGE->url->out(false));
            if ($page !== '') {
                $params['page'] = $page;
                $params['pagetype'] = report::clean_pagetype((string) $PAGE->pagetype);
            }
        }
        $context = [
            'statementurl' => (bool) get_config('local_ltqa11y', 'haspublished')
                ? (new \moodle_url('/local/ltqa11y/statement.php'))->out(false) : '',
            'reporturl' => (new \moodle_url('/local/ltqa11y/report.php', $params))->out(false),
        ];
        return $output->render_from_template('local_ltqa11y/footer_links', $context);
    }
}
