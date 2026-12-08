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
 * Copy of the unsaved document in the browser (localStorage), bound to the person and kept for at most one day.
 *
 * The key names the person and the page. When the editor starts, copies of other people and expired copies are
 * removed; the login page removes all copies, so nothing stays after a logout on a shared computer.
 *
 * @module     local_ltqbuilder/local/editor/backup
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {string} Prefix of all keys. */
export const PREFIX = 'local_ltqbuilder_backup_';

/** @var {number} Milliseconds a copy is kept. */
export const MAX_AGE = 24 * 60 * 60 * 1000;

/**
 * Storage of the browser, or null if it is disabled.
 *
 * @returns {Storage|null}
 */
const storage = () => {
    try {
        return window.localStorage;
    } catch (e) {
        return null;
    }
};

/**
 * Key of the copy of a person for a page.
 *
 * @param {number} userid Person.
 * @param {number} pageid Page.
 * @returns {string}
 */
export const key = (userid, pageid) => PREFIX + userid + '_' + pageid;

/**
 * Remove copies: all of them, or all but the current ones of the given person.
 *
 * @param {number} [userid] Person whose copies younger than MAX_AGE stay; none stay without it.
 * @param {number} [now] Current time in milliseconds.
 */
export const purge = (userid, now = Date.now()) => {
    const store = storage();
    if (!store) {
        return;
    }
    const own = userid ? PREFIX + userid + '_' : null;
    const remove = [];
    try {
        for (let i = 0; i < store.length; i++) {
            const name = store.key(i);
            if (!name || !name.startsWith(PREFIX)) {
                continue;
            }
            let entry = null;
            try {
                entry = JSON.parse(store.getItem(name) || 'null');
            } catch (e) {
                entry = null;
            }
            const current = own && name.startsWith(own) && entry && entry.userid === userid
                && typeof entry.time === 'number' && now - entry.time < MAX_AGE;
            if (!current) {
                remove.push(name);
            }
        }
        remove.forEach((name) => store.removeItem(name));
    } catch (e) {
        // Storage may be disabled; nothing to remove then.
    }
};

/**
 * Store a copy.
 *
 * @param {number} userid Person.
 * @param {number} pageid Page.
 * @param {number} revisionid Revision the copy is based on.
 * @param {string} json Document.
 */
export const store = (userid, pageid, revisionid, json) => {
    try {
        storage()?.setItem(key(userid, pageid), JSON.stringify({userid, revisionid, json, time: Date.now()}));
    } catch (e) {
        // Storage may be full or disabled; saving on the server still works.
    }
};

/**
 * Read the copy of the person for a page, or null if there is none, it belongs to somebody else or it expired.
 *
 * @param {number} userid Person.
 * @param {number} pageid Page.
 * @param {number} [now] Current time in milliseconds.
 * @returns {Object|null} Keys revisionid, json and time.
 */
export const read = (userid, pageid, now = Date.now()) => {
    let entry = null;
    try {
        entry = JSON.parse(storage()?.getItem(key(userid, pageid)) || 'null');
    } catch (e) {
        entry = null;
    }
    if (!entry || entry.userid !== userid || typeof entry.time !== 'number' || now - entry.time >= MAX_AGE) {
        return null;
    }
    return entry;
};

/**
 * Remove the copy of the person for a page.
 *
 * @param {number} userid Person.
 * @param {number} pageid Page.
 */
export const remove = (userid, pageid) => {
    try {
        storage()?.removeItem(key(userid, pageid));
    } catch (e) {
        // Nothing to remove.
    }
};

/**
 * Remove all copies; used on the login page.
 */
export const init = () => purge();
