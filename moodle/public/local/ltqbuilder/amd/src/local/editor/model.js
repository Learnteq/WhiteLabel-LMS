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
 * Operations on the page document of the builder (schema ltq-page 1.0.0). All functions work on plain objects; the
 * server validates and cleans every document again.
 *
 * @module     local_ltqbuilder/local/editor/model
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {uuid} from 'local_ltqbuilder/local/editor/util';

/** @var {number} Most blocks the schema allows on a page. */
export const MAX_BLOCKS = 40;

/** @var {Object} Column layouts the editor offers, as spans of the 12 column grid. */
export const COLUMN_LAYOUTS = {
    '12': [12],
    '6-6': [6, 6],
    '8-4': [8, 4],
    '4-8': [4, 8],
    '4-4-4': [4, 4, 4],
    '3-3-3-3': [3, 3, 3, 3],
};

/**
 * Deep copy of a document.
 *
 * @param {Object} doc Document.
 * @returns {Object}
 */
export const copy = (doc) => JSON.parse(JSON.stringify(doc));

/**
 * All blocks in reading order.
 *
 * @param {Object} doc Document.
 * @returns {Array} Entries with block, s, c, i (indices) and position (from 1).
 */
export const blocks = (doc) => {
    const result = [];
    (doc.sections || []).forEach((section, s) => {
        (section.columns || []).forEach((column, c) => {
            (column.blocks || []).forEach((block, i) => {
                result.push({block: block, s: s, c: c, i: i, position: result.length + 1});
            });
        });
    });
    return result;
};

/**
 * Find a block or section by id.
 *
 * @param {Object} doc Document.
 * @param {string} id Id.
 * @returns {Object|null} {kind: 'block', s, c, i, block, position} or {kind: 'section', s, section}.
 */
export const locate = (doc, id) => {
    if (!id) {
        return null;
    }
    const s = (doc.sections || []).findIndex((section) => section.id === id);
    if (s >= 0) {
        return {kind: 'section', s: s, section: doc.sections[s]};
    }
    const entry = blocks(doc).find((item) => item.block.id === id);
    return entry ? Object.assign({kind: 'block'}, entry) : null;
};

/**
 * New section.
 *
 * @param {string} label Accessible name.
 * @returns {Object}
 */
export const newSection = (label) => ({
    id: uuid(),
    label: label,
    landmark: true,
    layout: 'contained',
    background: 'surface',
    spacing: 'm',
    columns: [{span: 12, blocks: []}],
});

/**
 * Insert a block after the selected block, at the end of the selected section, or at the end of the page.
 *
 * @param {Object} doc Document, changed in place.
 * @param {Object} block Block.
 * @param {string} selected Selected block or section id.
 * @param {string} sectionlabel Label of a section created for the block.
 * @returns {Object} Location of the new block.
 */
export const insertBlock = (doc, block, selected, sectionlabel) => {
    const at = locate(doc, selected);
    if (at && at.kind === 'block') {
        doc.sections[at.s].columns[at.c].blocks.splice(at.i + 1, 0, block);
    } else {
        if (!doc.sections.length) {
            doc.sections.push(newSection(sectionlabel));
        }
        const section = at ? doc.sections[at.s] : doc.sections[doc.sections.length - 1];
        section.columns[0].blocks.push(block);
    }
    return locate(doc, block.id);
};

/**
 * Move a block one place up or down. At the start or end of a column it moves to the neighbouring column or section.
 *
 * @param {Object} doc Document, changed in place.
 * @param {string} id Block id.
 * @param {number} direction -1 up, 1 down.
 * @returns {boolean} Whether the block moved.
 */
export const moveBlock = (doc, id, direction) => {
    const at = locate(doc, id);
    if (!at || at.kind !== 'block') {
        return false;
    }
    const list = doc.sections[at.s].columns[at.c].blocks;
    const target = at.i + direction;
    if (target >= 0 && target < list.length) {
        list.splice(at.i, 1);
        list.splice(target, 0, at.block);
        return true;
    }
    // Neighbouring column of the same section, then neighbouring section.
    let s = at.s;
    let c = at.c + direction;
    if (c < 0 || c >= doc.sections[s].columns.length) {
        s += direction;
        if (s < 0 || s >= doc.sections.length) {
            return false;
        }
        c = direction < 0 ? doc.sections[s].columns.length - 1 : 0;
    }
    list.splice(at.i, 1);
    const destination = doc.sections[s].columns[c].blocks;
    if (direction < 0) {
        destination.push(at.block);
    } else {
        destination.unshift(at.block);
    }
    return true;
};

/**
 * Move a block to the end of a column.
 *
 * @param {Object} doc Document, changed in place.
 * @param {string} id Block id.
 * @param {number} s Section index.
 * @param {number} c Column index.
 * @param {number} [index] Position in the column, the end if omitted.
 * @returns {boolean}
 */
export const moveBlockTo = (doc, id, s, c, index) => {
    const at = locate(doc, id);
    const column = doc.sections[s] && doc.sections[s].columns[c];
    if (!at || at.kind !== 'block' || !column) {
        return false;
    }
    doc.sections[at.s].columns[at.c].blocks.splice(at.i, 1);
    const position = index === undefined ? column.blocks.length : Math.min(Math.max(index, 0), column.blocks.length);
    column.blocks.splice(position, 0, at.block);
    return true;
};

/**
 * Move a section one place up or down.
 *
 * @param {Object} doc Document, changed in place.
 * @param {string} id Section id.
 * @param {number} direction -1 up, 1 down.
 * @returns {boolean}
 */
export const moveSection = (doc, id, direction) => {
    const at = locate(doc, id);
    if (!at || at.kind !== 'section') {
        return false;
    }
    const target = at.s + direction;
    if (target < 0 || target >= doc.sections.length) {
        return false;
    }
    doc.sections.splice(at.s, 1);
    doc.sections.splice(target, 0, at.section);
    return true;
};

/**
 * Remove a block or section.
 *
 * @param {Object} doc Document, changed in place.
 * @param {string} id Id.
 * @returns {string} Id of the item that takes the place, for the focus; empty if none.
 */
export const remove = (doc, id) => {
    const at = locate(doc, id);
    if (!at) {
        return '';
    }
    if (at.kind === 'section') {
        doc.sections.splice(at.s, 1);
        const next = doc.sections[at.s] || doc.sections[at.s - 1];
        return next ? next.id : '';
    }
    const list = doc.sections[at.s].columns[at.c].blocks;
    list.splice(at.i, 1);
    const next = list[at.i] || list[at.i - 1];
    return next ? next.id : doc.sections[at.s].id;
};

/**
 * Add a section after another section or at the end.
 *
 * @param {Object} doc Document, changed in place.
 * @param {string} selected Selected id.
 * @param {string} label Accessible name.
 * @returns {Object} The new section.
 */
export const addSection = (doc, selected, label) => {
    const at = locate(doc, selected);
    const section = newSection(label);
    doc.sections.splice(at ? at.s + 1 : doc.sections.length, 0, section);
    return section;
};

/**
 * Change the columns of a section. Blocks of removed columns move to the last remaining column.
 *
 * @param {Object} section Section, changed in place.
 * @param {number[]} spans Spans of the new columns.
 */
export const setColumns = (section, spans) => {
    const old = section.columns;
    const columns = spans.map((span, index) => ({span: span, blocks: old[index] ? old[index].blocks : []}));
    old.slice(spans.length).forEach((column) => {
        columns[columns.length - 1].blocks.push(...column.blocks);
    });
    section.columns = columns;
};

/**
 * Key of the column layout of a section.
 *
 * @param {Object} section Section.
 * @returns {string}
 */
export const columnLayout = (section) => section.columns.map((column) => column.span).join('-');

/**
 * Value at a path.
 *
 * @param {*} root Root value.
 * @param {Array} path Keys.
 * @returns {*}
 */
export const getAt = (root, path) => path.reduce((value, key) => (value === undefined || value === null ? undefined : value[key]),
    root);

/**
 * Set a value at a path; undefined removes the key.
 *
 * @param {Object} root Root object, changed in place.
 * @param {Array} path Keys, at least one.
 * @param {*} value Value.
 */
export const setAt = (root, path, value) => {
    let node = root;
    path.slice(0, -1).forEach((key, index) => {
        if (node[key] === undefined || node[key] === null) {
            node[key] = typeof path[index + 1] === 'number' ? [] : {};
        }
        node = node[key];
    });
    const last = path[path.length - 1];
    if (value === undefined) {
        if (Array.isArray(node)) {
            node.splice(last, 1);
        } else {
            delete node[last];
        }
    } else {
        node[last] = value;
    }
};

/**
 * Whether a schema describes an image reference.
 *
 * @param {Object} schema Schema.
 * @returns {boolean}
 */
export const isImage = (schema) => !!(schema && schema.properties && schema.properties.file && schema.properties.decorative);

/**
 * Whether a string schema describes a link target.
 *
 * @param {Object} schema Schema.
 * @returns {boolean}
 */
export const isUrl = (schema) => !!(schema && typeof schema.pattern === 'string' && schema.pattern.indexOf('mailto:') >= 0);

/**
 * Default value of a schema for a new block: required values only, valid wherever the schema allows it.
 *
 * @param {Object} schema Schema.
 * @param {string} name Property name.
 * @param {Object} context Keys headingstart and text (placeholder text).
 * @returns {*}
 */
export const defaults = (schema, name, context) => {
    if (Array.isArray(schema.enum)) {
        return schema.enum[0];
    }
    switch (schema.type) {
        case 'object': {
            const value = {};
            (schema.required || []).forEach((key) => {
                value[key] = defaults(schema.properties[key] || {}, key, context);
            });
            return value;
        }
        case 'array':
            return Array.from({length: schema.minItems || 0}, () => defaults(schema.items || {}, name, context));
        case 'integer':
        case 'number':
            if (name === 'level') {
                return Math.min(Math.max(context.headingstart, schema.minimum ?? 1), schema.maximum ?? 6);
            }
            return schema.minimum ?? 0;
        case 'boolean':
            return false;
        case 'string':
            if (!schema.minLength) {
                return '';
            }
            if (isUrl(schema)) {
                return '/';
            }
            if (name === 'file') {
                return '';
            }
            return name === 'html' ? '<p>' + context.text + '</p>' : context.text;
        default:
            return null;
    }
};
