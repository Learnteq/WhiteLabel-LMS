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
 * Collapse and expand the further activities of the block without reloading the page.
 *
 * Without JavaScript the toggle submits a form that stores the preference. With JavaScript the module switches the
 * list and aria-expanded at once and stores the preference through the web service of the core.
 *
 * @module     block_ltqnext/preferences
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Notification from 'core/notification';
import Pending from 'core/pending';

/** @var {string} Name of the user preference. */
const PREFERENCE = 'block_ltqnext_collapsed';

/**
 * Switch the list of further activities.
 *
 * @param {HTMLButtonElement} toggle Toggle button.
 */
const switchList = (toggle) => {
    const list = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!list) {
        return;
    }
    const collapse = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', collapse ? 'false' : 'true');
    list.hidden = collapse;
    const pending = new Pending('block_ltqnext/preferences:toggle');
    setUserPreference(PREFERENCE, collapse ? 1 : 0)
        .then(() => pending.resolve())
        .catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
};

/**
 * Initialise the block.
 *
 * @param {string} rootId Id of the root element of the block.
 */
export const init = (rootId) => {
    const root = document.getElementById(rootId);
    if (!root) {
        return;
    }
    const toggle = root.querySelector('[data-action="block_ltqnext-toggle"]');
    if (!toggle) {
        return;
    }
    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        switchList(toggle);
    });
};
