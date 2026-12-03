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
 * Wide tables scroll in a labelled region that can be reached with the keyboard (US-E04-001 AK4).
 *
 * Tables in the main region that are wider than the space available scroll in their own container, not the page.
 * Where the core already provides a scrolling container (for example the grader report or .table-responsive), that
 * container gets the role region, a label and tabindex 0 while it can scroll; otherwise the table is wrapped in a
 * container of the theme. The label is the caption of the table, its accessible name, the nearest heading before the
 * table or the heading of the page; tables with the same name get a running number.
 *
 * Dynamic tables of the core (core_table/dynamic, for example participants and report builder reports) replace their
 * whole region when sorting, filtering or paging. The tables are therefore checked again after such a refresh and
 * after any change of the main region (QA-TH0.2.0-002).
 *
 * @module     theme_ltq/table_region
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import * as TableEvents from 'core_table/local/dynamic/events';

const SELECTORS = {
    MAIN: '#region-main',
    TABLES: '#region-main table',
    HEADINGS: 'h2, h3, h4',
    PAGE_HEADING: '#page-header h1, h1',
};

const ATTRIBUTE = 'data-ltq-table-region';

const NAME_ATTRIBUTE = 'data-ltq-table-name';

/** @var {number} Delay of the checks after a change, in milliseconds. */
const DELAY = 200;

/** @var {boolean} Whether the listeners are registered. */
let registered = false;

/** @var {number|null} Timer of the delayed check. */
let timer = null;

/**
 * Whether an element scrolls horizontally by its own style.
 *
 * @param {HTMLElement} node Element.
 * @returns {boolean}
 */
const scrollsByStyle = (node) => {
    const overflow = window.getComputedStyle(node).overflowX;
    return overflow === 'auto' || overflow === 'scroll';
};

/**
 * The container that scrolls a table: an ancestor in the main region with overflow, or a new container.
 *
 * @param {HTMLTableElement} table Table.
 * @param {HTMLElement} main Main region.
 * @returns {HTMLElement|null} Container, null when the table fits and has no container.
 */
const containerFor = (table, main) => {
    for (let node = table.parentElement; node && node !== main; node = node.parentElement) {
        if (scrollsByStyle(node)) {
            return node;
        }
    }
    const viewport = document.documentElement.clientWidth;
    if (table.offsetWidth <= main.clientWidth && table.getBoundingClientRect().right <= viewport + 1) {
        return null;
    }
    const wrapper = document.createElement('div');
    wrapper.className = 'ltq-table-region';
    table.parentNode.insertBefore(wrapper, table);
    wrapper.appendChild(table);
    return wrapper;
};

/**
 * The nearest heading before a table in the main region.
 *
 * @param {HTMLTableElement} table Table.
 * @param {HTMLElement} main Main region.
 * @returns {string}
 */
const headingBefore = (table, main) => {
    // The list is in document order, so the last heading seen before the table is the nearest one.
    let text = '';
    const nodes = Array.from(main.querySelectorAll(`${SELECTORS.HEADINGS}, table`));
    for (const node of nodes) {
        if (node === table) {
            break;
        }
        if (node.tagName !== 'TABLE' && !node.closest('table')) {
            text = node.textContent.trim() || text;
        }
    }
    return text;
};

/**
 * Text for the label of the region.
 *
 * @param {HTMLTableElement} table Table.
 * @param {HTMLElement} main Main region.
 * @returns {string}
 */
const tableName = (table, main) => {
    const caption = table.caption ? table.caption.textContent.trim() : '';
    if (caption) {
        return caption;
    }
    const label = (table.getAttribute('aria-label') || '').trim();
    if (label) {
        return label;
    }
    const heading = headingBefore(table, main);
    if (heading) {
        return heading;
    }
    const pageheading = document.querySelector(SELECTORS.PAGE_HEADING);
    return pageheading ? pageheading.textContent.trim() : '';
};

/**
 * Set or remove the attributes of the region, depending on whether the container scrolls.
 *
 * @param {HTMLElement} container Container.
 * @param {string} name Name of the table, with a running number where needed.
 * @returns {Promise}
 */
const update = (container, name) => {
    const scrolls = container.scrollWidth > container.clientWidth + 1;
    if (!scrolls) {
        if (container.getAttribute(ATTRIBUTE) === 'set') {
            container.removeAttribute('role');
            container.removeAttribute('tabindex');
            container.removeAttribute('aria-label');
            container.setAttribute(ATTRIBUTE, 'idle');
        }
        return Promise.resolve();
    }
    if (container.getAttribute(ATTRIBUTE) === 'set' || container.hasAttribute('tabindex')) {
        return Promise.resolve();
    }
    container.setAttribute(ATTRIBUTE, 'set');
    container.setAttribute('role', 'region');
    container.setAttribute('tabindex', '0');
    container.setAttribute(NAME_ATTRIBUTE, name);
    const request = name ? getString('tableregion', 'theme_ltq', name) : getString('tableregion:default', 'theme_ltq');
    return request
        .then((label) => {
            container.setAttribute('aria-label', label);
            return label;
        })
        .catch(() => {
            container.setAttribute('aria-label', name);
        });
};

/**
 * Check all tables of the main region.
 *
 * @returns {Promise}
 */
const checkTables = () => {
    const main = document.querySelector(SELECTORS.MAIN);
    if (!main) {
        return Promise.resolve();
    }
    const counts = new Map();
    const updates = [];
    document.querySelectorAll(SELECTORS.TABLES).forEach((table) => {
        if (table.parentElement.closest('table')) {
            // Nested tables scroll with their outer table.
            return;
        }
        const container = containerFor(table, main);
        if (!container) {
            return;
        }
        const base = tableName(table, main);
        const count = (counts.get(base) || 0) + 1;
        counts.set(base, count);
        updates.push(update(container, count > 1 ? `${base} (${count})` : base));
    });
    return Promise.all(updates).catch(() => null);
};

/**
 * Check the tables once after a short delay, for changes that come in bursts.
 */
const scheduleCheck = () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(checkTables, DELAY);
};

/**
 * Whether a change of the main region added elements that may contain a table.
 *
 * @param {MutationRecord[]} mutations Changes.
 * @returns {boolean}
 */
const addsContent = (mutations) => mutations.some((mutation) => Array.from(mutation.addedNodes).some(
    (node) => node.nodeType === Node.ELEMENT_NODE && (node.matches('table') || node.querySelector('table') !== null)
));

/**
 * Check the tables now, after a change of the window size, after a refresh of a dynamic table and after a change of the
 * main region.
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    const start = () => {
        checkTables();
        const main = document.querySelector(SELECTORS.MAIN);
        if (main && window.MutationObserver) {
            new MutationObserver((mutations) => {
                if (addsContent(mutations)) {
                    scheduleCheck();
                }
            }).observe(main, {childList: true, subtree: true});
        }
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
    window.addEventListener('resize', scheduleCheck);
    document.addEventListener(TableEvents.tableContentRefreshed, scheduleCheck);
};
