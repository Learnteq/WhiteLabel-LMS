// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Misst CSS, JavaScript, Schriften und Icons gegen die Budgets aus Phase 5, Abschnitt 8 (US-E12-009).
//   node tools/budget.mjs
// Schreibt die Tabelle in docs/phase-6/01-design-system.md (Marker "budgets") und endet bei
// Überschreitung mit Exit-Code 1.

import { readFileSync, writeFileSync, existsSync, readdirSync } from 'node:fs';
import { gzipSync, brotliCompressSync } from 'node:zlib';

const root = new URL('../', import.meta.url).pathname;
const doc = new URL('../../docs/phase-6/01-design-system.md', import.meta.url).pathname;
const kb = (n) => (n / 1024).toFixed(1).replace('.', ',');
const size = (files, mode) => files.reduce((sum, f) => {
  const buf = readFileSync(root + f);
  return sum + (mode === 'gzip' ? gzipSync(buf, { level: 9 }).length : mode === 'br' ? brotliCompressSync(buf).length : buf.length);
}, 0);

const brands = readdirSync(root + 'css').filter((f) => f.startsWith('brand-')).map((f) => `css/${f}`);
const ROWS = [
  { name: 'Theme-CSS: tokens.css, base.css, components.css', files: ['css/tokens.css', 'css/base.css', 'css/components.css'], mode: 'gzip', budget: 60 * 1024, ref: 'US-E12-009 AK1' },
  { name: 'davon tokens.css', files: ['css/tokens.css'], mode: 'gzip', budget: null, ref: '' },
  { name: 'davon components.css', files: ['css/components.css'], mode: 'gzip', budget: null, ref: '' },
  ...brands.map((b) => ({ name: `Mandanten-Layer ${b.replace('css/', '')}`, files: [b], mode: 'gzip', budget: 4 * 1024, ref: 'Phase 5, 4.4' })),
  { name: 'Theme-JavaScript initial: theme-init, theme-toggle, ui', files: ['js/theme-init.mjs', 'js/theme-toggle.mjs', 'js/ui.mjs'], mode: 'gzip', budget: 40 * 1024, ref: 'US-E12-009 AK1' },
  { name: 'Farbmodus-Startskript theme-init.mjs', files: ['js/theme-init.mjs'], mode: 'gzip', budget: 1024, ref: 'US-E12-003 AK1' },
  { name: 'Inter Variable latin (alle Stärken, ersetzt 4 Schnitte)', files: ['assets/fonts/inter-latin-wght-normal.woff2'], mode: 'raw', budget: 120 * 1024, ref: 'US-E12-009 AK4 (gesamt)' },
  { name: 'Inter Variable latin-ext (lädt nur bei Bedarf über unicode-range)', files: ['assets/fonts/inter-latin-ext-wght-normal.woff2'], mode: 'raw', budget: null, ref: '' },
  { name: 'Atkinson Hyperlegible 400 und 700 (nur bei Leseschrift)', files: ['assets/fonts/atkinson-hyperlegible-latin-400-normal.woff2', 'assets/fonts/atkinson-hyperlegible-latin-700-normal.woff2'], mode: 'raw', budget: 60 * 1024, ref: 'je Schnitt ≤ 30 KB' },
  { name: `Icon-Sprite Prototyp (${(readFileSync(root + 'assets/icons/sprite.svg', 'utf8').match(/<symbol /g) ?? []).length} Symbole)`, files: ['assets/icons/sprite.svg'], mode: 'gzip', budget: null, ref: 'im Theme Kern-Icon-System' },
  { name: 'Galerie-CSS docs.css (nicht im Theme)', files: ['css/docs.css'], mode: 'gzip', budget: null, ref: '' },
  { name: 'Galerie-JavaScript gallery.mjs (nicht im Theme)', files: ['js/gallery.mjs'], mode: 'gzip', budget: null, ref: '' },
];

let fail = false;
let md = '| Asset | roh | gzip | Brotli | Budget | Ergebnis |\n|---|---|---|---|---|---|\n';
for (const r of ROWS) {
  if (!r.files.every((f) => existsSync(root + f))) continue;
  const raw = size(r.files, 'raw');
  const gz = size(r.files, 'gzip');
  const br = size(r.files, 'br');
  const measured = r.mode === 'raw' ? raw : gz;
  const ok = r.budget === null || measured <= r.budget;
  if (!ok) fail = true;
  const budget = r.budget === null ? 'n/a' : `≤ ${kb(r.budget)} KB ${r.mode === 'raw' ? 'Datei' : 'gzip'}${r.ref ? ` (${r.ref})` : ''}`;
  md += `| ${r.name} | ${kb(raw)} KB | ${r.mode === 'raw' ? 'n/a' : `${kb(gz)} KB`} | ${r.mode === 'raw' ? 'n/a' : `${kb(br)} KB`} | ${budget} | ${r.budget === null ? 'gemessen' : ok ? 'eingehalten' : '**überschritten**'} |\n`;
  console.log(`${r.name.padEnd(66)} roh ${kb(raw).padStart(6)} KB  gzip ${kb(gz).padStart(6)} KB  ${ok ? '' : 'ÜBERSCHRITTEN'}`);
}

/* Einzeldateien css/*.css und js/*.mjs sowie Seitensummen je Screen (alle geladenen Dateien, Prototyp) */
md += '\n| Datei | roh | gzip |\n|---|---|---|\n';
for (const f of [...readdirSync(root + 'css').filter((x) => x.endsWith('.css')).map((x) => `css/${x}`), ...readdirSync(root + 'js').filter((x) => x.endsWith('.mjs')).map((x) => `js/${x}`)]) {
  md += `| \`${f}\` | ${kb(size([f], 'raw'))} KB | ${kb(size([f], 'gzip'))} KB |\n`;
}
md += '\n| Screen | CSS gzip (alle Stylesheets) | JavaScript gzip (alle Skripte) | davon Theme-JavaScript |\n|---|---|---|---|\n';
const THEME_JS = ['js/theme-init.mjs', 'js/theme-toggle.mjs', 'js/ui.mjs'];
for (const sname of readdirSync(root + 'screens').filter((x) => x.endsWith('.html')).sort()) {
  const html = readFileSync(root + 'screens/' + sname, 'utf8');
  const css = [...html.matchAll(/<link rel="stylesheet" href="\.\.\/([^"]+)"/g)].map((m) => m[1]);
  const js = [...html.matchAll(/<script[^>]*src="\.\.\/([^"]+)"/g)].map((m) => m[1]);
  md += `| ${sname} | ${kb(size(css, 'gzip'))} KB | ${kb(size(js, 'gzip'))} KB | ${kb(size(js.filter((f) => THEME_JS.includes(f)), 'gzip'))} KB |\n`;
}

if (existsSync(doc)) {
  const text = readFileSync(doc, 'utf8');
  writeFileSync(doc, text.replace(/(<!-- budgets:start -->)[\s\S]*?(<!-- budgets:end -->)/, `$1\n${md}\n$2`));
}
if (fail) { console.error('Budget überschritten.'); process.exit(1); }
console.log('Alle Budgets eingehalten.');
