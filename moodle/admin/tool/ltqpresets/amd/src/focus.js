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

/**
 * Move the focus to the result of an action after the page loaded.
 *
 * The admin pages work without JavaScript. With JavaScript, the heading of the result (preview after an import,
 * run details after applying or reverting, result of a comparison) receives the focus, so keyboard and screen
 * reader users continue at the result instead of the top of the page.
 *
 * @module     tool_ltqpresets/focus
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Focus the element with the given id if it exists.
 *
 * @param {string} id Id of an element with tabindex -1.
 */
export const init = (id) => {
    const target = document.getElementById(id);
    if (target) {
        target.focus({preventScroll: false});
    }
};
