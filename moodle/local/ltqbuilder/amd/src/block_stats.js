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
 * Count animation of the block key figures (B11).
 *
 * The final values are in the document from the start. The module counts up only when the visitor does not prefer
 * reduced motion and the block becomes visible. While the visible number changes, assistive technology reads a hidden
 * copy of the final text. The animation takes 1.2 seconds and ends on the exact text of the server. The module has no
 * dependencies.
 *
 * @module     local_ltqbuilder/block_stats
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {number} Duration of the animation in milliseconds. */
const DURATION = 1200;

/**
 * Format a number with the separators of the language of the site.
 *
 * @param {number} value Value.
 * @param {number} decimals Decimal places.
 * @param {string} decsep Decimal separator.
 * @param {string} thousandssep Thousands separator.
 * @returns {string}
 */
const format = (value, decimals, decsep, thousandssep) => {
    const [whole, fraction] = value.toFixed(decimals).split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, thousandssep);
    return fraction ? grouped + decsep + fraction : grouped;
};

/**
 * Count one value up from zero.
 *
 * @param {HTMLElement} element Value element.
 * @param {string} decsep Decimal separator.
 * @param {string} thousandssep Thousands separator.
 */
const animate = (element, decsep, thousandssep) => {
    const target = Number(element.dataset.ltqValue);
    const decimals = Number(element.dataset.ltqDecimals) || 0;
    const text = element.textContent;
    const number = format(target, decimals, decsep, thousandssep);
    const at = text.indexOf(number);
    if (!isFinite(target) || at < 0) {
        return;
    }
    const before = text.slice(0, at);
    const after = text.slice(at + number.length);
    const copy = document.createElement('span');
    copy.className = 'visually-hidden';
    copy.textContent = text;
    element.after(copy);
    element.setAttribute('aria-hidden', 'true');
    const start = performance.now();
    const step = (now) => {
        const progress = Math.min(1, (now - start) / DURATION);
        const eased = 1 - Math.pow(1 - progress, 3);
        if (progress < 1) {
            element.textContent = before + format(target * eased, decimals, decsep, thousandssep) + after;
            window.requestAnimationFrame(step);
        } else {
            element.textContent = text;
            element.removeAttribute('aria-hidden');
            copy.remove();
        }
    };
    window.requestAnimationFrame(step);
};

/**
 * Start the animation of a block when it becomes visible.
 *
 * @param {string} id Id of the block element.
 */
export const init = (id) => {
    const block = document.getElementById(id);
    const root = block ? block.querySelector('[data-ltq-animate]') : null;
    if (!root || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches
            || !('IntersectionObserver' in window)) {
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) {
            return;
        }
        observer.disconnect();
        root.querySelectorAll('.ltq-stat-value').forEach((element) => animate(element, root.dataset.ltqDecsep || '.',
            root.dataset.ltqThousandssep || ''));
    });
    observer.observe(root);
};
