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

use block_ltqgrading\local\compat;
use block_ltqgrading\local\finder;
use block_ltqgrading\local\hook_callbacks;
use block_ltqgrading\local\store;
use block_ltqgrading\output\main;

/**
 * Block "To grade": open grading across all courses of a teacher on the dashboard (US-E02-006).
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_ltqgrading extends block_base {
    /**
     * Initialise the title.
     *
     * @return void
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_ltqgrading');
    }

    /**
     * Pages on which the block can be added: the dashboard only.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'all' => false,
            'my' => true,
        ];
    }

    /**
     * The block has no settings of its own (no settings.php).
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * One instance per page is enough.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Content of the block. Empty, and therefore not shown, for guests, for persons who may not grade in any course
     * (US-E02-006 AK3) and when the feature is switched off (AK4).
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];
        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE, \context_system::instance())) {
            return $this->content;
        }
        try {
            $data = store::get((int) $USER->id);
        } catch (\moodle_exception $e) {
            debugging('block_ltqgrading: the open grading could not be determined: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return $this->content;
        }
        if ($data['state'] === finder::STATE_NOTGRADER) {
            return $this->content;
        }
        $renderable = new main($data);
        $output = $this->page->get_renderer('core');
        $this->content->text = $output->render_from_template('block_ltqgrading/main', $renderable->export_for_template($output));
        return $this->content;
    }
}
