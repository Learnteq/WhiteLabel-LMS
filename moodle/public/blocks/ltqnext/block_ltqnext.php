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

use block_ltqnext\local\compat;
use block_ltqnext\local\finder;
use block_ltqnext\local\hook_callbacks;
use block_ltqnext\local\store;
use block_ltqnext\output\main;

/**
 * Block "Next up": the next open activities across courses on the dashboard (US-E02-001) and "Continue learning"
 * with the progress on the course page (US-E03-001).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_ltqnext extends block_base {
    /**
     * Initialise the title.
     *
     * @return void
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_ltqnext');
    }

    /**
     * Title of the instance: "Continue learning" on a course page.
     *
     * @return void
     */
    public function specialization() {
        if ($this->is_course_page()) {
            $this->title = get_string('coursetitle', 'block_ltqnext');
        }
    }

    /**
     * Pages on which the block can be added: dashboard and course pages.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'all' => false,
            'my' => true,
            'course-view' => true,
            'site-index' => false,
        ];
    }

    /**
     * The block has no settings of its own.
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
     * Content of the block. Empty, and therefore not shown, for guests, without activities, for persons who learn in
     * no course, and when the feature is switched off (US-E02-001 AK4). On the dashboard courses in which the feature
     * is switched off are left out (see finder::learner_courses()).
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];
        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }
        $iscourse = $this->is_course_page();
        $flagcontext = $iscourse ? \context_course::instance($this->page->course->id) : \context_system::instance();
        if (!compat::feature_enabled(hook_callbacks::FEATURE, $flagcontext)) {
            return $this->content;
        }
        try {
            $data = $iscourse ? store::course($this->page->course) : store::dashboard();
        } catch (\moodle_exception $e) {
            debugging('block_ltqnext: the entries could not be determined: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return $this->content;
        }
        if ($data['state'] === finder::STATE_EMPTY || $data['state'] === finder::STATE_NOLEARNING) {
            return $this->content;
        }
        $rootid = html_writer::random_id('block-ltqnext');
        $returnurl = $this->page->url->out_as_local_url(false);
        $renderable = new main($iscourse ? main::MODE_COURSE : main::MODE_DASHBOARD, $data, $returnurl, $rootid);
        $output = $this->page->get_renderer('core');
        $this->content->text = $output->render_from_template('block_ltqnext/main', $renderable->export_for_template($output));
        $this->page->requires->js_call_amd('block_ltqnext/preferences', 'init', [$rootid]);
        return $this->content;
    }

    /**
     * Whether the block is shown on the page of a course (not the site front page).
     *
     * @return bool
     */
    protected function is_course_page(): bool {
        return isset($this->page->course->id) && (int) $this->page->course->id !== SITEID
            && str_starts_with((string) $this->page->pagetype, 'course-view');
    }
}
