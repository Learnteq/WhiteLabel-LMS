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

namespace local_ltqassessment\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the assessment presets in the settings form of activities. */
    public const FEATURE_PRESETS = 'local_ltqassessment:presets';

    /** @var string Feature key of the grade scheme assistant. */
    public const FEATURE_GRADESCHEME = 'local_ltqassessment:gradescheme';

    /**
     * Declare the feature keys of both parts in the control console (ADR-0013). Both are on by default and can be
     * switched per category and course.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE_PRESETS,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_presets',
            description: 'feature_presets_desc',
        );
        $hook->add_feature(
            self::FEATURE_GRADESCHEME,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_gradescheme',
            description: 'feature_gradescheme_desc',
        );
    }
}
