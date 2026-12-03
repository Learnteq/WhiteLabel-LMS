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

namespace theme_ltq\local;

/**
 * Primary actions of the reference pages, which have a target size of at least 44 x 44 px (US-E04-002 AK3).
 *
 * The list is the marking the story asks for: the stylesheet scss/ltq/_responsive.scss applies the size to exactly
 * these selectors (between the markers primary-actions:start and primary-actions:end), and the tests read the list
 * to measure the actions. Own templates of the theme mark primary actions with the class ltq-primary-action.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class primary_actions {
    /** @var string[] Action name and CSS selector. */
    public const SELECTORS = [
        'marked' => '.ltq-primary-action',
        'login' => '#loginbtn',
        'submit' => '#page-mod-assign-view .submissionaction .btn-primary',
        'submitform' => '#page-mod-assign-editsubmission #id_submitbutton',
        'nextpage' => '#page-mod-quiz-attempt #mod_quiz-next-nav',
        'finishattempt' => '#page-mod-quiz-summary .btn-finishattempt .btn',
    ];

    /**
     * Selectors of the primary actions in the stylesheet, in their order.
     *
     * @param string $scss Content of scss/ltq/_responsive.scss.
     * @return string[]
     */
    public static function selectors_in_stylesheet(string $scss): array {
        if (!preg_match('~primary-actions:start \*/(.*?)\{~s', $scss, $matches)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $matches[1]))));
    }
}
