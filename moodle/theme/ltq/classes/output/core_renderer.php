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

use theme_ltq\hook\slot_content;
use theme_ltq\local\colour_mode;
use theme_ltq\local\compat;

/**
 * The one renderer of theme_ltq (ADR-0014 decision 1).
 *
 * Provides the context for the template overrides: colour mode toggle, logo and its alternative text. Fills the
 * slots of the theme through the hook {@see slot_content} (ADR-0015 decision 1).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /** @var bool Whether the colour mode module has been initialised on this page. */
    private bool $colourmodejs = false;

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
        return parent::standard_head_html();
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
     * On the site front page the slot "frontpage" comes first, the core front page content follows below it. On the
     * login page (page type login-index; other pages with the layout login, such as sign-up, forgotten password or
     * MFA, stay unchanged) the slot "login" surrounds the output of the core: the content of the slot is placed around
     * {@see slot_content::CORE_MARKER}, where the login form of the core appears unchanged; without the marker the
     * content of the slot comes first. Without content in the slot the core output stays unchanged.
     *
     * @return string HTML fragment.
     */
    public function main_content() {
        $main = parent::main_content();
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
