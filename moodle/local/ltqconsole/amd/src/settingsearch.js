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
 * Settings search of the control console: hits follow the typing.
 *
 * Without this module the form is sent by GET and the page shows the same hits.
 *
 * @module     local_ltqconsole/settingsearch
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Templates from 'core/templates';

/** @type {number} Pause after the last key before the search starts, in milliseconds. */
const DELAY = 150;

/**
 * Start the search for the field on the page.
 */
export const init = () => {
    const root = document.querySelector('[data-region="ltq-settingsearch"]');
    if (!root) {
        return;
    }
    const input = root.querySelector('input[name="q"]');
    const status = root.querySelector('[data-region="ltq-settingsearch-status"]');
    const results = root.querySelector('[data-region="ltq-settingsearch-results"]');
    let timer = null;
    let sequence = 0;

    const search = async() => {
        const current = ++sequence;
        try {
            const response = await Ajax.call([{
                methodname: 'local_ltqconsole_search_settings',
                args: {query: input.value},
            }])[0];
            if (current !== sequence) {
                // A newer search is on its way.
                return;
            }
            const {html, js} = await Templates.renderForPromise('local_ltqconsole/settings_results', response);
            if (current !== sequence) {
                return;
            }
            await Templates.replaceNodeContents(results, html, js);
            status.textContent = response.status;
        } catch (error) {
            Notification.exception(error);
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(search, DELAY);
    });
};
