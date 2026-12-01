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
 * Properties form of the builder editor, generated from the schema of the block type (Screen 07, US-E13-009).
 *
 * Required fields are marked, enumerations are choices with the names of tokens, images come from the media of the
 * page. Errors of the checks and of the schema appear at the field with aria-invalid and aria-describedby, before
 * the help text.
 *
 * @module     local_ltqbuilder/local/editor/properties
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BaseComponent} from 'core/reactive';
import * as Model from 'local_ltqbuilder/local/editor/model';
import {el, str} from 'local_ltqbuilder/local/editor/util';

/** @var {Object} Schema of the page settings. */
const META_SCHEMA = {
    type: 'object',
    required: ['title', 'lang'],
    properties: {
        title: {type: 'string', minLength: 1, maxLength: 120},
        description: {type: 'string', maxLength: 300},
        lang: {type: 'string', pattern: '^[a-z]{2,3}(_[a-z]+)*$', maxLength: 20},
        headingStart: {'enum': [2, 1]},
    },
};

/** @var {Object} Schema of a section. */
const SECTION_SCHEMA = {
    type: 'object',
    required: ['layout'],
    properties: {
        label: {type: 'string', maxLength: 120},
        landmark: {type: 'boolean'},
        layout: {'enum': ['contained', 'narrow', 'full']},
        background: {'enum': ['surface', 'surface-alt', 'brand', 'brand-subtle']},
        spacing: {'enum': ['m', 'none', 's', 'l']},
    },
};

/** @var {Object} Schema of the visibility of a block. */
const VISIBILITY_SCHEMA = {'enum': ['all', 'guests', 'loggedin']};

export default class Properties extends BaseComponent {
    /**
     * Constructor hook.
     *
     * @param {Object} descriptor Keys controller (the editor).
     */
    create(descriptor) {
        this.controller = descriptor.controller;
        this.name = 'local_ltqbuilder_properties';
        this.editors = [];
        this.item = null;
    }

    /**
     * Watchers.
     *
     * @returns {Array}
     */
    getWatchers() {
        return [
            {watch: 'editor.selected:updated', handler: this.render},
            {watch: 'editor.readonly:updated', handler: this.render},
            {watch: 'editor.media:updated', handler: this.render},
            {watch: 'document:updated', handler: this.documentChanged},
            {watch: 'editor.checkversion:updated', handler: this.showErrors},
        ];
    }

    /**
     * Initial rendering and listeners.
     *
     * @param {Object} state State.
     */
    stateReady(state) {
        this.addEventListener(this.element, 'input', this.changed);
        this.addEventListener(this.element, 'change', this.changed);
        this.addEventListener(this.element, 'click', this.clicked);
        this.addEventListener(this.element, 'submit', (event) => event.preventDefault());
        this.render({state: state});
    }

    /**
     * Render again unless the form itself changed the document.
     *
     * @param {Object} args Watcher arguments.
     * @param {Object} args.state State.
     */
    documentChanged({state}) {
        if (state.document.origin !== 'form') {
            this.render({state: state});
        }
    }

    /**
     * Render the form of the selected item.
     *
     * @param {Object} args Watcher arguments.
     * @param {Object} args.state State.
     */
    render({state}) {
        const focused = this.element.contains(document.activeElement) ? document.activeElement.id : '';
        this.editors.forEach((editor) => editor.remove());
        this.editors = [];
        const doc = this.controller.getDocument();
        const selected = state.editor.selected;
        const nodes = [];
        this.item = null;
        if (selected === 'page') {
            this.item = {kind: 'page', base: '/meta', target: ['meta']};
            nodes.push(this.header(str('editor:pagesettings'), ''));
            nodes.push(...this.objectFields(META_SCHEMA, ['meta'], doc.meta, this.metaLabels()));
        } else {
            const at = Model.locate(doc, selected);
            if (at && at.kind === 'section') {
                this.item = {kind: 'section', base: '/sections/' + at.s, target: ['sections', at.s]};
                nodes.push(this.header(str('editor:sectionname', {number: at.s + 1, label: at.section.label || ''}), ''));
                nodes.push(...this.objectFields(SECTION_SCHEMA, this.item.target, at.section, this.sectionLabels()));
                nodes.push(this.columnsField(at.section));
            } else if (at) {
                this.item = {kind: 'block', base: `/sections/${at.s}/columns/${at.c}/blocks/${at.i}`,
                    target: ['sections', at.s, 'columns', at.c, 'blocks', at.i], block: at.block};
                const type = this.controller.getType(at.block.type);
                if (type) {
                    nodes.push(this.header(type.title, type.description));
                    nodes.push(...this.objectFields(type.schemaobject, [...this.item.target, 'props'], at.block.props,
                        type.labelmap, type));
                } else {
                    nodes.push(this.header(str('editor:unknowntype', at.block.type), ''));
                }
                nodes.push(this.visibilityField(at.block));
            }
        }
        if (!this.item) {
            nodes.push(el('p', {className: 'ltq-editor-hint', text: str('editor:noselection')}));
        }
        const fieldset = el('fieldset', {disabled: state.editor.readonly, className: 'ltq-editor-fieldset'}, [
            el('legend', {className: 'visually-hidden', text: str('editor:properties')}),
            el('div', {className: 'alert alert-danger', role: 'group', 'aria-labelledby': 'ltq-editor-formerrors-heading',
                'data-region': 'formerrors', hidden: true}),
            ...nodes,
        ]);
        this.element.replaceChildren(fieldset);
        this.element.querySelectorAll('[data-richtext]').forEach((area) => this.richtext(area));
        this.showErrors({state: state});
        const target = focused ? document.getElementById(focused) : null;
        if (target) {
            target.focus();
        }
    }

    /**
     * Header of the form.
     *
     * @param {string} title Title.
     * @param {string} description Description.
     * @returns {HTMLElement}
     */
    header(title, description) {
        return el('div', {className: 'ltq-editor-formhead'}, [
            el('h4', {className: 'h6 mb-1', id: 'ltq-editor-formtitle', text: title}),
            description ? el('p', {className: 'form-text mt-0', text: description}) : null,
        ]);
    }

    /**
     * Labels of the page settings.
     *
     * @returns {Object}
     */
    metaLabels() {
        return {'prop:title': str('editor:meta_title'), 'prop:description': str('editor:meta_description'),
            'prop:lang': str('editor:meta_lang'), 'prop:headingStart': str('editor:meta_headingstart'),
            'value:1': '1', 'value:2': '2'};
    }

    /**
     * Labels of the section settings.
     *
     * @returns {Object}
     */
    sectionLabels() {
        const labels = {'prop:label': str('editor:section_label'), 'prop:landmark': str('editor:section_landmark'),
            'prop:layout': str('editor:section_layout'), 'prop:background': str('editor:section_background'),
            'prop:spacing': str('editor:section_spacing')};
        ['contained', 'narrow', 'full', 'none', 's', 'm', 'l'].forEach((value) => {
            labels['value:' + value] = str('editor:value_' + value);
        });
        ['surface', 'surface-alt', 'brand', 'brand-subtle'].forEach((value) => {
            labels['value:' + value] = str('background:' + value);
        });
        return labels;
    }

    /**
     * Fields of an object schema.
     *
     * @param {Object} schema Schema.
     * @param {Array} path Path from the document root.
     * @param {Object} value Current value.
     * @param {Object} labels Labels by prop:name and value:value.
     * @param {Object} [type] Block type, for rich text.
     * @returns {HTMLElement[]}
     */
    objectFields(schema, path, value, labels, type) {
        const nodes = [];
        const properties = schema.properties || {};
        const required = schema.required || [];
        if (Model.isImage(schema)) {
            nodes.push(this.imageField(schema, path, value || {}, labels, true));
        }
        Object.entries(properties).forEach(([name, child]) => {
            if (name === 'contenthash' || (Model.isImage(schema) && ['file', 'alt', 'decorative'].includes(name))) {
                return;
            }
            const richtext = type && path.length && type.richtext.includes(name) && path[path.length - 1] === 'props';
            nodes.push(this.field(child, [...path, name], (value || {})[name], labels, required.includes(name), richtext));
        });
        return nodes;
    }

    /**
     * Field of a value.
     *
     * @param {Object} schema Schema of the value.
     * @param {Array} path Path from the document root.
     * @param {*} value Current value.
     * @param {Object} labels Labels.
     * @param {boolean} required Whether the value is required.
     * @param {boolean} richtext Whether the value is rich text.
     * @returns {HTMLElement}
     */
    field(schema, path, value, labels, required, richtext) {
        const name = path[path.length - 1];
        const label = labels['prop:' + name] || name;
        if (Model.isImage(schema)) {
            return this.imageField(schema, path, value, labels, required);
        }
        if (schema.type === 'array' && schema.items && schema.items.type === 'object') {
            return this.listField(schema, path, value || [], labels);
        }
        const id = this.fieldId(path);
        const common = {id: id, name: id, 'data-path': JSON.stringify(path), 'data-pointer': this.pointer(path)};
        if (schema.type === 'boolean') {
            return this.wrap(path, el('div', {className: 'form-check'}, [
                el('input', Object.assign({type: 'checkbox', className: 'form-check-input', 'data-type': 'boolean',
                    checked: !!value}, common)),
                el('label', {className: 'form-check-label', 'for': id, text: label}),
            ]), null);
        }
        Object.assign(common, {required: required, 'aria-required': required ? 'true' : null,
            'data-optional': required ? null : '1'});
        let help = '';
        if (Model.isUrl(schema)) {
            help = str('editor:help_url');
        } else if (schema.contentMediaType) {
            help = str('editor:help_mediafile');
        } else if (schema.type === 'array') {
            help = str('editor:help_numberlist');
        }
        return this.wrap(path, el('label', {className: 'form-label', 'for': id}, [
            label,
            required ? el('span', {className: 'ltq-required', 'aria-hidden': 'true', text: ' *'}) : null,
        ]), this.control(schema, common, value, labels, required, richtext), help);
    }

    /**
     * Values of a choice: the enumeration, or a small range of integers such as heading levels.
     *
     * @param {Object} schema Schema.
     * @returns {Array|null}
     */
    choices(schema) {
        if (Array.isArray(schema.enum)) {
            return schema.enum;
        }
        if (schema.type === 'integer' && schema.maximum - schema.minimum <= 10) {
            return Array.from({length: schema.maximum - schema.minimum + 1}, (unused, i) => schema.minimum + i);
        }
        return null;
    }

    /**
     * Control of a scalar value or a list of numbers.
     *
     * @param {Object} schema Schema.
     * @param {Object} common Attributes of the control.
     * @param {*} value Value.
     * @param {Object} labels Labels.
     * @param {boolean} required Whether the value is required.
     * @param {boolean} richtext Whether the value is rich text.
     * @returns {HTMLElement}
     */
    control(schema, common, value, labels, required, richtext) {
        if (schema.contentMediaType) {
            return this.mediaControl(schema, common, value);
        }
        const values = this.choices(schema);
        if (values) {
            const numeric = values.every((item) => typeof item === 'number');
            return el('select', Object.assign({className: 'form-select', 'data-type': numeric ? 'number' : 'string'}, common), [
                required ? null : el('option', {value: '', text: str('editor:default'), selected: value === undefined}),
                ...values.map((item) => el('option', {value: item, text: labels['value:' + item] || String(item),
                    selected: value === item})),
            ]);
        }
        if (schema.type === 'integer' || schema.type === 'number') {
            return el('input', Object.assign({type: 'number', className: 'form-control', 'data-type': 'number',
                min: schema.minimum, max: schema.maximum, value: value ?? ''}, common));
        }
        if (schema.type === 'array') {
            return el('input', Object.assign({type: 'text', className: 'form-control', 'data-type': 'numberlist',
                inputmode: 'numeric', value: (value || []).join(', ')}, common, {'data-optional': null}));
        }
        if (richtext || (schema.maxLength || 0) > 300) {
            const area = el('textarea', Object.assign({className: 'form-control', rows: richtext ? 8 : 4, 'data-type': 'string',
                maxlength: richtext ? null : schema.maxLength, 'data-richtext': richtext ? '1' : null}, common));
            area.value = value ?? '';
            return area;
        }
        const url = Model.isUrl(schema);
        return el('input', Object.assign({type: 'text', className: 'form-control', 'data-type': 'string',
            maxlength: schema.maxLength, value: value ?? '', inputmode: url ? 'url' : null, 'data-url': url ? '1' : null}, common));
    }

    /**
     * Choice of a file of the media of the page with a matching media type, such as video/* or text/vtt.
     *
     * @param {Object} schema Schema with contentMediaType.
     * @param {Object} common Attributes of the control.
     * @param {string} value File name.
     * @returns {HTMLElement}
     */
    mediaControl(schema, common, value) {
        const range = schema.contentMediaType;
        const matches = (type) => range.endsWith('/*') ? (type || '').startsWith(range.slice(0, -1)) : type === range;
        const media = this.controller.getMedia().filter((item) => matches(item.mimetype));
        return el('select', Object.assign({className: 'form-select', 'data-type': 'mediafile'}, common, {'data-optional': null}), [
            el('option', {value: '', text: str('editor:nofile'), selected: !value}),
            ...media.map((item) => el('option', {value: item.filename, text: item.filename, selected: item.filename === value})),
            value && !media.some((item) => item.filename === value) ? el('option', {value: value, selected: true,
                text: str('editor:missingfile', value)}) : null,
        ]);
    }

    /**
     * Wrap a field with error and help text.
     *
     * @param {Array} path Path.
     * @param {HTMLElement} label Label or check box group.
     * @param {HTMLElement|null} control Control.
     * @param {string} [help] Help text.
     * @returns {HTMLElement}
     */
    wrap(path, label, control, help) {
        const id = this.fieldId(path);
        const control2 = control || label.querySelector('input');
        const nodes = [label, control,
            el('div', {className: 'ltq-field-error', id: id + '-error', hidden: true}),
            help ? el('div', {className: 'form-text', id: id + '-help', text: help}) : null];
        control2.dataset.help = help ? id + '-help' : '';
        if (help) {
            control2.setAttribute('aria-describedby', id + '-help');
        }
        return el('div', {className: 'mb-3 ltq-field', 'data-field': this.pointer(path)}, nodes);
    }

    /**
     * Image reference: file from the media of the page, alternative text, decorative.
     *
     * @param {Object} schema Schema of the reference.
     * @param {Array} path Path of the reference.
     * @param {Object|undefined} value Reference.
     * @param {Object} labels Labels.
     * @param {boolean} required Whether an image is required.
     * @returns {HTMLElement}
     */
    imageField(schema, path, value, labels, required) {
        const name = path[path.length - 1];
        const root = name === 'props';
        const id = this.fieldId(path);
        const media = this.controller.getMedia();
        const file = value ? value.file : '';
        const select = el('select', {className: 'form-select', id: id + '-file', 'data-image': JSON.stringify(path),
            'data-pointer': this.pointer([...path, 'file']), 'data-path': JSON.stringify([...path, 'file']),
            'data-type': 'image', 'aria-required': required ? 'true' : null}, [
            el('option', {value: '', text: str('editor:noimage'), selected: !file}),
            ...media.map((item) => el('option', {value: item.filename, selected: item.filename === file,
                text: item.filename + (item.width ? ` (${item.width} × ${item.height})` : '')})),
            file && !media.some((item) => item.filename === file) ? el('option', {value: file, selected: true,
                text: str('editor:missingfile', file)}) : null,
        ]);
        const nodes = [
            el('legend', {className: 'form-label fs-6', text: root ? str('editor:image') : (labels['prop:' + name] || name)}),
            this.wrap([...path, 'file'], el('label', {className: 'form-label', 'for': id + '-file'}, [
                str('editor:imagefile'),
                required ? el('span', {className: 'ltq-required', 'aria-hidden': 'true', text: ' *'}) : null,
            ]), select),
            this.controller.isReadonly() ? null : el('button', {type: 'button', className: 'btn btn-outline-secondary btn-sm mb-3',
                'data-action': 'media', text: str('editor:managemedia'), 'aria-haspopup': 'dialog'}),
        ];
        if (file || root) {
            const decorative = !!(value && value.decorative);
            nodes.push(this.field({type: 'string', maxLength: 250}, [...path, 'alt'], value ? value.alt : '',
                {'prop:alt': labels['prop:alt'] || str('prop:alt')}, !decorative, false));
            nodes.push(this.field({type: 'boolean'}, [...path, 'decorative'], decorative,
                {'prop:decorative': labels['prop:decorative'] || str('prop:decorative')}, false, false));
        }
        return el('fieldset', {className: 'ltq-editor-group', 'data-field': this.pointer(path)}, nodes);
    }

    /**
     * List of objects, such as actions or cards.
     *
     * @param {Object} schema Schema of the list.
     * @param {Array} path Path.
     * @param {Array} value Items.
     * @param {Object} labels Labels.
     * @returns {HTMLElement}
     */
    listField(schema, path, value, labels) {
        const name = path[path.length - 1];
        const label = labels['prop:' + name] || name;
        const min = schema.minItems || 0;
        const max = schema.maxItems || 50;
        const items = value.map((item, index) => el('fieldset', {className: 'ltq-editor-group'}, [
            el('legend', {className: 'form-label fs-6', text: str('editor:item', {label: label, number: index + 1})}),
            ...this.objectFields(schema.items, [...path, index], item, labels),
            this.controller.isReadonly() || value.length <= min ? null : el('button', {type: 'button',
                className: 'btn btn-outline-danger btn-sm', 'data-action': 'removeitem', 'data-path': JSON.stringify(path),
                'data-index': index, text: str('editor:removeitem', {label: label, number: index + 1})}),
        ]));
        return el('fieldset', {className: 'ltq-editor-list', 'data-field': this.pointer(path)}, [
            el('legend', {className: 'form-label', text: label}),
            el('div', {className: 'ltq-field-error', id: this.fieldId(path) + '-error', hidden: true}),
            ...items,
            this.controller.isReadonly() || value.length >= max ? null : el('button', {type: 'button',
                className: 'btn btn-outline-secondary btn-sm', 'data-action': 'additem', 'data-path': JSON.stringify(path),
                text: str('editor:additem', label)}),
        ]);
    }

    /**
     * Column layout of a section.
     *
     * @param {Object} section Section.
     * @returns {HTMLElement}
     */
    columnsField(section) {
        const id = 'ltq-f-columns';
        const current = Model.columnLayout(section);
        return el('div', {className: 'mb-3 ltq-field'}, [
            el('label', {className: 'form-label', 'for': id, text: str('editor:section_columns')}),
            el('select', {className: 'form-select', id: id, 'data-type': 'columns'},
                Object.keys(Model.COLUMN_LAYOUTS).concat(Model.COLUMN_LAYOUTS[current] ? [] : [current]).map((key) => el('option', {
                    value: key, selected: key === current, text: str('editor:columns_' + key.replace(/-/g, '_'))}))),
        ]);
    }

    /**
     * Visibility of a block (US-E13-010 AK3).
     *
     * @param {Object} block Block.
     * @returns {HTMLElement}
     */
    visibilityField(block) {
        const visibility = block.visibility || {};
        const labels = {'prop:audience': str('editor:audience'), 'value:all': str('editor:audience_all'),
            'value:guests': str('editor:audience_guests'), 'value:loggedin': str('editor:audience_loggedin'),
            'prop:roles': str('editor:roles')};
        const target = [...this.item.target, 'visibility'];
        const rolesid = this.fieldId([...target, 'roles']);
        return el('fieldset', {className: 'ltq-editor-group'}, [
            el('legend', {className: 'form-label fs-6', text: str('editor:visibility')}),
            this.field(VISIBILITY_SCHEMA, [...target, 'audience'], visibility.audience || 'all', labels, true, false),
            this.wrap([...target, 'roles'], el('label', {className: 'form-label', 'for': rolesid, text: labels['prop:roles']}),
                el('input', {type: 'text', className: 'form-control', id: rolesid, 'data-type': 'wordlist',
                    'data-path': JSON.stringify([...target, 'roles']), 'data-pointer': this.pointer([...target, 'roles']),
                    value: (visibility.roles || []).join(', ')}), str('editor:help_roles')),
        ]);
    }

    /**
     * Id of a field.
     *
     * @param {Array} path Path from the document root.
     * @returns {string}
     */
    fieldId(path) {
        return 'ltq-f-' + path.slice(this.item ? this.item.target.length : 0).join('-').replace(/[^A-Za-z0-9_-]/g, '_');
    }

    /**
     * JSON pointer of a path.
     *
     * @param {Array} path Path from the document root.
     * @returns {string}
     */
    pointer(path) {
        return '/' + path.join('/');
    }

    /**
     * Read the value of a control.
     *
     * @param {HTMLElement} control Control.
     * @returns {*} Value, undefined to remove the key.
     */
    value(control) {
        const type = control.dataset.type;
        const raw = control.value;
        if (type === 'boolean') {
            return control.checked;
        }
        if (raw === '' && control.dataset.optional) {
            return undefined;
        }
        if (type === 'number') {
            return raw === '' ? undefined : Number(raw);
        }
        if (type === 'numberlist') {
            return raw.split(/[\s,;]+/).filter((item) => /^\d+$/.test(item)).map(Number);
        }
        if (type === 'wordlist') {
            const words = raw.split(/[\s,;]+/).map((item) => item.trim().toLowerCase()).filter((item) => item !== '');
            return words.length ? Array.from(new Set(words)) : undefined;
        }
        return raw;
    }

    /**
     * A control changed.
     *
     * @param {Event} event Event.
     */
    changed(event) {
        const control = event.target;
        if (!control.dataset || !control.dataset.type || this.controller.isReadonly()) {
            return;
        }
        const textual = control.tagName === 'TEXTAREA' || (control.tagName === 'INPUT' && control.type !== 'checkbox');
        // Text fields update on input, the others on change.
        if ((event.type === 'input') !== textual) {
            return;
        }
        if (control.dataset.type === 'columns') {
            this.controller.updateSection(this.item.target[1], Model.COLUMN_LAYOUTS[control.value]);
            return;
        }
        if (control.dataset.type === 'image') {
            this.controller.updateImage(JSON.parse(control.dataset.image), control.value);
            return;
        }
        if (control.dataset.type === 'mediafile') {
            this.controller.updateMediaFile(JSON.parse(control.dataset.path), control.value);
            return;
        }
        const path = JSON.parse(control.dataset.path);
        const structural = control.dataset.type === 'boolean' && path[path.length - 1] === 'decorative';
        this.validate(control);
        this.controller.updateField(path, this.value(control), structural ? 'other' : 'form', control.id);
    }

    /**
     * Buttons of the form.
     *
     * @param {MouseEvent} event Event.
     */
    clicked(event) {
        const button = event.target.closest('button[data-action]');
        if (!button || this.controller.isReadonly()) {
            return;
        }
        const action = button.dataset.action;
        if (action === 'media') {
            this.controller.manageMedia(button);
        } else if (action === 'additem' || action === 'removeitem') {
            const path = JSON.parse(button.dataset.path);
            const list = (Model.getAt(this.controller.getDocument(), path) || []).slice();
            if (action === 'additem') {
                const schema = this.listSchema(path);
                list.push(Model.defaults(schema.items || {}, '', this.controller.defaultsContext()));
            } else {
                list.splice(parseInt(button.dataset.index, 10), 1);
            }
            this.controller.updateField(path, list, 'other', '');
            // Focus the first field of the new item, or the add button after removing.
            const prefix = this.pointer([...path, list.length - 1]) + '/';
            const focus = action === 'additem'
                ? Array.from(this.element.querySelectorAll('[data-pointer]'))
                    .find((node) => node.dataset.pointer.startsWith(prefix))
                : this.element.querySelector(`[data-field="${CSS.escape(this.pointer(path))}"] button[data-action="additem"]`);
            if (focus) {
                focus.focus();
            }
        }
    }

    /**
     * Schema of a list in the selected block.
     *
     * @param {Array} path Path from the document root.
     * @returns {Object}
     */
    listSchema(path) {
        const type = this.controller.getType(this.item.block.type);
        let schema = type.schemaobject;
        path.slice(this.item.target.length + 1).forEach((key) => {
            schema = typeof key === 'number' ? schema.items : schema.properties[key];
        });
        return schema;
    }

    /**
     * Check a text control in the browser: required and link targets. The server checks everything again.
     *
     * @param {HTMLElement} control Control.
     * @returns {string} Message or empty.
     */
    validate(control) {
        let message = '';
        if (control.required && control.value.trim() === '') {
            message = str('editor:err_required');
        } else if (control.dataset.url && control.value !== ''
                && !/^(https?:\/\/\S+|\/\S*|#[A-Za-z][A-Za-z0-9_-]*|mailto:\S+|tel:[+0-9 ()-]+)$/.test(control.value)) {
            message = str('editor:err_url');
        }
        control.dataset.clienterror = message;
        this.setError(control, message);
        return message;
    }

    /**
     * Show or clear the error of a control.
     *
     * @param {HTMLElement} control Control.
     * @param {string} message Message, empty to clear.
     */
    setError(control, message) {
        const box = document.getElementById(control.id + '-error')
            || (control.closest('.ltq-field, .ltq-editor-list') || {querySelector: () => null}).querySelector('.ltq-field-error');
        if (box) {
            box.textContent = message;
            box.hidden = message === '';
        }
        const describedby = [message && box ? box.id : '', control.dataset.help || ''].filter((id) => id).join(' ');
        if (describedby) {
            control.setAttribute('aria-describedby', describedby);
        } else {
            control.removeAttribute('aria-describedby');
        }
        if (message) {
            control.setAttribute('aria-invalid', 'true');
        } else {
            control.removeAttribute('aria-invalid');
        }
    }

    /**
     * Show the findings of the checks and the schema at the fields of the selected item.
     *
     * @param {Object} args Watcher arguments.
     * @param {Object} args.state State.
     */
    showErrors({state}) {
        if (!this.item) {
            return;
        }
        const messages = new Map();
        const unplaced = [];
        state.findings.forEach((finding) => {
            const pointer = finding.pointer || '';
            if (pointer !== this.item.base && !pointer.startsWith(this.item.base + '/')) {
                return;
            }
            const control = this.controlFor(pointer);
            const text = (finding.rule === 'SCHEMA' ? '' : finding.rule + ': ') + finding.message;
            if (control) {
                messages.set(control, (messages.has(control) ? messages.get(control) + ' ' : '') + text);
            } else {
                unplaced.push(text);
            }
        });
        this.element.querySelectorAll('[data-path], [data-image]').forEach((control) => {
            this.setError(control, messages.get(control) || control.dataset.clienterror || '');
        });
        const box = this.element.querySelector('[data-region="formerrors"]');
        if (box) {
            box.replaceChildren(...(unplaced.length ? [
                el('p', {className: 'mb-1', id: 'ltq-editor-formerrors-heading', text: str('editor:itemfindings')}),
                el('ul', {className: 'mb-0'}, unplaced.map((text) => el('li', {text: text}))),
            ] : []));
            box.hidden = unplaced.length === 0;
        }
    }

    /**
     * Control of a pointer: the field itself, the alternative text of an image, or the nearest field above.
     *
     * @param {string} pointer JSON pointer.
     * @returns {HTMLElement|null}
     */
    controlFor(pointer) {
        let current = pointer;
        while (current.length >= this.item.base.length) {
            const control = this.element.querySelector(`[data-pointer="${CSS.escape(current + '/alt')}"]`)
                || this.element.querySelector(`[data-pointer="${CSS.escape(current)}"]`)
                || this.element.querySelector(`[data-pointer="${CSS.escape(current + '/file')}"]`);
            if (control) {
                return control;
            }
            current = current.slice(0, current.lastIndexOf('/'));
        }
        return null;
    }

    /**
     * Focus the field of a pointer (Fix in the checks, US-E13-009 AK1).
     *
     * @param {string} pointer JSON pointer.
     * @returns {boolean} Whether a field got the focus.
     */
    focusPointer(pointer) {
        const control = this.item ? this.controlFor(pointer) : null;
        if (!control) {
            const title = document.getElementById('ltq-editor-formtitle');
            if (title) {
                title.tabIndex = -1;
                title.focus();
            }
            return false;
        }
        const editor = this.editors.find((item) => item.getElement() === control);
        if (editor) {
            editor.focus();
        } else {
            control.focus();
        }
        return true;
    }

    /**
     * Set up the rich text editor for a text area.
     *
     * @param {HTMLTextAreaElement} area Text area.
     */
    richtext(area) {
        const options = this.controller.richtextOptions();
        if (!options || this.controller.isReadonly()) {
            return;
        }
        import('editor_tiny/editor').then((Tiny) => Tiny.setupForTarget(area, options)).then((editor) => {
            if (!area.isConnected) {
                editor.remove();
                return null;
            }
            this.editors.push(editor);
            editor.on('input change undo redo keyup', () => {
                editor.save();
                const value = area.value;
                if (value !== area.dataset.last) {
                    area.dataset.last = value;
                    this.controller.updateField(JSON.parse(area.dataset.path), value, 'form', area.id);
                }
            });
            return editor;
        }).catch(() => null);
    }
}
