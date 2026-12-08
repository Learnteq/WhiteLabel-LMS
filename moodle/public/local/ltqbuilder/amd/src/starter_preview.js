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
 * Preview dialog of the starter sites (US-E12-011).
 *
 * Opens the rendered pages of a package in a dialog with a choice of the page (front page, course page) and of the
 * colour mode (light, dark). The preview creates no data. Escape or the close button end the dialog, and the focus
 * returns to the button that opened it (AK2).
 *
 * @module     local_ltqbuilder/starter_preview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Modal from 'core/modal';
import Notification from 'core/notification';
import {getStrings} from 'core/str';

/**
 * Button of a group with pressed state.
 *
 * @param {string} text Label.
 * @param {string} value Value.
 * @param {boolean} pressed Whether the button is pressed.
 * @returns {HTMLButtonElement}
 */
const toggle = (text, value, pressed) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline-secondary';
    button.textContent = text;
    button.dataset.value = value;
    button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
    return button;
};

/**
 * Group of toggle buttons with a visible name.
 *
 * @param {string} label Name of the group.
 * @param {Array} options Pairs of label and value.
 * @param {string} current Value that is pressed.
 * @param {Function} onchange Called with the new value.
 * @returns {HTMLElement}
 */
const group = (label, options, current, onchange) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'ltq-starter-previewgroup';
    const name = document.createElement('span');
    name.className = 'ltq-starter-previewlabel';
    name.id = 'ltq-starter-group-' + Math.random().toString(36).slice(2);
    name.textContent = label;
    const buttons = document.createElement('div');
    buttons.className = 'btn-group';
    buttons.setAttribute('role', 'group');
    buttons.setAttribute('aria-labelledby', name.id);
    options.forEach(([text, value]) => buttons.append(toggle(text, value, value === current)));
    buttons.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-value]');
        if (!button) {
            return;
        }
        buttons.querySelectorAll('button').forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
        onchange(button.dataset.value);
    });
    wrapper.append(name, buttons);
    return wrapper;
};

/**
 * Apply the colour mode to the document of the frame.
 *
 * @param {HTMLIFrameElement} frame Frame.
 * @param {string} mode light or dark.
 */
const applyMode = (frame, mode) => {
    const doc = frame.contentDocument;
    if (doc && doc.documentElement) {
        doc.documentElement.setAttribute('data-bs-theme', mode);
    }
};

/**
 * Open the preview of a package.
 *
 * @param {HTMLElement} trigger Button that opens the preview.
 * @param {Object} strings Strings of the dialog.
 * @returns {Promise}
 */
const open = (trigger, strings) => {
    const state = {page: 'frontpage', mode: 'light'};
    const frame = document.createElement('iframe');
    frame.className = 'ltq-starter-frame';
    frame.title = strings.frametitle.replace('{$a}', trigger.dataset.title);
    const load = () => {
        const url = new URL(trigger.dataset.url, window.location.href);
        url.searchParams.set('page', state.page);
        frame.src = url.toString();
    };
    frame.addEventListener('load', () => applyMode(frame, state.mode));
    const body = document.createElement('div');
    body.className = 'ltq-starter-preview';
    const bar = document.createElement('div');
    bar.className = 'ltq-starter-previewbar';
    bar.append(
        group(strings.page, [[strings.frontpage, 'frontpage'], [strings.coursepage, 'course']], state.page, (value) => {
            state.page = value;
            load();
        }),
        group(strings.mode, [[strings.light, 'light'], [strings.dark, 'dark']], state.mode, (value) => {
            state.mode = value;
            applyMode(frame, value);
        }),
    );
    const note = document.createElement('p');
    note.className = 'form-text';
    note.textContent = strings.nodata;
    body.append(bar, note, frame);
    return Modal.create({
        title: strings.title.replace('{$a}', trigger.dataset.title),
        body: '',
        large: true,
        removeOnClose: true,
        returnElement: trigger,
    }).then((modal) => {
        modal.getBody()[0].append(body);
        load();
        modal.show();
        return modal;
    });
};

/**
 * Initialise the preview buttons of the starter site selection.
 *
 * @param {string} selector Selector of the region.
 */
export const init = (selector) => {
    const region = document.querySelector(selector);
    if (!region) {
        return;
    }
    const keys = ['starterpreviewof', 'starterpreviewframe', 'starterpreviewpage', 'kind:frontpage', 'starterpreviewcoursepage',
        'starterpreviewmode', 'starterpreviewlight', 'starterpreviewdark', 'starterpreviewnodata'];
    region.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-action="ltq-starter-preview"]');
        if (!trigger) {
            return;
        }
        event.preventDefault();
        getStrings(keys.map((key) => ({key: key, component: 'local_ltqbuilder'})))
            .then(([title, frametitle, page, frontpage, coursepage, mode, light, dark, nodata]) => open(trigger, {title, frametitle,
                page, frontpage, coursepage, mode, light, dark, nodata}))
            .catch(Notification.exception);
    });
};
