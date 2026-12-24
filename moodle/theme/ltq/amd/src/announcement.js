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
 * Closing of the announcement notice in the course header (US-E09-005 AK3, AK4).
 *
 * The closed announcement is stored as a user preference of the core, the focus moves to the course heading.
 *
 * @module     theme_ltq/announcement
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Notification from 'core/notification';
import Pending from 'core/pending';

/** @var {boolean} Whether the listener is registered. */
let registered = false;

/**
 * Close the notice.
 *
 * @param {Event} e Click event.
 */
const handleClick = (e) => {
    const button = e.target.closest('[data-action="ltq-close-announcement"]');
    if (!button) {
        return;
    }
    const notice = button.closest('[data-region="ltq-announcement"]');
    const heading = document.querySelector('#page-header h1, h1');
    if (heading) {
        heading.setAttribute('tabindex', '-1');
        heading.focus();
    }
    notice.remove();

    const pending = new Pending('theme_ltq/announcement:close');
    setUserPreference(`theme_ltq_announcement_${notice.dataset.courseid}`, notice.dataset.discussionid)
        .catch(Notification.exception)
        .finally(() => pending.resolve());
};

/**
 * Listen to the close button.
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    document.addEventListener('click', handleClick);
};
