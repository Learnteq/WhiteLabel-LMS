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
 * Result dialog of the accessibility check: list of findings with location, details and fix hint, a button per
 * finding that jumps to the location in the editor, and the switch for the automatic hints.
 *
 * The dialog is a modal of the core. It keeps the focus inside while open and returns it when closed. The number of
 * findings is announced through a live region that is filled after the dialog is shown.
 *
 * @module      tiny_ltqa11yhint/dialog
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Modal from 'core/modal';
import ModalEvents from 'core/modal_events';
import Templates from 'core/templates';
import Pending from 'core/pending';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {clearMarks, describeFindings, goTo, runCheck} from './check';
import {areHintsDismissed, setDismissed} from './hints';
import {component} from './common';
import {hasCoreChecker, isSaveHintEnabled} from './options';

/** @type {Modal|null} The open dialog, at most one per page. */
let openModal = null;

/** @type {boolean} True while a dialog is being prepared, so that a second call (menu and button) opens no second one. */
let opening = false;

/**
 * Check the content of an editor and show the result dialog.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {Promise<void>}
 */
export const showDialog = async(editor) => {
    if (openModal || opening) {
        return;
    }
    opening = true;
    const pending = new Pending('tiny_ltqa11yhint/dialog:show');
    try {
        clearMarks(editor);
        const findings = runCheck(editor);
        const [items, title, summary] = await Promise.all([
            describeFindings(findings),
            getString('dialogtitle', component),
            findings.length ? getString('summary', component, findings.length) : getString('noissues', component),
        ]);
        const context = {
            findings: items,
            hasfindings: items.length > 0,
            savehint: isSaveHintEnabled(editor),
            autohint: !areHintsDismissed(),
            corechecker: hasCoreChecker(editor),
        };
        const {html} = await Templates.renderForPromise('tiny_ltqa11yhint/results', context);
        const modal = await Modal.create({
            title,
            body: html,
            large: true,
            removeOnClose: true,
        });
        openModal = modal;
        let target = null;
        const root = modal.getRoot();
        root.on(ModalEvents.hidden, () => {
            openModal = null;
            if (target) {
                goTo(editor, target);
                target = null;
            }
        });
        root[0].addEventListener('click', (event) => {
            const button = event.target.closest('button[data-action="goto"]');
            if (!button) {
                return;
            }
            const finding = findings[parseInt(button.dataset.index, 10)];
            if (finding) {
                target = finding.node;
                modal.destroy();
            }
        });
        root[0].addEventListener('change', (event) => {
            if (event.target.matches('input[data-action="autohint"]')) {
                setDismissed(!event.target.checked).catch(Notification.exception);
            }
        });
        await modal.show();
        // Fill the live region after the dialog is visible, so that screen readers announce the number.
        const announce = new Pending('tiny_ltqa11yhint/dialog:announce');
        window.setTimeout(() => {
            const region = root[0].querySelector('[data-region="summary"]');
            if (region) {
                region.textContent = summary;
            }
            announce.resolve();
        }, 150);
    } catch (error) {
        openModal = null;
        throw error;
    } finally {
        opening = false;
        pending.resolve();
    }
};
