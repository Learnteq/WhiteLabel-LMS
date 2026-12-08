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
 * Host side of the builder preview (ADR-0015 decisions 7 and 8, requirement N5).
 *
 * The preview runs in an iframe with sandbox="allow-scripts" and without allow-same-origin, so its document has an
 * opaque origin and messages from it arrive with the origin "null". A message is accepted only if it comes from the
 * window of this iframe and carries the token of the current preview address. The host sets the height of the
 * iframe with its height attribute and passes colour mode, writing direction and the selected block to the preview.
 *
 * @module     local_ltqbuilder/preview_host
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {string} Prefix of the message types. */
const PREFIX = 'ltqbuilder:';

/**
 * Token of a preview address.
 *
 * @param {HTMLIFrameElement} frame The iframe.
 * @returns {string}
 */
const tokenOf = (frame) => {
    try {
        return new URL(frame.src, window.location.href).searchParams.get('token') || '';
    } catch (e) {
        return '';
    }
};

/**
 * Colour mode the host page shows.
 *
 * @returns {string} light or dark.
 */
const hostMode = () => (document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light');

/**
 * Connect one preview iframe.
 *
 * @param {HTMLIFrameElement} frame The iframe.
 * @param {Object} [options] Keys mode, dir, selected (initial values) and onSelect, onReady (callbacks).
 * @returns {Object} Controller with set(values) to change mode, dir or selected.
 */
export const connect = (frame, options = {}) => {
    const values = {mode: options.mode || hostMode(), dir: options.dir || '', selected: options.selected || ''};
    const send = (message) => {
        const token = tokenOf(frame);
        if (token && frame.contentWindow) {
            // The target origin must be "*" because the sandboxed document has an opaque origin.
            frame.contentWindow.postMessage(Object.assign({token: token}, message), '*');
        }
    };
    const sendAll = () => {
        send({type: PREFIX + 'mode', mode: values.mode});
        if (values.dir) {
            send({type: PREFIX + 'dir', dir: values.dir});
        }
        if (values.selected) {
            send({type: PREFIX + 'select', id: values.selected});
        }
    };
    window.addEventListener('message', (event) => {
        if (event.source !== frame.contentWindow || event.origin !== 'null') {
            return;
        }
        const data = event.data;
        const token = tokenOf(frame);
        if (!data || typeof data !== 'object' || !token || data.token !== token || typeof data.type !== 'string') {
            return;
        }
        if (data.type === PREFIX + 'ready') {
            sendAll();
            if (options.onReady) {
                options.onReady();
            }
        }
        if ((data.type === PREFIX + 'ready' || data.type === PREFIX + 'height') && Number.isFinite(data.height)) {
            frame.height = String(Math.min(Math.max(Math.round(data.height), 200), 20000));
        }
        if (data.type === PREFIX + 'select' && typeof data.id === 'string' && options.onSelect) {
            options.onSelect(data.id);
        }
    });
    return {
        set: (changes) => {
            Object.assign(values, changes);
            sendAll();
        },
    };
};

/**
 * Initialise all preview iframes that match a selector; they follow the colour mode of the host page.
 *
 * @param {string} selector CSS selector of the iframes.
 */
export const init = (selector) => {
    document.querySelectorAll(selector).forEach((frame) => {
        const preview = connect(frame);
        const observer = new MutationObserver(() => preview.set({mode: hostMode()}));
        observer.observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']});
    });
};
