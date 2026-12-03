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
 * Appearance dialog of the user menu (US-E01-008 AK1, US-E18-008 AK1, US-E12-004 AK1, package 2d).
 *
 * The entry "Appearance" of the user menu leads to the page Appearance. With JavaScript this module opens a dialog
 * that is not modal instead: text size, colour mode, font and motion change with one click each, the page takes the
 * value over at once (attributes of the html element) and it is stored as user preference, so it applies after a
 * reload and on other devices. Escape and the close button close the dialog and return the focus to the user menu.
 *
 * @module     theme_ltq/appearance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import {getString, getStrings} from 'core/str';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';
import {setMode} from 'theme_ltq/colourmode';

const SELECTORS = {
    ENTRY: '.usermenu a[href*="/theme/ltq/colourmode.php"], #user-action-menu a[href*="/theme/ltq/colourmode.php"]',
    DIALOG: '[data-region="ltq-appearance"]',
    CLOSE: '[data-action="ltq-appearance-close"]',
    STATUS: '[data-region="ltq-appearance-status"]',
    MENUTOGGLE: '#user-menu-toggle',
    USERMENU: '[data-region="usermenu"]',
};

/** @var {Object} Preferences of the theme and the attribute of the html element they set. */
const PREFERENCES = {
    fontscale: {preference: 'theme_ltq_fontscale', attribute: 'ltqFontscale', values: ['100', '125', '150']},
    readablefont: {preference: 'theme_ltq_readablefont', attribute: 'ltqFont', values: ['0', '1']},
    motion: {preference: 'theme_ltq_motion', attribute: 'ltqMotion', values: ['system', 'reduce']},
};

let config = null;
let trigger = null;
let counter = 0;

/**
 * Close the open dialog with Escape, also when the focus has left it.
 *
 * @param {KeyboardEvent} e Key event.
 */
const escapeHandler = (e) => {
    if (e.key === 'Escape' && document.querySelector(SELECTORS.DIALOG)) {
        e.preventDefault();
        close();
    }
};

/**
 * Current value of a group, read from the html element.
 *
 * @param {String} name Group name.
 * @returns {String}
 */
const currentValue = (name) => {
    const root = document.documentElement.dataset;
    switch (name) {
        case 'fontscale':
            return root.ltqFontscale || '100';
        case 'readablefont':
            return root.ltqFont === 'readable' ? '1' : '0';
        case 'motion':
            return root.ltqMotion || 'system';
        default:
            return root.colourmode || 'auto';
    }
};

/**
 * Context of the dialog template.
 *
 * @returns {Promise<Object>}
 */
const dialogContext = async() => {
    counter++;
    const dialogid = `ltq-appearance-${counter}`;
    const groups = [
        {name: 'fontscale', label: 'appearance:fontscale', options: ['100', '125', '150'], prefix: 'appearance:fontscale:'},
    ];
    if (config.colourmodes) {
        groups.push({name: 'colourmode', label: 'colourmode', options: ['light', 'dark', 'auto'], prefix: 'colourmode:'});
    }
    groups.push(
        {name: 'readablefont', label: 'appearance:font', options: ['0', '1'], labels: ['appearance:font:theme',
            'appearance:font:readable']},
        {name: 'motion', label: 'appearance:motion', options: ['system', 'reduce'], prefix: 'appearance:motion:'},
    );
    const requests = [];
    groups.forEach((group) => {
        requests.push({key: group.label, component: 'theme_ltq'});
        group.options.forEach((value, index) => {
            const key = group.labels ? group.labels[index] : group.prefix + value;
            requests.push({key, component: 'theme_ltq'});
        });
    });
    const strings = await getStrings(requests);
    let position = 0;
    return {
        dialogid,
        moreurl: config.moreurl,
        groups: groups.map((group) => {
            const current = currentValue(group.name);
            const label = strings[position++];
            return {
                name: group.name,
                label,
                options: group.options.map((value) => ({
                    id: `${dialogid}-${group.name}-${value}`,
                    value,
                    label: strings[position++],
                    checked: value === current,
                })),
            };
        }),
    };
};

/**
 * Close the dialog and return the focus.
 */
const close = () => {
    const dialog = document.querySelector(SELECTORS.DIALOG);
    if (!dialog) {
        return;
    }
    dialog.remove();
    document.removeEventListener('keydown', escapeHandler);
    const target = (trigger && trigger.offsetParent !== null) ? trigger : document.querySelector(SELECTORS.MENUTOGGLE);
    target?.focus();
};

/**
 * Apply and store a choice.
 *
 * @param {HTMLInputElement} input Chosen option.
 * @returns {Promise}
 */
const choose = (input) => {
    const name = input.dataset.preference;
    const value = input.value;
    const pending = new Pending('theme_ltq/appearance:store');
    const label = document.querySelector(`label[for="${input.id}"]`)?.textContent ?? value;
    const status = document.querySelector(SELECTORS.STATUS);
    let stored;
    if (name === 'colourmode') {
        setMode(value);
        stored = Promise.resolve();
    } else {
        const definition = PREFERENCES[name];
        if (!definition || !definition.values.includes(value)) {
            pending.resolve();
            return Promise.resolve();
        }
        let attribute = value;
        if (name === 'readablefont') {
            attribute = value === '1' ? 'readable' : 'theme';
        }
        document.documentElement.dataset[definition.attribute] = attribute;
        stored = setUserPreference(definition.preference, value);
    }
    return stored
        .then(() => getString('appearance:savedlive', 'theme_ltq', label.trim()))
        .then((text) => {
            if (status) {
                status.textContent = text;
            }
            return pending.resolve();
        })
        .catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
};

/**
 * Open the dialog.
 *
 * @param {HTMLElement} entry Entry of the user menu.
 * @returns {Promise}
 */
const open = (entry) => {
    if (document.querySelector(SELECTORS.DIALOG)) {
        document.querySelector(SELECTORS.DIALOG).querySelector('input:checked')?.focus();
        return Promise.resolve();
    }
    trigger = entry;
    const pending = new Pending('theme_ltq/appearance:open');
    return dialogContext()
        .then((context) => Templates.renderForPromise('theme_ltq/appearance_menu', context))
        .then(({html, js}) => {
            // Right after the user menu in the DOM, so the order of Tab follows the visual order (WCAG 2.4.3).
            const usermenu = document.querySelector(SELECTORS.USERMENU);
            const nodes = usermenu
                ? Templates.appendNodeContents(usermenu.parentElement, html, js)
                : Templates.appendNodeContents(document.body, html, js);
            const dialog = nodes.find((node) => node.matches?.(SELECTORS.DIALOG)) ?? document.querySelector(SELECTORS.DIALOG);
            document.addEventListener('keydown', escapeHandler);
            dialog.addEventListener('change', (e) => {
                if (e.target.matches('input[type="radio"]')) {
                    choose(e.target);
                }
            });
            dialog.querySelector(SELECTORS.CLOSE).addEventListener('click', close);
            (dialog.querySelector('input:checked') ?? dialog).focus();
            return pending.resolve();
        })
        .catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
};

/**
 * Register the dialog for the entry of the user menu.
 *
 * @param {Boolean} colourmodes Whether colour modes are available.
 * @param {String} moreurl URL of the page Appearance.
 */
export const init = (colourmodes, moreurl) => {
    if (config) {
        return;
    }
    config = {colourmodes, moreurl};
    document.addEventListener('click', (e) => {
        const entry = e.target.closest(SELECTORS.ENTRY);
        if (!entry) {
            return;
        }
        e.preventDefault();
        open(entry);
    });
};
