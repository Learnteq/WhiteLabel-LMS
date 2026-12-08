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
 * Dialogs of the builder editor: block library, move to section, revisions with comparison, publish confirmation.
 *
 * The dialogs use core/modal, which keeps the focus inside the dialog and returns it on closing.
 *
 * @module     local_ltqbuilder/local/editor/dialogs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Modal from 'core/modal';
import ModalEvents from 'core/modal_events';
import * as Repository from 'local_ltqbuilder/local/editor/repository';
import {announce, el, str} from 'local_ltqbuilder/local/editor/util';

/** @var {string[]} Categories of the library in order. */
const CATEGORIES = ['head', 'content', 'media', 'structure', 'data', 'action', 'system'];

/**
 * Open a dialog with a body element.
 *
 * @param {string} title Title.
 * @param {HTMLElement} body Body.
 * @param {Object} [options] Keys large and footer (element).
 * @returns {Promise<Object>} The modal.
 */
const open = (title, body, options = {}) => Modal.create({title: title, body: '', large: !!options.large, removeOnClose: true})
    .then((modal) => {
        modal.getBody()[0].replaceChildren(body);
        if (options.footer) {
            modal.getFooter()[0].replaceChildren(options.footer);
            modal.getFooter()[0].classList.remove('d-none');
        }
        modal.show();
        return modal;
    });

/**
 * Block library with search and categories (US-E13-002 AK1 and AK2).
 *
 * @param {Object} controller Editor.
 * @returns {Promise}
 */
export const library = (controller) => {
    const types = controller.getTypes().filter((type) => type.category !== 'system' || controller.allowsSystemBlocks());
    const status = el('p', {role: 'status', className: 'ltq-library-status', id: 'ltq-library-status'});
    const search = el('input', {type: 'search', className: 'form-control', id: 'ltq-library-search',
        'aria-describedby': 'ltq-library-status', autocomplete: 'off'});
    let modal = null;
    const groups = CATEGORIES.map((category) => {
        const list = types.filter((type) => type.category === category);
        if (!list.length) {
            return null;
        }
        return el('section', {className: 'ltq-library-group', 'data-category': category,
            'aria-labelledby': 'ltq-library-' + category}, [
            el('h3', {className: 'h6', id: 'ltq-library-' + category, text: str('category:' + category)}),
            el('ul', {className: 'ltq-library-tiles'}, list.map((type) => el('li', {'data-search':
                (type.title + ' ' + type.description + ' ' + str('category:' + category)).toLowerCase()}, [
                el('button', {type: 'button', className: 'ltq-library-tile', 'data-type': type.name}, [
                    el('span', {className: 'ltq-library-title', text: type.title}),
                    el('span', {className: 'ltq-library-desc', text: type.description}),
                ]),
            ]))),
        ]);
    }).filter((node) => node);
    const filter = () => {
        const words = search.value.toLowerCase().split(/\s+/).filter((word) => word !== '');
        let count = 0;
        groups.forEach((group) => {
            let visible = 0;
            group.querySelectorAll('li').forEach((item) => {
                const match = words.every((word) => item.dataset.search.indexOf(word) >= 0);
                item.hidden = !match;
                visible += match ? 1 : 0;
            });
            group.hidden = visible === 0;
            count += visible;
        });
        announce(status, str('editor:libraryfound', count));
    };
    search.addEventListener('input', filter);
    const body = el('div', {className: 'ltq-library'}, [
        el('label', {'for': 'ltq-library-search', className: 'form-label', text: str('editor:librarysearch')}),
        search,
        status,
        el('p', {className: 'form-text', text: str('editor:libraryhint')}),
        ...groups,
    ]);
    body.addEventListener('click', (event) => {
        const tile = event.target.closest('button[data-type]');
        if (tile && modal) {
            const id = controller.insert(tile.dataset.type);
            modal.getRoot().on(ModalEvents.hidden, () => controller.focusTree(id));
            modal.destroy();
        }
    });
    status.textContent = str('editor:libraryfound', types.length);
    return open(str('editor:library'), body, {large: true}).then((created) => {
        modal = created;
        modal.getRoot().on(ModalEvents.shown, () => search.focus());
        return modal;
    });
};

/**
 * Move the selected block to the end of a section or column (alternative to dragging, WCAG 2.5.7).
 *
 * @param {Object} controller Editor.
 * @param {string} id Block id.
 * @returns {Promise}
 */
export const moveTo = (controller, id) => {
    const doc = controller.getDocument();
    let modal = null;
    const options = [];
    doc.sections.forEach((section, s) => {
        section.columns.forEach((column, c) => {
            const name = str('editor:sectionname', {number: s + 1, label: section.label || ''})
                + (section.columns.length > 1 ? ', ' + str('editor:column', {number: c + 1, count: section.columns.length}) : '');
            options.push(el('li', {}, [el('button', {type: 'button', className: 'btn btn-outline-secondary w-100 text-start',
                'data-s': s, 'data-c': c, text: name})]));
        });
    });
    const body = el('div', {}, [
        el('p', {text: str('editor:movetointro', controller.blockName(id))}),
        el('ul', {className: 'list-unstyled ltq-moveto'}, options),
    ]);
    body.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-s]');
        if (button && modal) {
            controller.moveTo(id, parseInt(button.dataset.s, 10), parseInt(button.dataset.c, 10));
            modal.getRoot().on(ModalEvents.hidden, () => controller.focusTree(id));
            modal.destroy();
        }
    });
    return open(str('editor:moveto'), body).then((created) => {
        modal = created;
        return modal;
    });
};

/**
 * Confirm the publication.
 *
 * @param {string} title Page title.
 * @returns {Promise<boolean>} Whether the person confirmed.
 */
export const confirmPublish = (title) => new Promise((resolve) => {
    let confirmed = false;
    const ok = el('button', {type: 'button', className: 'btn btn-primary', text: str('publish')});
    const cancel = el('button', {type: 'button', className: 'btn btn-secondary', text: str('editor:cancel')});
    open(str('editor:publishtitle', title), el('p', {text: str('editor:publishconfirm')}),
        {footer: el('div', {className: 'd-flex gap-2'}, [cancel, ok])}).then((modal) => {
        ok.addEventListener('click', () => {
            confirmed = true;
            modal.destroy();
        });
        cancel.addEventListener('click', () => modal.destroy());
        modal.getRoot().on(ModalEvents.shown, () => ok.focus());
        modal.getRoot().on(ModalEvents.hidden, () => resolve(confirmed));
        return modal;
    }).catch(() => resolve(false));
});

/**
 * Revisions with comparison on block level and restore (US-E13-007).
 *
 * @param {Object} controller Editor.
 * @returns {Promise}
 */
export const revisions = async(controller) => {
    const data = await Repository.getRevisions(controller.pageid);
    const list = data.revisions;
    const option = (revision, selected) => el('option', {value: revision.id, selected: selected,
        text: str('editor:revisionoption', {id: revision.id, time: revision.timename, person: revision.person,
            status: revision.statusname})});
    const fromselect = el('select', {className: 'form-select', id: 'ltq-compare-from'},
        list.map((revision, index) => option(revision, index === 1 || (list.length === 1 && index === 0))));
    const toselect = el('select', {className: 'form-select', id: 'ltq-compare-to'},
        list.map((revision, index) => option(revision, index === 0)));
    const result = el('div', {className: 'ltq-compare', id: 'ltq-compare-result', 'aria-live': 'polite'});
    const compare = el('button', {type: 'button', className: 'btn btn-secondary', text: str('editor:compare')});
    const restore = data.canrestore ? el('button', {type: 'button', className: 'btn btn-outline-primary',
        'data-action': 'restorerevision'}) : null;
    const updateRestore = () => {
        if (restore) {
            restore.textContent = str('editor:restorerevision', fromselect.value);
            restore.hidden = parseInt(fromselect.value, 10) === data.draftrevisionid;
        }
    };
    fromselect.addEventListener('change', updateRestore);
    updateRestore();
    const table = el('table', {className: 'table table-sm ltq-revisions-table'}, [
        el('caption', {className: 'visually-hidden', text: str('revisions')}),
        el('thead', {}, [el('tr', {}, [str('editor:revision'), str('editor:time'), str('editor:person'), str('status')]
            .map((text) => el('th', {scope: 'col', text: text})))]),
        el('tbody', {}, list.map((revision) => el('tr', {}, [
            el('td', {text: '#' + revision.id}),
            el('td', {text: revision.timename}),
            el('td', {text: revision.person}),
            el('td', {text: revision.statusname + (revision.restoredfrom ? ' ' + str('restoredfrom', revision.restoredfrom) : '')}),
        ]))),
    ]);
    const run = async() => {
        result.replaceChildren(el('p', {text: str('editor:comparing')}));
        try {
            const diff = await Repository.compareRevisions(controller.pageid, parseInt(fromselect.value, 10),
                parseInt(toselect.value, 10));
            result.replaceChildren(...renderDiff(diff, fromselect.value, toselect.value));
        } catch (error) {
            result.replaceChildren(el('p', {className: 'alert alert-danger', text: error.message || ''}));
        }
    };
    compare.addEventListener('click', run);
    const body = el('div', {className: 'ltq-revisions'}, [
        table,
        el('h3', {className: 'h6', text: str('editor:compareheading')}),
        el('div', {className: 'ltq-compare-form'}, [
            el('div', {}, [el('label', {'for': 'ltq-compare-from', className: 'form-label', text: str('editor:comparefrom')}),
                fromselect]),
            el('div', {}, [el('label', {'for': 'ltq-compare-to', className: 'form-label', text: str('editor:compareto')}),
                toselect]),
            el('div', {className: 'ltq-compare-buttons'}, [compare, restore]),
        ]),
        result,
    ]);
    const modal = await open(str('revisions'), body, {large: true});
    if (restore) {
        restore.addEventListener('click', async() => {
            if (await controller.restoreRevision(parseInt(fromselect.value, 10))) {
                modal.destroy();
            }
        });
    }
    if (list.length > 1) {
        run();
    }
    return modal;
};

/**
 * Comparison result with icon and text for each kind of change, del and ins for changed texts.
 *
 * @param {Object} diff Result of the web service.
 * @param {string} from Older revision.
 * @param {string} to Newer revision.
 * @returns {HTMLElement[]}
 */
const renderDiff = (diff, from, to) => {
    const nodes = [el('p', {text: str('editor:comparesummary', {from: from, to: to, count: diff.entries.length,
        unchanged: diff.unchanged})})];
    if (!diff.entries.length) {
        return nodes;
    }
    const icons = {added: '+', removed: '−', changed: '~'};
    nodes.push(el('ul', {className: 'ltq-diff-list'}, diff.entries.map((entry) => el('li', {className: 'ltq-diff-' + entry.kind}, [
        el('span', {className: 'ltq-diff-badge ltq-diff-badge-' + entry.kind}, [
            el('span', {className: 'ltq-diff-icon', 'aria-hidden': 'true', text: icons[entry.kind]}),
            ' ' + str('editor:diff_' + entry.kind),
        ]),
        ' ',
        el('strong', {text: str('editor:findingblock', {position: entry.position, type: entry.typename})}),
        entry.label ? ': ' + entry.label : '',
        entry.fields.length ? el('ul', {className: 'ltq-diff-fields'}, entry.fields.map((field) => el('li', {}, [
            field.label,
            field.old !== '' || field.new !== '' ? ': ' : '',
            field.old !== '' ? el('del', {}, [el('span', {className: 'visually-hidden', text: str('editor:diff_old') + ' '}),
                field.old]) : null,
            field.old !== '' && field.new !== '' ? ' ' : '',
            field.new !== '' ? el('ins', {}, [el('span', {className: 'visually-hidden', text: str('editor:diff_new') + ' '}),
                field.new]) : null,
        ]))) : null,
    ]))));
    return nodes;
};
