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
 * Progress of the course header after the manual completion of an activity was toggled (US-E03-003 AK2).
 *
 * The core toggles the manual completion without reloading the page and reports it with the event
 * core_course/events manualCompletionToggled. The module updates percentage, count and bar of the course header
 * (US-E03-001) from that event, only for activities that block_ltqnext counts for the progress (data-cmids,
 * QA-TH0.2.0-008); without that list the values stay until the next page load. The text of the progress is a polite
 * live region, so the new value is announced.
 *
 * @module     theme_ltq/course_header
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import CourseEvents from 'core_course/events';
import {getStrings} from 'core/str';
import Notification from 'core/notification';
import Pending from 'core/pending';

const SELECTORS = {
    ROOT: '[data-region="ltq-course-header"][data-total]',
    PERCENT: '[data-region="ltq-course-percent"]',
    COUNT: '[data-region="ltq-course-count"]',
    BAR: '[data-region="ltq-course-bar"]',
};

/** @var {boolean} Whether the listener is registered. */
let registered = false;

/**
 * Update the progress after a toggle.
 *
 * @param {CustomEvent} e Event of the core.
 * @returns {Promise}
 */
const handleToggle = (e) => {
    const root = document.querySelector(SELECTORS.ROOT);
    if (!root || !e.detail) {
        return Promise.resolve();
    }
    const counted = (root.dataset.cmids || '').split(',').filter((id) => id !== '');
    if (!counted.includes(String(e.detail.cmid))) {
        return Promise.resolve();
    }
    const total = parseInt(root.dataset.total, 10);
    let completed = parseInt(root.dataset.completed, 10) + (e.detail.completed ? 1 : -1);
    completed = Math.max(0, Math.min(total, completed));
    const percent = total > 0 ? Math.floor(completed * 100 / total) : 0;
    root.dataset.completed = String(completed);
    const pending = new Pending('theme_ltq/course_header:update');
    return getStrings([
        {key: 'courseheader:percent', component: 'theme_ltq', param: percent},
        {key: 'courseheader:count', component: 'theme_ltq', param: {completed: completed, total: total}},
    ])
        .then(([percenttext, counttext]) => {
            root.querySelector(SELECTORS.PERCENT).textContent = percenttext;
            root.querySelector(SELECTORS.COUNT).textContent = counttext;
            root.querySelector(SELECTORS.BAR).style.width = `${percent}%`;
            return percent;
        })
        .catch(Notification.exception)
        .finally(() => pending.resolve());
};

/**
 * Listen to the toggles of the manual completion on the page.
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    document.addEventListener(CourseEvents.manualCompletionToggled, handleToggle);
};
