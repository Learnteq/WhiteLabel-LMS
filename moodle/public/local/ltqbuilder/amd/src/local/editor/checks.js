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
 * Check panel of the builder editor: results of the rules R01 to R11 with a link to the block (US-E13-009).
 *
 * @module     local_ltqbuilder/local/editor/checks
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BaseComponent} from 'core/reactive';
import {el, str} from 'local_ltqbuilder/local/editor/util';

export default class Checks extends BaseComponent {
    /**
     * Constructor hook.
     *
     * @param {Object} descriptor Keys controller (the editor).
     */
    create(descriptor) {
        this.controller = descriptor.controller;
        this.name = 'local_ltqbuilder_checks';
    }

    /**
     * Watchers.
     *
     * @returns {Array}
     */
    getWatchers() {
        return [{watch: 'editor.checkversion:updated', handler: this.render}];
    }

    /**
     * Initial rendering and listeners.
     *
     * @param {Object} state State.
     */
    stateReady(state) {
        this.addEventListener(this.element, 'click', (event) => {
            const button = event.target.closest('button[data-finding]');
            if (button) {
                this.controller.fix(button.dataset.blockid, button.dataset.pointer);
            }
        });
        this.render({state: state});
    }

    /**
     * Render the findings.
     *
     * @param {Object} args Watcher arguments.
     * @param {Object} args.state State.
     */
    render({state}) {
        const summary = document.getElementById('ltq-editor-check-summary');
        const editor = state.editor;
        if (summary) {
            summary.textContent = editor.checked ? str('editor:checksummary', {errors: editor.errors, warnings: editor.warnings})
                : str('editor:checkpending');
        }
        const findings = Array.from(state.findings.values());
        const groups = ['error', 'warning'].map((severity) => {
            const list = findings.filter((finding) => finding.severity === severity);
            if (!list.length) {
                return null;
            }
            return el('section', {className: 'ltq-check-group', 'aria-labelledby': 'ltq-check-' + severity}, [
                el('h4', {className: 'h6', id: 'ltq-check-' + severity,
                    text: str('editor:' + severity + 's_heading', list.length)}),
                el('ul', {className: 'ltq-check-list'}, list.map((finding) => this.item(finding))),
            ]);
        });
        const passed = (editor.passed || '').split(',').filter((rule) => rule !== '');
        if (passed.length) {
            groups.push(el('section', {className: 'ltq-check-group', 'aria-labelledby': 'ltq-check-passed'}, [
                el('h4', {className: 'h6', id: 'ltq-check-passed', text: str('editor:passed_heading', passed.length)}),
                el('p', {className: 'ltq-check-passed', text: passed.join(', ')}),
            ]));
        }
        this.element.replaceChildren(...groups.filter((node) => node));
        const count = document.querySelector('[data-region="errorcount"]');
        if (count) {
            count.textContent = editor.errors;
            count.classList.toggle('ltq-count-error', editor.errors > 0);
        }
    }

    /**
     * One finding.
     *
     * @param {Object} finding Finding.
     * @returns {HTMLElement}
     */
    item(finding) {
        let where = str('editor:findingpage');
        if (finding.position) {
            where = str('editor:findingblock', {position: finding.position, type: this.controller.typeTitle(finding.blocktype)});
        } else if (finding.section) {
            where = str('editor:findingsection', finding.section);
        }
        const severity = finding.severity === 'error' ? str('editor:severity_error') : str('editor:severity_warning');
        return el('li', {className: 'ltq-check-item ltq-check-' + finding.severity}, [
            el('p', {className: 'mb-1'}, [
                el('span', {className: 'ltq-check-badge', text: severity}),
                ' ',
                el('strong', {text: finding.rule === 'SCHEMA' ? str('editor:schema') : finding.rule}),
                ' ',
                finding.message,
            ]),
            el('p', {className: 'mb-1 form-text', text: where}),
            el('button', {type: 'button', className: 'btn btn-outline-secondary btn-sm', 'data-finding': finding.id,
                'data-blockid': finding.blockid, 'data-pointer': finding.pointer,
                text: str('editor:fix'), 'aria-label': str('editor:fixlabel', {rule: finding.rule, where: where})}),
        ]);
    }
}
