// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Qualitätsprüfung der Screens:
//   node tools/qa.mjs [screen-dateiname ...] [--no-shots]
//
// Für jeden Screen unter screens/ und jede Kombination aus Farbmodus (Hell, Dunkel, Hochkontrast),
// Richtung (LTR, RTL) und Viewport (1280 px, 360 px):
//   - axe-core mit WCAG 2.0, 2.1 und 2.2 A und AA
//   - Auslieferung mit strenger CSP (nur 'self', keine Inline-Skripte, keine Inline-Styles)
//   - keine Anfragen an fremde Hosts, keine Konsolenfehler, keine CSP-Verstöße
//   - kein horizontales Scrollen bei 360 px (Reflow, WCAG 1.4.10)
//   - Screenshots nach screenshots/
// Zusätzlich statisch: verbotene Zeichen (Gedankenstriche) in eigenen Dateien.

import { createServer } from 'node:http';
import { readFileSync, readdirSync, existsSync, mkdirSync, statSync } from 'node:fs';
import { extname, join } from 'node:path';
import { createRequire } from 'node:module';
import { execSync } from 'node:child_process';

const root = new URL('../', import.meta.url).pathname;
const args = process.argv.slice(2);
const NO_SHOTS = args.includes('--no-shots');
const only = args.filter((a) => !a.startsWith('--'));

async function loadPlaywright() {
  try { return await import('playwright'); } catch { /* global installiert */ }
  const req = createRequire(join(execSync('npm root -g').toString().trim(), 'noop.js'));
  return req('playwright');
}

const CSP = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'";
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.mjs': 'text/javascript', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.woff2': 'font/woff2', '.json': 'application/json', '.png': 'image/png' };

const server = createServer((req, res) => {
  const path = decodeURIComponent(new URL(req.url, 'http://x').pathname);
  const file = join(root, path);
  if (!file.startsWith(root) || !existsSync(file) || statSync(file).isDirectory()) { res.writeHead(404); res.end(); return; }
  // Vorschauseiten (*-vorschau.html) bettet der Builder als iframe derselben Herkunft ein (ADR-0015, Entscheidung 7)
  const csp = path.endsWith('-vorschau.html') ? CSP.replace("frame-ancestors 'none'", "frame-ancestors 'self'") : CSP;
  res.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream', 'Content-Security-Policy': csp, 'X-Content-Type-Options': 'nosniff' });
  res.end(readFileSync(file));
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const base = `http://127.0.0.1:${server.address().port}`;

/* Statische Prüfung: keine Gedankenstriche in eigenen Dateien */
const problems = [];
const own = ['tokens', 'tools', 'css', 'js', 'screens'].flatMap((d) => existsSync(root + d) ? readdirSync(root + d, { recursive: true }).map((f) => `${d}/${f}`) : [])
  .filter((f) => /\.(json|mjs|css|html|md)$/.test(f));
for (const f of [...own, 'README.md'].filter((f) => existsSync(root + f))) {
  const text = readFileSync(root + f, 'utf8');
  if (/[\u2013\u2014]/.test(text)) problems.push(`${f}: enthält einen Gedankenstrich`);
}

const { chromium } = await loadPlaywright();
const browser = await chromium.launch(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : { channel: 'chrome' }).catch(() => chromium.launch());
const axeSource = readFileSync(root + 'node_modules/axe-core/axe.min.js', 'utf8');

const screens = readdirSync(root + 'screens').filter((f) => f.endsWith('.html') && (!only.length || only.includes(f)));
const MODES = ['light', 'dark', 'high-contrast'];
const VIEWPORTS = [{ name: 'desktop', width: 1280, height: 900 }, { name: 'mobil', width: 360, height: 780 }];
if (!NO_SHOTS) mkdirSync(root + 'screenshots', { recursive: true });

let runs = 0;
for (const screen of screens) {
  for (const vp of VIEWPORTS) {
    for (const mode of MODES) {
      for (const dir of ['ltr', 'rtl']) {
        if (vp.name === 'mobil' && dir === 'rtl' && mode !== 'light') continue;
        const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height }, reducedMotion: 'reduce' });
        const page = await ctx.newPage();
        const label = `${screen} [${vp.name}, ${mode}, ${dir}]`;
        page.on('console', (m) => { if (m.type() === 'error') problems.push(`${label}: Konsole: ${m.text()}`); });
        page.on('pageerror', (e) => problems.push(`${label}: Skriptfehler: ${e.message}`));
        page.on('request', (r) => { if (!r.url().startsWith(base) && !r.url().startsWith('data:')) problems.push(`${label}: fremde Anfrage ${r.url()}`); });
        await page.addInitScript((m) => { try { localStorage.setItem('ltq-colourmode', m); } catch { /* leer */ } }, mode);
        await page.goto(`${base}/screens/${screen}`, { waitUntil: 'networkidle' });
        await page.evaluate((d) => { document.documentElement.dir = d; }, dir);
        await page.evaluate(() => document.fonts.ready);
        const theme = await page.evaluate(() => document.documentElement.dataset.theme);
        if (theme !== mode) problems.push(`${label}: Farbmodus nicht gesetzt (${theme})`);
        if (vp.name === 'mobil') {
          const { overflow, culprits } = await page.evaluate(() => {
            const W = document.documentElement.clientWidth;
            const scrollers = (el) => { for (let p = el.parentElement; p; p = p.parentElement) { const o = getComputedStyle(p).overflowX; if (o === 'auto' || o === 'scroll' || o === 'hidden' || o === 'clip') return true; } return false; };
            const culprits = [...document.querySelectorAll('body *')].filter((el) => { const r = el.getBoundingClientRect(); return r.width > 0 && (r.right > W + 1 || r.left < -1) && !scrollers(el); })
              .slice(0, 5).map((el) => `${el.tagName.toLowerCase()}.${String(el.className?.baseVal ?? el.className).split(' ')[0]}`);
            return { overflow: document.documentElement.scrollWidth - W, culprits };
          });
          if (overflow > 1) problems.push(`${label}: horizontales Scrollen ${overflow} px (Reflow) durch ${culprits.join(', ')}`);
        }
        // CSP verbietet Inline-Skripte; axe wird über das Prüfprotokoll eingespielt, nicht als Script-Tag
        await page.evaluate(axeSource);
        const result = await page.evaluate(async () => {
          const r = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }, resultTypes: ['violations'] });
          return r.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.slice(0, 5).map((n) => `${n.target.join(' ')} ${n.failureSummary?.split('\n')[1] ?? ''}`) }));
        });
        for (const v of result) problems.push(`${label}: axe ${v.id} (${v.impact}) ${v.help}\n      ${v.nodes.join('\n      ')}`);
        if (!NO_SHOTS && (dir === 'ltr' || (vp.name === 'desktop' && mode === 'light'))) {
          await page.screenshot({ path: `${root}screenshots/${screen.replace('.html', '')}-${vp.name}-${mode}-${dir}.png`, fullPage: true });
        }
        runs++;
        await ctx.close();
      }
    }
  }
}

await browser.close();
server.close();
if (problems.length) {
  console.error(`QA: ${problems.length} Befund(e) in ${runs} Läufen`);
  for (const p of problems) console.error('  ' + p);
  process.exit(1);
}
console.log(`QA: ${screens.length} Screen(s), ${runs} Läufe, 0 axe-Verstöße, keine fremden Anfragen, keine CSP-Verstöße.`);
