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
 * Mutations of the editor state (core/reactive). They keep the history for undo and redo.
 *
 * State: editor (status values), document (json, version, origin) and findings (check results with ids).
 *
 * @module     local_ltqbuilder/local/editor/mutations
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {number} Entries kept for undo. */
const HISTORY = 100;

/** @var {number} Milliseconds in which changes of the same field form one step of the history. */
const COALESCE = 1500;

export default class Mutations {
    /**
     * Constructor.
     */
    constructor() {
        this.past = [];
        this.future = [];
        this.lastkey = '';
        this.lasttime = 0;
    }

    /**
     * Update values of the editor.
     *
     * @param {Object} stateManager State manager.
     * @param {Object} values Values.
     */
    setEditor(stateManager, values) {
        stateManager.setReadOnly(false);
        Object.entries(values).forEach(([key, value]) => {
            stateManager.state.editor[key] = value;
        });
        stateManager.setReadOnly(true);
    }

    /**
     * Load a document from the server; the history starts again.
     *
     * @param {Object} stateManager State manager.
     * @param {string} json Document.
     * @param {Object} values Values of the editor, such as revisionid.
     */
    load(stateManager, json, values) {
        this.past = [];
        this.future = [];
        this.lastkey = '';
        stateManager.setReadOnly(false);
        const state = stateManager.state;
        state.document.json = json;
        state.document.origin = 'load';
        state.document.version = state.document.version + 1;
        Object.assign(state.editor, {dirty: false, canundo: false, canredo: false}, values);
        stateManager.setReadOnly(true);
    }

    /**
     * Change the document.
     *
     * @param {Object} stateManager State manager.
     * @param {string} json New document.
     * @param {string} origin What changed it: form, tree, library or other.
     * @param {string} key Field that changed; consecutive changes of one field form one step of the history.
     * @param {string} selected Item to select afterwards, undefined to keep the selection.
     * @param {Object} [history] Description of the change for undo and redo: text (what changed, for the
     *     announcement), undofocus (item to focus after undo) and redofocus (item to focus after redo).
     */
    change(stateManager, json, origin, key, selected, history) {
        const state = stateManager.state;
        if (json === state.document.json) {
            return;
        }
        const now = Date.now();
        if (!key || key !== this.lastkey || now - this.lasttime > COALESCE) {
            const current = selected === undefined ? state.editor.selected : selected;
            const described = Object.assign({text: '', undofocus: state.editor.selected, redofocus: current}, history || {});
            this.past.push({json: state.document.json, selected: state.editor.selected, history: described});
            if (this.past.length > HISTORY) {
                this.past.shift();
            }
        }
        this.future = [];
        this.lastkey = key || '';
        this.lasttime = now;
        stateManager.setReadOnly(false);
        state.document.json = json;
        state.document.origin = origin;
        state.document.version = state.document.version + 1;
        state.editor.dirty = true;
        state.editor.canundo = true;
        state.editor.canredo = false;
        if (selected !== undefined) {
            state.editor.selected = selected;
        }
        stateManager.setReadOnly(true);
    }

    /**
     * Undo the last change.
     *
     * @param {Object} stateManager State manager.
     */
    undo(stateManager) {
        this.step(stateManager, this.past, this.future);
    }

    /**
     * Redo the last undone change.
     *
     * @param {Object} stateManager State manager.
     */
    redo(stateManager) {
        this.step(stateManager, this.future, this.past);
    }

    /**
     * Move one step through the history. The editor values historytext and historyfocus name the change and the
     * item to focus afterwards.
     *
     * @param {Object} stateManager State manager.
     * @param {Array} from Stack to take from.
     * @param {Array} to Stack to put the current document on.
     */
    step(stateManager, from, to) {
        const state = stateManager.state;
        const entry = from.pop();
        if (!entry) {
            return;
        }
        const undo = from === this.past;
        const history = entry.history || {text: '', undofocus: entry.selected, redofocus: entry.selected};
        to.push({json: state.document.json, selected: state.editor.selected, history: history});
        this.lastkey = '';
        stateManager.setReadOnly(false);
        state.document.json = entry.json;
        state.document.origin = 'history';
        state.document.version = state.document.version + 1;
        const focus = (undo ? history.undofocus : history.redofocus) || entry.selected;
        state.editor.selected = focus;
        state.editor.historytext = history.text || '';
        state.editor.historyfocus = focus || '';
        state.editor.dirty = true;
        state.editor.canundo = this.past.length > 0;
        state.editor.canredo = this.future.length > 0;
        stateManager.setReadOnly(true);
    }

    /**
     * Select a block, a section or the page settings.
     *
     * @param {Object} stateManager State manager.
     * @param {string} id Block or section id, page for the page settings, empty for none.
     */
    select(stateManager, id) {
        this.setEditor(stateManager, {selected: id});
    }

    /**
     * Store a check result.
     *
     * @param {Object} stateManager State manager.
     * @param {Object} check Check structure of the web service.
     * @param {Array} documenterrors Schema errors of the document.
     */
    setCheck(stateManager, check, documenterrors) {
        const state = stateManager.state;
        stateManager.setReadOnly(false);
        state.findings.forEach((finding) => state.findings.delete(finding.id));
        check.findings.forEach((finding, index) => {
            state.findings.add(Object.assign({id: 'f' + index}, finding));
        });
        documenterrors.forEach((error, index) => {
            state.findings.add({id: 'd' + index, rule: 'SCHEMA', severity: 'error', message: error.message,
                blockid: '', blocktype: '', section: 0, position: 0, pointer: error.path});
        });
        state.editor.errors = check.errors + documenterrors.length;
        state.editor.warnings = check.warnings;
        state.editor.invalid = documenterrors.length;
        state.editor.passed = check.passed.join(',');
        state.editor.checked = true;
        state.editor.checkversion = state.editor.checkversion + 1;
        stateManager.setReadOnly(true);
    }
}
