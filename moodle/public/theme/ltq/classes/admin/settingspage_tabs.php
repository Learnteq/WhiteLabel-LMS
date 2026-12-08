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

namespace theme_ltq\admin;

/**
 * Settings page with tabs that opens the tab holding an error after saving.
 *
 * Boost always opens the first tab when no tab is requested, so an error message on another tab stays hidden
 * (WCAG 3.3.1). Same behaviour as theme_boost_admin_settingspage_tabs otherwise.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settingspage_tabs extends \theme_boost_admin_settingspage_tabs {
    /**
     * Name of the tab to open: the requested tab, else the first tab with an error, else the first tab.
     *
     * @return string
     */
    public function active_tab(): string {
        $requested = optional_param('activetab', '', PARAM_TEXT);
        $tabs = $this->get_tabs();
        foreach ($tabs as $tab) {
            if ($requested !== '' && $tab->name === $requested) {
                return $tab->name;
            }
        }
        $errors = admin_get_root()->errors ?? [];
        if ($errors) {
            foreach ($tabs as $tab) {
                foreach ($tab->settings as $setting) {
                    if (isset($errors[$setting->get_full_name()])) {
                        return $tab->name;
                    }
                }
            }
        }
        return $tabs ? reset($tabs)->name : '';
    }

    /**
     * Generate the HTML output.
     *
     * @return string
     */
    public function output_html() {
        global $OUTPUT;

        $active = $this->active_tab();
        $context = ['tabs' => []];
        foreach ($this->get_tabs() as $tab) {
            $context['tabs'][] = [
                'name' => $tab->name,
                'displayname' => $tab->visiblename,
                'html' => $tab->output_html(),
                'active' => $tab->name === $active,
            ];
        }
        if (empty($context['tabs'])) {
            return '';
        }
        return $OUTPUT->render_from_template('theme_boost/admin_setting_tabs', $context);
    }
}
