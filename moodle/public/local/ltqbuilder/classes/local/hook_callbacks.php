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

namespace local_ltqbuilder\local;

use local_ltqbuilder\block;
use local_ltqbuilder\hook\block_registration;
use local_ltqbuilder\local\render\page_html;
use local_ltqbuilder\persistent\page;

/**
 * Hook callbacks of local_ltqbuilder.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Register the block types of the builder itself.
     *
     * @param block_registration $hook The hook.
     * @return void
     */
    public static function register_block_types(block_registration $hook): void {
        $hook->add_block_type(new block\hero());
        $hook->add_block_type(new block\heading());
        $hook->add_block_type(new block\text());
        $hook->add_block_type(new block\image());
        $hook->add_block_type(new block\button());
        $hook->add_block_type(new block\cardgrid());
        $hook->add_block_type(new block\courselist());
        $hook->add_block_type(new block\imagetext());
        $hook->add_block_type(new block\categorytiles());
        $hook->add_block_type(new block\faq());
        $hook->add_block_type(new block\testimonial());
        $hook->add_block_type(new block\stats());
        $hook->add_block_type(new block\video());
        $hook->add_block_type(new block\events());
        $hook->add_block_type(new block\logos());
        $hook->add_block_type(new block\contact());
        $hook->add_block_type(new block\loginform());
    }

    /**
     * On the login page, remove the copies of unsaved editor documents from the browser (local_ltqbuilder/local/editor/
     * backup), so nothing stays in the browser after a logout on a shared computer.
     *
     * @param \core\hook\output\before_footer_html_generation $hook The hook.
     * @return void
     */
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        if ($PAGE->pagetype !== 'login-index') {
            return;
        }
        $PAGE->requires->js_call_amd('local_ltqbuilder/local/editor/backup', 'init');
    }

    /**
     * Fill the slots frontpage and login of theme_ltq with the published page of that kind (ADR-0015 decision 1).
     *
     * Without a published page, with the feature switched off or for visitors who may not see the page, nothing is
     * added and the theme shows the output of the core. On the login page the login block marks where the theme puts
     * the output of the core (login form, identity providers, messages); the core form is never replaced.
     *
     * @param \theme_ltq\hook\slot_content $hook The hook.
     * @return void
     */
    public static function slot_content(\theme_ltq\hook\slot_content $hook): void {
        if (!in_array($hook->slot, ['frontpage', 'login'], true)) {
            return;
        }
        $context = \context_system::instance();
        if (!feature::enabled($context)) {
            return;
        }
        $html = page_html::render_published($hook->slot, $context);
        if ($html === '') {
            return;
        }
        if ($hook->slot === 'login') {
            $marker = compat::slot_core_marker();
            if ($marker === null || !str_contains($html, block\loginform::MARKER)) {
                // Without the login block the output of the core could end up in the wrong place: leave the slot empty.
                return;
            }
            $html = preg_replace('/' . preg_quote(block\loginform::MARKER, '/') . '/', $marker, $html, 1);
            $html = str_replace(block\loginform::MARKER, '', $html);
        }
        $hook->add_content($html, 'local_ltqbuilder');
    }

    /**
     * Declare the feature key of the builder in the control console (ADR-0013), off by default.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook The hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            feature::KEY,
            default: false,
            levels: [CONTEXT_SYSTEM],
            title: 'feature',
            description: 'feature_desc',
            datacounter: [self::class, 'count_pages'],
        );
    }

    /**
     * Number of builder pages, shown before the builder is switched off.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_pages(\context $context): int {
        return page::count_records();
    }
}
