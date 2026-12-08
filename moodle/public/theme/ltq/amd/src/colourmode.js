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
 * One click colour mode toggle after US-E12-003.
 *
 * The toggle switches between light and dark without reloading the page (AK5). The choice is stored as user
 * preference for people who are logged in (AK2) and as a cookie for one year for everybody (AK7); the server
 * reads the cookie where no preference exists. All toggles on the page show the same state (AK6).
 *
 * @module     theme_ltq/colourmode
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Notification from 'core/notification';
import Pending from 'core/pending';

const SELECTORS = {
    TOGGLE: '[data-ltq-colourmode-toggle]',
};

const MODES = {
    LIGHT: 'light',
    DARK: 'dark',
    AUTO: 'auto',
};

let config = null;

const darkQuery = () => window.matchMedia('(prefers-color-scheme: dark)');

/**
 * Resolve a chosen mode to the rendered one.
 *
 * @param {String} mode Chosen mode.
 * @returns {String} light or dark.
 */
const resolve = (mode) => {
    if (mode === MODES.AUTO) {
        return darkQuery().matches ? MODES.DARK : MODES.LIGHT;
    }
    return mode === MODES.DARK ? MODES.DARK : MODES.LIGHT;
};

/**
 * Show the current state on every toggle of the page.
 */
const sync = () => {
    const root = document.documentElement;
    const mode = root.dataset.colourmode || MODES.LIGHT;
    const dark = resolve(mode) === MODES.DARK;
    document.querySelectorAll(SELECTORS.TOGGLE).forEach((toggle) => {
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.dataset.mode = mode;
    });
};

/**
 * Store the mode in this browser.
 *
 * @param {String} mode Chosen mode.
 */
const remember = (mode) => {
    if (!Object.values(MODES).includes(mode)) {
        return;
    }
    document.cookie = `${config.preference}=${mode}${config.cookieattributes}`;
};

/**
 * Apply a mode to the page and store it.
 *
 * @param {String} mode Chosen mode.
 */
const apply = (mode) => {
    const root = document.documentElement;
    root.classList.add('ltq-theme-switching');
    root.dataset.colourmode = mode;
    root.setAttribute('data-bs-theme', resolve(mode));
    sync();
    window.requestAnimationFrame(() => window.requestAnimationFrame(() => root.classList.remove('ltq-theme-switching')));
    remember(mode);
    if (config.canstore) {
        const pending = new Pending('theme_ltq/colourmode:store');
        setUserPreference(config.preference, mode)
            .then(() => pending.resolve())
            .catch((error) => {
                pending.resolve();
                Notification.exception(error);
            });
    }
};

/**
 * Register the toggle.
 *
 * @param {String} preference Name of the preference and of the cookie.
 * @param {String} cookieattributes Attributes of the cookie, beginning with a separator.
 * @param {Boolean} canstore Whether the user can store a preference.
 */
export const init = (preference, cookieattributes, canstore) => {
    if (config) {
        return;
    }
    config = {preference, cookieattributes, canstore};

    // Keep the browser copy in line with the preference of whoever is logged in, so the mode stays after logout.
    if (canstore && document.documentElement.dataset.colourmode) {
        remember(document.documentElement.dataset.colourmode);
    }

    document.addEventListener('click', (e) => {
        const toggle = e.target.closest(SELECTORS.TOGGLE);
        if (!toggle) {
            return;
        }
        e.preventDefault();
        const current = resolve(document.documentElement.dataset.colourmode || MODES.LIGHT);
        apply(current === MODES.DARK ? MODES.LIGHT : MODES.DARK);
    });

    darkQuery().addEventListener('change', sync);
    sync();
};

/**
 * Apply and store a colour mode chosen elsewhere on the page, for example in the appearance dialog.
 *
 * @param {String} mode light, dark or auto.
 */
export const setMode = (mode) => {
    if (!config || !Object.values(MODES).includes(mode)) {
        return;
    }
    apply(mode);
};
