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
 * Helpers of the builder editor: strings, element creation and announcements.
 *
 * @module     local_ltqbuilder/local/editor/util
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

/** @var {Object} Loaded strings by key. */
const strings = {};

/**
 * Load strings of the plugin.
 *
 * @param {string[]} keys String identifiers of local_ltqbuilder.
 * @returns {Promise}
 */
export const loadStrings = (keys) => getStrings(keys.map((key) => ({key: key, component: 'local_ltqbuilder'})))
    .then((values) => {
        keys.forEach((key, index) => {
            strings[key] = values[index];
        });
        return strings;
    });

/**
 * A loaded string with placeholders {$a} or {$a->name} replaced.
 *
 * @param {string} key String identifier.
 * @param {*} [a] Value or object of values.
 * @returns {string}
 */
export const str = (key, a) => {
    let text = strings[key] ?? key;
    if (a !== undefined && a !== null && typeof a === 'object') {
        text = text.replace(/\{\$a->([a-z0-9_]+)\}/g, (match, name) => (a[name] ?? '') + '');
    } else if (a !== undefined) {
        text = text.split('{$a}').join(a + '');
    }
    return text;
};

/**
 * Create an element.
 *
 * @param {string} tag Tag name.
 * @param {Object} [attributes] Attributes; text sets the text content, className the class.
 * @param {Array} [children] Child nodes or strings.
 * @returns {HTMLElement}
 */
export const el = (tag, attributes = {}, children = []) => {
    const node = document.createElement(tag);
    Object.entries(attributes).forEach(([name, value]) => {
        if (value === null || value === undefined || value === false) {
            return;
        }
        if (name === 'text') {
            node.textContent = value;
        } else if (name === 'className') {
            node.className = value;
        } else {
            node.setAttribute(name, value === true ? '' : value);
        }
    });
    children.forEach((child) => {
        if (child !== null && child !== undefined && child !== false) {
            node.append(child);
        }
    });
    return node;
};

/**
 * Text of an HTML fragment, without running scripts or loading resources: the fragment is parsed in an inert
 * document of DOMParser, never in the document of the editor.
 *
 * @param {string} html HTML fragment.
 * @returns {string}
 */
export const htmlToText = (html) => {
    const parsed = new DOMParser().parseFromString('<!DOCTYPE html><body>' + html, 'text/html');
    return parsed.body ? parsed.body.textContent || '' : '';
};

/**
 * Announce a text in a live region. The text is set after a short delay so screen readers notice repeated texts.
 *
 * @param {HTMLElement|null} region Live region.
 * @param {string} text Text.
 */
export const announce = (region, text) => {
    if (!region) {
        return;
    }
    region.textContent = '';
    window.setTimeout(() => {
        region.textContent = text;
    }, 50);
};

/**
 * Delay a function until calls stop for a while.
 *
 * @param {Function} callback Function.
 * @param {number} wait Milliseconds.
 * @returns {Function}
 */
export const debounce = (callback, wait) => {
    let timer = null;
    const debounced = (...args) => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => callback(...args), wait);
    };
    debounced.cancel = () => window.clearTimeout(timer);
    return debounced;
};

/**
 * Version 4 UUID.
 *
 * @returns {string}
 */
export const uuid = () => {
    const bytes = new Uint8Array(31);
    window.crypto.getRandomValues(bytes);
    const hex = (byte) => (byte % 16).toString(16);
    const digits = Array.from(bytes, hex);
    // Version 4 and variant 10xx.
    digits.splice(12, 0, '4');
    digits[16] = ((bytes[16] % 4) + 8).toString(16);
    const text = digits.join('');
    return text.slice(0, 8) + '-' + text.slice(8, 12) + '-' + text.slice(12, 16) + '-' + text.slice(16, 20) + '-'
        + text.slice(20, 32);
};

/**
 * Error code of a failed web service call.
 *
 * @param {Object} error Error of core/ajax.
 * @returns {string}
 */
export const errorCode = (error) => (error && (error.errorcode || error.error)) || '';

/**
 * Message of a failed web service call.
 *
 * @param {Object} error Error of core/ajax.
 * @returns {string}
 */
export const errorMessage = (error) => (error && (error.message || error.error)) || '';
