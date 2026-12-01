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
 * Preview side of the builder preview (ADR-0015 decisions 7 and 8, requirement N5).
 *
 * Runs inside the sandboxed iframe. It reports that the preview is ready and its height to the parent window, and
 * accepts the colour mode from the parent window only: the message must come from the parent, from the origin of
 * the site and carry the token of this preview. The module has no dependencies.
 *
 * @module     local_ltqbuilder/preview_frame
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {string} Prefix of the message types. */
const PREFIX = 'ltqbuilder:';

/**
 * Origin of the site, taken from the address of the preview.
 *
 * The sandboxed document has an opaque origin, so self.origin is "null". The address still names the site. Core
 * modules are not used here: from Moodle 5.3 some of them load ES modules, which an opaque origin cannot fetch.
 *
 * @returns {string}
 */
const siteOrigin = () => new URL(window.location.href).origin;

/**
 * Initialise the preview.
 *
 * @param {string} token Preview token.
 */
export const init = (token) => {
    if (window.parent === window) {
        return;
    }
    const origin = siteOrigin();
    const post = (type) => {
        window.parent.postMessage({type: PREFIX + type, token: token, height: document.documentElement.scrollHeight}, origin);
    };
    window.addEventListener('message', (event) => {
        if (event.source !== window.parent || event.origin !== origin) {
            return;
        }
        const data = event.data;
        if (!data || data.token !== token || data.type !== PREFIX + 'mode') {
            return;
        }
        if (data.mode === 'light' || data.mode === 'dark') {
            document.documentElement.setAttribute('data-bs-theme', data.mode);
        }
    });
    if (typeof ResizeObserver === 'function') {
        new ResizeObserver(() => post('height')).observe(document.body);
    }
    post('ready');
};
