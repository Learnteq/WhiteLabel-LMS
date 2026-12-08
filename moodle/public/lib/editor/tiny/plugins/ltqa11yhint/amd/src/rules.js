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
 * Check rules of the accessibility check as pure functions.
 *
 * The functions read a DOM tree and return findings; they change nothing, use no editor and no server, and can be
 * run on any element, for example the body of the editor or a detached document in a test. Colours are taken from
 * the computed style of the document, so that inline colours, colours of the editor and colours of nested elements
 * are combined the way the browser shows them.
 *
 * A finding is an object {rule, node, data}: the name of the rule, the element at the location and values for the
 * message (for example the contrast ratio).
 *
 * @module      tiny_ltqa11yhint/rules
 * @copyright   2026 Learnteq UG (haftungsbeschränkt)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {string[]} All rules in the order of the result list. */
export const RULES = ['imagealt', 'headings', 'contrast', 'mediacaptions', 'linktext', 'tableheaders'];

/** @type {number} Minimum contrast of normal text (WCAG 2.2, success criterion 1.4.3). */
export const MIN_CONTRAST = 4.5;

/** @type {number} Minimum contrast of large text. */
export const MIN_CONTRAST_LARGE = 3;

const MEDIA_FILE = /\.(mp4|m4v|webm|ogv|mov|mpe?g|avi|mkv|mp3|m4a|aac|oga|ogg|opus|wav|flac)$/i;
const IMAGE_FILE = /\.(jpe?g|png|gif|svg|webp|avif|bmp|tiff?)$/i;
const AUDIO_FILE = /\.(mp3|m4a|aac|oga|ogg|opus|wav|flac)$/i;

/**
 * Parse a colour in the forms that computed styles use: rgb(), rgba() with commas or spaces, hexadecimal and
 * "transparent". Other forms (for example oklch()) return null and are not checked.
 *
 * @param {string} value Colour.
 * @returns {{r: number, g: number, b: number, a: number}|null}
 */
export const parseColor = (value) => {
    if (typeof value !== 'string') {
        return null;
    }
    const text = value.trim().toLowerCase();
    if (text === 'transparent') {
        return {r: 0, g: 0, b: 0, a: 0};
    }
    const hex = text.match(/^#([0-9a-f]{3,8})$/);
    if (hex) {
        let digits = hex[1];
        if (digits.length === 3 || digits.length === 4) {
            digits = digits.split('').map((d) => d + d).join('');
        }
        if (digits.length !== 6 && digits.length !== 8) {
            return null;
        }
        return {
            r: parseInt(digits.slice(0, 2), 16),
            g: parseInt(digits.slice(2, 4), 16),
            b: parseInt(digits.slice(4, 6), 16),
            a: digits.length === 8 ? parseInt(digits.slice(6, 8), 16) / 255 : 1,
        };
    }
    const rgb = text.match(/^rgba?\(([^)]+)\)$/);
    if (!rgb) {
        return null;
    }
    const parts = rgb[1].split(/[\s,/]+/).filter((part) => part !== '');
    if (parts.length < 3) {
        return null;
    }
    const channel = (part) => (part.endsWith('%') ? parseFloat(part) * 2.55 : parseFloat(part));
    let alpha = 1;
    if (parts.length > 3) {
        alpha = parts[3].endsWith('%') ? parseFloat(parts[3]) / 100 : parseFloat(parts[3]);
    }
    const color = {r: channel(parts[0]), g: channel(parts[1]), b: channel(parts[2]), a: alpha};
    if ([color.r, color.g, color.b, color.a].some((n) => Number.isNaN(n))) {
        return null;
    }
    return color;
};

/**
 * Relative luminance of a colour (WCAG 2.2, definition "relative luminance").
 *
 * @param {{r: number, g: number, b: number}} color Colour with channels from 0 to 255.
 * @returns {number}
 */
export const relativeLuminance = (color) => {
    const linear = (channel) => {
        const c = channel / 255;
        return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    };
    return 0.2126 * linear(color.r) + 0.7152 * linear(color.g) + 0.0722 * linear(color.b);
};

/**
 * Contrast ratio of two opaque colours, from 1 to 21.
 *
 * @param {{r: number, g: number, b: number}} first Colour.
 * @param {{r: number, g: number, b: number}} second Colour.
 * @returns {number}
 */
export const contrastRatio = (first, second) => {
    const l1 = relativeLuminance(first);
    const l2 = relativeLuminance(second);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
};

/**
 * Put a colour with transparency on an opaque colour.
 *
 * @param {{r: number, g: number, b: number, a: number}} top Colour on top.
 * @param {{r: number, g: number, b: number}} bottom Opaque colour below.
 * @returns {{r: number, g: number, b: number, a: number}}
 */
export const blend = (top, bottom) => ({
    r: top.r * top.a + bottom.r * (1 - top.a),
    g: top.g * top.a + bottom.g * (1 - top.a),
    b: top.b * top.a + bottom.b * (1 - top.a),
    a: 1,
});

/**
 * Whether text counts as large text: at least 24 pixels (18 points), or 18.66 pixels (14 points) in bold.
 *
 * @param {number} fontSize Font size in pixels.
 * @param {number|string} fontWeight Font weight.
 * @returns {boolean}
 */
export const isLargeText = (fontSize, fontWeight) => {
    const weight = fontWeight === 'bold' || fontWeight === 'bolder' ? 700 : parseInt(fontWeight, 10) || 400;
    return fontSize >= 24 || (fontSize >= 18.66 && weight >= 700);
};

/**
 * Required contrast for a text and the ratio rounded down to two decimals, so that 4.499 never passes as 4.5.
 *
 * @param {{r: number, g: number, b: number, a: number}} foreground Text colour.
 * @param {{r: number, g: number, b: number}} background Opaque background.
 * @param {boolean} large Whether the text is large text.
 * @returns {{ratio: number, required: number, passes: boolean}}
 */
export const evaluateContrast = (foreground, background, large) => {
    const text = foreground.a < 1 ? blend(foreground, background) : foreground;
    const ratio = Math.floor(contrastRatio(text, background) * 100) / 100;
    const required = large ? MIN_CONTRAST_LARGE : MIN_CONTRAST;
    return {ratio, required, passes: ratio >= required};
};

/**
 * Whether an element has a text node with visible characters as a direct child.
 *
 * @param {Element} element Element.
 * @returns {boolean}
 */
const hasOwnText = (element) => {
    for (const child of element.childNodes) {
        if (child.nodeType === 3 && child.nodeValue.trim() !== '') {
            return true;
        }
    }
    return false;
};

/**
 * Whether an element marks itself as decorative or hidden from assistive technology.
 *
 * @param {Element} element Element.
 * @returns {boolean}
 */
const isPresentational = (element) => {
    const role = (element.getAttribute('role') || '').trim().toLowerCase();
    return role === 'presentation' || role === 'none' || element.getAttribute('aria-hidden') === 'true';
};

/**
 * Last part of a path or URL without query.
 *
 * @param {string} value Path or URL.
 * @returns {string}
 */
const basename = (value) => (value || '').split(/[?#]/)[0].split('/').pop();

/**
 * Images without alternative text, with an empty alternative text but without the marking "decorative", or with a
 * file name as alternative text. The image dialog of the core marks decorative images with role="presentation".
 *
 * @param {Element} root Element to check.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkImageAlt = (root) => {
    const findings = [];
    root.querySelectorAll('img').forEach((img) => {
        if (!img.hasAttribute('alt')) {
            findings.push({rule: 'imagealt', node: img, data: {variant: 'missing'}});
            return;
        }
        const alt = img.getAttribute('alt').trim();
        if (alt === '') {
            if (!isPresentational(img)) {
                findings.push({rule: 'imagealt', node: img, data: {variant: 'empty'}});
            }
            return;
        }
        const file = basename(img.getAttribute('src'));
        if ((IMAGE_FILE.test(alt) && !/\s/.test(alt)) || (file !== '' && alt === file)) {
            findings.push({rule: 'imagealt', node: img, data: {variant: 'filename'}});
        }
    });
    return findings;
};

/**
 * Headings that skip a level compared with the heading before, for example a level 4 after a level 2. The first
 * heading of a text is not checked, because the page around the editor already has headings.
 *
 * @param {Element} root Element to check.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkHeadings = (root) => {
    const findings = [];
    let previous = 0;
    root.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach((heading) => {
        const level = parseInt(heading.tagName.substring(1), 10);
        if (previous > 0 && level > previous + 1) {
            findings.push({rule: 'headings', node: heading, data: {level, previous}});
        }
        previous = level;
    });
    return findings;
};

/** @type {{r: number, g: number, b: number, a: number}} White, the light page background that content is written for. */
const WHITE = {r: 255, g: 255, b: 255, a: 1};

/**
 * Lay background layers on top of each other on an opaque base.
 *
 * @param {Array<{r: number, g: number, b: number, a: number}>} layers Layers from top to bottom.
 * @param {{r: number, g: number, b: number, a: number}} base Opaque base.
 * @returns {{r: number, g: number, b: number, a: number}}
 */
export const compose = (layers, base) => {
    let result = base;
    for (let i = layers.length - 1; i >= 0; i--) {
        result = blend(layers[i], result);
    }
    return result;
};

/**
 * Background of an element in two parts: the layers set by the content (the element and its ancestors inside the
 * root, from top to bottom), whether these layers are opaque, and the opaque background of the page around the
 * content (the root and its ancestors, laid on white). Returns null if a background image is involved, because its
 * colours are unknown.
 *
 * With a cache the result of every ancestor is kept for the duration of one check, so that each element is read
 * once, however deeply the content is nested.
 *
 * @param {Element} element Element.
 * @param {Element} root Root of the content, usually the body of the editor.
 * @param {function(Element): CSSStyleDeclaration} getStyle Computed style.
 * @param {{content: Map, page: Map}} [cache] Results by element, shared during one check.
 * @returns {{content: Array<object>, opaque: boolean, page: object}|null}
 */
export const backgroundLayers = (element, root, getStyle, cache) => {
    const contentCache = cache ? cache.content : new Map();
    const pageCache = cache ? cache.page : new Map();
    // Layers of an element and its ancestors up to the root or the first opaque background.
    const contentOf = (current) => {
        if (!current || current.nodeType !== 1 || current === root) {
            return {layers: [], opaque: false};
        }
        if (contentCache.has(current)) {
            return contentCache.get(current);
        }
        const style = getStyle(current);
        const color = (style.backgroundImage && style.backgroundImage !== 'none') ? null : parseColor(style.backgroundColor);
        let result = null;
        if (color !== null && color.a >= 1) {
            result = {layers: [color], opaque: true};
        } else if (color !== null) {
            const below = contentOf(current.parentElement);
            if (below !== null) {
                result = color.a > 0 ? {layers: [color, ...below.layers], opaque: below.opaque} : below;
            }
        }
        contentCache.set(current, result);
        return result;
    };
    // Opaque background of the page around the content: the root and its ancestors on white.
    const pageOf = () => {
        if (pageCache.has(root)) {
            return pageCache.get(root);
        }
        const layers = [];
        let page = WHITE;
        for (let current = root; current && current.nodeType === 1; current = current.parentElement) {
            const style = getStyle(current);
            const color = (style.backgroundImage && style.backgroundImage !== 'none') ? null : parseColor(style.backgroundColor);
            if (color === null) {
                page = null;
                break;
            }
            if (color.a > 0) {
                layers.push(color);
                if (color.a >= 1) {
                    break;
                }
            }
        }
        if (page !== null) {
            page = compose(layers, WHITE);
        }
        pageCache.set(root, page);
        return page;
    };
    const content = contentOf(element);
    if (content === null) {
        return null;
    }
    if (content.opaque) {
        return {content: content.layers, opaque: true, page: WHITE};
    }
    const page = pageOf();
    if (page === null) {
        return null;
    }
    return {content: content.layers, opaque: false, page};
};

/**
 * Whether the text colour of an element is set inline by the content: a style attribute with a colour on the element
 * or an ancestor inside the root, or the element font with the attribute color.
 *
 * @param {Element} element Element.
 * @param {Element} root Root of the content.
 * @returns {boolean}
 */
const hasInlineColor = (element, root) => {
    let current = element;
    while (current && current.nodeType === 1 && current !== root) {
        if ((current.style && current.style.color) || (current.tagName === 'FONT' && current.hasAttribute('color'))) {
            return true;
        }
        current = current.parentElement;
    }
    return false;
};

/**
 * Text with an inline text or background colour whose contrast is below 4.5:1, or 3:1 for large text. Only texts
 * inside elements with an inline colour (style attribute, the element font with the attribute color, or the attribute
 * bgcolor) are checked; the colours of the editor and the theme are the responsibility of the theme.
 *
 * The contrast is measured as the editor shows it. A text with its own colour but without its own background is also
 * measured on white, the light page that content is usually read on, so that the result in light mode does not
 * depend on the colour mode of the author; the lower ratio counts. Computed styles and the background of the page are
 * kept for the duration of one check, so that deeply nested content does not walk to the root for every text.
 *
 * @param {Element} root Element to check.
 * @param {function(Element): CSSStyleDeclaration} [getStyle] Computed style, from the document of the root by default.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkContrast = (root, getStyle) => {
    const view = root.ownerDocument && root.ownerDocument.defaultView;
    const computed = getStyle || ((element) => view.getComputedStyle(element));
    // Each element is asked for its style once per check; ancestors are shared by many texts.
    const styles = new Map();
    const styleOf = (element) => {
        let style = styles.get(element);
        if (style === undefined) {
            style = computed(element);
            styles.set(element, style);
        }
        return style;
    };
    const cache = {content: new Map(), page: new Map()};
    const findings = [];
    const seen = new Set();
    const coloured = root.querySelectorAll('[style*="color"], [style*="background"], font[color], [bgcolor]');
    coloured.forEach((start) => {
        const candidates = [start, ...start.querySelectorAll('*')];
        candidates.forEach((element) => {
            if (seen.has(element) || !hasOwnText(element)) {
                return;
            }
            seen.add(element);
            const style = styleOf(element);
            if (style.display === 'none' || style.visibility === 'hidden') {
                return;
            }
            const foreground = parseColor(style.color);
            const layers = backgroundLayers(element, root, styleOf, cache);
            if (!foreground || !layers) {
                return;
            }
            const large = isLargeText(parseFloat(style.fontSize) || 16, style.fontWeight);
            let result = evaluateContrast(foreground, compose(layers.content, layers.page), large);
            if (!layers.opaque && hasInlineColor(element, root)) {
                const light = evaluateContrast(foreground, compose(layers.content, WHITE), large);
                if (light.ratio < result.ratio) {
                    result = light;
                }
            }
            if (!result.passes) {
                findings.push({rule: 'contrast', node: element, data: {ratio: result.ratio, required: result.required}});
            }
        });
    });
    return findings;
};

/**
 * Whether a track element provides captions or subtitles. A track without the attribute kind is a subtitle track.
 *
 * @param {Element} track Track element.
 * @returns {boolean}
 */
const isCaptionTrack = (track) => {
    const kind = (track.getAttribute('kind') || 'subtitles').trim().toLowerCase();
    return (kind === 'captions' || kind === 'subtitles') && (track.getAttribute('src') || '').trim() !== '';
};

/**
 * Video and audio elements without a caption or subtitle track, as inserted by the media dialog of the core, and
 * links to media files, which the media filters of the core show as a player without captions.
 *
 * @param {Element} root Element to check.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkMediaCaptions = (root) => {
    const findings = [];
    root.querySelectorAll('video, audio').forEach((media) => {
        if (![...media.querySelectorAll('track')].some(isCaptionTrack)) {
            findings.push({rule: 'mediacaptions', node: media, data: {variant: media.tagName.toLowerCase()}});
        }
    });
    root.querySelectorAll('a[href]').forEach((link) => {
        if (link.closest('video, audio')) {
            return;
        }
        const file = basename(link.getAttribute('href'));
        if (MEDIA_FILE.test(file)) {
            findings.push({
                rule: 'mediacaptions',
                node: link,
                data: {variant: 'link', audio: AUDIO_FILE.test(file)},
            });
        }
    });
    return findings;
};

/**
 * Text of a subtree as a screen reader announces it, simplified: text nodes, alternative texts of images, aria-label
 * of images (role img, svg) and the title of svg graphics. Subtrees with aria-hidden="true" are skipped.
 *
 * @param {Node} node Node.
 * @returns {string}
 */
const accessibleText = (node) => {
    if (node.nodeType === 3) {
        return node.nodeValue;
    }
    if (node.nodeType !== 1 || node.getAttribute('aria-hidden') === 'true') {
        return '';
    }
    const tag = node.tagName.toLowerCase();
    const role = (node.getAttribute('role') || '').trim().toLowerCase();
    const label = (node.getAttribute('aria-label') || '').trim();
    if (tag === 'img') {
        return ' ' + (node.getAttribute('alt') || label) + ' ';
    }
    if (tag === 'svg' || role === 'img') {
        if (label !== '') {
            return ' ' + label + ' ';
        }
        if (tag === 'svg') {
            const title = [...node.children].find((child) => child.tagName.toLowerCase() === 'title');
            return title ? ' ' + title.textContent + ' ' : '';
        }
    }
    return [...node.childNodes].map(accessibleText).join('');
};

/**
 * Accessible name of a link, simplified: aria-label, the texts of aria-labelledby, the announced text of the content
 * (without parts hidden with aria-hidden, with alternative texts and labels of images and svg graphics) and the
 * title.
 *
 * @param {Element} link Link.
 * @returns {string}
 */
export const linkName = (link) => {
    const label = (link.getAttribute('aria-label') || '').trim();
    if (label !== '') {
        return label;
    }
    const labelledby = (link.getAttribute('aria-labelledby') || '').trim();
    if (labelledby !== '') {
        const text = labelledby.split(/\s+/)
            .map((id) => link.ownerDocument.getElementById(id))
            .filter((element) => element !== null)
            .map((element) => element.textContent.trim())
            .join(' ')
            .trim();
        if (text !== '') {
            return text;
        }
    }
    const text = [...link.childNodes].map(accessibleText).join('').replace(/\s+/g, ' ').trim();
    if (text !== '') {
        return text;
    }
    return (link.getAttribute('title') || '').trim();
};

/**
 * Links without a recognisable text. Anchors without href are not links and are skipped.
 *
 * @param {Element} root Element to check.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkLinkText = (root) => {
    const findings = [];
    root.querySelectorAll('a[href]').forEach((link) => {
        if (linkName(link) === '') {
            findings.push({rule: 'linktext', node: link, data: {}});
        }
    });
    return findings;
};

/**
 * Data tables without any header cell. Tables marked as layout tables (role presentation or none) are skipped.
 *
 * @param {Element} root Element to check.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkTableHeaders = (root) => {
    const findings = [];
    root.querySelectorAll('table').forEach((table) => {
        if (isPresentational(table)) {
            return;
        }
        const own = [...table.querySelectorAll('th, [role="columnheader"], [role="rowheader"]')]
            .some((cell) => cell.closest('table') === table);
        if (!own) {
            findings.push({rule: 'tableheaders', node: table, data: {}});
        }
    });
    return findings;
};

const CHECKS = {
    imagealt: checkImageAlt,
    headings: checkHeadings,
    contrast: checkContrast,
    mediacaptions: checkMediaCaptions,
    linktext: checkLinkText,
    tableheaders: checkTableHeaders,
};

/**
 * Run the active rules on an element and return all findings in the order of the document.
 *
 * @param {Element} root Element to check, usually the body of the editor.
 * @param {object} [options] Options.
 * @param {string[]} [options.rules] Active rules, all by default.
 * @param {function(Element): CSSStyleDeclaration} [options.getStyle] Computed style for the contrast rule.
 * @param {function(Element): boolean} [options.ignore] Elements to skip, for example internal elements of the editor.
 * @returns {Array<{rule: string, node: Element, data: object}>}
 */
export const checkContent = (root, options = {}) => {
    const active = (options.rules || RULES).filter((rule) => CHECKS[rule] !== undefined);
    let findings = [];
    active.forEach((rule) => {
        const result = rule === 'contrast' ? CHECKS[rule](root, options.getStyle) : CHECKS[rule](root);
        findings = findings.concat(result);
    });
    if (options.ignore) {
        findings = findings.filter((finding) => !options.ignore(finding.node));
    }
    const order = new Map();
    if (findings.length > 1) {
        let index = 0;
        const walker = root.ownerDocument.createTreeWalker(root, 1);
        let node = walker.nextNode();
        while (node) {
            order.set(node, index++);
            node = walker.nextNode();
        }
        findings.sort((a, b) => (order.get(a.node) - order.get(b.node)) || (RULES.indexOf(a.rule) - RULES.indexOf(b.rule)));
    }
    return findings;
};
