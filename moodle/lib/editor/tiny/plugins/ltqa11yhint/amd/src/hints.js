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
 * Automatic hints: the status line below the editor, the check when the form is submitted and the user preference
 * "Do not show again".
 *
 * The check runs when the editor is ready, after changes of the content and when the form is submitted. Submitting
 * is never stopped. On submission the number of issues and the context of the editor are added to the form as hidden
 * fields; the server turns them into a notification of the core on the next page (classes/local/save_hint.php).
 *
 * @module      tiny_ltqa11yhint/hints
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import Pending from 'core/pending';
import Notification from 'core/notification';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';
import {runCheck} from './check';
import {component, contextField, issuesField, preference} from './common';
import {getContextId, isDismissed, isSaveHintEnabled} from './options';

/** @type {number} Waiting time after the last change before the content is checked again, in milliseconds. */
const DELAY = 1000;

/** @type {Set<object>} Controllers of all editors of the page with automatic hints. */
const controllers = new Set();

/** @type {boolean|null} Preference of the person on this page, null until the first editor reports it. */
let dismissed = null;

/**
 * Whether the automatic hints are switched off by the person.
 *
 * @returns {boolean}
 */
export const areHintsDismissed = () => dismissed === true;

/**
 * Hidden input of a form, created when missing.
 *
 * @param {HTMLFormElement} form Form.
 * @param {string} name Name of the field.
 * @returns {HTMLInputElement}
 */
const hiddenField = (form, name) => {
    let field = [...form.querySelectorAll('input[type="hidden"]')].find((input) => input.name === name);
    if (!field) {
        field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        form.appendChild(field);
    }
    return field;
};

/**
 * Whether a form is submitted with its cancel button.
 *
 * @param {SubmitEvent} event Submit event.
 * @returns {boolean}
 */
const isCancel = (event) => {
    const submitter = event.submitter;
    return !!submitter && (submitter.name === 'cancel' || submitter.hasAttribute('data-cancel'));
};

/**
 * Controller of the automatic hints of one editor.
 */
class HintController {
    /**
     * Create the controller.
     *
     * @param {TinyMCE.Editor} editor The editor.
     * @param {function(TinyMCE.Editor): Promise} openDialog Function that opens the result dialog.
     */
    constructor(editor, openDialog) {
        this.editor = editor;
        this.openDialog = openDialog;
        this.region = null;
        this.timer = null;
        this.count = -1;
        this.form = null;
        this.onSubmit = this.onSubmit.bind(this);
    }

    /**
     * Render the status line, check the content and listen to changes and to the submission of the form.
     *
     * @returns {Promise<void>}
     */
    async start() {
        const pending = new Pending('tiny_ltqa11yhint/hints:start');
        try {
            const container = this.editor.getContainer();
            if (container && !this.region) {
                const {html} = await Templates.renderForPromise('tiny_ltqa11yhint/status', {editorid: this.editor.id});
                container.insertAdjacentHTML('afterend', html);
                this.region = container.nextElementSibling;
                this.region.addEventListener('click', (e) => this.onClick(e));
            }
            this.form = this.editor.formElement || (container ? container.closest('form') : null);
            if (this.form) {
                this.form.addEventListener('submit', this.onSubmit);
            }
            await this.update();
        } finally {
            pending.resolve();
        }
    }

    /**
     * Remove the status line and the hidden fields and stop listening to the form.
     */
    stop() {
        window.clearTimeout(this.timer);
        if (this.region) {
            this.region.remove();
            this.region = null;
        }
        if (this.form) {
            this.form.removeEventListener('submit', this.onSubmit);
            this.removeFields();
        }
        this.count = -1;
    }

    /**
     * Check again after the waiting time, as long as the status line is shown.
     */
    schedule() {
        window.clearTimeout(this.timer);
        if (!this.region) {
            return;
        }
        this.timer = window.setTimeout(() => {
            this.update().catch(Notification.exception);
        }, DELAY);
    }

    /**
     * Check the content and show the number of issues in the status line. The text only changes when the number
     * changes, so that screen readers do not repeat it while typing.
     *
     * @returns {Promise<number>}
     */
    async update() {
        const count = runCheck(this.editor).length;
        if (!this.region || count === this.count) {
            return count;
        }
        this.count = count;
        const text = this.region.querySelector('[data-region="text"]');
        this.region.querySelectorAll('button').forEach((button) => {
            button.hidden = count === 0;
        });
        this.region.classList.toggle('tiny-ltqa11yhint-status-empty', count === 0);
        text.textContent = count === 0 ? '' : await getString('status', component, count);
        return count;
    }

    /**
     * Buttons of the status line: open the dialog, or switch the automatic hints off.
     *
     * @param {MouseEvent} event Click.
     */
    onClick(event) {
        const button = event.target.closest('button[data-action]');
        if (!button) {
            return;
        }
        if (button.dataset.action === 'show') {
            this.openDialog(this.editor).catch(Notification.exception);
        } else if (button.dataset.action === 'dismiss') {
            setDismissed(true).catch(Notification.exception);
        }
    }

    /**
     * Check the content when the form is submitted and add the number of issues to the form. The submission goes on
     * in every case.
     *
     * @param {SubmitEvent} event Submit event.
     */
    onSubmit(event) {
        if (isCancel(event)) {
            this.removeFields();
            return;
        }
        const count = runCheck(this.editor).length;
        hiddenField(this.form, `${issuesField}[${this.editor.id}]`).value = String(count);
        hiddenField(this.form, contextField).value = String(getContextId(this.editor));
    }

    /**
     * Remove the hidden fields of this editor.
     */
    removeFields() {
        const name = `${issuesField}[${this.editor.id}]`;
        this.form.querySelectorAll('input[type="hidden"]').forEach((input) => {
            if (input.name === name) {
                input.remove();
            }
        });
    }
}

/**
 * Switch the automatic hints off or on for the person, on all editors of the page, and store the preference.
 *
 * @param {boolean} value True to switch them off.
 * @returns {Promise<void>}
 */
export const setDismissed = async(value) => {
    const pending = new Pending('tiny_ltqa11yhint/hints:dismiss');
    try {
        await setUserPreference(preference, value ? 1 : 0);
        dismissed = value;
        await Promise.all([...controllers].map((controller) => (value ? controller.stop() : controller.start())));
        addToast(await getString(value ? 'autohint_off' : 'autohint_on', component));
    } finally {
        pending.resolve();
    }
};

/**
 * Set up the automatic hints of an editor. Nothing happens if the hint is switched off in the context.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @param {function(TinyMCE.Editor): Promise} openDialog Function that opens the result dialog.
 */
export const setup = (editor, openDialog) => {
    if (!isSaveHintEnabled(editor)) {
        return;
    }
    if (dismissed === null) {
        dismissed = isDismissed(editor);
    }
    const controller = new HintController(editor, openDialog);
    controllers.add(controller);
    editor.on('init', () => {
        if (!dismissed) {
            controller.start().catch(Notification.exception);
        }
    });
    editor.on('input change SetContent Undo Redo ExecCommand', () => controller.schedule());
    editor.on('remove', () => {
        controller.stop();
        controllers.delete(controller);
    });
};
