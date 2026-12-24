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

namespace theme_ltq\output;

use theme_ltq\api\palette;
use theme_ltq\hook\region_extend;
use theme_ltq\hook\slot_content;
use theme_ltq\local\announcement;
use theme_ltq\local\assign_progress;
use theme_ltq\local\assign_status;
use theme_ltq\local\colour_mode;
use theme_ltq\local\compat;
use theme_ltq\local\course_header;
use theme_ltq\local\course_sections;
use theme_ltq\local\learning_path;
use theme_ltq\local\sso_login;

/**
 * The one renderer of theme_ltq (ADR-0014 decision 1).
 *
 * Provides the context for the template overrides: colour mode toggle, logo and its alternative text, course header,
 * activity navigation and the colour of generated course images. Fills the slots of the theme through the hook
 * {@see slot_content} (ADR-0015 decision 1). Methods of the core renderer are overridden only where a template
 * override needs data the core does not provide (02, section 3.4).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /** @var bool Whether the colour mode module has been initialised on this page. */
    private bool $colourmodejs = false;

    /** @var bool Whether the navigation and table modules have been initialised on this page. */
    private bool $a11yjs = false;

    /** @var bool Whether the activity navigation of the theme is shown on this page. */
    private bool $ltqactivitynavigation = false;

    /**
     * Login form with the buttons of the identity providers above the local login (US-E01-002 AK1).
     *
     * The core template has no way to change the order, and its copy would differ per branch. So the core renders the
     * form without the providers and the buttons are inserted before the form, which keeps the order of reading and
     * focus. Without local login form, or if the form of the core is not found, the output of the core stays as it is.
     *
     * @param \core_auth\output\login $form Login page.
     * @return string HTML.
     */
    public function render_login(\core_auth\output\login $form) {
        $providers = $form->identityproviders;
        $showform = get_config('core', 'showloginform') === false || get_config('core', 'showloginform');
        if (empty($providers) || !$showform) {
            return parent::render_login($form);
        }
        $form->identityproviders = [];
        $html = parent::render_login($form);
        $form->identityproviders = $providers;
        $position = strpos($html, '<form class="login-form"');
        if ($position === false) {
            return parent::render_login($form);
        }
        $buttons = $this->render_from_template('theme_ltq/login_identityproviders', [
            'identityproviders' => \auth_plugin_base::prepare_identity_providers_for_output($providers, $this),
        ]);
        return substr_replace($html, $buttons, $position, 0);
    }

    /**
     * Error page. A failed sign-in because of the identity provider gets a plain message as live region, without
     * debugging information and stack trace (US-E01-002 AK4).
     *
     * @param string $message Message.
     * @param string $moreinfourl More information.
     * @param string $link Link to continue.
     * @param array $backtrace Back trace.
     * @param string|null $debuginfo Debugging information.
     * @param string $errorcode Error code.
     * @return string HTML.
     */
    public function fatal_error($message, $moreinfourl, $link, $backtrace, $debuginfo = null, $errorcode = '') {
        global $SCRIPT;
        $outage = sso_login::outage_message((string) $SCRIPT, (string) $errorcode);
        if ($outage === null) {
            return parent::fatal_error($message, $moreinfourl, $link, $backtrace, $debuginfo, $errorcode);
        }
        $html = parent::fatal_error($outage, $moreinfourl, $link, null, null, $errorcode);
        return str_replace('data-rel="fatalerror"', 'data-rel="fatalerror" role="alert"', $html);
    }

    /**
     * One click toggle between light and dark mode (US-E12-003 AK4, AK5, AK7, AK8).
     *
     * Shown for everybody, also on the login page without login. Hidden when colour modes are off or the admin
     * switched the header toggle off; the user menu and the profile keep the choice available.
     *
     * @return string HTML, or an empty string.
     */
    public function ltq_colourmode_toggle(): string {
        if (!colour_mode::is_enabled() || !colour_mode::header_toggle_enabled()) {
            return '';
        }
        $mode = colour_mode::get_current_mode();
        $this->ltq_init_colourmode_js();
        return $this->render_from_template('theme_ltq/colourmode_toggle', [
            'pressed' => $mode === colour_mode::DARK,
            'mode' => $mode,
        ]);
    }

    /**
     * Head of every page: initialises the colour mode module whether the header toggle is shown or not, so the
     * preference of people who are logged in is always mirrored to the browser and the login page shows the mode
     * chosen in the user menu or the profile after logout (US-E12-003 AK7, QA-T0.1.0-009).
     *
     * @return string HTML.
     */
    public function standard_head_html() {
        if (colour_mode::is_enabled()) {
            $this->ltq_init_colourmode_js();
        }
        $this->ltq_init_a11y_js();
        return parent::standard_head_html();
    }

    /**
     * Initialise the modules for skip links, the mobile navigation and wide tables once per page (US-E02-009 AK1,
     * US-E02-004, US-E04-001 AK4), the appearance dialog for people who are logged in (US-E01-008) and the course
     * editor of the theme in edit mode (package 2c).
     */
    protected function ltq_init_a11y_js(): void {
        if ($this->a11yjs) {
            return;
        }
        $this->a11yjs = true;
        $this->page->requires->js_call_amd('theme_ltq/navigation', 'init');
        $this->page->requires->js_call_amd('theme_ltq/table_region', 'init');
        if (colour_mode::can_store_preference()) {
            $this->page->requires->js_call_amd('theme_ltq/appearance', 'init', [
                colour_mode::is_enabled(),
                (new \moodle_url('/theme/ltq/colourmode.php'))->out(false),
            ]);
        }
        if (str_starts_with($this->page->pagetype, 'course-view-') && $this->page->user_is_editing()) {
            $this->page->requires->js_call_amd('theme_ltq/course_editor', 'init');
        }
    }

    /**
     * Header of the page. On the course page of learners, the initial state of the sections is set before the
     * sections are rendered (US-E03-002 AK1).
     *
     * @return string HTML.
     */
    public function header() {
        try {
            course_sections::init_preference($this->page);
        } catch (\moodle_exception $e) {
            debugging('The initial state of the sections could not be set: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return parent::header();
    }

    /**
     * Course header of the core plus progress and "Continue learning" of the course (US-E03-001).
     *
     * The core passes this output to core/full_header as courseheader; the override of the theme shows it below the
     * title. Without block_ltqnext, with its feature switched off or for people without a learner role the output
     * of the core stays unchanged.
     *
     * @return string HTML.
     */
    public function course_header() {
        return parent::course_header() . $this->ltq_announcement() . $this->ltq_course_header();
    }

    /**
     * Announcement button and notice of the current course (US-E09-005).
     *
     * @return string HTML, or an empty string.
     */
    public function ltq_announcement(): string {
        $context = announcement::export($this->page);
        if ($context === null) {
            return '';
        }
        if ($context['notice'] !== null) {
            $this->page->requires->js_call_amd('theme_ltq/announcement', 'init');
        }
        return $this->render_from_template('theme_ltq/announcement', $context);
    }

    /**
     * Progress and "Continue learning" of the current course for learners (US-E03-001 AK1 to AK3).
     *
     * @return string HTML, or an empty string.
     */
    public function ltq_course_header(): string {
        $context = course_header::export($this->page);
        if ($context === null) {
            return '';
        }
        $this->page->requires->js_call_amd('theme_ltq/course_header', 'init');
        return $this->render_from_template('theme_ltq/course_header', $context);
    }

    /**
     * Navigation between activities with visible labels and the reason of a locked next activity (US-E03-009).
     *
     * The choice of the core is kept: activities the person can open, not in stealth mode, with a URL and of a type
     * shown on the course page. Unlike Boost, the navigation is also shown with the course index, because the
     * course index is hidden on small screens and in a closed drawer. The next activity that is locked (shown on the
     * course page with availability information) is named with its reason; the link goes to the next activity that
     * is available.
     *
     * @return string HTML, or an empty string.
     */
    public function activity_navigation() {
        $context = $this->page->context;
        if (
            ($this->page->pagelayout !== 'incourse' && $this->page->pagelayout !== 'frametop')
            || $context->contextlevel != CONTEXT_MODULE || !$this->page->cm || $this->page->cm->is_stealth()
        ) {
            return '';
        }
        $data = $this->ltq_activity_navigation_data($this->page->cm);
        if ($data === null) {
            return '';
        }
        $this->ltqactivitynavigation = true;
        return $this->render_from_template('core_course/activity_navigation', $data);
    }

    /**
     * Sticky footer of the linear navigation of the core (from 5.3, QA-TH0.2.0-003).
     *
     * The core renders core_courseformat\output\local\linearnavigation\footer_content through this method of the
     * renderer when it exists (renderer_base::render()); on 5.1 and 5.2 the class does not exist and the method is not
     * called. When the page shows the activity navigation of the theme, the override of the template leaves out
     * "Previous" and "Next" of the core, so there is one navigation with the names of the activities; the completion
     * control of the core and "Back to course" stay. Otherwise the output of the core stays unchanged.
     *
     * @param \core\output\named_templatable $footer Content of the footer.
     * @return string HTML.
     */
    protected function render_local__linearnavigation__footer_content(\core\output\named_templatable $footer): string {
        $data = (array) $footer->export_for_template($this);
        if ($this->ltqactivitynavigation) {
            $data['ltqactivitynavigation'] = true;
            $data['ltqcourseurl'] = course_get_url($this->page->course)->out(false);
        }
        return $this->render_from_template($footer->get_template_name($this), $data);
    }

    /**
     * Whether the activity navigation of the theme has been rendered on this page.
     *
     * @return bool
     */
    public function ltq_has_activity_navigation(): bool {
        return $this->ltqactivitynavigation;
    }

    /**
     * Context of the activity navigation for an activity.
     *
     * @param \core_course\cm_info $current Activity of the page.
     * @return array|null Context for core_course/activity_navigation, null when there is nothing to show.
     */
    public function ltq_activity_navigation_data(\core_course\cm_info $current): ?array {
        $course = $current->get_course();
        $available = [];
        $lockedafter = [];
        $position = null;
        foreach (get_fast_modinfo($course->id)->get_cms() as $module) {
            if ($module->is_stealth() || empty($module->url) || !$module->is_of_type_that_can_display()) {
                continue;
            }
            if ($module->uservisible) {
                if ($module->id == $current->id) {
                    $position = count($available);
                }
                $available[] = $module;
            } else if (
                $position !== null && $module->is_visible_on_course_page() && !empty($module->availableinfo)
                && count($available) === $position + 1
            ) {
                // Locked activities between the current one and the next available one.
                $lockedafter[] = $module;
            }
        }
        if ($position === null || (count($available) <= 1 && !$lockedafter)) {
            return null;
        }
        $prev = $available[$position - 1] ?? null;
        $next = $available[$position + 1] ?? null;

        $activitylist = [];
        foreach ($available as $module) {
            if ($module->id == $current->id) {
                continue;
            }
            $url = new \moodle_url($module->url, ['forceview' => 1]);
            $activitylist[$url->out(false)] = $this->ltq_activity_name($module, true);
        }
        $renderable = new \core_course\output\activity_navigation($prev, $next, $activitylist);
        $data = (array) $renderable->export_for_template($this);

        $ltq = ['prev' => null, 'next' => null, 'locked' => null];
        foreach (['prev' => $prev, 'next' => $next] as $key => $module) {
            if ($module) {
                $ltq[$key] = [
                    'url' => (new \moodle_url($module->url, ['forceview' => 1]))->out(false),
                    'name' => $this->ltq_activity_name($module, false),
                ];
            }
        }
        if ($lockedafter) {
            $locked = reset($lockedafter);
            $ltq['locked'] = [
                'name' => $this->ltq_activity_name($locked, false),
                'reason' => \core_availability\info::format_info($locked->availableinfo, $course),
            ];
        }
        $data['ltq'] = $ltq;
        return $data;
    }

    /**
     * Name of an activity as plain text, with the note "(hidden)" for activities hidden from students as in the core.
     *
     * @param \core_course\cm_info $module Activity.
     * @param bool $escaped Whether the name is escaped for HTML (for the activity selector of the core).
     * @return string
     */
    protected function ltq_activity_name(\core_course\cm_info $module, bool $escaped): string {
        $name = format_string($module->name, true, ['context' => $module->context, 'escape' => $escaped]);
        if (!$module->visible) {
            $name .= ' ' . get_string('hiddenwithbrackets');
        }
        return $name;
    }

    /**
     * Colour of the pattern of courses without an image: the primary colour of the theme, including the brand colour
     * (US-E02-003 AK3). Falls back to the course colours of the core.
     *
     * @param int $id Course id.
     * @return string Hex colour.
     */
    public function get_generated_color_for_id($id) {
        return palette::colour('ltq-color-action-primary-bg', 'light') ?? parent::get_generated_color_for_id($id);
    }

    /**
     * Initialise the colour mode module once per page.
     */
    protected function ltq_init_colourmode_js(): void {
        if ($this->colourmodejs) {
            return;
        }
        $this->colourmodejs = true;
        $this->page->requires->js_call_amd('theme_ltq/colourmode', 'init', [
            compat::colour_preference(),
            compat::colour_cookie_attributes(),
            colour_mode::can_store_preference(),
        ]);
    }

    /**
     * Whether the primary navigation is rendered by React (from 5.3). The navbar override then includes
     * core/primarymoremenu, before that core/moremenu. Navigation follows the theme through tokens (OP-5.FP01).
     *
     * @return bool
     */
    public function ltq_uses_react_navigation(): bool {
        return compat::has_react_design_system();
    }

    /**
     * Alternative text of the logo: the configured text, else the site name (US-E15-001 AK4).
     *
     * @return string Plain text, escaped by the template.
     */
    public function ltq_logo_alt(): string {
        global $SITE;
        $alt = trim((string) get_config('theme_ltq', 'logoalt'));
        if ($alt !== '') {
            // Multilang content and filters apply as for the site name (QA-T0.1.0-013).
            return format_string($alt, true, ['context' => \context_system::instance(), 'escape' => false]);
        }
        return format_string($SITE->shortname, true, ['context' => \context_course::instance(SITEID), 'escape' => false]);
    }

    /**
     * URL of the theme logo, if one is configured.
     *
     * @return \moodle_url|null
     */
    protected function ltq_logo_url(): ?\moodle_url {
        $logo = get_config('theme_ltq', 'logo');
        if (empty($logo)) {
            return null;
        }
        return \moodle_url::make_pluginfile_url(
            \context_system::instance()->id,
            'theme_ltq',
            'logo',
            theme_get_revision(),
            '/',
            ltrim($logo, '/')
        );
    }

    /**
     * The logo of the theme replaces the core logo when configured.
     *
     * @param int $maxwidth The maximum width, or null.
     * @param int $maxheight The maximum height, or null.
     * @return \moodle_url|false
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        return $this->ltq_logo_url() ?? parent::get_logo_url($maxwidth, $maxheight);
    }

    /**
     * The logo of the theme replaces the compact core logo when configured.
     *
     * @param int $maxwidth The maximum width, or null.
     * @param int $maxheight The maximum height, or null.
     * @return \moodle_url|false
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        return $this->ltq_logo_url() ?? parent::get_compact_logo_url($maxwidth, $maxheight);
    }

    /**
     * Main region of the page.
     *
     * On the course page the region "course_after_sections" follows below the content of the core (EP-01).
     * On the site front page the slot "frontpage" comes first, the core front page content follows below it. On the
     * login page (page type login-index; other pages with the layout login, such as sign-up, forgotten password or
     * MFA, stay unchanged) the slot "login" surrounds the output of the core: the content of the slot is placed around
     * {@see slot_content::CORE_MARKER}, where the login form of the core appears unchanged; without the marker the
     * content of the slot comes first. Without content in the slot the core output stays unchanged.
     * On the main page of an assignment the grading progress (people who grade) and the submission status
     * (learners) come first, above the output of the core (packages 2a and 2b, decision on OP-7.T12). On the course
     * page the learning path comes first in the same way (US-E07-003).
     *
     * @return string HTML fragment.
     */
    public function main_content() {
        $main = $this->ltq_add_course_region(parent::main_content());
        $areas = $this->ltq_assign_areas() . $this->ltq_learning_path();
        $opening = '<div role="main">';
        if ($areas !== '' && str_starts_with($main, $opening)) {
            return $opening . $areas . substr($main, strlen($opening));
        }
        $slotname = match ($this->page->pagelayout) {
            'frontpage' => slot_content::FRONTPAGE,
            'login' => $this->page->pagetype === 'login-index' ? slot_content::LOGIN : null,
            default => null,
        };
        if ($slotname === null) {
            return $main;
        }
        $slot = $this->ltq_slot($slotname);
        $opening = '<div role="main">';
        $closing = '</div>';
        if ($slot === '' || !str_starts_with($main, $opening) || !str_ends_with($main, $closing)) {
            return $main;
        }
        $core = substr($main, strlen($opening), -strlen($closing));
        $position = strpos($slot, slot_content::CORE_MARKER);
        if ($slotname === slot_content::LOGIN && $position !== false) {
            $inner = substr($slot, 0, $position) . $core . str_replace(
                slot_content::CORE_MARKER,
                '',
                substr($slot, $position + strlen(slot_content::CORE_MARKER))
            );
            $attributes = ['data-ltq-slot' => $slotname];
            return $opening . \html_writer::div($inner, 'ltq-slot ltq-slot-' . $slotname, $attributes) . $closing;
        }
        $slot = str_replace(slot_content::CORE_MARKER, '', $slot);
        $wrapped = \html_writer::div($slot, 'ltq-slot ltq-slot-' . $slotname, ['data-ltq-slot' => $slotname]);
        return $opening . $wrapped . $core . $closing;
    }

    /**
     * Learning path of the current course for learners (US-E07-003).
     *
     * A failure must not break the page of the core: it is reported as debugging message and nothing is added.
     *
     * @return string HTML, or an empty string.
     */
    public function ltq_learning_path(): string {
        try {
            $context = learning_path::export($this->page);
            return $context === null ? '' : $this->render_from_template('theme_ltq/learning_path', $context);
        } catch (\Throwable $e) {
            debugging('The learning path could not be shown: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
    }

    /**
     * Add the region below the list of sections to the main region of the course page (US-E28-001 AK1).
     *
     * The page of a single section (course-view-section-*) has no list of sections and gets no region.
     *
     * @param string $main Main region of the core.
     * @return string
     */
    private function ltq_add_course_region(string $main): string {
        $pagetype = (string) $this->page->pagetype;
        if (
            $this->page->pagelayout !== 'course' || !str_starts_with($pagetype, 'course-view-')
                || str_starts_with($pagetype, 'course-view-section-') || !str_ends_with($main, '</div>')
        ) {
            return $main;
        }
        $region = $this->ltq_region(region_extend::COURSE_AFTER_SECTIONS);
        return $region === '' ? $main : substr($main, 0, -strlen('</div>')) . $region . '</div>';
    }

    /**
     * Content of an output region, collected through the hook {@see region_extend}.
     *
     * Every factory is called and rendered on its own, so a failure only loses that contribution (US-E28-001 AK3).
     * A callback that fails itself ends the dispatch; contributions registered before it are still shown.
     *
     * @param string $region Region name.
     * @return string HTML in a wrapper, or an empty string without any output (US-E28-001 AK2).
     */
    public function ltq_region(string $region): string {
        $hook = new region_extend($region, $this->page->context, (string) $this->page->pagetype);
        try {
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            $this->ltq_log_region_failure($region, 'a callback', $e);
        }
        $html = '';
        foreach ($hook->get_contributions() as $contribution) {
            try {
                $renderable = $contribution['factory']();
                if ($renderable !== null) {
                    $html .= $this->render($renderable);
                }
            } catch (\Throwable $e) {
                $this->ltq_log_region_failure($region, $contribution['component'], $e);
            }
        }
        return trim($html) === '' ? '' : \html_writer::div($html, '', ['data-ltq-region' => $region]);
    }

    /**
     * Log a failed contribution to a region, also on sites without debugging.
     *
     * @param string $region Region name.
     * @param string $source Component, or a description of the source.
     * @param \Throwable $e The failure.
     */
    private function ltq_log_region_failure(string $region, string $source, \Throwable $e): void {
        $message = "theme_ltq: region {$region}: {$source} failed: " . get_class($e) . ': ' . $e->getMessage();
        debugging($message, DEBUG_DEVELOPER);
        if (!PHPUNIT_TEST) {
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
            error_log($message);
        }
    }

    /**
     * Grading progress and submission status on the main page of an assignment (US-E06-009, US-E06-017).
     *
     * A failure must not break the page of the core: any error, also an \Error or a TypeError of the API of
     * mod_assign in another branch, is reported as debugging message and nothing is added (QA-TH0.3.0-008).
     *
     * @return string HTML, or an empty string.
     */
    public function ltq_assign_areas(): string {
        if (!assign_progress::is_assign_view($this->page)) {
            return '';
        }
        $html = '';
        try {
            foreach ($this->ltq_assign_exporters() as $template => $exporter) {
                $context = $exporter($this->page);
                if ($context !== null) {
                    $html .= $this->render_from_template($template, $context);
                }
            }
        } catch (\Throwable $e) {
            debugging('The areas of the assignment could not be shown: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
        return $html;
    }

    /**
     * Areas of the main page of an assignment: template name and the callable that exports its context.
     *
     * @return array Callables taking the page and returning the context or null, keyed by template name.
     */
    public function ltq_assign_exporters(): array {
        return [
            'theme_ltq/assign_grading_progress' => [assign_progress::class, 'export'],
            'theme_ltq/assign_submission_status' => [assign_status::class, 'export'],
        ];
    }

    /**
     * Content of a slot, collected through the hook {@see slot_content}.
     *
     * A failing callback must not break the page: the error is reported as debugging message and the slot stays
     * empty, so the core output is shown.
     *
     * @param string $slot Slot name.
     * @return string HTML, or an empty string.
     */
    public function ltq_slot(string $slot): string {
        $hook = new slot_content($slot, $this->page);
        try {
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging('Slot ' . $slot . ' could not be filled: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
        return $hook->get_content();
    }
}
