// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Icon-Sprite aus Font Awesome Free 6.7.2 (Icons CC BY 4.0), demselben Satz wie im Moodle-Kern.
//
//   node tools/build-icons.mjs
//
// 1. Schreibt assets/icons/sprite.svg mit allen Symbolen der Liste unten (fill="currentColor").
// 2. Ersetzt in jeder Datei unter screens/ den Bereich zwischen
//    <!-- ltq-sprite:start --> und <!-- ltq-sprite:end --> durch ein eingebettetes Sprite mit genau
//    den Symbolen, die die Datei über <use href="#i-..."> nutzt. Eingebettet, weil externe
//    <use>-Verweise bei file:// nicht laden; im Theme liefert der Kern das Icon-System.

import { readFileSync, writeFileSync, readdirSync } from 'node:fs';

const root = new URL('../', import.meta.url).pathname;
const src = root + 'assets/icons/';

/* Name im Sprite: [Satz, Font-Awesome-Name]. "solid" für Aktionen, "regular" für ruhige Statusanzeigen. */
export const ICONS = {
  house: ['solid', 'house'], 'book-open': ['solid', 'book-open'], 'graduation-cap': ['solid', 'graduation-cap'],
  calendar: ['regular', 'calendar'], 'calendar-days': ['regular', 'calendar-days'], bell: ['regular', 'bell'],
  envelope: ['regular', 'envelope'], search: ['solid', 'magnifying-glass'], user: ['regular', 'user'],
  'circle-user': ['regular', 'circle-user'], gear: ['solid', 'gear'], logout: ['solid', 'right-from-bracket'],
  sun: ['regular', 'sun'], moon: ['regular', 'moon'], 'half-stroke': ['solid', 'circle-half-stroke'],
  'chevron-down': ['solid', 'chevron-down'], 'chevron-right': ['solid', 'chevron-right'], 'chevron-left': ['solid', 'chevron-left'],
  'chevron-up': ['solid', 'chevron-up'], 'arrow-right': ['solid', 'arrow-right'], 'arrow-left': ['solid', 'arrow-left'],
  xmark: ['solid', 'xmark'], check: ['solid', 'check'], 'circle-check': ['solid', 'circle-check'],
  'circle-check-r': ['regular', 'circle-check'], 'circle-exclamation': ['solid', 'circle-exclamation'],
  'triangle-exclamation': ['solid', 'triangle-exclamation'], 'circle-info': ['solid', 'circle-info'],
  'circle-xmark': ['solid', 'circle-xmark'], plus: ['solid', 'plus'], pen: ['solid', 'pen'], trash: ['solid', 'trash'],
  ellipsis: ['solid', 'ellipsis'], 'ellipsis-vertical': ['solid', 'ellipsis-vertical'], bars: ['solid', 'bars'],
  filter: ['solid', 'filter'], sort: ['solid', 'sort'], download: ['solid', 'download'], upload: ['solid', 'upload'],
  'file-lines': ['regular', 'file-lines'], 'clipboard-check': ['solid', 'clipboard-check'], 'list-check': ['solid', 'list-check'],
  folder: ['regular', 'folder'], lock: ['solid', 'lock'], play: ['solid', 'play'], clock: ['regular', 'clock'],
  award: ['solid', 'award'], 'chart-simple': ['solid', 'chart-simple'], users: ['solid', 'users'], comment: ['regular', 'comment'],
  star: ['regular', 'star'], bookmark: ['regular', 'bookmark'], eye: ['regular', 'eye'], link: ['solid', 'link'],
  external: ['solid', 'arrow-up-right-from-square'], 'circle-question': ['regular', 'circle-question'], inbox: ['solid', 'inbox'],
  'universal-access': ['solid', 'universal-access'], 'circle-play': ['regular', 'circle-play'], grip: ['solid', 'grip-vertical'],
  'layer-group': ['solid', 'layer-group'], compass: ['regular', 'compass'], 'circle-dot': ['regular', 'circle-dot'],
  font: ['solid', 'font'], desktop: ['solid', 'desktop'], certificate: ['solid', 'certificate'], flag: ['regular', 'flag'],
  paperclip: ['solid', 'paperclip'], bolt: ['solid', 'bolt'], copy: ['regular', 'copy'], circle: ['regular', 'circle'],
  /* Lehren und Builder (Kurseditor, Bewertung, Builder) */
  'rotate-left': ['solid', 'rotate-left'], 'rotate-right': ['solid', 'rotate-right'], image: ['regular', 'image'],
  heading: ['solid', 'heading'], 'align-left': ['solid', 'align-left'], 'table-columns': ['solid', 'table-columns'],
  'table-cells-large': ['solid', 'table-cells-large'], bullhorn: ['solid', 'bullhorn'], 'quote-left': ['solid', 'quote-left'],
  building: ['regular', 'building'], 'address-card': ['regular', 'address-card'], video: ['solid', 'video'],
  'eye-slash': ['regular', 'eye-slash'], history: ['solid', 'clock-rotate-left'], 'arrow-up': ['solid', 'arrow-up'],
  'arrow-down': ['solid', 'arrow-down'], 'zoom-in': ['solid', 'magnifying-glass-plus'], 'zoom-out': ['solid', 'magnifying-glass-minus'],
  newspaper: ['regular', 'newspaper'], keyboard: ['regular', 'keyboard'], clone: ['regular', 'clone'],
  'square-check': ['regular', 'square-check'], 'paper-plane': ['regular', 'paper-plane'],
  /* Verwalten (Steuerkonsole, Setup-Assistent) */
  sliders: ['solid', 'sliders'], shield: ['solid', 'shield-halved'], key: ['solid', 'key'], globe: ['solid', 'globe'],
  language: ['solid', 'language'], server: ['solid', 'server'], database: ['solid', 'database'], sitemap: ['solid', 'sitemap'],
  palette: ['solid', 'palette'], rocket: ['solid', 'rocket'], 'turn-down': ['solid', 'arrow-turn-down'],
  'file-export': ['solid', 'file-export'], 'file-import': ['solid', 'file-import'], 'building-columns': ['solid', 'building-columns'],
  'user-shield': ['solid', 'user-shield'], microchip: ['solid', 'microchip'], gauge: ['solid', 'gauge-high'],
  'puzzle-piece': ['solid', 'puzzle-piece'], 'earth-europe': ['solid', 'earth-europe'], scale: ['solid', 'scale-balanced'],
  coins: ['solid', 'coins'], briefcase: ['solid', 'briefcase'], 'power-off': ['solid', 'power-off'], 'chart-line': ['solid', 'chart-line'],
  rotate: ['solid', 'rotate'], 'id-card': ['solid', 'id-card'], 'toggle-on': ['solid', 'toggle-on'],
};

function symbol(id) {
  const [set, name] = ICONS[id];
  const svg = readFileSync(`${src}${set}/${name}.svg`, 'utf8');
  const viewBox = svg.match(/viewBox="([^"]+)"/)[1];
  const paths = [...svg.matchAll(/<path d="([^"]+)"\s*\/>/g)].map((m) => `<path d="${m[1]}"/>`).join('');
  return `<symbol id="i-${id}" viewBox="${viewBox}" fill="currentColor">${paths}</symbol>`;
}

const LICENSE = '<!-- Font Awesome Free 6.7.2 by @fontawesome, https://fontawesome.com, License https://fontawesome.com/license/free (Icons: CC BY 4.0), Copyright 2024 Fonticons, Inc. -->';

const all = Object.keys(ICONS).map(symbol).join('\n');
writeFileSync(src + 'sprite.svg', `<svg xmlns="http://www.w3.org/2000/svg">\n${LICENSE}\n${all}\n</svg>\n`);

const screens = root + 'screens/';
let n = 0;
for (const f of readdirSync(screens).filter((x) => x.endsWith('.html'))) {
  const html = readFileSync(screens + f, 'utf8');
  if (!html.includes('<!-- ltq-sprite:start -->')) continue;
  const used = [...new Set([...html.matchAll(/href="#i-([a-z0-9-]+)"/g)].map((m) => m[1]))].sort();
  const missing = used.filter((u) => !ICONS[u]);
  if (missing.length) { console.error(`${f}: unbekannte Icons ${missing.join(', ')}`); process.exitCode = 1; continue; }
  const sprite = `<svg class="ltq-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">${LICENSE}${used.map(symbol).join('')}</svg>`;
  const out = html.replace(/<!-- ltq-sprite:start -->[\s\S]*?<!-- ltq-sprite:end -->/, `<!-- ltq-sprite:start -->\n${sprite}\n<!-- ltq-sprite:end -->`);
  if (out !== html) { writeFileSync(screens + f, out); n++; }
}
console.log(`Sprite: ${Object.keys(ICONS).length} Symbole; eingebettet in ${n} Screen(s).`);
