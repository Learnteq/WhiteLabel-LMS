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
 * Structure tree of the builder editor (WAI-ARIA tree pattern, US-E13-011).
 *
 * Sections are the first level, blocks the second. Arrow keys move the focus, Home and End go to the first and last
 * item, Enter or Space selects, Alt with Arrow up or down moves the block or section, Delete removes it. Blocks can
 * also be dragged by their handle (core/sortable_list); the buttons of the selection are the alternative without
 * dragging (WCAG 2.5.7).
 *
 * @module     local_ltqbuilder/local/editor/tree
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BaseComponent} from 'core/reactive';
import SortableList from 'core/sortable_list';
import * as Model from 'local_ltqbuilder/local/editor/model';
import {el, str} from 'local_ltqbuilder/local/editor/util';

export default class Tree extends BaseComponent {
    /**
     * Constructor hook.
     *
     * @param {Object} descriptor Keys controller (the editor).
     */
    create(descriptor) {
        this.controller = descriptor.controller;
        this.name = 'local_ltqbuilder_tree';
        this.focusid = '';
        this.collapsed = new Set();
    }

    /**
     * Watchers.
     *
     * @returns {Array}
     */
    getWatchers() {
        return [
            {watch: 'document:updated', handler: this.render},
            {watch: 'editor.selected:updated', handler: this.render},
            {watch: 'editor.checkversion:updated', handler: this.render},
            {watch: 'editor.readonly:updated', handler: this.render},
        ];
    }

    /**
     * Initial rendering and listeners.
     *
     * @param {Object} state Initial state.
     */
    stateReady(state) {
        this.addEventListener(this.element, 'keydown', this.keydown);
        this.addEventListener(this.element, 'click', this.click);
        this.addEventListener(this.element, 'focusin', (event) => {
            const item = event.target.closest('[role="treeitem"]');
            if (item) {
                this.focusid = item.dataset.id;
            }
        });
        this.sortable = new SortableList('.ltq-tree-blocks', {moveHandlerSelector: '.ltq-tree-handle'});
        this.sortable.getElementName = (element) => Promise.resolve(element.attr('data-name'));
        this.addEventListener(this.element, SortableList.EVENTS.elementDrop, this.drop);
        this.render({state: state});
    }

    /**
     * Render the tree from the document.
     *
     * @param {Object} args Watcher arguments.
     * @param {Object} args.state State.
     */
    render({state}) {
        const doc = this.controller.getDocument();
        const findings = this.controller.findingsByBlock(state);
        const selected = state.editor.selected;
        const hadfocus = this.element.contains(document.activeElement);
        const readonly = state.editor.readonly;
        const total = Model.blocks(doc).length;
        const sections = doc.sections || [];
        const items = sections.map((section, s) => {
            const label = str('editor:sectionname', {number: s + 1, label: section.label || ''});
            const expanded = !this.collapsed.has(section.id);
            const groups = section.columns.map((column, c) => el('ul', {
                role: 'group',
                className: 'ltq-tree-blocks',
                'data-s': s,
                'data-c': c,
                'aria-label': section.columns.length > 1 ? str('editor:column', {number: c + 1, count: section.columns.length})
                    : null,
            }, column.blocks.map((block, i) => this.blockItem(block, findings[block.id] || [], {
                selected: selected === block.id,
                position: Model.blocks(doc).findIndex((entry) => entry.block.id === block.id) + 1,
                total: total,
                setsize: column.blocks.length,
                posinset: i + 1,
                readonly: readonly,
            }))));
            const sectionfindings = findings[section.id] || [];
            return el('li', {
                role: 'treeitem',
                className: 'ltq-tree-item ltq-tree-section' + (selected === section.id ? ' ltq-selected' : ''),
                id: 'ltq-ti-' + section.id,
                'data-id': section.id,
                'data-kind': 'section',
                'aria-level': 1,
                'aria-setsize': sections.length,
                'aria-posinset': s + 1,
                'aria-expanded': expanded ? 'true' : 'false',
                'aria-selected': selected === section.id ? 'true' : 'false',
                'aria-labelledby': 'ltq-tl-' + section.id,
                tabindex: -1,
            }, [
                el('div', {className: 'ltq-tree-row'}, [
                    el('span', {id: 'ltq-tl-' + section.id, className: 'ltq-tree-label'}, [
                        label,
                        this.flag(sectionfindings),
                    ]),
                ]),
                ...(expanded ? groups : []),
            ]);
        });
        this.element.replaceChildren(...items);
        // A tree without items is not allowed; the empty state is a paragraph next to it.
        this.element.hidden = !items.length;
        const empty = document.getElementById('ltq-editor-tree-empty');
        if (empty) {
            empty.hidden = items.length > 0;
        }
        // Roving tabindex: the selected item or the item that had the focus, else the first item.
        const current = this.element.querySelector(`[data-id="${CSS.escape(this.focusid)}"]`)
            || this.element.querySelector(`[data-id="${CSS.escape(selected || '')}"]`)
            || this.element.querySelector('[role="treeitem"]');
        if (current) {
            current.tabIndex = 0;
            if (hadfocus) {
                current.focus();
            }
        }
        this.controller.updateActions();
    }

    /**
     * Tree item of a block.
     *
     * @param {Object} block Block.
     * @param {Array} findings Findings of the block.
     * @param {Object} info Keys selected, position, total, setsize, posinset, readonly.
     * @returns {HTMLElement}
     */
    blockItem(block, findings, info) {
        const type = this.controller.getType(block.type);
        const typename = type ? type.title : str('editor:unknowntype', block.type);
        const text = this.controller.blockLabel(block);
        const name = typename + (text ? ': ' + text : '');
        return el('li', {
            role: 'treeitem',
            className: 'ltq-tree-item ltq-tree-block' + (info.selected ? ' ltq-selected' : ''),
            id: 'ltq-ti-' + block.id,
            'data-id': block.id,
            'data-kind': 'block',
            'data-name': name,
            'aria-level': 2,
            'aria-setsize': info.setsize,
            'aria-posinset': info.posinset,
            'aria-selected': info.selected ? 'true' : 'false',
            'aria-labelledby': 'ltq-tl-' + block.id,
            'aria-describedby': 'ltq-tp-' + block.id,
            tabindex: -1,
        }, [
            el('div', {className: 'ltq-tree-row'}, [
                info.readonly ? null : el('span', {className: 'ltq-tree-handle', 'aria-hidden': 'true', title: str('editor:drag')}),
                el('span', {className: 'ltq-tree-number', 'aria-hidden': 'true', text: info.position}),
                el('span', {id: 'ltq-tl-' + block.id, className: 'ltq-tree-label'}, [name, this.flag(findings)]),
                el('span', {id: 'ltq-tp-' + block.id, className: 'visually-hidden',
                    text: str('editor:position', {position: info.position, total: info.total})}),
            ]),
        ]);
    }

    /**
     * Error flag with icon and text.
     *
     * @param {Array} findings Findings.
     * @returns {HTMLElement|null}
     */
    flag(findings) {
        const errors = findings.filter((finding) => finding.severity === 'error').length;
        const warnings = findings.length - errors;
        if (!findings.length) {
            return null;
        }
        return el('span', {className: 'ltq-flag ' + (errors ? 'ltq-flag-error' : 'ltq-flag-warning'),
            text: ' ' + (errors ? str('editor:flagerrors', errors) : str('editor:flagwarnings', warnings))});
    }

    /**
     * Visible tree items in order.
     *
     * @returns {HTMLElement[]}
     */
    visibleItems() {
        return Array.from(this.element.querySelectorAll('[role="treeitem"]'));
    }

    /**
     * Move the focus to an item.
     *
     * @param {HTMLElement|null} item Item.
     */
    focusItem(item) {
        if (!item) {
            return;
        }
        this.element.querySelectorAll('[role="treeitem"]').forEach((node) => {
            node.tabIndex = node === item ? 0 : -1;
        });
        this.focusid = item.dataset.id;
        item.focus();
    }

    /**
     * Focus the item of an id after the next rendering or now.
     *
     * @param {string} id Block or section id.
     */
    focusId(id) {
        this.focusid = id;
        const item = this.element.querySelector(`[data-id="${CSS.escape(id)}"]`);
        if (item) {
            this.focusItem(item);
        }
    }

    /**
     * Keyboard handling (WAI-ARIA tree).
     *
     * @param {KeyboardEvent} event Event.
     */
    keydown(event) {
        const item = event.target.closest('[role="treeitem"]');
        if (!item || event.target !== item) {
            return;
        }
        let handler = null;
        if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
            handler = () => this.controller.move(item.dataset.id, event.key === 'ArrowUp' ? -1 : 1);
        } else if (!event.ctrlKey && !event.metaKey && !event.altKey) {
            handler = this.navigation(item, event.key);
        }
        if (handler) {
            event.preventDefault();
            handler();
        }
    }

    /**
     * Handler of a navigation key on a tree item.
     *
     * @param {HTMLElement} item Item with the focus.
     * @param {string} key Key.
     * @returns {Function|null}
     */
    navigation(item, key) {
        const items = this.visibleItems();
        const index = items.indexOf(item);
        const id = item.dataset.id;
        const section = item.dataset.kind === 'section';
        const expanded = item.getAttribute('aria-expanded') === 'true';
        const handlers = {
            ArrowDown: () => this.focusItem(items[index + 1]),
            ArrowUp: () => this.focusItem(items[index - 1]),
            Home: () => this.focusItem(items[0]),
            End: () => this.focusItem(items[items.length - 1]),
            ArrowRight: () => {
                if (section && !expanded) {
                    this.toggle(id, true);
                } else if (section) {
                    this.focusItem(item.querySelector('[role="treeitem"]'));
                }
            },
            ArrowLeft: () => {
                if (section && expanded) {
                    this.toggle(id, false);
                } else if (!section) {
                    this.focusItem(item.parentElement.closest('[role="treeitem"]'));
                }
            },
            'Enter': () => this.controller.select(id, true),
            ' ': () => this.controller.select(id, false),
            'Delete': () => this.controller.remove(id),
        };
        return handlers[key] || null;
    }

    /**
     * Expand or collapse a section.
     *
     * @param {string} id Section id.
     * @param {boolean} expand Whether to expand.
     */
    toggle(id, expand) {
        if (expand) {
            this.collapsed.delete(id);
        } else {
            this.collapsed.add(id);
        }
        this.focusid = id;
        this.render({state: this.reactive.state});
    }

    /**
     * Select an item on click.
     *
     * @param {MouseEvent} event Event.
     */
    click(event) {
        if (event.target.closest('.ltq-tree-handle')) {
            return;
        }
        const item = event.target.closest('[role="treeitem"]');
        if (item) {
            this.focusItem(item);
            this.controller.select(item.dataset.id, false);
        }
    }

    /**
     * A block was dropped after dragging.
     *
     * @param {CustomEvent} event Event of core/sortable_list.
     */
    drop(event) {
        const info = event.detail;
        if (!info || !info.positionChanged) {
            return;
        }
        const element = info.element[0];
        const list = element.parentElement;
        const index = Array.from(list.children).indexOf(element);
        this.controller.moveTo(element.dataset.id, parseInt(list.dataset.s, 10), parseInt(list.dataset.c, 10), index);
    }
}
