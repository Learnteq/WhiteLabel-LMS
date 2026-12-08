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
 * Save status and session protection on the attempt and summary pages of a quiz in exam mode (US-E06-016).
 *
 * The module saves nothing itself. It follows the automatic saving of mod_quiz through the elements that the core
 * renders and updates in 5.1 to 5.3 (".autosave_info" with the time of the last save, "#connection-error" after a
 * failed save) and sets the interval of the quiz on the autosave object of the core when that object exists. After a
 * lost connection the core saves again by itself; the status then shows "Saved at hh:mm" again.
 *
 * The session protection asks the core for the remaining time of the session (core_session_time_remaining) and, shortly
 * before the end, either lets the server extend the session during the protection window or shows the warning with
 * the button "Extend session". All requests use nosessionupdate, so only a successful check on the server keeps the
 * session alive.
 *
 * No data about the behaviour of the person (tab changes, focus, keystrokes, camera, microphone) is collected or sent.
 * The module only keeps in memory whether the form has changed since the last save.
 *
 * @module     local_ltqexam/exam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Pending from 'core/pending';

/** @var {Number} Seconds before the warning in which the page extends the session in the protection window. */
const LEAD = 60;

/** @var {Number} Seconds between checks while the connection is lost. */
const RETRY = 15;

/** @var {Number} Longest wait between two checks of the session in seconds. */
const MAXWAIT = 600;

/** @var {Object} State of the module. */
const state = {
    root: null,
    data: null,
    offset: 0,
    dirty: false,
    saveState: 'idle',
    sessionTimer: null,
    expiryTimer: null,
    warningShown: false,
    expired: false,
};

/**
 * Text of a string from the data attributes of the box, with placeholders replaced.
 *
 * @param {String} name Name of the string.
 * @param {Object} values Placeholder (without percent signs) to value.
 * @returns {String}
 */
const text = (name, values = {}) => {
    let result = state.root.getAttribute('data-str-' + name) || '';
    Object.keys(values).forEach((key) => {
        result = result.replace('%' + key + '%', values[key]);
    });
    return result;
};

/**
 * Current time of the server in seconds, from the clock of the browser and the difference measured on load.
 *
 * @returns {Number}
 */
const now = () => Math.floor(Date.now() / 1000) + state.offset;

/**
 * Time as hh:mm in the time zone of the person.
 *
 * @param {Number} timestamp Unix time in seconds.
 * @returns {String}
 */
const formatTime = (timestamp) => {
    const date = new Date((timestamp - state.offset) * 1000);
    const options = {hour: '2-digit', minute: '2-digit', hourCycle: 'h23'};
    const lang = document.documentElement.lang || undefined;
    try {
        return new Intl.DateTimeFormat(lang, {...options, timeZone: state.data.timezone}).format(date);
    } catch (e) {
        return new Intl.DateTimeFormat(lang, options).format(date);
    }
};

/**
 * Set the save status. The live region announces the text only when it changes.
 *
 * @param {String} newState idle, saved, notsaved, offline, pending or online.
 * @param {String} message Text.
 */
const setSaveState = (newState, message) => {
    const region = state.root.querySelector('[data-region="save"]');
    state.saveState = newState;
    region.setAttribute('data-state', newState);
    if (region.textContent !== message) {
        region.textContent = message;
    }
};

/**
 * Set the session line.
 *
 * @param {String} message Text.
 */
const setSessionText = (message) => {
    const region = state.root.querySelector('[data-region="session"]');
    if (region.textContent !== message) {
        region.textContent = message;
    }
};

/**
 * A save of the core succeeded.
 */
const saved = () => {
    state.dirty = false;
    setSaveState('saved', text('savedat', {TIME: formatTime(now())}));
};

/**
 * A save of the core failed or cannot succeed, because the browser is offline.
 */
const notSaved = () => {
    setSaveState('notsaved', text('notsaved'));
};

/**
 * Whether an element of the core is shown.
 *
 * @param {HTMLElement} element Element.
 * @returns {Boolean}
 */
const isShown = (element) => !element.hidden && element.style.display !== 'none';

/**
 * Follow the automatic saving of the core.
 */
const watchAutosave = () => {
    const info = document.querySelector('.autosave_info');
    if (info) {
        // The core writes the time of the last save into this element after each successful save.
        new MutationObserver(saved).observe(info, {childList: true, characterData: true, subtree: true});
    }
    const error = document.getElementById('connection-error');
    if (error) {
        new MutationObserver(() => {
            if (isShown(error)) {
                notSaved();
            }
        }).observe(error, {attributes: true, attributeFilter: ['style', 'hidden']});
    }
    const form = document.getElementById('responseform');
    if (form) {
        const changed = () => {
            state.dirty = true;
            if (!navigator.onLine) {
                notSaved();
            }
        };
        form.addEventListener('input', changed);
        form.addEventListener('change', changed);
        // Keep the answers in the form while they cannot be saved: the browser asks before leaving the page.
        window.addEventListener('beforeunload', (e) => {
            if (state.saveState === 'notsaved' && !navigator.onLine) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        form.addEventListener('submit', () => {
            state.saveState = 'idle';
        });
    }
};

/**
 * Set the interval of the quiz on the autosave object of mod_quiz, once the core has initialised it.
 *
 * @param {Number} tries Remaining tries.
 */
const applyInterval = (tries) => {
    const autosave = window.M && window.M.mod_quiz && window.M.mod_quiz.autosave;
    if (autosave && autosave.form && typeof autosave.delay === 'number') {
        autosave.delay = state.data.saveinterval * 1000;
        return;
    }
    if (tries > 0) {
        window.setTimeout(() => applyInterval(tries - 1), 500);
    }
};

/**
 * Show or hide the warning box.
 *
 * @param {Boolean} show Whether to show it.
 * @param {String} message Text of the alert.
 * @param {Boolean} button Whether the button "Extend session" is offered.
 */
const setWarning = (show, message = '', button = true) => {
    const box = state.root.querySelector('[data-region="warning"]');
    const alert = state.root.querySelector('[data-region="warningtext"]');
    const extend = state.root.querySelector('[data-action="extend"]');
    box.hidden = !show;
    extend.hidden = !button;
    // The alert is filled after it became visible, so that screen readers announce it.
    window.setTimeout(() => {
        alert.textContent = show ? message : '';
    }, 50);
};

/**
 * Plan the next check of the session.
 *
 * @param {Number} seconds Seconds until the check.
 */
const scheduleCheck = (seconds) => {
    window.clearTimeout(state.sessionTimer);
    state.sessionTimer = window.setTimeout(checkSession, Math.max(1, seconds) * 1000);
};

/**
 * The session has ended.
 */
const sessionExpired = () => {
    state.expired = true;
    window.clearTimeout(state.expiryTimer);
    setWarning(true, text('expired'), false);
    setSessionText(text('expired'));
};

/**
 * Call the external function of the plugin.
 *
 * @param {String} reason auto, manual or warning.
 * @returns {Promise}
 */
const callExtend = (reason) => Ajax.call([{
    methodname: 'local_ltqexam_extend_session',
    args: {attemptid: state.data.attemptid, reason: reason},
}], true, true, true)[0];

/**
 * Show the session warning with the button "Extend session" and record it on the server.
 *
 * @param {Number} remaining Remaining seconds of the session.
 */
const showWarning = (remaining) => {
    if (!state.warningShown) {
        state.warningShown = true;
        setWarning(true, text('warning', {MIN: Math.max(1, Math.ceil(remaining / 60))}));
        callExtend('warning').catch(() => null);
    }
    window.clearTimeout(state.expiryTimer);
    state.expiryTimer = window.setTimeout(checkSession, (remaining + 2) * 1000);
};

/**
 * Hide the session warning.
 */
const hideWarning = () => {
    if (state.warningShown) {
        state.warningShown = false;
        window.clearTimeout(state.expiryTimer);
        setWarning(false);
    }
};

/**
 * Extend the session on the server.
 *
 * @param {String} reason auto or manual.
 * @returns {Promise}
 */
const extend = (reason) => {
    const pending = new Pending('local_ltqexam/extend');
    return callExtend(reason).then((result) => {
        hideWarning();
        if (reason === 'manual') {
            // The server extends only a session that ends soon; otherwise it names the end of the valid session.
            const name = result.status === 'extended' ? 'extended' : 'active';
            setSessionText(text(name, {TIME: formatTime(result.sessionexpires)}));
        }
        scheduleCheck(Math.min(MAXWAIT, Math.max(RETRY, result.sessionexpires - now() - state.data.warnseconds - LEAD)));
        pending.resolve();
        return result;
    }).catch((error) => {
        pending.resolve();
        if (error && error.errorcode) {
            // The server refused: no running attempt, protection window ended or exam mode off.
            if (reason === 'manual') {
                setWarning(true, text(error.errorcode === 'protectionended' ? 'ended' : 'failed'), false);
            } else {
                state.data.protecteduntil = 0;
                scheduleCheck(RETRY);
            }
            return null;
        }
        // No connection: try again soon.
        if (reason === 'manual') {
            setWarning(true, text('failed'));
        }
        scheduleCheck(RETRY);
        return null;
    });
};

/**
 * Whether the page may extend the session without the person: during the protection window of a timed attempt.
 *
 * @returns {Boolean}
 */
const autoAllowed = () => state.data.protecteduntil > 0 && now() < state.data.protecteduntil;

/**
 * Check the remaining time of the session and act shortly before its end.
 *
 * @returns {Promise}
 */
const checkSession = () => {
    if (state.expired) {
        return Promise.resolve(null);
    }
    const pending = new Pending('local_ltqexam/check');
    return Ajax.call([{methodname: 'core_session_time_remaining', args: {}}], true, true, true)[0].then((result) => {
        pending.resolve();
        const remaining = result.timeremaining;
        if (result.userid <= 0 || remaining <= 0) {
            sessionExpired();
            return null;
        }
        const warnseconds = state.data.warnseconds;
        // In the protection window the page extends the session shortly before the warning would appear.
        if (autoAllowed() && remaining <= warnseconds + LEAD) {
            return extend('auto');
        }
        // Otherwise the warning appears when the session ends within the warning time (AK2: 5 minutes).
        if (remaining <= warnseconds) {
            showWarning(remaining);
            scheduleCheck(Math.min(remaining, RETRY * 4));
            return null;
        }
        hideWarning();
        const next = autoAllowed() ? remaining - warnseconds - LEAD : remaining - warnseconds;
        scheduleCheck(Math.min(MAXWAIT, next));
        return null;
    }).catch(() => {
        pending.resolve();
        scheduleCheck(RETRY);
        return null;
    });
};

/**
 * Initialise the module.
 *
 * @param {String} selector Selector of the box.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    if (!root || state.root) {
        return;
    }
    state.root = root;
    state.data = {
        attemptid: parseInt(root.dataset.attemptid, 10),
        attemptpage: root.dataset.attemptpage === '1',
        autosave: root.dataset.autosave === '1',
        saveinterval: parseInt(root.dataset.saveinterval, 10) || 60,
        protecteduntil: parseInt(root.dataset.protecteduntil, 10) || 0,
        warnseconds: parseInt(root.dataset.warnseconds, 10) || 300,
        timezone: root.dataset.timezone,
    };
    state.offset = (parseInt(root.dataset.servertime, 10) || 0) - Math.floor(Date.now() / 1000);

    // Show the box above the questions, where it is seen first.
    const form = document.getElementById('responseform');
    if (form && form.parentNode) {
        form.parentNode.insertBefore(root, form);
    }

    if (state.data.attemptpage) {
        watchAutosave();
        if (state.data.autosave) {
            applyInterval(20);
        }
    }
    root.querySelector('[data-action="extend"]').addEventListener('click', () => {
        extend('manual');
    });
    window.addEventListener('offline', () => {
        if (state.data.attemptpage) {
            if (state.dirty) {
                notSaved();
            } else {
                setSaveState('offline', text('offline'));
            }
        }
    });
    window.addEventListener('online', () => {
        if (state.data.attemptpage) {
            if (state.dirty || state.saveState === 'notsaved') {
                setSaveState('pending', text('pending'));
            } else {
                setSaveState('online', text('reconnected'));
            }
        }
        checkSession();
    });
    checkSession();
};
