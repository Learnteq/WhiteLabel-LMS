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
 * Options of the accessibility check, handed over by the server (classes/plugininfo.php).
 *
 * @module      tiny_ltqa11yhint/options
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getPluginOptionName} from 'editor_tiny/options';
import {pluginName} from './common';

const rulesName = getPluginOptionName(pluginName, 'rules');
const savehintName = getPluginOptionName(pluginName, 'savehint');
const dismissedName = getPluginOptionName(pluginName, 'dismissed');
const contextidName = getPluginOptionName(pluginName, 'contextid');
const corecheckerName = getPluginOptionName(pluginName, 'corechecker');

/**
 * Register the options with the editor.
 *
 * @param {TinyMCE.Editor} editor The editor.
 */
export const register = (editor) => {
    const registerOption = editor.options.register;
    registerOption(rulesName, {processor: 'array', "default": []});
    registerOption(savehintName, {processor: 'boolean', "default": false});
    registerOption(dismissedName, {processor: 'boolean', "default": false});
    registerOption(contextidName, {processor: 'number', "default": 0});
    registerOption(corecheckerName, {processor: 'boolean', "default": false});
};

/**
 * Active rules.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {string[]}
 */
export const getRules = (editor) => editor.options.get(rulesName);

/**
 * Whether the automatic hint is switched on in the context of the editor.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {boolean}
 */
export const isSaveHintEnabled = (editor) => editor.options.get(savehintName);

/**
 * Whether the person switched the automatic hints off when the page was loaded.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {boolean}
 */
export const isDismissed = (editor) => editor.options.get(dismissedName);

/**
 * Context id of the editor.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {number}
 */
export const getContextId = (editor) => editor.options.get(contextidName);

/**
 * Whether the accessibility checker of the core is available in the editor.
 *
 * @param {TinyMCE.Editor} editor The editor.
 * @returns {boolean}
 */
export const hasCoreChecker = (editor) => editor.options.get(corecheckerName);
