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

namespace local_ltqexample;

/**
 * One callback per own hook of the suite. Each one is the smallest valid registration.
 *
 * @package    local_ltqexample
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add a paragraph above the front page (theme_ltq).
     *
     * @param \theme_ltq\hook\slot_content $hook Hook.
     * @return void
     */
    public static function slot_content(\theme_ltq\hook\slot_content $hook): void {
        if ($hook->slot === \theme_ltq\hook\slot_content::FRONTPAGE) {
            $text = s(get_string('pluginname', 'local_ltqexample'));
            $hook->add_content(\html_writer::tag('p', $text), 'local_ltqexample');
        }
    }

    /**
     * Register a block type of the page builder.
     *
     * @param \local_ltqbuilder\hook\block_registration $hook Hook.
     * @return void
     */
    public static function block_types(\local_ltqbuilder\hook\block_registration $hook): void {
        $hook->add_block_type(new builder\quote());
    }

    /**
     * Declare a feature key, off by default.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature('local_ltqexample', title: 'pluginname', description: 'feature_desc');
    }

    /**
     * Add an origin of content.
     *
     * @param \local_ltqcontent\hook\provenance_values $hook Hook.
     * @return void
     */
    public static function provenance_values(\local_ltqcontent\hook\provenance_values $hook): void {
        $hook->add_value('example_converted', 'provenance_converted', displayed: true);
    }

    /**
     * Report a known limitation for the accessibility statement.
     *
     * @param \local_ltqa11y\hook\known_limitations $hook Hook.
     * @return void
     */
    public static function known_limitations(\local_ltqa11y\hook\known_limitations $hook): void {
        $strings = get_string_manager();
        $hook->add_limitation(
            'local_ltqexample',
            $strings->get_string('limitation_title', 'local_ltqexample', null, $hook->get_lang()),
            $strings->get_string('limitation_desc', 'local_ltqexample', null, $hook->get_lang()),
        );
    }

    /**
     * Register a source of open grading.
     *
     * @param \block_ltqgrading\hook\source_registration $hook Hook.
     * @return void
     */
    public static function grading_sources(\block_ltqgrading\hook\source_registration $hook): void {
        $hook->add_source(new grading\page_source());
    }

    /**
     * Contribute a metric without personal data.
     *
     * @param \tool_ltqmetrics\hook\metrics_collection $hook Hook.
     * @return void
     */
    public static function metrics(\tool_ltqmetrics\hook\metrics_collection $hook): void {
        $hook->gauge('ltq_example_info', 'Example metric of the extension points.', 1);
    }

    /**
     * Name this plugin as one that presets may only switch off.
     *
     * @param \tool_ltqpresets\hook\offonly_registration $hook Hook.
     * @return void
     */
    public static function offonly(\tool_ltqpresets\hook\offonly_registration $hook): void {
        $hook->add_offonly('local_ltqexample');
    }
}
