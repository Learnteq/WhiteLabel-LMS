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
 * Run the check on the content of an editor, prepare the findings for display and mark a location in the editor.
 *
 * @module      tiny_ltqa11yhint/check
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {checkContent} from './rules';
import {component, markAttribute} from './common';
import {getRules} from './options';

/** @type {number} Longest excerpt of a location in characters. */
const EXCERPT_LENGTH = 80;

/**
 * Whether an element is an internal element of the editor (for example a caret or a bookmark) and not content.
 *
 * @param {Element} node Element.
 * @returns {boolean}
 */
const isInternal = (node) => node.closest('[data-mce-bogus="all"], [data-mce-type="bookmark"]') !== null;

/**
 * Check the current content of an editor with the active rules.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const runCheck = (editor) => {
    const body = editor.getBody();
    if (!body) {
        return [];
    }
    return checkContent(body, {rules: getRules(editor), ignore: isInternal});
};

/**
 * Last part of a path or URL without query, decoded if it is valid percent encoding. An invalid encoding such as
 * "rabatt-50%.png" stays as written, so that one unusual address never stops the result list.
 *
 * @param {string} value Path or URL.
 * @returns {string}
 */
const basename = (value) => {
    const part = (value || '').split(/[?#]/)[0].split('/').pop() || '';
    try {
        return decodeURIComponent(part);
    } catch (e) {
        return part;
    }
};

/**
 * Shorten a text to the length of an excerpt.
 *
 * @param {string} text Text.
 * @returns {string}
 */
const shorten = (text) => {
    const clean = (text || '').replace(/\s+/g, ' ').trim();
    return clean.length > EXCERPT_LENGTH ? clean.substring(0, EXCERPT_LENGTH - 1) + '…' : clean;
};

/**
 * Short description of the location of a finding, from the text or the file of the element.
 *
 * @param {Element} node Element of the finding.
 * @param {string} imageLabel Language string "Image {$a}" with the placeholder.
 * @returns {string}
 */
const excerpt = (node, imageLabel) => {
    const tag = node.tagName.toLowerCase();
    if (tag === 'img') {
        const name = (node.getAttribute('alt') || '').trim() || basename(node.getAttribute('src'));
        return imageLabel.replace('{$a}', shorten(name));
    }
    if (tag === 'video' || tag === 'audio') {
        const source = node.getAttribute('src') || (node.querySelector('source[src]') || {getAttribute: () => ''})
            .getAttribute('src');
        return shorten(node.getAttribute('title') || basename(source));
    }
    if (tag === 'table') {
        const cells = [...node.querySelectorAll('th, td')].slice(0, 4).map((cell) => cell.textContent.trim());
        return shorten(cells.join(' '));
    }
    const text = shorten(node.textContent);
    if (text !== '') {
        return text;
    }
    if (tag === 'a') {
        return shorten(basename(node.getAttribute('href')) || node.getAttribute('href'));
    }
    return '';
};

/**
 * Name of the language string with the details of a finding.
 *
 * @param {{rule: string, data: object}} finding Finding.
 * @returns {string}
 */
const detailKey = (finding) => {
    if (finding.rule === 'imagealt') {
        return 'detail_imagealt_' + finding.data.variant;
    }
    if (finding.rule === 'mediacaptions') {
        if (finding.data.variant === 'link') {
            return 'detail_mediacaptions_link';
        }
        return 'detail_mediacaptions_' + finding.data.variant;
    }
    return 'detail_' + finding.rule;
};

/**
 * Parameters of the language string with the details, numbers formatted for the language of the page.
 *
 * @param {{rule: string, data: object}} finding Finding.
 * @param {string} lang Language of the page.
 * @returns {object|undefined}
 */
const detailParams = (finding, lang) => {
    if (finding.rule === 'contrast') {
        const format = (n, digits) => n.toLocaleString(lang, {minimumFractionDigits: digits, maximumFractionDigits: digits});
        return {
            ratio: format(finding.data.ratio, 2),
            required: format(finding.data.required, finding.data.required % 1 === 0 ? 0 : 1),
        };
    }
    if (finding.rule === 'headings') {
        return {level: finding.data.level, previous: finding.data.previous};
    }
    return undefined;
};

/**
 * Texts of the findings for the result list: title and fix hint of the rule, details and the excerpt of the location.
 *
 * @param {Array<{rule: string, node: Element, data: object}>} findings Findings.
 * @returns {Promise<Array<{index: number, title: string, detail: string, fix: string, excerpt: string}>>}
 */
export const describeFindings = async(findings) => {
    if (!findings.length) {
        return [];
    }
    const lang = document.documentElement.lang || undefined;
    const requests = [{key: 'location_image', component}];
    findings.forEach((finding) => {
        requests.push({key: 'rule_' + finding.rule, component});
        requests.push({key: 'rule_' + finding.rule + '_fix', component});
        requests.push({key: detailKey(finding), component, param: detailParams(finding, lang)});
    });
    const strings = await getStrings(requests);
    const imageLabel = strings[0];
    return findings.map((finding, index) => ({
        index,
        title: strings[1 + index * 3],
        fix: strings[2 + index * 3],
        detail: strings[3 + index * 3],
        excerpt: excerpt(finding.node, imageLabel),
    }));
};

/**
 * Remove all marks of locations from the content of an editor.
 *
 * @param {TinyMCE.Editor} editor The editor.
 */
export const clearMarks = (editor) => {
    const body = editor.getBody();
    if (!body) {
        return;
    }
    body.querySelectorAll(`[${markAttribute}]`).forEach((node) => node.removeAttribute(markAttribute));
};

/**
 * Jump to the location of a finding: focus the editor, select the element, scroll it into view and mark it with an
 * outline. The mark is a temporary attribute that the editor never saves and that disappears with the next input.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @param {Element} node Element of the finding.
 * @returns {boolean} Whether the element is still part of the content.
 */
export const goTo = (editor, node) => {
    const body = editor.getBody();
    if (!body || !body.contains(node)) {
        return false;
    }
    clearMarks(editor);
    editor.focus();
    editor.selection.select(node);
    node.setAttribute(markAttribute, '1');
    node.scrollIntoView({block: 'center'});
    editor.selection.scrollIntoView(node);
    editor.once('input keydown', () => clearMarks(editor));
    return true;
};
