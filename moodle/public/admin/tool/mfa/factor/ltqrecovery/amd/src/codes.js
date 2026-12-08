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
 * Buttons of the one-time display of recovery codes: copy, download as a text file and print.
 *
 * Everything happens in the browser; the codes are never sent to the server again. Results are announced in a live
 * region, so that screen reader users hear them.
 *
 * @module     factor_ltqrecovery/codes
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Notification from 'core/notification';

/**
 * Text of the codes for copying and the file: heading, empty line, one numbered code per line.
 *
 * @param {HTMLElement} root Region of the codes.
 * @param {boolean} withHeading Whether the heading line is included.
 * @returns {string}
 */
const codesText = (root, withHeading) => {
    const codes = Array.from(root.querySelectorAll('[data-code]'))
        .map((element, index) => `${index + 1}. ${element.dataset.code}`);
    const lines = withHeading ? [root.dataset.heading, ''].concat(codes) : codes;
    return lines.join('\n') + '\n';
};

/**
 * Announce a result in the live region.
 *
 * @param {HTMLElement} root Region of the codes.
 * @param {string} key String key of factor_ltqrecovery.
 * @returns {Promise}
 */
const announce = (root, key) => getString(key, 'factor_ltqrecovery').then((text) => {
    const region = root.querySelector('[data-region="announce"]');
    region.textContent = '';
    window.setTimeout(() => {
        region.textContent = text;
    }, 50);
    return text;
});

/**
 * Copy with a hidden text area where the Clipboard API is not available (for example without HTTPS).
 *
 * @param {string} text Text to copy.
 * @returns {boolean} Whether the browser reported success.
 */
const copyFallback = (text) => {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', 'readonly');
    area.className = 'visually-hidden';
    document.body.appendChild(area);
    area.select();
    let copied = false;
    try {
        copied = document.execCommand('copy');
    } catch (error) {
        copied = false;
    }
    area.remove();
    return copied;
};

/**
 * Copy the codes to the clipboard.
 *
 * @param {HTMLElement} root Region of the codes.
 * @returns {Promise}
 */
const copyCodes = (root) => {
    const text = codesText(root, false);
    const clipboard = navigator.clipboard && window.isSecureContext
        ? navigator.clipboard.writeText(text).then(() => true).catch(() => copyFallback(text))
        : Promise.resolve(copyFallback(text));
    return clipboard.then((copied) => announce(root, copied ? 'copied' : 'copyfailed'));
};

/**
 * Offer the codes as a text file.
 *
 * @param {HTMLElement} root Region of the codes.
 * @returns {Promise}
 */
const downloadCodes = (root) => {
    const blob = new Blob([codesText(root, true)], {type: 'text/plain;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = root.dataset.filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    return announce(root, 'downloaded');
};

/**
 * Initialise the buttons of the region.
 *
 * @param {string} id Id of the region of the codes.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    const actions = root.querySelector('[data-region="actions"]');
    actions.hidden = false;
    actions.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }
        event.preventDefault();
        let result;
        switch (button.dataset.action) {
            case 'copy':
                result = copyCodes(root);
                break;
            case 'download':
                result = downloadCodes(root);
                break;
            case 'print':
                window.print();
                result = Promise.resolve();
                break;
            default:
                result = Promise.resolve();
        }
        result.catch(Notification.exception);
    });
};
