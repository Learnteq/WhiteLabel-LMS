// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
// Kopiert Schriften (OFL-1.1) und die referenzierten Font-Awesome-Free-Icons (CC-BY-4.0) lokal nach assets/.
import { cpSync, mkdirSync, readdirSync } from 'node:fs';
import { ICONS } from './lib/icons.mjs';
const nm = new URL('../node_modules/', import.meta.url).pathname;
const out = new URL('../assets/', import.meta.url).pathname;
mkdirSync(out + 'fonts', { recursive: true });
for (const f of readdirSync(nm + '@fontsource-variable/inter/files')) {
  if (/latin(-ext)?-wght-normal\.woff2$/.test(f)) cpSync(nm + '@fontsource-variable/inter/files/' + f, out + 'fonts/' + f);
}
for (const f of readdirSync(nm + '@fontsource/atkinson-hyperlegible/files')) {
  if (/latin-(400|700)-normal\.woff2$/.test(f)) cpSync(nm + '@fontsource/atkinson-hyperlegible/files/' + f, out + 'fonts/' + f);
}
// Nur referenzierte Icons (tools/lib/icons.mjs), nicht den ganzen Satz
for (const set of ['solid', 'regular']) mkdirSync(out + 'icons/' + set, { recursive: true });
for (const [set, name] of Object.values(ICONS)) cpSync(`${nm}@fortawesome/fontawesome-free/svgs/${set}/${name}.svg`, `${out}icons/${set}/${name}.svg`);
cpSync(nm + '@fontsource-variable/inter/LICENSE', out + 'fonts/LICENSE-Inter-OFL.txt');
cpSync(nm + '@fontsource/atkinson-hyperlegible/LICENSE', out + 'fonts/LICENSE-AtkinsonHyperlegible-OFL.txt');
cpSync(nm + '@fortawesome/fontawesome-free/LICENSE.txt', out + 'icons/LICENSE-FontAwesome-Free.txt');
console.log('assets ok');
