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
 * Update the status page of an export job while it runs (US-E20-002 AK1).
 *
 * The module asks the web service tool_ltqexport_get_jobs every few seconds and updates status, progress bar, counts
 * and the text in the live region. The live region is changed only when the text changes, so that screen readers do
 * not repeat it. When the job has ended, polling stops and a link to show the result appears. The page itself never
 * waits for the export; without JavaScript, reloading shows the current state.
 *
 * @module     tool_ltqexport/status
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';

/** @var {number} Milliseconds between two requests. */
const INTERVAL = 5000;

/** @var {number} Requests that may fail in a row before polling stops. */
const MAXERRORS = 5;

/** @var {string[]} States of a job that has ended. */
const FINISHED = ['done', 'failed', 'expired'];

/**
 * Set the text of an element if it differs.
 *
 * @param {HTMLElement|null} element Element.
 * @param {string} text Text.
 */
const setText = (element, text) => {
    if (element && element.textContent !== text) {
        element.textContent = text;
    }
};

/**
 * Show the new state of the job.
 *
 * @param {HTMLElement} root Root element of the page.
 * @param {object} job Job from the web service.
 * @returns {Promise<string>} Text of the progress.
 */
const render = async(root, job) => {
    const finished = job.done + job.skipped + job.failed;
    const [status, done, skipped, failed, waiting] = await getStrings([
        {key: 'status_' + job.status, component: 'tool_ltqexport'},
        {key: 'count_done', component: 'tool_ltqexport', param: job.done},
        {key: 'count_skipped', component: 'tool_ltqexport', param: job.skipped},
        {key: 'count_failed', component: 'tool_ltqexport', param: job.failed},
        {key: 'count_waiting', component: 'tool_ltqexport', param: job.queued},
    ]);
    const [progresstext] = await getStrings([{key: 'progresstext', component: 'tool_ltqexport', param: {
        finished: finished,
        total: job.itemcount,
        percent: job.progress,
        status: status,
    }}]);
    const label = root.querySelector('[data-region="status"]');
    if (label) {
        setText(label, status);
        label.className = 'tool-ltqexport-status tool-ltqexport-status-' + job.status;
    }
    const bar = root.querySelector('[data-region="progressbar"]');
    if (bar) {
        bar.value = job.progress;
        setText(bar, job.progress + ' %');
    }
    setText(root.querySelector('[data-region="count-done"]'), done);
    setText(root.querySelector('[data-region="count-skipped"]'), skipped);
    setText(root.querySelector('[data-region="count-failed"]'), failed);
    setText(root.querySelector('[data-region="count-waiting"]'), waiting);
    setText(root.querySelector('[data-region="progresstext"]'), progresstext);
    return progresstext;
};

/**
 * Show the link to the result after the end of the job.
 *
 * @param {HTMLElement} root Root element of the page.
 */
const showResultLink = (root) => {
    const reload = root.querySelector('[data-region="reload"]');
    if (reload) {
        reload.hidden = false;
    }
};

/**
 * Start polling.
 *
 * @param {string} selector Selector of the root element of the status page.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    if (!root || root.dataset.running !== '1') {
        return;
    }
    const jobid = parseInt(root.dataset.jobid, 10);
    let errors = 0;
    const link = root.querySelector('[data-action="reload"]');
    if (link) {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.reload();
        });
    }
    const poll = async() => {
        const pending = new Pending('tool_ltqexport/status:poll');
        try {
            const result = await Ajax.call([{methodname: 'tool_ltqexport_get_jobs', args: {id: jobid}}])[0];
            errors = 0;
            const job = result.items[0];
            await render(root, job);
            if (FINISHED.indexOf(job.status) !== -1) {
                root.dataset.running = '0';
                showResultLink(root);
            } else {
                window.setTimeout(poll, INTERVAL);
            }
        } catch (error) {
            errors++;
            if (errors < MAXERRORS) {
                window.setTimeout(poll, INTERVAL);
            } else {
                Notification.exception(error);
            }
        } finally {
            pending.resolve();
        }
    };
    window.setTimeout(poll, INTERVAL);
};
