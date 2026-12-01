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
    }

    /**
     * Fill the front page slot of theme_ltq with the published front page (ADR-0015 decision 1).
     *
     * Only the slot frontpage is served in this release. Without a published page, with the feature switched off
     * or for visitors who may not see the page, nothing is added and the theme shows the core front page.
     *
     * @param \theme_ltq\hook\slot_content $hook The hook.
     * @return void
     */
    public static function slot_content(\theme_ltq\hook\slot_content $hook): void {
        if ($hook->slot !== 'frontpage') {
            return;
        }
        $context = \context_system::instance();
        if (!feature::enabled($context)) {
            return;
        }
        $html = page_html::render_published('frontpage', $context);
        if ($html !== '') {
            $hook->add_content($html, 'local_ltqbuilder');
        }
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
