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
 * Configuration of the editor: the check is added to the menu "Tools" and to the toolbar section "content".
 *
 * @module      tiny_ltqa11yhint/configuration
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {addMenubarItem, addToolbarButton} from 'editor_tiny/utils';
import {buttonName} from './common';

/**
 * Add the menu item and the button to the configuration of an editor instance.
 *
 * @param {object} instanceConfig Configuration of the editor instance.
 * @returns {object}
 */
export const configure = (instanceConfig) => ({
    menu: addMenubarItem(instanceConfig.menu, 'tools', buttonName),
    toolbar: addToolbarButton(instanceConfig.toolbar, 'content', buttonName),
});
