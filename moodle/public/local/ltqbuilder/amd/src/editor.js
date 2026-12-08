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
 * Visual editor of the page builder (ADR-0015 decision 7, Screen 07, OP-7.B03).
 *
 * The state lives in a core/reactive instance; components render the structure tree, the properties and the checks.
 * Every change goes through the web services of the plugin: unsaved documents are checked and previewed on the
 * server, saving needs the edit lock, publishing is blocked while errors are open.
 *
 * @module     local_ltqbuilder/editor
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BaseComponent, Reactive} from 'core/reactive';
import ModalEvents from 'core/modal_events';
import ModalForm from 'core_form/modalform';
import Notification from 'core/notification';
import Pending from 'core/pending';
import * as Backup from 'local_ltqbuilder/local/editor/backup';
import Checks from 'local_ltqbuilder/local/editor/checks';
import * as Dialogs from 'local_ltqbuilder/local/editor/dialogs';
import * as Model from 'local_ltqbuilder/local/editor/model';
import Mutations from 'local_ltqbuilder/local/editor/mutations';
import Properties from 'local_ltqbuilder/local/editor/properties';
import * as Repository from 'local_ltqbuilder/local/editor/repository';
import Tree from 'local_ltqbuilder/local/editor/tree';
import {announce, debounce, errorCode, errorMessage, htmlToText, loadStrings, str, uuid} from 'local_ltqbuilder/local/editor/util';
import {connect} from 'local_ltqbuilder/preview_host';

/** @var {string} Event of the reactive instance. */
const EVENT = 'local_ltqbuilder/editor:statechanged';

/** @var {number} Milliseconds after the last change until check and preview run. */
const REFRESH_DELAY = 250;

/** @var {number} Milliseconds after the last change until the draft is saved automatically. */
const AUTOSAVE_DELAY = 60000;

/** @var {number} Milliseconds between renewals of the edit lock. */
const LOCK_RENEWAL = 300000;

/** @var {string[]} Strings of the editor. */
const STRINGS = [
    'background:brand',
    'background:brand-subtle',
    'background:surface',
    'background:surface-alt',
    'category:action',
    'category:content',
    'category:data',
    'category:head',
    'category:media',
    'category:structure',
    'category:system',
    'editor:additem',
    'editor:audience',
    'editor:audience_all',
    'editor:audience_guests',
    'editor:audience_loggedin',
    'editor:backuprestored',
    'editor:cancel',
    'editor:cannotmovedown',
    'editor:cannotmoveup',
    'editor:cannotsave',
    'editor:checkpending',
    'editor:checksummary',
    'editor:column',
    'editor:columns_12',
    'editor:columns_3_3_3_3',
    'editor:columns_4_4_4',
    'editor:columns_4_8',
    'editor:columns_6_6',
    'editor:columns_8_4',
    'editor:compare',
    'editor:comparefrom',
    'editor:compareheading',
    'editor:comparesummary',
    'editor:compareto',
    'editor:comparing',
    'editor:default',
    'editor:devicechanged',
    'editor:diff_added',
    'editor:diff_changed',
    'editor:diff_new',
    'editor:diff_old',
    'editor:diff_removed',
    'editor:dirchanged',
    'editor:drag',
    'editor:err_required',
    'editor:err_url',
    'editor:errors_heading',
    'editor:findingblock',
    'editor:findingpage',
    'editor:findingsection',
    'editor:fix',
    'editor:fixlabel',
    'editor:flagerrors',
    'editor:flagwarnings',
    'editor:help_mediafile',
    'editor:help_numberlist',
    'editor:help_roles',
    'editor:help_url',
    'editor:history_addsection',
    'editor:history_change',
    'editor:history_insert',
    'editor:history_move',
    'editor:history_remove',
    'editor:image',
    'editor:imagefile',
    'editor:inserted',
    'editor:item',
    'editor:itemfindings',
    'editor:library',
    'editor:libraryfound',
    'editor:libraryhint',
    'editor:librarysearch',
    'editor:lockedby',
    'editor:managemedia',
    'editor:mediaupdated',
    'editor:meta_description',
    'editor:meta_headingstart',
    'editor:meta_lang',
    'editor:meta_title',
    'editor:missingfile',
    'editor:modechanged',
    'editor:moveddown',
    'editor:movedto',
    'editor:movedup',
    'editor:moveto',
    'editor:movetointro',
    'editor:newsection',
    'editor:newtext',
    'editor:nofile',
    'editor:noimage',
    'editor:noselection',
    'editor:nothingtosave',
    'editor:pagefull',
    'editor:pagesettings',
    'editor:passed_heading',
    'editor:person',
    'editor:position',
    'editor:properties',
    'editor:publishblocked',
    'editor:publishconfirm',
    'editor:published',
    'editor:publishtitle',
    'editor:readonlynotice',
    'editor:redone',
    'editor:removed',
    'editor:removeitem',
    'editor:removesectionbutton',
    'editor:removesectionconfirm',
    'editor:removesectionconfirmone',
    'editor:removesectiontitle',
    'editor:requiredblock',
    'editor:restoredirty',
    'editor:restorerevision',
    'editor:restoretitle',
    'editor:revision',
    'editor:revisionoption',
    'editor:roles',
    'editor:saved',
    'editor:savefailed',
    'editor:schema',
    'editor:section_background',
    'editor:section_columns',
    'editor:section_label',
    'editor:section_landmark',
    'editor:section_layout',
    'editor:section_spacing',
    'editor:sectionadded',
    'editor:sectionmoveddown',
    'editor:sectionmovedup',
    'editor:sectionname',
    'editor:selected',
    'editor:selection',
    'editor:selectionof',
    'editor:severity_error',
    'editor:severity_warning',
    'editor:status_dirty',
    'editor:status_error',
    'editor:status_published',
    'editor:status_readonly',
    'editor:status_saved',
    'editor:status_saving',
    'editor:time',
    'editor:tookover',
    'editor:undone',
    'editor:unknowntype',
    'editor:value_contained',
    'editor:value_full',
    'editor:value_l',
    'editor:value_m',
    'editor:value_narrow',
    'editor:value_none',
    'editor:value_s',
    'editor:viewaschanged',
    'editor:visibility',
    'editor:warnings_heading',
    'prop:alt',
    'prop:decorative',
    'publish',
    'restore',
    'restoredfrom',
    'revisionrestored',
    'revisions',
    'status',
];

/**
 * Application bar, lock notice and selection buttons as reactive component.
 */
class Bar extends BaseComponent {
    /**
     * Constructor hook.
     *
     * @param {Object} descriptor Keys controller.
     */
    create(descriptor) {
        this.controller = descriptor.controller;
        this.name = 'local_ltqbuilder_bar';
    }

    /**
     * Watchers.
     *
     * @returns {Array}
     */
    getWatchers() {
        return [
            {watch: 'editor:updated', handler: ({state}) => this.controller.updateBar(state)},
            {watch: 'document:updated', handler: ({state}) => this.controller.documentChanged(state)},
        ];
    }

    /**
     * Initial state.
     *
     * @param {Object} state State.
     */
    stateReady(state) {
        this.controller.updateBar(state);
    }
}

/**
 * The editor.
 */
class Editor {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Root element of the editor.
     * @param {number} pageid Page id.
     * @param {number} userid Current person, owner of the copy in the browser.
     */
    constructor(root, pageid, userid) {
        this.root = root;
        this.pageid = pageid;
        this.userid = userid;
        try {
            this.richtextoptions = root.dataset.richtext ? JSON.parse(root.dataset.richtext) : null;
        } catch (e) {
            this.richtextoptions = null;
        }
        this.types = new Map();
        this.media = [];
        this.parsed = {version: -1, doc: null};
        this.viewas = 'guest';
        this.savepromise = null;
        this.refreshpending = null;
        this.live = root.querySelector('[data-region="live"]');
        this.alert = root.querySelector('[data-region="alert"]');
        this.frame = root.querySelector('[data-region="frame"]');
        this.refreshSoon = debounce(() => this.refresh(), REFRESH_DELAY);
        this.autosave = debounce(() => this.save(false), AUTOSAVE_DELAY);
    }

    /**
     * Load strings, page, media and block types, then start the components.
     *
     * @returns {Promise}
     */
    async start() {
        const pending = new Pending('local_ltqbuilder/editor:start');
        try {
            const [, page, media] = await Promise.all([loadStrings(STRINGS), Repository.getPage(this.pageid),
                Repository.getMedia(this.pageid)]);
            this.media = media.files;
            const types = await Repository.getBlockTypes(page.contextid);
            types.types.forEach((type) => {
                type.schemaobject = JSON.parse(type.schema);
                type.labelmap = JSON.parse(type.labels);
                this.types.set(type.name, type);
            });
            this.setup(page);
            await this.acquire(false);
            this.root.removeAttribute('aria-busy');
            this.checkBackup();
            await this.refresh();
        } catch (error) {
            this.root.removeAttribute('aria-busy');
            Notification.exception(error);
        }
        pending.resolve();
    }

    /**
     * Create the reactive instance and the components.
     *
     * @param {Object} page Result of get_page.
     */
    setup(page) {
        this.page = page;
        this.reactive = new Reactive({
            name: 'local_ltqbuilder_editor',
            eventName: EVENT,
            eventDispatch: (detail, target) => {
                (target ?? document).dispatchEvent(new CustomEvent(EVENT, {bubbles: true, detail: detail}));
            },
            target: this.root,
            mutations: new Mutations(),
            state: {
                editor: {
                    revisionid: page.revision.id,
                    publishedrevisionid: page.publishedrevisionid,
                    selected: '',
                    readonly: true,
                    lockedbyname: page.lockedbyname,
                    locksince: page.locksince,
                    lockexpires: page.lockexpires,
                    dirty: false,
                    saving: false,
                    status: 'saved',
                    savedtime: page.revision.timecreated,
                    canundo: false,
                    canredo: false,
                    historytext: '',
                    historyfocus: '',
                    errors: 0,
                    warnings: 0,
                    invalid: 0,
                    passed: '',
                    checked: false,
                    checkversion: 0,
                    media: 0,
                },
                document: {json: page.document, version: 0, origin: 'load'},
                findings: [],
            },
        });
        const descriptor = (element) => ({element: element, reactive: this.reactive, controller: this});
        this.bar = new Bar(descriptor(this.root.querySelector('[data-region="bar"]')));
        this.tree = new Tree(descriptor(this.root.querySelector('[data-region="tree"]')));
        this.properties = new Properties(descriptor(this.root.querySelector('[data-region="form"]')));
        this.checks = new Checks(descriptor(this.root.querySelector('[data-region="checks"]')));
        this.preview = connect(this.frame, {
            mode: 'light',
            onSelect: (id) => {
                if (Model.locate(this.getDocument(), id)) {
                    this.select(id, false);
                    announce(this.live, str('editor:selected', this.blockName(id)));
                }
            },
        });
        this.setViewers(page.viewers);
        this.bindEvents();
    }

    /**
     * Acquire the edit lock, or show who holds it.
     *
     * @param {boolean} takeover Whether to take over the lock of another person.
     * @returns {Promise}
     */
    async acquire(takeover) {
        try {
            const lock = await Repository.acquireLock(this.pageid, takeover);
            this.dispatch('setEditor', {readonly: false, lockedbyname: '', lockexpires: lock.timeexpires});
            window.clearInterval(this.lockrenewal);
            this.lockrenewal = window.setInterval(() => this.renewLock(), LOCK_RENEWAL);
            return true;
        } catch (error) {
            if (errorCode(error) !== 'locked') {
                throw error;
            }
        }
        const page = await Repository.getPage(this.pageid);
        this.dispatch('setEditor', {readonly: true, lockedbyname: page.lockedbyname, locksince: page.locksince,
            lockexpires: page.lockexpires});
        return false;
    }

    /**
     * Renew the edit lock; switch to read only if another person took it over.
     */
    renewLock() {
        if (this.state().editor.readonly) {
            return;
        }
        Repository.acquireLock(this.pageid, false).then((lock) => {
            this.dispatch('setEditor', {lockexpires: lock.timeexpires});
            return lock;
        }).catch((error) => this.lost(error));
    }

    /**
     * The lock was lost to another person: keep the changes in the browser and open read only.
     *
     * @param {Object} error Error of the web service.
     * @returns {Promise|undefined}
     */
    lost(error) {
        if (errorCode(error) !== 'locked') {
            return undefined;
        }
        this.backup();
        announce(this.alert, errorMessage(error));
        return Repository.getPage(this.pageid).then((page) => {
            this.dispatch('setEditor', {readonly: true, lockedbyname: page.lockedbyname, locksince: page.locksince,
                lockexpires: page.lockexpires, status: 'error'});
            return page;
        });
    }

    /**
     * Take over the lock (local/ltqbuilder:managepages) and load the latest revision.
     *
     * @returns {Promise}
     */
    takeOver() {
        const pending = new Pending('local_ltqbuilder/editor:takeover');
        return this.acquire(true).then(() => Repository.getPage(this.pageid)).then((page) => {
            this.loadPage(page);
            announce(this.live, str('editor:tookover'));
            this.tree.focusId(this.firstId());
            pending.resolve();
            return page;
        }).catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
    }

    /**
     * Load a page from the web service into the editor; the history starts again.
     *
     * @param {Object} page Result of get_page.
     */
    loadPage(page) {
        this.page = page;
        this.dispatch('load', page.document, {revisionid: page.revision.id, publishedrevisionid: page.publishedrevisionid,
            savedtime: page.revision.timecreated, status: 'saved', selected: ''});
        this.setViewers(page.viewers);
        this.clearBackup();
        this.refresh();
    }

    /**
     * Listeners of buttons, shortcuts, tabs and the preview bar.
     */
    bindEvents() {
        this.root.addEventListener('click', (event) => {
            const button = event.target.closest('[data-action]');
            if (!button || !this.root.contains(button) || button.closest('[data-region="form"]')) {
                return;
            }
            if (button.getAttribute('aria-disabled') === 'true' && button.dataset.action !== 'publish') {
                event.preventDefault();
                return;
            }
            this.action(button.dataset.action, button, event);
        });
        this.root.addEventListener('keydown', (event) => this.shortcut(event));
        window.addEventListener('beforeunload', (event) => {
            if (this.state().editor.dirty && !this.state().editor.readonly) {
                this.backup();
                event.preventDefault();
                event.returnValue = '';
            }
        });
        const tabs = Array.from(this.root.querySelectorAll('[role="tab"]'));
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => this.showTab(tab.id === 'ltq-editor-tab-checks' ? 'checks' : 'props'));
            tab.addEventListener('keydown', (event) => {
                const next = {ArrowRight: 1, ArrowLeft: -1}[event.key];
                if (next || event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    let target = tabs[(index + (next || 0) + tabs.length) % tabs.length];
                    if (event.key === 'Home') {
                        target = tabs[0];
                    } else if (event.key === 'End') {
                        target = tabs[tabs.length - 1];
                    }
                    this.showTab(target.id === 'ltq-editor-tab-checks' ? 'checks' : 'props');
                    target.focus();
                }
            });
        });
        const bar = this.root.querySelector('[data-region="previewbar"]');
        bar.addEventListener('change', (event) => {
            const input = event.target;
            if (input.dataset.device) {
                this.frame.classList.remove('ltq-device-360', 'ltq-device-768', 'ltq-device-1280');
                this.frame.classList.add('ltq-device-' + input.dataset.device);
                announce(this.live, str('editor:devicechanged', input.nextElementSibling.textContent));
            } else if (input.dataset.mode) {
                this.preview.set({mode: input.dataset.mode});
                announce(this.live, str('editor:modechanged', input.nextElementSibling.textContent));
            } else if (input.dataset.dir) {
                this.preview.set({dir: input.dataset.dir});
                announce(this.live, str('editor:dirchanged', input.nextElementSibling.textContent));
            } else if (input.dataset.region === 'viewas') {
                this.viewas = input.value;
                this.refresh();
                announce(this.live, str('editor:viewaschanged', input.options[input.selectedIndex].textContent));
            }
        });
    }

    /**
     * Run an action of a button.
     *
     * @param {string} action Action.
     * @param {HTMLElement} button Button.
     * @param {Event} event Click event.
     */
    action(action, button, event) {
        const selected = this.state().editor.selected;
        switch (action) {
            case 'undo':
            case 'redo':
                this.history(action);
                break;
            case 'save':
                this.save(true);
                break;
            case 'publish':
                this.publish();
                break;
            case 'revisions':
                Dialogs.revisions(this).catch(Notification.exception);
                break;
            case 'library':
                Dialogs.library(this).catch(Notification.exception);
                break;
            case 'addsection':
                this.addSection();
                break;
            case 'pagesettings':
                this.select('page', true);
                break;
            case 'moveup':
            case 'movedown':
                this.move(selected, action === 'moveup' ? -1 : 1);
                break;
            case 'moveto':
                Dialogs.moveTo(this, selected).catch(Notification.exception);
                break;
            case 'remove':
                this.remove(selected);
                break;
            case 'takeover':
                this.takeOver();
                break;
            case 'restorebackup':
                this.restoreBackup();
                break;
            case 'discardbackup':
                this.clearBackup();
                this.root.querySelector('[data-region="restore"]').hidden = true;
                this.tree.focusId(this.firstId());
                break;
            case 'close':
                if (!this.state().editor.readonly) {
                    event.preventDefault();
                    Repository.releaseLock(this.pageid).catch(() => null).then(() => {
                        window.location.href = button.href;
                        return null;
                    }).catch(() => null);
                }
                break;
        }
    }

    /**
     * Keyboard shortcuts: Ctrl+Z, Ctrl+Shift+Z or Ctrl+Y, Ctrl+S.
     *
     * @param {KeyboardEvent} event Event.
     */
    shortcut(event) {
        if (!(event.ctrlKey || event.metaKey) || event.altKey) {
            return;
        }
        const key = event.key.toLowerCase();
        const editable = event.target.closest('input, textarea, select, [contenteditable="true"]');
        if (key === 's') {
            event.preventDefault();
            this.save(true);
        } else if (!editable && key === 'z' && !this.state().editor.readonly) {
            event.preventDefault();
            this.action(event.shiftKey ? 'redo' : 'undo');
        } else if (!editable && key === 'y' && !this.state().editor.readonly) {
            event.preventDefault();
            this.action('redo');
        }
    }

    /**
     * Show a tab of the side panel.
     *
     * @param {string} name props or checks.
     */
    showTab(name) {
        ['props', 'checks'].forEach((tab) => {
            const button = document.getElementById('ltq-editor-tab-' + tab);
            const panel = document.getElementById('ltq-editor-panel-' + tab);
            button.setAttribute('aria-selected', tab === name ? 'true' : 'false');
            button.tabIndex = tab === name ? 0 : -1;
            panel.hidden = tab !== name;
        });
    }

    /**
     * Current state.
     *
     * @returns {Object}
     */
    state() {
        return this.reactive.state;
    }

    /**
     * Dispatch a mutation.
     *
     * @param {string} name Mutation.
     * @param {...*} args Arguments.
     * @returns {Promise}
     */
    dispatch(name, ...args) {
        return this.reactive.dispatch(name, ...args);
    }

    /**
     * The current document, parsed once per version.
     *
     * @returns {Object}
     */
    getDocument() {
        const state = this.state().document;
        if (this.parsed.version !== state.version) {
            let doc;
            try {
                doc = JSON.parse(state.json);
            } catch (e) {
                doc = null;
            }
            if (!doc || typeof doc !== 'object') {
                doc = {schemaVersion: '1.0.0', meta: {title: this.page.title || '', lang: 'en', headingStart: 2}, sections: []};
            }
            doc.sections = Array.isArray(doc.sections) ? doc.sections : [];
            this.parsed = {version: state.version, doc: doc};
        }
        return this.parsed.doc;
    }

    /**
     * Commit a changed copy of the document.
     *
     * @param {Object} doc Document.
     * @param {string} origin form, tree, library or other.
     * @param {string} [key] Field for the history.
     * @param {string} [selected] Item to select.
     * @param {Object} [history] For undo and redo: text (what changed), undofocus and redofocus (items to focus).
     * @returns {Promise}
     */
    commit(doc, origin, key, selected, history) {
        const text = history && history.text ? history.text : this.changeText(selected);
        return this.dispatch('change', JSON.stringify(doc), origin, key || '', selected, Object.assign({}, history, {text}));
    }

    /**
     * Description of a change without own description: the item it concerns.
     *
     * @param {string} [selected] Item selected after the change.
     * @returns {string}
     */
    changeText(selected) {
        const id = selected === undefined ? this.state().editor.selected : selected;
        const name = id && id !== 'page' ? this.blockName(id) : '';
        return str('editor:history_change', name || str('editor:pagesettings'));
    }

    /**
     * Undo or redo a step, then focus the item it concerns and announce what was undone or redone.
     *
     * @param {string} action undo or redo.
     * @returns {Promise}
     */
    history(action) {
        return this.dispatch(action).then(() => {
            const editor = this.state().editor;
            const focus = editor.historyfocus && Model.locate(this.getDocument(), editor.historyfocus)
                ? editor.historyfocus : this.firstId();
            if (focus) {
                this.tree.focusId(focus);
            }
            announce(this.live, str(action === 'undo' ? 'editor:undone' : 'editor:redone', editor.historytext));
            return focus;
        }).catch(() => null);
    }

    /**
     * Block type by name.
     *
     * @param {string} name Name.
     * @returns {Object|undefined}
     */
    getType(name) {
        return this.types.get(name);
    }

    /**
     * Block types in the order of the register.
     *
     * @returns {Object[]}
     */
    getTypes() {
        return Array.from(this.types.values());
    }

    /**
     * Name of a block type.
     *
     * @param {string} name Type.
     * @returns {string}
     */
    typeTitle(name) {
        const type = this.getType(name);
        return type ? type.title : name;
    }

    /**
     * Mandatory block inside a block or section that cannot be removed: the login form on the login page (R10).
     *
     * @param {string} id Id of a block or section.
     * @returns {Object|null} The mandatory block, or null.
     */
    requiredBlock(id) {
        if (this.page.kind !== 'login') {
            return null;
        }
        const at = Model.locate(this.getDocument(), id);
        if (!at) {
            return null;
        }
        const blocks = at.kind === 'block' ? [at.block]
            : at.section.columns.reduce((list, column) => list.concat(column.blocks), []);
        return blocks.find((block) => {
            const type = this.getType(block.type);
            return type && (type.provides || []).includes('loginform');
        }) || null;
    }

    /**
     * Whether blocks of the category system (such as the login form) may be inserted: only on the login page.
     *
     * @returns {boolean}
     */
    allowsSystemBlocks() {
        return this.page.kind === 'login';
    }

    /**
     * Files of the media of the page.
     *
     * @returns {Object[]}
     */
    getMedia() {
        return this.media;
    }

    /**
     * Whether the editor is read only.
     *
     * @returns {boolean}
     */
    isReadonly() {
        return this.state().editor.readonly;
    }

    /**
     * Options of TinyMCE, or null if rich text stays a plain text area.
     *
     * @returns {Object|null}
     */
    richtextOptions() {
        return this.richtextoptions;
    }

    /**
     * Values for new blocks.
     *
     * @returns {Object}
     */
    defaultsContext() {
        return {headingstart: this.getDocument().meta.headingStart || 2, text: str('editor:newtext')};
    }

    /**
     * Short text of a block for the tree: its first text property. Plain text properties are used as they are;
     * only the property html is reduced to its text, in an inert document. The result is always set as text.
     *
     * @param {Object} block Block.
     * @returns {string}
     */
    blockLabel(block) {
        const props = block.props || {};
        for (const name of ['heading', 'title', 'label', 'text', 'html', 'caption', 'file']) {
            if (typeof props[name] === 'string' && props[name].trim() !== '') {
                const value = name === 'html' ? htmlToText(props[name]) : props[name];
                const text = value.replace(/\s+/g, ' ').trim();
                return text.length > 40 ? text.substring(0, 40) + '…' : text;
            }
        }
        return '';
    }

    /**
     * Name of a block or section for messages.
     *
     * @param {string} id Id.
     * @returns {string}
     */
    blockName(id) {
        const at = Model.locate(this.getDocument(), id);
        if (!at) {
            return '';
        }
        if (at.kind === 'section') {
            return str('editor:sectionname', {number: at.s + 1, label: at.section.label || ''});
        }
        return this.typeTitle(at.block.type);
    }

    /**
     * Findings grouped by block id, and by section id for findings of a section.
     *
     * @param {Object} state State.
     * @returns {Object}
     */
    findingsByBlock(state) {
        const doc = this.getDocument();
        const result = {};
        state.findings.forEach((finding) => {
            let id = finding.blockid;
            const match = !id && /^\/sections\/(\d+)/.exec(finding.pointer || '');
            if (match && doc.sections[parseInt(match[1], 10)]) {
                id = doc.sections[parseInt(match[1], 10)].id;
            }
            if (id) {
                (result[id] = result[id] || []).push(finding);
            }
        });
        return result;
    }

    /**
     * Id of the first item of the tree.
     *
     * @returns {string}
     */
    firstId() {
        const doc = this.getDocument();
        return doc.sections.length ? doc.sections[0].id : '';
    }

    /**
     * Focus an item of the tree.
     *
     * @param {string} id Id.
     */
    focusTree(id) {
        if (id) {
            this.tree.focusId(id);
        }
    }

    /**
     * Select an item.
     *
     * @param {string} id Block or section id, or page.
     * @param {boolean} focusform Whether to move the focus to the first field of the properties.
     */
    select(id, focusform) {
        this.dispatch('select', id).then(() => {
            this.preview.set({selected: id});
            if (focusform) {
                this.showTab('props');
                const field = this.root.querySelector('[data-region="form"] input, [data-region="form"] select, '
                    + '[data-region="form"] textarea');
                if (field) {
                    field.focus();
                }
            }
            return id;
        }).catch(Notification.exception);
    }

    /**
     * Insert a block of a type after the selection (US-E13-001 AK1).
     *
     * @param {string} typename Block type.
     * @returns {string} Id of the new block, empty if the page is full.
     */
    insert(typename) {
        const type = this.getType(typename);
        const doc = Model.copy(this.getDocument());
        if (!type || this.isReadonly()) {
            return '';
        }
        if (Model.blocks(doc).length >= Model.MAX_BLOCKS) {
            announce(this.alert, str('editor:pagefull', Model.MAX_BLOCKS));
            return '';
        }
        const block = {id: uuid(), type: type.name, version: type.version,
            props: Model.defaults(type.schemaobject, '', this.defaultsContext())};
        const before = this.state().editor.selected;
        const at = Model.insertBlock(doc, block, before, doc.meta.title || '');
        this.commit(doc, 'library', '', block.id, {text: str('editor:history_insert', type.title), undofocus: before,
            redofocus: block.id});
        this.preview.set({selected: block.id});
        announce(this.live, str('editor:inserted', {type: type.title, position: at.position,
            total: Model.blocks(doc).length}));
        return block.id;
    }

    /**
     * Add a section after the selected section.
     */
    addSection() {
        if (this.isReadonly()) {
            return;
        }
        const doc = Model.copy(this.getDocument());
        const selected = Model.locate(doc, this.state().editor.selected);
        const title = str('editor:newsection', doc.sections.length + 1);
        const section = Model.addSection(doc, selected ? doc.sections[selected.s].id : '', title);
        this.commit(doc, 'tree', '', section.id, {text: str('editor:history_addsection', title),
            undofocus: this.state().editor.selected, redofocus: section.id}).then(() => {
            this.tree.focusId(section.id);
            announce(this.live, str('editor:sectionadded', {number: doc.sections.indexOf(section) + 1,
                total: doc.sections.length}));
            return section;
        }).catch(Notification.exception);
    }

    /**
     * Move a block or section one place (US-E13-011 AK1).
     *
     * @param {string} id Id.
     * @param {number} direction -1 up, 1 down.
     */
    move(id, direction) {
        const doc = Model.copy(this.getDocument());
        const at = Model.locate(doc, id);
        if (!at || this.isReadonly()) {
            return;
        }
        const moved = at.kind === 'section' ? Model.moveSection(doc, id, direction) : Model.moveBlock(doc, id, direction);
        const name = this.blockName(id);
        if (!moved) {
            announce(this.live, str(direction < 0 ? 'editor:cannotmoveup' : 'editor:cannotmovedown', name));
            return;
        }
        this.commit(doc, 'tree', '', id, {text: str('editor:history_move', name), undofocus: id, redofocus: id}).then(() => {
            const now = Model.locate(doc, id);
            const text = at.kind === 'section'
                ? str(direction < 0 ? 'editor:sectionmovedup' : 'editor:sectionmoveddown', {name: name, position: now.s + 1,
                    total: doc.sections.length})
                : str(direction < 0 ? 'editor:movedup' : 'editor:moveddown', {name: name, position: now.position,
                    total: Model.blocks(doc).length, section: now.s + 1});
            announce(this.live, text);
            return text;
        }).catch(Notification.exception);
    }

    /**
     * Move a block to a column (menu alternative and drag and drop).
     *
     * @param {string} id Block id.
     * @param {number} s Section index.
     * @param {number} c Column index.
     * @param {number} [index] Position in the column, the end if omitted.
     */
    moveTo(id, s, c, index) {
        const doc = Model.copy(this.getDocument());
        const name = this.blockName(id);
        if (this.isReadonly() || !Model.moveBlockTo(doc, id, s, c, index)) {
            return;
        }
        this.commit(doc, 'tree', '', id, {text: str('editor:history_move', name), undofocus: id, redofocus: id}).then(() => {
            const now = Model.locate(doc, id);
            announce(this.live, str('editor:movedto', {name: this.blockName(id), section: s + 1, position: now.position,
                total: Model.blocks(doc).length}));
            return now;
        }).catch(Notification.exception);
    }

    /**
     * Remove a block or section.
     *
     * @param {string} id Id.
     */
    remove(id) {
        const doc = Model.copy(this.getDocument());
        const name = this.blockName(id);
        if (!name || this.isReadonly()) {
            return;
        }
        const required = this.requiredBlock(id);
        if (required) {
            announce(this.live, str('editor:requiredblock', this.typeTitle(required.type)));
            return;
        }
        const at = Model.locate(doc, id);
        const count = at && at.kind === 'section'
            ? doc.sections[at.s].columns.reduce((sum, column) => sum + column.blocks.length, 0) : 0;
        // A section with blocks is removed only after a confirmation; closing the dialog in any way cancels.
        const confirmed = count > 0 ? new Promise((resolve) => {
            Notification.deleteCancel(str('editor:removesectiontitle'),
                str(count === 1 ? 'editor:removesectionconfirmone' : 'editor:removesectionconfirm', {name: name, count: count}),
                str('editor:removesectionbutton'), () => resolve(true), () => resolve(false))
                .then((modal) => modal.getRoot().on(ModalEvents.hidden, () => resolve(false)))
                .catch(() => resolve(false));
        }) : Promise.resolve(true);
        let next = '';
        let removed = false;
        confirmed.then((ok) => {
            if (!ok) {
                return null;
            }
            removed = true;
            next = Model.remove(doc, id);
            return this.commit(doc, 'tree', '', next, {text: str('editor:history_remove', name), undofocus: id,
                redofocus: next});
        }).then(() => {
            if (!removed) {
                // Cancelled: the focus returns to the item.
                this.tree.focusId(id);
                return id;
            }
            this.tree.focusId(next);
            announce(this.live, str('editor:removed', name));
            return next;
        }).catch(Notification.exception);
    }

    /**
     * Change a field of the selected item.
     *
     * @param {Array} path Path from the document root.
     * @param {*} value Value, undefined to remove.
     * @param {string} origin form for typing, other to render the form again.
     * @param {string} key Field for the history.
     */
    updateField(path, value, origin, key) {
        if (this.isReadonly()) {
            return;
        }
        const doc = Model.copy(this.getDocument());
        Model.setAt(doc, path, value);
        this.commit(doc, origin, key);
    }

    /**
     * Choose the image of an image reference.
     *
     * @param {Array} path Path of the reference.
     * @param {string} filename File, empty for none.
     */
    updateImage(path, filename) {
        const doc = Model.copy(this.getDocument());
        const current = Model.getAt(doc, path) || {};
        const file = this.media.find((item) => item.filename === filename);
        const root = path[path.length - 1] === 'props';
        if (!filename && !root) {
            Model.setAt(doc, path, undefined);
        } else {
            const reference = root ? current : {};
            Object.assign(reference, {file: filename, alt: current.alt || '', decorative: !!current.decorative});
            if (file) {
                reference.contenthash = file.contenthash;
            } else {
                delete reference.contenthash;
            }
            if (!root) {
                Model.setAt(doc, path, reference);
            }
        }
        this.commit(doc, 'other', '');
        // The preview shows copies that saving creates; save soon so the new image appears.
        window.setTimeout(() => this.save(false), REFRESH_DELAY);
    }

    /**
     * Choose a file of the media of the page for a file reference that is no image, such as a video or a caption file.
     *
     * @param {Array} path Path of the property file.
     * @param {string} filename File name, empty to clear it.
     */
    updateMediaFile(path, filename) {
        const doc = Model.copy(this.getDocument());
        const reference = Model.getAt(doc, path.slice(0, -1));
        if (!reference || typeof reference !== 'object') {
            return;
        }
        const file = this.media.find((item) => item.filename === filename);
        reference.file = filename;
        if (file) {
            reference.contenthash = file.contenthash;
        } else {
            delete reference.contenthash;
        }
        this.commit(doc, 'other', '');
        // The preview shows copies that saving creates; save soon so the new file appears.
        window.setTimeout(() => this.save(false), REFRESH_DELAY);
    }

    /**
     * Change the columns of a section.
     *
     * @param {number} s Section index.
     * @param {number[]} spans Spans.
     */
    updateSection(s, spans) {
        const doc = Model.copy(this.getDocument());
        if (!doc.sections[s] || !spans) {
            return;
        }
        Model.setColumns(doc.sections[s], spans);
        this.commit(doc, 'other', '');
    }

    /**
     * Open the media form (File API, working area of the page).
     *
     * @param {HTMLElement} button Button that opened it.
     */
    manageMedia(button) {
        const form = new ModalForm({
            formClass: 'local_ltqbuilder\\form\\media_form',
            args: {pageid: this.pageid},
            modalConfig: {title: str('editor:managemedia')},
            returnFocus: button,
        });
        form.addEventListener(form.events.FORM_SUBMITTED, (event) => {
            this.media = Array.isArray(event.detail) ? event.detail : this.media;
            this.dispatch('setEditor', {media: this.state().editor.media + 1});
            announce(this.live, str('editor:mediaupdated', this.media.length));
        });
        form.show();
    }

    /**
     * Go to the field of a finding (US-E13-009 AK1).
     *
     * @param {string} blockid Block id, empty for findings of the page or a section.
     * @param {string} pointer JSON pointer.
     */
    fix(blockid, pointer) {
        const doc = this.getDocument();
        let id = blockid;
        const match = /^\/sections\/(\d+)/.exec(pointer || '');
        if (!id && match && doc.sections[parseInt(match[1], 10)]) {
            id = doc.sections[parseInt(match[1], 10)].id;
        }
        id = id || 'page';
        this.dispatch('select', id).then(() => {
            this.preview.set({selected: id});
            this.showTab('props');
            this.properties.focusPointer(pointer);
            return id;
        }).catch(Notification.exception);
    }

    /**
     * The document changed: keep a copy in the browser, refresh checks and preview, save later.
     *
     * @param {Object} state State.
     */
    documentChanged(state) {
        if (state.document.origin === 'load') {
            return;
        }
        if (state.editor.dirty) {
            this.backup();
            this.autosave();
        }
        if (!this.refreshpending) {
            this.refreshpending = new Pending('local_ltqbuilder/editor:refresh');
        }
        this.refreshSoon();
    }

    /**
     * Check the current document and show it in the preview.
     *
     * @returns {Promise}
     */
    async refresh() {
        const json = this.state().document.json;
        const [check, preview] = Repository.checkAndPreview(this.pageid, json, this.viewas, true);
        preview.then((result) => {
            this.frame.src = result.url;
            this.setViewers(result.viewers);
            return result;
        }).catch(() => null);
        try {
            const result = await check;
            if (json === this.state().document.json) {
                this.dispatch('setCheck', result.check, result.documenterrors);
            }
        } catch (error) {
            Notification.exception(error);
        }
        if (this.refreshpending) {
            this.refreshpending.resolve();
            this.refreshpending = null;
        }
    }

    /**
     * Options of the viewer choice.
     *
     * @param {Object[]} viewers Values and names.
     */
    setViewers(viewers) {
        const select = this.root.querySelector('[data-region="viewas"]');
        const current = this.viewas;
        select.replaceChildren(...viewers.map((viewer) => {
            const option = document.createElement('option');
            option.value = viewer.value;
            option.textContent = viewer.name;
            option.selected = viewer.value === current;
            return option;
        }));
        if (!viewers.some((viewer) => viewer.value === current)) {
            this.viewas = 'guest';
        }
    }

    /**
     * Save the document as draft revision.
     *
     * @param {boolean} manual Whether the person asked for it.
     * @returns {Promise}
     */
    save(manual) {
        const editor = this.state().editor;
        if (editor.readonly) {
            if (manual) {
                announce(this.alert, str('editor:readonlynotice'));
            }
            return Promise.resolve(false);
        }
        if (this.savepromise) {
            return this.savepromise.then(() => (manual ? this.save(true) : false));
        }
        if (!editor.dirty) {
            if (manual) {
                announce(this.live, str('editor:nothingtosave'));
            }
            return Promise.resolve(true);
        }
        if (editor.invalid > 0) {
            if (manual) {
                announce(this.alert, str('editor:cannotsave', editor.invalid));
                this.showTab('checks');
            }
            return Promise.resolve(false);
        }
        this.autosave.cancel();
        const json = this.state().document.json;
        const pending = new Pending('local_ltqbuilder/editor:save');
        this.dispatch('setEditor', {saving: true, status: 'saving'});
        this.savepromise = Repository.saveDraft(this.pageid, json, editor.revisionid).then((result) => {
            const unchanged = json === this.state().document.json;
            this.dispatch('setEditor', {revisionid: result.revision.id, saving: false, dirty: !unchanged,
                status: unchanged ? 'saved' : 'dirty', savedtime: result.revision.timecreated});
            if (unchanged) {
                this.clearBackup();
                this.dispatch('setCheck', result.check, []);
            }
            announce(this.live, str('editor:saved', result.revision.id));
            return true;
        }).catch((error) => {
            this.dispatch('setEditor', {saving: false, status: 'error'});
            this.backup();
            if (errorCode(error) === 'locked') {
                this.lost(error);
            } else {
                announce(this.alert, str('editor:savefailed', errorMessage(error)));
            }
            return false;
        }).then((saved) => {
            this.savepromise = null;
            pending.resolve();
            if (saved) {
                this.refresh();
            }
            return saved;
        });
        return this.savepromise;
    }

    /**
     * Publish the latest revision, or explain why publishing is blocked (US-E13-009 AK1).
     *
     * @returns {Promise}
     */
    async publish() {
        let pending = new Pending('local_ltqbuilder/editor:publish');
        const waiting = {
            // The confirmation waits for the person, not for the code: no pending work while it is open.
            release: () => {
                if (pending) {
                    pending.resolve();
                    pending = null;
                }
            },
            hold: () => {
                if (!pending) {
                    pending = new Pending('local_ltqbuilder/editor:publish');
                }
            },
        };
        try {
            await this.publishSteps(waiting);
        } catch (error) {
            const code = errorCode(error);
            if (code === 'publishblocked' || code === 'conflict' || code === 'locked') {
                announce(this.alert, errorMessage(error));
                this.refresh();
            } else {
                Notification.exception(error);
            }
        }
        waiting.release();
    }

    /**
     * Steps of the publication: save, check, confirm, publish.
     *
     * @param {Object} waiting Functions release and hold of the pending work while the confirmation is open.
     * @returns {Promise<boolean>} Whether the page was published.
     */
    async publishSteps(waiting) {
        if (this.state().editor.readonly || !this.page.canpublish) {
            return false;
        }
        if (this.refreshpending) {
            await this.refresh();
        }
        const saved = await this.save(false);
        const editor = this.state().editor;
        if (!saved || editor.dirty) {
            return false;
        }
        if (editor.errors > 0) {
            const first = Array.from(this.state().findings.values()).find((finding) => finding.severity === 'error');
            const where = first.position
                ? str('editor:findingblock', {position: first.position, type: this.typeTitle(first.blocktype)})
                : str('editor:findingpage');
            announce(this.alert, str('editor:publishblocked', {count: editor.errors,
                rule: first.rule === 'SCHEMA' ? str('editor:schema') : first.rule, message: first.message, where: where}));
            this.fix(first.blockid, first.pointer);
            return false;
        }
        const confirmation = Dialogs.confirmPublish(this.getDocument().meta.title || '');
        waiting.release();
        const confirmed = await confirmation;
        waiting.hold();
        if (!confirmed) {
            return false;
        }
        const result = await Repository.publishPage(this.pageid, editor.revisionid);
        this.dispatch('setEditor', {publishedrevisionid: result.revision.id});
        announce(this.live, str('editor:published', result.revision.id));
        return true;
    }

    /**
     * Restore a revision as new draft and load it.
     *
     * @param {number} revisionid Revision.
     * @returns {Promise<boolean>}
     */
    async restoreRevision(revisionid) {
        if (this.state().editor.dirty) {
            try {
                await Notification.saveCancelPromise(str('editor:restoretitle', revisionid), str('editor:restoredirty'),
                    str('restore'));
            } catch (e) {
                return false;
            }
        }
        const pending = new Pending('local_ltqbuilder/editor:restore');
        let done = false;
        try {
            const result = await Repository.restoreRevision(this.pageid, revisionid);
            const page = await Repository.getPage(this.pageid);
            this.loadPage(page);
            announce(this.live, str('revisionrestored', {from: revisionid, id: result.revision.id}));
            done = true;
        } catch (error) {
            announce(this.alert, errorMessage(error));
        }
        pending.resolve();
        return done;
    }

    /**
     * Keep the unsaved document in the browser.
     */
    backup() {
        Backup.store(this.userid, this.pageid, this.state().editor.revisionid, this.state().document.json);
    }

    /**
     * Remove the copy in the browser.
     */
    clearBackup() {
        Backup.remove(this.userid, this.pageid);
    }

    /**
     * Offer a copy in the browser that is newer than the latest revision.
     */
    checkBackup() {
        // Copies of other people and expired copies never stay in the browser.
        Backup.purge(this.userid);
        const backup = Backup.read(this.userid, this.pageid);
        const offer = backup && !this.isReadonly() && backup.revisionid === this.state().editor.revisionid
            && backup.json !== this.state().document.json;
        this.backupdata = offer ? backup : null;
        this.root.querySelector('[data-region="restore"]').hidden = !offer;
        if (!offer) {
            this.clearBackup();
        }
    }

    /**
     * Restore the copy in the browser.
     */
    restoreBackup() {
        if (this.backupdata) {
            this.commit(JSON.parse(this.backupdata.json), 'other', '', '', {text: str('editor:backuprestored')});
            announce(this.live, str('editor:backuprestored'));
        }
        this.root.querySelector('[data-region="restore"]').hidden = true;
        this.tree.focusId(this.firstId());
    }

    /**
     * Update the application bar and the lock notice.
     *
     * @param {Object} state State.
     */
    updateBar(state) {
        const editor = state.editor;
        const button = (name) => this.root.querySelector(`[data-action="${name}"]`);
        button('undo').setAttribute('aria-disabled', editor.canundo && !editor.readonly ? 'false' : 'true');
        button('redo').setAttribute('aria-disabled', editor.canredo && !editor.readonly ? 'false' : 'true');
        button('save').setAttribute('aria-disabled', editor.readonly ? 'true' : 'false');
        const publish = button('publish');
        publish.hidden = !this.page.canpublish || editor.readonly;
        publish.setAttribute('aria-disabled', editor.errors > 0 ? 'true' : 'false');
        if (editor.errors > 0) {
            publish.setAttribute('aria-describedby', 'ltq-editor-check-summary');
        } else {
            publish.removeAttribute('aria-describedby');
        }
        ['library', 'addsection'].forEach((name) => {
            button(name).hidden = editor.readonly;
        });
        const status = this.root.querySelector('[data-region="status"]');
        const time = editor.savedtime ? new Date(editor.savedtime * 1000).toLocaleTimeString(document.documentElement.lang,
            {hour: '2-digit', minute: '2-digit'}) : '';
        const published = editor.publishedrevisionid && editor.publishedrevisionid === editor.revisionid && !editor.dirty;
        status.textContent = editor.readonly ? str('editor:status_readonly')
            : str('editor:status_' + (editor.dirty && editor.status === 'saved' ? 'dirty' : editor.status),
                {time: time, revision: editor.revisionid}) + (published ? ' ' + str('editor:status_published') : '');
        const lock = this.root.querySelector('[data-region="lock"]');
        lock.hidden = !editor.readonly;
        if (editor.readonly) {
            const format = (seconds) => new Date(seconds * 1000).toLocaleTimeString(document.documentElement.lang,
                {hour: '2-digit', minute: '2-digit'});
            this.root.querySelector('[data-region="locktext"]').textContent = editor.lockedbyname
                ? str('editor:lockedby', {name: editor.lockedbyname, since: format(editor.locksince),
                    expires: format(editor.lockexpires)})
                : str('editor:readonlynotice');
            button('takeover').hidden = !this.page.canmanage || !editor.lockedbyname;
        }
        this.updateActions();
    }

    /**
     * Update the buttons of the selection.
     */
    updateActions() {
        if (!this.reactive) {
            return;
        }
        const editor = this.state().editor;
        const at = Model.locate(this.getDocument(), editor.selected);
        const label = this.root.querySelector('[data-region="actionslabel"]');
        label.textContent = at ? str('editor:selectionof', this.blockName(editor.selected)) : str('editor:selection');
        const region = this.root.querySelector('[data-region="actions"]');
        region.hidden = editor.readonly;
        region.querySelectorAll('[data-action]').forEach((button) => {
            const disabled = !at || (button.dataset.action === 'moveto' && at.kind !== 'block')
                || (button.dataset.action === 'remove' && !!this.requiredBlock(editor.selected));
            button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
        });
    }
}

/**
 * Start the editor.
 *
 * @param {string} selector Selector of the root element.
 * @param {number} pageid Page id.
 * @param {number} userid Current person.
 * @returns {Promise|undefined}
 */
export const init = (selector, pageid, userid) => {
    const root = document.querySelector(selector);
    if (!root) {
        return undefined;
    }
    return new Editor(root, pageid, userid).start();
};
