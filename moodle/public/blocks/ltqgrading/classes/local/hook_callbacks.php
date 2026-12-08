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

namespace block_ltqgrading\local;

use block_ltqgrading\hook\source_registration;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the block (ADR-0013). */
    public const FEATURE = 'block_ltqgrading';

    /**
     * Declare the feature key in the control console (ADR-0013). On by default, switchable per category and course.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_grading',
            description: 'feature_grading_desc',
        );
    }

    /**
     * Register the sources of the block: assignments, quizzes and forums.
     *
     * @param source_registration $hook Hook.
     * @return void
     */
    public static function register_sources(source_registration $hook): void {
        $hook->add_source(new source\assign());
        $hook->add_source(new source\quiz());
        $hook->add_source(new source\forum());
    }
}
