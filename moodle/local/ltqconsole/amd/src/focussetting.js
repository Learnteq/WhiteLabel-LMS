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
 * On a settings page opened from a hit of the settings search: mark the setting and focus its field.
 *
 * @module     local_ltqconsole/focussetting
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Mark the setting named in the fragment of the address and focus its first field.
 */
export const init = () => {
    const id = window.location.hash.slice(1);
    if (!id.startsWith('admin-')) {
        return;
    }
    const row = document.getElementById(id);
    if (!row) {
        return;
    }
    // A settings page with tabs shows one tab only: open the one the setting is on.
    const pane = row.closest('.tab-pane');
    if (pane && pane.id && !pane.classList.contains('active')) {
        const tab = document.querySelector('[data-bs-toggle="tab"][href="#' + pane.id + '"]');
        if (tab) {
            tab.click();
        }
    }
    row.classList.add('ltq-settingfound');
    row.scrollIntoView({block: 'center'});
    // Fields that cannot take the focus are passed over: the hidden input of a password setting (its edit button
    // takes its place) and settings that are forced in config.php.
    let field = Array.from(row.querySelectorAll(
        'input:not([type="hidden"]), select, textarea, [data-passwordunmask="edit"]'
    )).find((element) => !element.disabled && !element.classList.contains('d-none'));
    if (!field) {
        // A setting without a simple field, a file area for example: the row itself takes the focus.
        row.setAttribute('tabindex', '-1');
        field = row;
    }
    field.focus({preventScroll: true});
};
