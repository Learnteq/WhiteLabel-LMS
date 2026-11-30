// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Qualitätsprüfung der Screens, geöffnet direkt über file:// (ohne Webserver):
//   node tools/qa.mjs [screen.html ...] [--no-shots] [--runde=N]
//
// Matrix
//   Screens      alle Dateien in screens/*.html; Screens mit "mobile" im Namen nur bei 360 px
//   Farbmodus    Hell, Dunkel, Hochkontrast (gesetzt über den gespeicherten Farbmodus wie im Produkt)
//   Richtung     LTR für alle, zusätzlich RTL für 02 und 03
//   Viewport     1280 x 800 und 360 x 800
// Prüfungen je Lauf
//   axe          axe-core aus node_modules, Tags wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa
//   Reflow       kein horizontales Scrollen bei 320 px Breite (WCAG 1.4.10)
//   Tastatur     Tab durch die ganze Seite: jeder fokussierte Knoten zeigt einen Fokusindikator
//                (outline oder box-shadow), ist sichtbar und nicht von anderen Ebenen verdeckt
//                (WCAG 2.4.7, 2.4.11)
//   Icons        jeder <use>-Verweis zeigt auf ein Symbol im eingebetteten Sprite
//   Konsole      keine Fehler, keine Skriptfehler, keine CSP-Verletzungen
//   Netzwerk     keine Anfragen außerhalb von file://
// Statisch je Screen
//   CSP          keine Inline-Skripte (script ohne src, on*-Attribute, javascript:-Adressen),
//                keine style-Attribute und style-Elemente, Content-Security-Policy als meta vorhanden
//   Zeichen      keine Gedankenstriche in eigenen Dateien
// Ergebnis
//   screenshots/<screen>-<modus>-<viewport>.png (Hell und Dunkel, Desktop bzw. bei Mobile-Screens 360 px)
//   screenshots/qa-ergebnis.json
// Exit-Code 1, sobald ein Befund vorliegt.

import { readFileSync, readdirSync, existsSync, mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');

const root = new URL('../', import.meta.url).pathname;
const args = process.argv.slice(2);
const NO_SHOTS = args.includes('--no-shots');
const ROUND = Number(args.find((a) => a.startsWith('--runde='))?.split('=')[1] ?? 0) || null;
const only = args.filter((a) => !a.startsWith('--'));

const AXE_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const MODES = ['light', 'dark', 'high-contrast'];
const VIEWPORTS = { desktop: { width: 1280, height: 800 }, mobile: { width: 360, height: 800 } };
const REFLOW_WIDTH = 320;
const RTL_SCREENS = ['02-', '03-'];
const MAX_TABS = 600;

const screens = readdirSync(root + 'screens').filter((f) => f.endsWith('.html') && (!only.length || only.includes(f))).sort();
const isMobileScreen = (s) => /mobile/.test(s);

const findings = { axe: [], reflow: [], focus: [], console: [], network: [], csp: [], chars: [], mode: [], orientation: [], icons: [] };
const runs = [];

/* ------------------------------------------------------------------ */
/* Statische Prüfungen                                                 */
/* ------------------------------------------------------------------ */

const own = ['tokens', 'tools', 'css', 'js', 'screens'].flatMap((d) => existsSync(root + d) ? readdirSync(root + d, { recursive: true }).map((f) => `${d}/${f}`) : [])
  .filter((f) => /\.(json|mjs|css|html|md)$/.test(f));
for (const f of [...own, 'README.md'].filter((x) => existsSync(root + x))) {
  if (/[\u2013\u2014]/.test(readFileSync(root + f, 'utf8'))) findings.chars.push({ file: f, message: 'enthält einen Gedankenstrich' });
}

// Ersatz für die axe-Regel css-orientation-lock (WCAG 1.3.4): keine Media Queries auf die Ausrichtung
for (const f of readdirSync(root + 'css').filter((x) => x.endsWith('.css'))) {
  if (/@media[^{]*\borientation\s*:/i.test(readFileSync(root + 'css/' + f, 'utf8'))) findings.orientation.push({ file: `css/${f}`, message: 'Media Query auf orientation, Ausrichtung manuell prüfen' });
}

for (const s of screens) {
  const html = readFileSync(root + 'screens/' + s, 'utf8');
  const add = (message) => findings.csp.push({ screen: s, message });
  for (const m of html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)) {
    if (!/\bsrc\s*=/.test(m[1])) add('Inline-Skript (script ohne src)');
    else if (m[2].trim()) add('script mit src enthält zusätzlich Inhalt');
  }
  for (const m of html.matchAll(/<[a-z][^>]*\s(on[a-z]+)\s*=/gi)) add(`Ereignisattribut ${m[1]}`);
  if (/(?:href|src|action)\s*=\s*["']?\s*javascript:/i.test(html)) add('javascript:-Adresse');
  const styleAttrs = [...html.matchAll(/<[a-z][^>]*\sstyle\s*=/gi)].length;
  if (styleAttrs) add(`${styleAttrs} style-Attribut(e)`);
  if (/<style\b/i.test(html)) add('style-Element');
  if (!/<meta\s+http-equiv="Content-Security-Policy"\s+content="[^"]*script-src 'self'[^"]*style-src 'self'/i.test(html)) add('Content-Security-Policy als meta fehlt oder ist nicht streng');
}

/* ------------------------------------------------------------------ */
/* Browser                                                             */
/* ------------------------------------------------------------------ */

const axeSource = readFileSync(root + 'node_modules/axe-core/axe.min.js', 'utf8');
const browser = await chromium.launch();
const shotDir = root + 'screenshots/';
if (!NO_SHOTS) {
  mkdirSync(shotDir, { recursive: true });
  for (const f of readdirSync(shotDir)) if (f.endsWith('.png') && (!only.length || only.some((s) => f.startsWith(s.replace('.html', '-'))))) rmSync(shotDir + f);
}

/** Im Seitenkontext: sichtbarer Fokus, Sichtbarkeit, Verdeckung des fokussierten Elements. */
async function inspectFocus() {
  // Erst messen, wenn Übergänge abgeschlossen sind (bei reduzierter Bewegung 10 ms)
  await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
  await Promise.race([Promise.all(document.getAnimations().map((a) => a.finished.catch(() => null))), new Promise((r) => setTimeout(r, 600))]);
  const el = document.activeElement;
  if (!el || el === document.body || el === document.documentElement) return { done: true };
  if (el.tagName === 'IFRAME') return { iframe: true, key: 'iframe#' + el.id };
  const desc = (n) => {
    const id = n.id ? '#' + n.id : '';
    const cls = typeof n.className === 'string' && n.className ? '.' + n.className.trim().split(/\s+/).slice(0, 2).join('.') : '';
    const text = (n.getAttribute('aria-label') || n.textContent || n.getAttribute('name') || '').trim().replace(/\s+/g, ' ').slice(0, 40);
    return `${n.tagName.toLowerCase()}${id}${cls}${text ? ` "${text}"` : ''}`;
  };
  const transparent = (c) => !c || c === 'transparent' || /rgba\([^)]*,\s*0\)$/.test(c);
  const ring = (cs) => {
    if (!cs) return false;
    const outline = cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0 && !transparent(cs.outlineColor);
    const shadow = cs.boxShadow && cs.boxShadow !== 'none';
    return outline || shadow;
  };
  const visible = (n) => {
    const r = n.getBoundingClientRect();
    if (r.width < 2 || r.height < 2) return false;
    for (let p = n; p && p.nodeType === 1; p = p.parentElement) {
      const cs = getComputedStyle(p);
      if (cs.visibility === 'hidden' || cs.display === 'none' || parseFloat(cs.opacity) === 0) return false;
    }
    return true;
  };
  const ownRing = ring(getComputedStyle(el)) || ring(getComputedStyle(el, '::before')) || ring(getComputedStyle(el, '::after'));
  // Ersatzträger des Indikators (z. B. gestaltete Checkbox: Eingabe unsichtbar, Label zeigt den Fokus)
  const carriers = [...(el.labels ?? []), el.nextElementSibling].filter(Boolean).filter(visible);
  const carrierRing = carriers.some((c) => ring(getComputedStyle(c)) || ring(getComputedStyle(c, '::before')) || ring(getComputedStyle(c, '::after')));
  // Indikator auf einem Vorfahren (z. B. Karte mit :has(:focus-visible)): nur gültig, wenn er ohne Fokus fehlt
  let ancestorRing = false;
  if (!ownRing && !carrierRing) {
    const ancestors = [];
    for (let p = el.parentElement, i = 0; p && p !== document.body && i < 5; p = p.parentElement, i++) if (ring(getComputedStyle(p))) ancestors.push(p);
    if (ancestors.length) {
      const sig = (p) => { const cs = getComputedStyle(p); return `${cs.outlineStyle} ${cs.outlineWidth} ${cs.outlineColor} ${cs.boxShadow}`; };
      const withFocus = ancestors.map(sig);
      el.blur();
      ancestorRing = ancestors.some((p, i) => sig(p) !== withFocus[i]);
      el.focus({ preventScroll: true, focusVisible: true });
    }
  }
  const elVisible = visible(el);
  const target = elVisible ? el : carriers[0];
  const issues = [];
  if (!elVisible && !carriers.length) issues.push('Fokus auf unsichtbarem Element');
  if (!ownRing && !carrierRing && !ancestorRing) issues.push('kein sichtbarer Fokusindikator (weder outline noch box-shadow)');
  if (target) {
    const r = target.getBoundingClientRect();
    const vw = document.documentElement.clientWidth;
    const vh = window.innerHeight;
    if (r.bottom <= 0 || r.right <= 0 || r.top >= vh || r.left >= vw) issues.push('Fokus außerhalb des sichtbaren Bereichs');
    else {
      // Verdeckung durch fixierte oder klebende Ebenen (WCAG 2.4.11): Mittelpunkt und Ecken prüfen
      const pts = [[r.left + r.width / 2, r.top + r.height / 2], [r.left + 2, r.top + 2], [r.right - 2, r.bottom - 2]]
        .map(([x, y]) => [Math.min(Math.max(x, 0), vw - 1), Math.min(Math.max(y, 0), vh - 1)]);
      const hidden = pts.filter(([x, y]) => { const hit = document.elementFromPoint(x, y); return hit && !target.contains(hit) && !hit.contains(target) && !(el.labels && [...el.labels].some((l) => l.contains(hit))); });
      if (hidden.length === pts.length) {
        const hit = document.elementFromPoint(pts[0][0], pts[0][1]);
        issues.push(`Fokus vollständig verdeckt von ${desc(hit)}`);
      }
    }
  }
  const path = [];
  for (let p = el; p && p.nodeType === 1 && path.length < 6; p = p.parentElement) path.unshift(p.tagName + (p.id ? '#' + p.id : '') + ':' + [...(p.parentElement?.children ?? [])].indexOf(p));
  return { key: path.join('>'), label: desc(el), issues };
}

async function tabWalk(page, label) {
  const seen = new Set();
  let count = 0;
  const problems = [];
  await page.evaluate(() => { document.activeElement?.blur?.(); window.scrollTo(0, 0); });
  for (let i = 0; i < MAX_TABS; i++) {
    await page.keyboard.press('Tab');
    let info = await page.evaluate(inspectFocus);
    if (info.iframe) {
      const handle = await page.evaluateHandle(() => document.activeElement);
      const frame = await handle.asElement()?.contentFrame();
      const inner = frame ? await frame.evaluate(inspectFocus) : { done: true };
      info = inner.done ? { key: info.key + '>leer', label: 'iframe', issues: [] } : { ...inner, key: info.key + '>' + inner.key, label: 'iframe > ' + inner.label };
    }
    if (info.done) { if (count > 0) break; continue; }
    if (seen.has(info.key)) break;
    seen.add(info.key);
    count++;
    for (const issue of info.issues) problems.push({ run: label, element: info.label, message: issue });
  }
  return { count, problems };
}

for (const screen of screens) {
  const url = pathToFileURL(root + 'screens/' + screen).href;
  const vps = isMobileScreen(screen) ? ['mobile'] : ['desktop', 'mobile'];
  const dirs = RTL_SCREENS.some((p) => screen.startsWith(p)) ? ['ltr', 'rtl'] : ['ltr'];
  for (const vpName of vps) {
    for (const mode of MODES) {
      for (const dir of dirs) {
        const label = `${screen} [${mode}, ${vpName}, ${dir}]`;
        const run = { screen, mode, viewport: vpName, dir, axe: 0, reflow: 0, focus: 0, console: 0, network: 0, tabStops: 0 };
        const ctx = await browser.newContext({ viewport: VIEWPORTS[vpName], deviceScaleFactor: 1, reducedMotion: 'reduce' });
        const page = await ctx.newPage();
        const push = (kind, message) => { findings[kind].push({ run: label, message }); run[kind]++; };
        page.on('console', (m) => { if (m.type() === 'error') push('console', `Konsole: ${m.text()}`); });
        page.on('pageerror', (e) => push('console', `Skriptfehler: ${e.message}`));
        page.on('request', (r) => { const u = r.url(); if (!u.startsWith('file:') && !u.startsWith('data:')) push('network', `Anfrage außerhalb file://: ${u}`); });
        await page.addInitScript((m) => {
          try { localStorage.setItem('ltq-colourmode', m); } catch { /* Speicher gesperrt */ }
          document.addEventListener('securitypolicyviolation', (e) => console.error(`CSP-Verletzung ${e.violatedDirective}: ${e.blockedURI || 'inline'}`));
        }, mode);
        await page.goto(url, { waitUntil: 'load' });
        if (dir === 'rtl') await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
        await page.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(150);

        const theme = await page.evaluate(() => document.documentElement.dataset.theme);
        if (theme !== mode) { findings.mode.push({ run: label, message: `Farbmodus nicht gesetzt (data-theme=${theme})` }); run.mode = 1; }

        // Icon-Verweise: jedes <use href="#i-..."> braucht ein Symbol im eingebetteten Sprite
        const brokenIcons = await page.evaluate(() => [...document.querySelectorAll('use')].map((u) => u.getAttribute('href')).filter((h) => h?.startsWith('#') && !document.getElementById(h.slice(1))));
        for (const h of new Set(brokenIcons)) findings.icons.push({ run: label, message: `Icon-Verweis ohne Symbol ${h}` });

        // axe
        await page.evaluate(axeSource);
        const violations = await page.evaluate(async (tags) => {
          // preload: false, weil axe sonst die Stylesheets per XHR nachlädt, was file:// nicht erlaubt.
          // Die davon abhängige Regel css-orientation-lock deckt die statische CSS-Prüfung unten ab.
          const r = await window.axe.run(document, { runOnly: { type: 'tag', values: tags }, resultTypes: ['violations'], preload: false });
          return r.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.map((n) => n.target.join(' ')) }));
        }, AXE_TAGS);
        for (const v of violations) {
          findings.axe.push({ run: label, rule: v.id, impact: v.impact, message: v.help, nodes: v.nodes.slice(0, 8), count: v.nodes.length });
          run.axe += v.nodes.length;
        }

        // Screenshot vor der Tastaturprüfung (Ausgangszustand ohne Fokus)
        const wantShot = !NO_SHOTS && dir === 'ltr' && mode !== 'high-contrast' && (vpName === 'desktop' || isMobileScreen(screen));
        if (wantShot) {
          // Viewport auf volle Seitenhöhe, damit fixierte Leisten (Bottom-Navigation) am Seitenende stehen
          const h = await page.evaluate(() => document.documentElement.scrollHeight);
          await page.setViewportSize({ width: VIEWPORTS[vpName].width, height: Math.min(h, 16000) });
          await page.waitForTimeout(100);
          await page.screenshot({ path: `${shotDir}${screen.replace('.html', '')}-${mode}-${vpName}.png`, fullPage: true });
          await page.setViewportSize(VIEWPORTS[vpName]);
          await page.evaluate(() => window.scrollTo(0, 0));
          await page.waitForTimeout(100);
        }

        // Tastatur
        const walk = await tabWalk(page, label);
        run.tabStops = walk.count;
        for (const p of walk.problems) { findings.focus.push(p); run.focus++; }

        // Reflow bei 320 px
        if (vpName === 'mobile') {
          await page.setViewportSize({ width: REFLOW_WIDTH, height: VIEWPORTS.mobile.height });
          await page.evaluate(() => { document.activeElement?.blur?.(); window.scrollTo(0, 0); });
          await page.waitForTimeout(100);
          const r = await page.evaluate(() => {
            const W = document.documentElement.clientWidth;
            const clipped = (el) => { for (let p = el.parentElement; p; p = p.parentElement) { const o = getComputedStyle(p).overflowX; if (o !== 'visible') return true; } return false; };
            const culprits = [...document.querySelectorAll('body *')].filter((el) => { const b = el.getBoundingClientRect(); return b.width > 0 && (b.right > W + 1 || b.left < -1) && !clipped(el); })
              .slice(0, 6).map((el) => `${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}${typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/)[0] : ''}`);
            return { overflow: document.documentElement.scrollWidth - W, culprits };
          });
          if (r.overflow > 1) push('reflow', `horizontales Scrollen ${r.overflow} px bei ${REFLOW_WIDTH} px durch ${r.culprits.join(', ') || 'unbekannt'}`);
        }
        runs.push(run);
        await ctx.close();
      }
    }
  }
  process.stdout.write('.');
}
process.stdout.write('\n');
await browser.close();

/* ------------------------------------------------------------------ */
/* Ergebnis                                                            */
/* ------------------------------------------------------------------ */

const totals = {
  screens: screens.length,
  runs: runs.length,
  axeViolations: findings.axe.length,
  axeNodes: findings.axe.reduce((s, v) => s + v.count, 0),
  reflow: findings.reflow.length,
  focus: findings.focus.length,
  console: findings.console.length,
  network: findings.network.length,
  csp: findings.csp.length,
  chars: findings.chars.length,
  mode: findings.mode.length,
  orientation: findings.orientation.length,
  icons: findings.icons.length,
  tabStops: runs.reduce((s, r) => s + r.tabStops, 0),
};
const ok = Object.entries(totals).every(([k, v]) => ['screens', 'runs', 'tabStops'].includes(k) || v === 0);
const result = { round: ROUND, date: new Date().toISOString().slice(0, 10), axeVersion: JSON.parse(readFileSync(root + 'node_modules/axe-core/package.json', 'utf8')).version, axeTags: AXE_TAGS, matrix: { modes: MODES, viewports: VIEWPORTS, reflowWidth: REFLOW_WIDTH, rtl: RTL_SCREENS }, ok, totals, runs, findings };
if (!only.length) {
  mkdirSync(shotDir, { recursive: true });
  writeFileSync(shotDir + 'qa-ergebnis.json', JSON.stringify(result, null, 2) + '\n');
}

console.log(`QA${ROUND ? ` Runde ${ROUND}` : ''}: ${totals.screens} Screens, ${totals.runs} Läufe, ${totals.tabStops} Tab-Stopps`);
console.log(`  axe-Verstöße ${totals.axeViolations} (Knoten ${totals.axeNodes}) · Reflow ${totals.reflow} · Fokus ${totals.focus} · Konsole ${totals.console} · extern ${totals.network} · CSP statisch ${totals.csp} · Zeichen ${totals.chars} · Farbmodus ${totals.mode} · Ausrichtung ${totals.orientation} · Icons ${totals.icons}`);
if (!ok) {
  const summarize = (list, keyFn) => { const m = new Map(); for (const x of list) { const k = keyFn(x); m.set(k, (m.get(k) ?? 0) + 1); } return [...m].sort((a, b) => b[1] - a[1]); };
  for (const [kind, list] of Object.entries(findings)) {
    if (!list.length) continue;
    console.log(`\n${kind}:`);
    const keyFn = kind === 'axe' ? (x) => `${x.rule}: ${x.message} | ${x.nodes.slice(0, 3).join(' ; ')}` : kind === 'focus' ? (x) => `${x.message} | ${x.element}` : (x) => `${x.screen ?? x.file ?? x.run.split(' ')[0]}: ${x.message}`;
    for (const [k, n] of summarize(list, keyFn).slice(0, 40)) console.log(`  ${String(n).padStart(4)}x ${k}`);
  }
  process.exit(1);
}
