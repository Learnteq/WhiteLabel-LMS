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
 * Connection test of the single sign-on assistant in a dialogue (US-E16-001, US-E16-002).
 *
 * The button "Test connection" of the form calls the web service local_ltqsso_test_connection with the current values
 * of the form and shows the result in a modal of the core. The live region above the form announces "Testing" and then
 * the result in one sentence. Nothing is saved. The secret typed into the form is only sent to the server of this
 * site, which never returns it. Without JavaScript the button submits the form and the page shows the result.
 *
 * @module     local_ltqsso/connection_test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Modal from 'core/modal';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';
import {getString} from 'core/str';

/** @var {String[]} Fields of the attribute mapping. */
const FIELDS = ['firstname', 'lastname', 'email', 'username', 'department', 'manager'];

/** @var {Object} Selectors. */
const SELECTORS = {
    BUTTON: '[data-local-ltqsso-test]',
    REGION: '#local-ltqsso-result',
};

/** @var {Boolean} Whether the listener is registered. */
let registered = false;

/**
 * Trimmed value of a form field, empty if the field is missing.
 *
 * @param {HTMLFormElement} form Form.
 * @param {String} name Field name.
 * @returns {String}
 */
const valueOf = (form, name) => {
    const field = form.elements.namedItem(name);
    return field && typeof field.value === 'string' ? field.value.trim() : '';
};

/**
 * Arguments of the web service from the form.
 *
 * @param {HTMLFormElement} form Form.
 * @param {String} protocol Protocol, oidc or saml.
 * @returns {Object}
 */
export const collectArgs = (form, protocol) => {
    if (protocol === 'saml') {
        return {protocol, source: valueOf(form, 'idpmetadata')};
    }
    return {
        protocol: 'oidc',
        source: valueOf(form, 'baseurl'),
        clientid: valueOf(form, 'clientid'),
        clientsecret: valueOf(form, 'clientsecret'),
        claims: FIELDS.map((field) => valueOf(form, 'claim_' + field)).filter((claim) => claim !== ''),
    };
};

/**
 * Show the result in a modal; the modal is removed when it is closed and the focus returns to the button.
 *
 * @param {HTMLElement} button Test button.
 * @param {String} html Rendered result.
 * @returns {Promise}
 */
const showResult = (button, html) => getString('testresult', 'local_ltqsso')
    .then((title) => Modal.create({
        title,
        body: html,
        show: true,
        removeOnClose: true,
        returnElement: button,
    }));

/**
 * Run the test for a button.
 *
 * @param {HTMLElement} button Test button.
 * @returns {Promise}
 */
const runTest = (button) => {
    const pending = new Pending('local_ltqsso/connection_test');
    const form = button.closest('form');
    const region = document.querySelector(SELECTORS.REGION);
    const args = collectArgs(form, button.dataset.localLtqssoTest);
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    return getString('testing', 'local_ltqsso')
        .then((text) => {
            if (region) {
                region.textContent = text;
            }
            return Ajax.call([{methodname: 'local_ltqsso_test_connection', args}])[0];
        })
        .then((result) => {
            if (region) {
                region.textContent = result.title + ': ' + result.message;
            }
            return Templates.renderForPromise('local_ltqsso/test_result', result);
        })
        .then(({html}) => showResult(button, html))
        .catch((error) => {
            if (region) {
                region.textContent = '';
            }
            return Notification.exception(error);
        })
        .finally(() => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            pending.resolve();
        });
};

/**
 * Register the click handler of the test buttons.
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    document.addEventListener('click', (event) => {
        const button = event.target.closest(SELECTORS.BUTTON);
        if (!button || !button.closest('form')) {
            return;
        }
        event.preventDefault();
        runTest(button);
    });
};
