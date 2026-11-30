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
 * Start script of theme_ltq: resolves "follow the system" before the first paint (US-E12-003 AK1).
 *
 * Loaded synchronously as a static file in the head, before the stylesheets, so there is no inline script
 * (US-E19-002). The server renders explicit modes itself; this only resolves data-colourmode="auto" and follows
 * a change of the system setting while the page is open.
 *
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    var root = document.documentElement;
    var query = window.matchMedia('(prefers-color-scheme: dark)');
    var resolve = function() {
        if (root.getAttribute('data-colourmode') === 'auto') {
            root.setAttribute('data-bs-theme', query.matches ? 'dark' : 'light');
        }
    };
    resolve();
    query.addEventListener('change', resolve);
})();
