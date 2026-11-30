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
 * Confirmation dialog before a feature is switched off in the control console.
 *
 * @module     local_ltqconsole/console
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {saveCancelPromise} from 'core/notification';
import {getStrings} from 'core/str';

/**
 * Escape text for use in markup.
 *
 * @param {string} text Plain text.
 * @returns {string}
 */
const escapeText = (text) => {
    const element = document.createElement('span');
    element.textContent = text;
    return element.innerHTML;
};

/**
 * Ask for confirmation and submit the form afterwards.
 *
 * The title is plain text and is escaped here. The message is escaped on the server.
 *
 * @param {HTMLFormElement} form Switch form.
 * @returns {Promise<void>}
 */
const confirmAndSubmit = async(form) => {
    const [title, label] = await getStrings([
        {key: 'confirmofftitle', component: 'local_ltqconsole', param: escapeText(form.dataset.ltqTitle ?? '')},
        {key: 'turnoff', component: 'local_ltqconsole'},
    ]);
    try {
        await saveCancelPromise(title, form.dataset.ltqConfirm, label);
    } catch (error) {
        // The dialog was cancelled, nothing is changed.
        return;
    }
    form.querySelector('input[name="confirm"]').value = '1';
    form.submit();
};

/**
 * Initialise the console.
 *
 * @param {string} rootSelector Selector of the console region.
 */
export const init = (rootSelector) => {
    const root = document.querySelector(rootSelector);
    if (!root) {
        return;
    }
    // After switching, the page reloads with the switch as anchor. Keep the keyboard position there.
    if (window.location.hash.startsWith('#ltq-feature-')) {
        const target = root.querySelector(window.location.hash.replace(/[^#\w-]/g, ''));
        if (target) {
            target.focus();
        }
    }
    root.addEventListener('submit', (event) => {
        const form = event.target.closest('form.ltq-switch-form[data-ltq-confirm]');
        if (!form) {
            return;
        }
        event.preventDefault();
        confirmAndSubmit(form);
    });
};
