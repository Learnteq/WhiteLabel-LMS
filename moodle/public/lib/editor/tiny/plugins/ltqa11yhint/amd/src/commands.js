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
 * Commands of the accessibility check: button, menu item, command and keyboard shortcut.
 *
 * @module      tiny_ltqa11yhint/commands
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getButtonImage} from 'editor_tiny/utils';
import {getString} from 'core/str';
import Notification from 'core/notification';
import {buttonName, commandName, component, icon, markAttribute, shortcut} from './common';
import {showDialog} from './dialog';
import * as Hints from './hints';

/**
 * Outline of a marked location inside the content of the editor. The colour has a contrast of at least 3:1 to white
 * and to the dark background of the editor.
 *
 * @type {string}
 */
const markStyle = `[${markAttribute}] { outline: 3px solid #d63384; outline-offset: 2px; }`;

/**
 * Load the texts and the icon, then return the function that sets up an editor.
 *
 * @returns {Promise<function(TinyMCE.Editor): void>}
 */
export const getSetup = async() => {
    const [buttonText, buttonImage] = await Promise.all([
        getString('buttontitle', component),
        getButtonImage('icon', component),
    ]);

    return (editor) => {
        const open = () => {
            showDialog(editor).catch(Notification.exception);
        };

        editor.ui.registry.addIcon(icon, buttonImage.html);
        editor.ui.registry.addButton(buttonName, {
            icon,
            tooltip: buttonText,
            onAction: open,
        });
        editor.ui.registry.addMenuItem(buttonName, {
            icon,
            text: buttonText,
            shortcut,
            onAction: open,
        });
        editor.addCommand(commandName, open);
        editor.addShortcut(shortcut, buttonText, commandName);

        editor.on('PreInit', () => {
            // The mark of a location is never part of the saved content.
            editor.serializer.addTempAttr(markAttribute);
        });
        editor.on('init', () => {
            editor.dom.addStyle(markStyle);
        });

        Hints.setup(editor, showDialog);
    };
};
