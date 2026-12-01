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
 * Runs inside the sandboxed iframe. It reports that the preview is ready, its height and clicks on blocks to the
 * parent window, and accepts colour mode, writing direction and the selected block from the parent window only: the
 * message must come from the parent, from the origin of the site and carry the token of this preview. Links do not
 * navigate inside the preview. The module has no dependencies.
 *
 * @module     local_ltqbuilder/preview_frame
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {string} Prefix of the message types. */
const PREFIX = 'ltqbuilder:';

/** @var {string} Class of the selected block. */
const SELECTED = 'ltq-preview-selected';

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
 * Highlight a block and scroll it into view.
 *
 * @param {string} id Block id.
 */
const select = (id) => {
    document.querySelectorAll('.' + SELECTED).forEach((node) => node.classList.remove(SELECTED));
    const block = typeof id === 'string' && /^[0-9a-f-]{36}$/.test(id) ? document.getElementById('ltq-block-' + id) : null;
    if (block) {
        block.classList.add(SELECTED);
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        block.scrollIntoView({block: 'nearest', behavior: reduce ? 'auto' : 'smooth'});
    }
};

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
    const post = (type, extra) => {
        window.parent.postMessage(Object.assign({type: PREFIX + type, token: token,
            height: document.documentElement.scrollHeight}, extra || {}), origin);
    };
    window.addEventListener('message', (event) => {
        if (event.source !== window.parent || event.origin !== origin) {
            return;
        }
        const data = event.data;
        if (!data || data.token !== token || typeof data.type !== 'string') {
            return;
        }
        if (data.type === PREFIX + 'mode' && (data.mode === 'light' || data.mode === 'dark')) {
            document.documentElement.setAttribute('data-bs-theme', data.mode);
        } else if (data.type === PREFIX + 'dir' && (data.dir === 'ltr' || data.dir === 'rtl')) {
            document.documentElement.setAttribute('dir', data.dir);
        } else if (data.type === PREFIX + 'select') {
            select(data.id);
        }
    });
    document.addEventListener('click', (event) => {
        if (event.target.closest('a[href]')) {
            event.preventDefault();
        }
        const block = event.target.closest('[id^="ltq-block-"]');
        if (block) {
            post('select', {id: block.id.substring(10)});
        }
    });
    if (typeof ResizeObserver === 'function') {
        new ResizeObserver(() => post('height')).observe(document.body);
    }
    post('ready');
};
