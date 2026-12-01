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
 * Web service calls of the builder editor. The editor uses only the web services of the plugin.
 *
 * @module     local_ltqbuilder/local/editor/repository
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/**
 * Call one web service.
 *
 * @param {string} methodname Function name without prefix.
 * @param {Object} args Arguments.
 * @returns {Promise}
 */
const call = (methodname, args) => Ajax.call([{methodname: 'local_ltqbuilder_' + methodname, args: args}])[0];

export const getPage = (pageid) => call('get_page', {pageid});
export const getBlockTypes = (contextid) => call('get_block_types', {contextid});
export const getMedia = (pageid) => call('get_media', {pageid});
export const acquireLock = (pageid, takeover = false) => call('acquire_lock', {pageid, takeover});
export const releaseLock = (pageid) => call('release_lock', {pageid});
export const saveDraft = (pageid, document, baserevisionid) => call('save_draft', {pageid, document, baserevisionid});
export const publishPage = (pageid, revisionid) => call('publish_page', {pageid, revisionid});
export const getRevisions = (pageid) => call('get_revisions', {pageid});
export const compareRevisions = (pageid, fromid, toid) => call('compare_revisions', {pageid, fromid, toid});
export const restoreRevision = (pageid, revisionid) => call('restore_revision', {pageid, revisionid});

/**
 * Check an unsaved document and create its preview address in one request.
 *
 * @param {number} pageid Page id.
 * @param {string} document Document.
 * @param {string} viewas Viewer of the preview.
 * @param {boolean} withpreview Whether to create the preview address (only for documents without schema errors).
 * @returns {Promise[]} Check, and the preview address if asked for.
 */
export const checkAndPreview = (pageid, document, viewas, withpreview) => {
    const requests = [{methodname: 'local_ltqbuilder_check_page', args: {pageid, document}}];
    if (withpreview) {
        requests.push({methodname: 'local_ltqbuilder_get_preview_url', args: {pageid, revisionid: 0, document, viewas}});
    }
    return Ajax.call(requests);
};
