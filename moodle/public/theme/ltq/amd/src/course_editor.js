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
 * Course editor of the theme in edit mode (package 2c: US-E05-003 AK2, US-E05-004 AK3, US-E05-005 AK1).
 *
 * - Activity chooser: every tile gets one line of plain text description from the description of the core, which the
 *   override of core_courseformat/local/activitychooser/item keeps inert in a template element.
 * - Titles of activities and sections edited in place: when saving fails (event core/inplace_editable:updateFailed of
 *   the core), the field opens again with the text the person typed and the error is connected to the field with
 *   aria-describedby. Only for these titles the modal error of the core is prevented, because it would take the focus
 *   and the core closes the field on focusout, so the typed text would be lost. If the field does not open again
 *   within two seconds, the error of the core is shown after all. Other fields keep the behaviour of the core.
 * - Moving activities by drag and drop or with "Move" of the core: a polite live region of the theme announces the
 *   new section and position, or that the activity stays at its previous place when the move fails. The mutation
 *   cmMove of the reactive course editor of the core is wrapped, its behaviour is unchanged. In the dialog "Move" of
 *   the core the list of activities of a section has no role, so its tree items had no group (all branches); the list
 *   gets the role group.
 *
 * @module     theme_ltq/course_editor
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getCurrentCourseEditor} from 'core_courseformat/courseeditor';
import {eventTypes as inplaceEvents} from 'core/local/inplace_editable/events';
import {getString} from 'core/str';
import Notification from 'core/notification';
import Pending from 'core/pending';

const SELECTORS = {
    DESCRIPTION: '[data-region="ltq-chooser-description"]',
    DESCRIPTION_SOURCE: 'template[data-region="ltq-chooser-description-source"]',
    INPLACE_LINK: '[data-inplaceeditablelink]',
    LIVE: '[data-region="ltq-course-editor-live"]',
    MOVE_LISTS: '.modal ul[data-for="cmlist"]:not([role])',
    MODAL: '.modal',
};

/** @var {String[]} Item types of the titles of activities and sections (core_course and the course formats). */
const TITLE_ITEMTYPES = ['activityname', 'sectionname', 'sectionnamenl'];

/** @var {Number} Time in milliseconds to wait for the field to open again. */
const REOPEN_TIMEOUT = 2000;

let initialised = false;
let errorcount = 0;

/**
 * First line of the description of a chooser item as plain text.
 *
 * @param {HTMLTemplateElement} source Template element with the HTML of the core.
 * @returns {String}
 */
const firstLine = (source) => {
    const content = source.content;
    const block = content.querySelector('p, div, li') ?? content;
    return (block.textContent || '').replace(/\s+/g, ' ').trim();
};

/**
 * Fill the description lines of all chooser items below a node.
 *
 * @param {ParentNode} root Node to search.
 */
const fillDescriptions = (root) => {
    root.querySelectorAll(SELECTORS.DESCRIPTION_SOURCE).forEach((source) => {
        const target = source.parentElement?.querySelector(SELECTORS.DESCRIPTION);
        if (target && !target.dataset.filled) {
            target.textContent = firstLine(source);
            target.dataset.filled = '1';
        }
    });
};

/**
 * Give the lists of activities in the dialog "Move" of the core the role group of their tree items.
 *
 * @param {ParentNode} root Node to search.
 */
const fixMoveLists = (root) => {
    root.querySelectorAll(SELECTORS.MOVE_LISTS).forEach((list) => {
        if (list.querySelector(':scope > [role="treeitem"]')) {
            list.setAttribute('role', 'group');
        }
    });
};

/**
 * Live region of the theme for announcements of the course editor.
 *
 * @returns {Promise<HTMLElement>}
 */
const liveRegion = async() => {
    let region = document.querySelector(SELECTORS.LIVE);
    if (!region) {
        region = document.createElement('div');
        region.className = 'visually-hidden';
        region.dataset.region = 'ltq-course-editor-live';
        region.setAttribute('role', 'status');
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('aria-label', await getString('courseeditor:announcements', 'theme_ltq'));
        document.body.appendChild(region);
    }
    return region;
};

/**
 * Announce a text in the live region.
 *
 * @param {String} text Text.
 * @returns {Promise}
 */
const announce = async(text) => {
    const region = await liveRegion();
    region.textContent = '';
    // A new text node after a short delay is announced even when the text is the same as before.
    await new Promise((resolve) => window.setTimeout(resolve, 100));
    region.textContent = text;
};

/**
 * Position of activities in the state of the course editor.
 *
 * @param {Object} state State of the course editor.
 * @param {Number} cmid Course module id.
 * @returns {Object|null} name, section title and position starting at 1.
 */
const position = (state, cmid) => {
    const cm = state.cm.get(cmid);
    if (!cm) {
        return null;
    }
    const section = state.section.get(cm.sectionid);
    const list = (section?.cmlist ?? []).map(String);
    return {
        name: cm.name,
        section: section?.title ?? '',
        position: list.indexOf(String(cm.id ?? cmid)) + 1,
    };
};

/**
 * Wrap the mutation cmMove of the course editor to announce the result.
 *
 * @param {Object} editor Course editor of the core.
 */
const watchMoves = (editor) => {
    const owner = editor.mutations;
    const original = owner?.cmMove;
    if (typeof original !== 'function' || original.ltqWrapped) {
        return;
    }
    const wrapped = async function(stateManager, cmids, ...params) {
        const names = cmids.map((cmid) => position(stateManager.state, cmid)?.name).filter((name) => name);
        try {
            await original.apply(owner, [stateManager, cmids, ...params]);
        } catch (error) {
            await Promise.all(names.map((name) =>
                getString('courseeditor:movefailed', 'theme_ltq', name).then(announce)
            )).catch(Notification.exception);
            throw error;
        }
        const texts = cmids.map((cmid) => position(stateManager.state, cmid)).filter((info) => info)
            .map((info) => getString('courseeditor:moved', 'theme_ltq', info));
        await Promise.all(texts)
            .then((strings) => announce(strings.join(' ')))
            .catch(Notification.exception);
    };
    wrapped.ltqWrapped = true;
    editor.addMutations({cmMove: wrapped});
};

/**
 * Open a title again with the typed text and the error after saving failed.
 *
 * @param {CustomEvent} event Event core/inplace_editable:updateFailed.
 */
const reopenFailedTitle = (event) => {
    const element = event.target;
    const link = element?.querySelector?.(SELECTORS.INPLACE_LINK);
    if (!link || !TITLE_ITEMTYPES.includes(element.dataset.itemtype) || (element.dataset.type ?? 'text') !== 'text') {
        return;
    }
    // The core shows its modal error right after this event unless it is prevented; it cannot be prevented later.
    event.preventDefault();
    const pending = new Pending('theme_ltq/course_editor:reopen');
    const typed = event.detail?.newvalue ?? '';
    const exception = event.detail?.exception;
    const message = exception?.message ?? '';
    let timer = null;
    const observer = new MutationObserver(() => {
        const input = element.querySelector('input[type="text"]');
        if (!input) {
            return;
        }
        observer.disconnect();
        window.clearTimeout(timer);
        input.value = typed;
        errorcount++;
        const error = document.createElement('span');
        error.id = `ltq-inplace-error-${errorcount}`;
        error.className = 'ltq-inplace-error';
        error.dataset.region = 'ltq-inplace-error';
        getString('courseeditor:savefailed', 'theme_ltq', message)
            .then((text) => {
                error.textContent = text;
                input.before(error);
                const describedby = (input.getAttribute('aria-describedby') || '').trim();
                input.setAttribute('aria-describedby', `${error.id} ${describedby}`.trim());
                input.setAttribute('aria-invalid', 'true');
                input.focus();
                input.select();
                return announce(text);
            })
            .then(() => pending.resolve())
            .catch((exception) => {
                pending.resolve();
                Notification.exception(exception);
            });
    });
    observer.observe(element, {childList: true, subtree: true});
    // Fallback: the element was replaced or the page is leaving, so show the error of the core.
    timer = window.setTimeout(() => {
        observer.disconnect();
        pending.resolve();
        Notification.exception(exception ?? {message});
    }, REOPEN_TIMEOUT);
    link.click();
};

/**
 * Process the dialogs that changed since the last frame, at most once per animation frame.
 *
 * Only dialogs of the core (activity chooser, "Move") are searched, never the whole page, so a re-render of the
 * course page in the reactive course editor does not start scans of the page.
 *
 * @returns {Function} Callback of a MutationObserver.
 */
const dialogWatcher = () => {
    const changed = new Set();
    let scheduled = false;
    const flush = () => {
        scheduled = false;
        changed.forEach((modal) => {
            if (modal.isConnected) {
                fillDescriptions(modal);
                fixMoveLists(modal);
            }
        });
        changed.clear();
    };
    return (mutations) => {
        mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
            const modal = node.nodeType === Node.ELEMENT_NODE ? node.closest(SELECTORS.MODAL) : null;
            if (modal) {
                changed.add(modal);
            }
        }));
        if (changed.size && !scheduled) {
            scheduled = true;
            window.requestAnimationFrame(flush);
        }
    };
};

/**
 * Initialise the module once per page.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;

    fillDescriptions(document);
    new MutationObserver(dialogWatcher()).observe(document.body, {childList: true, subtree: true});

    document.addEventListener(inplaceEvents.elementUpdateFailed, reopenFailedTitle);

    const editor = getCurrentCourseEditor();
    if (editor?.getInitialStatePromise) {
        const pending = new Pending('theme_ltq/course_editor:init');
        editor.getInitialStatePromise()
            .then(() => {
                watchMoves(editor);
                return pending.resolve();
            })
            .catch((error) => {
                pending.resolve();
                Notification.exception(error);
            });
    }
};
