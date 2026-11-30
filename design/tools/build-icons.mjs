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
//    den Symbolen, die die Datei über <use href="#i-..."> nutzt oder die ihre Skripte zur Laufzeit einsetzen. Eingebettet, weil externe
//    <use>-Verweise bei file:// nicht laden; im Theme liefert der Kern das Icon-System.

import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { ICONS } from './lib/icons.mjs';

const root = new URL('../', import.meta.url).pathname;
const src = root + 'assets/icons/';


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
  // Statisch referenzierte Icons plus Icons, die geladene Skripte zur Laufzeit einsetzen
  // (Toast, neu eingefügte Blöcke): Icon-Namen als Zeichenketten in den Skripten bzw. in data-*-icon
  const dynamic = [...html.matchAll(/<script[^>]*src="\.\.\/(js\/[^"]+)"/g)].flatMap((m) => [...readFileSync(root + m[1], 'utf8').matchAll(/'([a-z0-9-]+)'/g)].map((x) => x[1]))
    .concat([...html.matchAll(/data-[a-z-]*icon="([a-z0-9-]+)"/g)].map((m) => m[1]))
    .filter((k) => ICONS[k]);
  const used = [...new Set([...html.matchAll(/href="#i-([a-z0-9-]+)"/g)].map((m) => m[1]).concat(dynamic))].sort();
  const missing = used.filter((u) => !ICONS[u]);
  if (missing.length) { console.error(`${f}: unbekannte Icons ${missing.join(', ')}`); process.exitCode = 1; continue; }
  const sprite = `<svg class="ltq-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">${LICENSE}${used.map(symbol).join('')}</svg>`;
  const out = html.replace(/<!-- ltq-sprite:start -->[\s\S]*?<!-- ltq-sprite:end -->/, `<!-- ltq-sprite:start -->\n${sprite}\n<!-- ltq-sprite:end -->`);
  if (out !== html) { writeFileSync(screens + f, out); n++; }
}
console.log(`Sprite: ${Object.keys(ICONS).length} Symbole; eingebettet in ${n} Screen(s).`);
