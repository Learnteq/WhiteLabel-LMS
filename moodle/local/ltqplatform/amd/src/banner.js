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
 * Move the banner of local_ltqplatform from the top of the page body into the notification area of the page.
 *
 * The hook before_standard_top_of_body_html_generation places the banner above the fixed navigation bar, where it
 * would be covered. The notification area below the page header is the place where Moodle shows messages; the
 * banner keeps its order in the document there, so keyboard and screen reader users reach it before the content.
 *
 * @module     local_ltqplatform/banner
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTOR = '[data-region="local_ltqplatform-banners"]';

/**
 * Place the banner.
 */
export const init = () => {
    const banner = document.querySelector(SELECTOR);
    if (!banner || banner.classList.contains('local-ltqplatform-placed')) {
        return;
    }
    const target = document.getElementById('user-notifications')
        || document.querySelector('#region-main')
        || document.querySelector('[role="main"]');
    if (target) {
        target.prepend(banner);
    }
    banner.classList.add('local-ltqplatform-placed');
};
