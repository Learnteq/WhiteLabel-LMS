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
 * Skip link to the main heading and closing of the mobile navigation with Escape.
 *
 * The skip link "Skip to main content" of the core moves to an empty anchor. With this module it moves the focus to the
 * main heading of the page, so that screen readers start there (US-E02-009 AK1); without a heading or without
 * JavaScript the anchor of the core stays the target. The first Tab on a page always reaches the skip link, also
 * where scripts of the core move the starting point of the keyboard focus on load (activity pages with the course
 * index). A click or tap anywhere on the page, or a fragment in the address (#anchor), sets the starting point of the
 * browser instead, as in Boost (QA-TH0.2.0-009). The mobile navigation drawer of Boost closes with Escape and
 * returns the focus to the button that opened it (US-E02-004). The entry of the primary navigation that links to the
 * current page is marked with aria-current="page" instead of the generic value "true" of the core (US-E02-004 AK3).
 *
 * @module     theme_ltq/navigation
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Drawers from 'theme_boost/drawers';

const SELECTORS = {
    SKIPLINK: 'a[data-ltq-skip="maincontent"]',
    HEADINGS: ['#region-main h1', '#page-header h1', '[role="main"] h1', 'h1'],
    PRIMARYDRAWER: '#theme_boost-drawers-primary',
    CURRENT: '.primary-navigation [aria-current="true"], #theme_boost-drawers-primary [aria-current="true"]',
};

/** @var {boolean} Whether the listeners are registered. */
let registered = false;

/** @var {boolean} Whether an element of the page has received the focus. */
let focused = false;

/**
 * The main heading of the page, the first visible h1 in the main region or the page header.
 *
 * @returns {HTMLElement|null}
 */
const mainHeading = () => {
    for (const selector of SELECTORS.HEADINGS) {
        const heading = Array.from(document.querySelectorAll(selector)).find((node) => node.getClientRects().length > 0);
        if (heading) {
            return heading;
        }
    }
    return null;
};

/**
 * Move the focus to the main heading when the skip link to the main content is activated.
 *
 * @param {Event} e Click event.
 */
const handleSkipLink = (e) => {
    const link = e.target.closest(SELECTORS.SKIPLINK);
    if (!link) {
        return;
    }
    const heading = mainHeading();
    if (!heading) {
        return;
    }
    e.preventDefault();
    if (!heading.hasAttribute('tabindex')) {
        heading.setAttribute('tabindex', '-1');
    }
    heading.focus();
};

/**
 * Move the first Tab of the page to the skip link.
 *
 * @param {KeyboardEvent} e Key event.
 */
const handleFirstTab = (e) => {
    if (focused || e.key !== 'Tab' || e.shiftKey || e.altKey || e.ctrlKey || e.metaKey) {
        return;
    }
    focused = true;
    const link = document.querySelector(SELECTORS.SKIPLINK);
    if (!link || (document.activeElement && document.activeElement !== document.body)) {
        return;
    }
    e.preventDefault();
    link.focus();
};

/**
 * Close the open mobile navigation drawer with Escape.
 *
 * @param {KeyboardEvent} e Key event.
 */
const handleEscape = (e) => {
    if (e.key !== 'Escape') {
        return;
    }
    const drawer = document.querySelector(SELECTORS.PRIMARYDRAWER);
    if (!drawer || !drawer.classList.contains('show')) {
        return;
    }
    const instance = Drawers.getDrawerInstanceForNode(drawer);
    if (instance && instance.isOpen) {
        instance.closeDrawer({focusOnOpenButton: true, updatePreferences: false});
    }
};

/**
 * Mark the active entry of the primary navigation as current page when it links to the path of this page.
 */
const markCurrentPage = () => {
    const here = window.location.pathname;
    document.querySelectorAll(SELECTORS.CURRENT).forEach((link) => {
        if (link.href && new URL(link.href, window.location.href).pathname === here) {
            link.setAttribute('aria-current', 'page');
        }
    });
};

/**
 * Register the listeners once per page.
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    // A fragment in the address is the starting point chosen by the link that led here.
    focused = window.location.hash.length > 1;
    const markFocused = () => {
        focused = true;
    };
    document.addEventListener('focusin', markFocused);
    // A click on text or the background sets the starting point of the sequential navigation without focusin.
    document.addEventListener('pointerdown', markFocused, {once: true, capture: true});
    document.addEventListener('click', handleSkipLink);
    document.addEventListener('keydown', handleFirstTab);
    document.addEventListener('keydown', handleEscape);
    markCurrentPage();
};
