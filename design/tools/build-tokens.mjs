// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Token-Build für [PRODUKTNAME]
//
//   node tools/build-tokens.mjs            erzeugt css/tokens.css und css/brand-*.css,
//                                          prüft alle Kontrastpaare aller Modi
//   node tools/build-tokens.mjs --check    nur prüfen, nichts schreiben
//
// Quelle: tokens/ltq.tokens.json (DTCG) und tokens/brands/*.json (Mandanten).
// Bei einem Kontrastverstoß im Standardsatz bricht der Build mit einer Liste ab (Exit-Code 1).
// Mandanten-Layer werden automatisch auf konforme Stufen verschoben (US-E15-001 AK2);
// gelingt das nicht, bricht der Build ebenfalls ab.

import { readFileSync, writeFileSync, readdirSync, existsSync, mkdirSync } from 'node:fs';
import { contrast, composite, parseHex, toHex, scale, rgbTriplet } from './lib/color.mjs';

const root = new URL('../', import.meta.url).pathname;
const docsRoot = new URL('../../docs/phase-6/', import.meta.url).pathname;
const CHECK_ONLY = process.argv.includes('--check');
const MODES = ['light', 'dark', 'high-contrast'];
const MODE_LABEL = { light: 'Hell', dark: 'Dunkel', 'high-contrast': 'Hochkontrast' };
const HEADER = '/* SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)\n * SPDX-License-Identifier: GPL-3.0-or-later\n *\n';

/* ------------------------------------------------------------------ */
/* Laden und Abflachen                                                 */
/* ------------------------------------------------------------------ */

const source = JSON.parse(readFileSync(root + 'tokens/ltq.tokens.json', 'utf8'));
const errors = [];

function flatten(node, path = [], inheritedType, out = new Map()) {
  const type = node.$type ?? inheritedType;
  if ('$value' in node) {
    out.set(path.join('.'), { path, type, value: node.$value, modes: node.$extensions?.['org.learnteq.modes'], description: node.$description, ext: node.$extensions });
    return out;
  }
  for (const [k, v] of Object.entries(node)) {
    if (k.startsWith('$') || typeof v !== 'object' || v === null) continue;
    flatten(v, [...path, k], type, out);
  }
  return out;
}

const tokens = flatten({ global: source.global, semantic: source.semantic, component: source.component });
const isRef = (v) => typeof v === 'string' && /^\{[^}]+\}$/.test(v);
const refPath = (v) => v.slice(1, -1);
const layer = (p) => p.split('.')[0];

/* Ebenenregeln: component -> semantic -> global, keine Sprünge */
for (const [p, t] of tokens) {
  const refs = [t.value, ...Object.values(t.modes ?? {})].filter(isRef).map(refPath);
  if (Array.isArray(t.value)) for (const l of t.value) if (l && typeof l === 'object') for (const v of Object.values(l)) if (isRef(v)) refs.push(refPath(v));
  for (const r of refs) {
    if (!tokens.has(r)) errors.push(`Verweis ins Leere: ${p} -> ${r}`);
    const from = layer(p), to = layer(r);
    if (from === 'component' && to !== 'semantic') errors.push(`Ebenenregel verletzt: ${p} verweist auf ${r} (Komponente nur auf semantisch)`);
    if (from === 'semantic' && to !== 'global') errors.push(`Ebenenregel verletzt: ${p} verweist auf ${r} (semantisch nur auf global)`);
    if (from === 'global' && to !== 'global') errors.push(`Ebenenregel verletzt: ${p} verweist auf ${r}`);
  }
  if (layer(p) === 'component' && !isRef(t.value)) errors.push(`Literal in Komponenten-Token: ${p}`);
}

/* CSS-Namen */
function cssName(p) {
  const [l, ...rest] = p.split('.');
  const name = rest.join('-').replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase();
  return l === 'global' ? `--ltq-g-${name}` : `--ltq-${name}`;
}
const names = new Map();
for (const p of tokens.keys()) {
  const n = cssName(p);
  if (names.has(n)) errors.push(`Namenskollision ${n}: ${names.get(n)} und ${p}`);
  names.set(n, p);
}

/* ------------------------------------------------------------------ */
/* Auflösen                                                            */
/* ------------------------------------------------------------------ */

function aliasFor(t, mode) {
  if (mode !== 'light' && t.modes?.[mode]) return t.modes[mode];
  return t.value;
}

function resolve(set, p, mode, seen = []) {
  if (seen.includes(p)) throw new Error(`Zirkelbezug: ${[...seen, p].join(' -> ')}`);
  const t = set.get(p);
  if (!t) throw new Error(`Unbekanntes Token: ${p}`);
  const v = aliasFor(t, mode);
  return isRef(v) ? resolve(set, refPath(v), mode, [...seen, p]) : { token: t, value: v, path: p };
}

/** Pfad der letzten Stufe einer Verweiskette (z. B. global.color.primary.600). */
function terminalPath(set, p, mode) { return resolve(set, p, mode).path; }

const colorHex = (v) => (typeof v === 'string' ? toHex(parseHex(v)) : v.alpha < 1 ? toHex({ ...parseHex(v.hex), a: v.alpha }) : v.hex);

/* ------------------------------------------------------------------ */
/* Werte nach CSS                                                      */
/* ------------------------------------------------------------------ */

const REM_PREFIXES = ['global.space.'];
function dimension(v, p) {
  if (v.unit === 'px' && REM_PREFIXES.some((x) => p.startsWith(x)) && v.value !== 0) return `${+(v.value / 16).toFixed(4)}rem`;
  if (v.value === 0) return '0';
  return `${v.value}${v.unit}`;
}

function literal(t, p) {
  const v = t.value;
  switch (t.type) {
    case 'color': return colorHex(v);
    case 'dimension': {
      const fl = t.ext?.['org.learnteq.fluid'];
      if (fl) {
        const minR = v.value, maxR = fl.max.value, vmin = fl.viewportMin.value / 16, vmax = fl.viewportMax.value / 16;
        const slope = (maxR - minR) / (vmax - vmin);
        const base = minR - slope * vmin;
        return `clamp(${minR}rem, ${+base.toFixed(4)}rem + ${+(slope * 100).toFixed(4)}vw, ${maxR}rem)`;
      }
      return dimension(v, p);
    }
    case 'duration': return `${v.value}${v.unit}`;
    case 'cubicBezier': return `cubic-bezier(${v.join(', ')})`;
    case 'fontFamily': return (Array.isArray(v) ? v : [v]).map((f) => (/\s|^\d/.test(f) && !/^(system-ui|sans-serif|serif|monospace|ui-monospace)$/.test(f) ? `"${f}"` : f)).join(', ');
    case 'fontWeight': case 'number': return String(v);
    case 'shadow': {
      const layers = Array.isArray(v) ? v : [v];
      if (!layers.length) return 'none';
      return layers.map((l) => `${l.inset ? 'inset ' : ''}${dimension(l.offsetX, '')} ${dimension(l.offsetY, '')} ${dimension(l.blur, '')} ${dimension(l.spread, '')} ${isRef(l.color) ? `var(${cssName(refPath(l.color))})` : colorHex(l.color)}`).join(', ');
    }
    default: throw new Error(`Unbekannter Typ ${t.type} bei ${p}`);
  }
}

const cssValue = (t, p, v) => (isRef(v) ? `var(${cssName(refPath(v))})` : literal({ ...t, value: v }, p));

/* ------------------------------------------------------------------ */
/* Kontrastprüfung                                                     */
/* ------------------------------------------------------------------ */

const contrastCfg = source.$extensions['org.learnteq.contrast'];
const thresholdFor = (mode, kind) => (mode === 'high-contrast' ? contrastCfg['thresholds-high-contrast'] : contrastCfg.thresholds)[kind];

function hexOf(set, p, mode) {
  const r = resolve(set, p, mode);
  if (r.token.type !== 'color') throw new Error(`${p} ist keine Farbe`);
  return colorHex(r.value);
}

function checkContrast(set) {
  const results = [];
  for (const mode of MODES) {
    const page = hexOf(set, 'semantic.color.surface.page', mode);
    for (const [fg, bg, kind] of contrastCfg.pairs) {
      let bgHex = hexOf(set, bg, mode);
      if (parseHex(bgHex).a < 1) bgHex = toHex(composite(bgHex, page));
      const fgHex = hexOf(set, fg, mode);
      const ratio = contrast(fgHex, bgHex);
      const min = thresholdFor(mode, kind);
      results.push({ mode, fg, bg, kind, fgHex, bgHex, ratio, min, ok: ratio + 1e-9 >= min });
    }
  }
  return results;
}

/* ------------------------------------------------------------------ */
/* CSS schreiben                                                       */
/* ------------------------------------------------------------------ */

const SYSTEM = ':root:not([data-theme]), :root[data-theme="system"]';
const short = (p) => p.replace(/^semantic\.color\./, '');

function block(selector, lines, indent = '') {
  return `${indent}${selector} {\n${lines.map((l) => `${indent}  ${l}`).join('\n')}\n${indent}}\n`;
}

function bridge(set, mode) {
  const h = (p) => hexOf(set, `semantic.color.${p}`, mode);
  const rgb = (name, p) => `--bs-${name}-rgb: ${rgbTriplet(h(p).slice(0, 7))};`;
  return [
    rgb('primary', 'action.primary.bg'), rgb('success', 'feedback.success.solid'), rgb('warning', 'feedback.warning.solid'),
    rgb('danger', 'feedback.danger.solid'), rgb('info', 'feedback.info.solid'), rgb('body-bg', 'surface.page'),
    rgb('body-color', 'text.default'), rgb('emphasis-color', 'text.heading'), rgb('link-color', 'text.link'),
    rgb('link-hover-color', 'text.link-hover'), rgb('secondary-color', 'text.muted'), rgb('tertiary-bg', 'surface.sunken'),
  ];
}

const BRIDGE_STATIC = [
  '/* Brücke auf Bootstrap 5.3 (--bs-*), ADR-0014 Entscheidung 3 */',
  '--bs-body-bg: var(--ltq-color-surface-page);',
  '--bs-body-color: var(--ltq-color-text-default);',
  '--bs-emphasis-color: var(--ltq-color-text-heading);',
  '--bs-heading-color: var(--ltq-color-text-heading);',
  '--bs-secondary-color: var(--ltq-color-text-muted);',
  '--bs-secondary-bg: var(--ltq-color-surface-sunken);',
  '--bs-tertiary-bg: var(--ltq-color-surface-sunken);',
  '--bs-link-color: var(--ltq-color-text-link);',
  '--bs-link-hover-color: var(--ltq-color-text-link-hover);',
  '--bs-border-color: var(--ltq-color-border-default);',
  '--bs-border-color-translucent: var(--ltq-color-border-subtle);',
  '--bs-border-radius: var(--ltq-radius-control);',
  '--bs-border-radius-lg: var(--ltq-radius-container);',
  '--bs-border-radius-xl: var(--ltq-radius-overlay);',
  '--bs-border-radius-pill: var(--ltq-radius-pill);',
  '--bs-primary: var(--ltq-color-action-primary-bg);',
  '--bs-success: var(--ltq-color-feedback-success-solid);',
  '--bs-warning: var(--ltq-color-feedback-warning-solid);',
  '--bs-danger: var(--ltq-color-feedback-danger-solid);',
  '--bs-info: var(--ltq-color-feedback-info-solid);',
  '--bs-primary-text-emphasis: var(--ltq-color-text-link);',
  '--bs-primary-bg-subtle: var(--ltq-color-surface-selected);',
  '--bs-success-text-emphasis: var(--ltq-color-feedback-success-text);',
  '--bs-success-bg-subtle: var(--ltq-color-feedback-success-bg);',
  '--bs-warning-text-emphasis: var(--ltq-color-feedback-warning-text);',
  '--bs-warning-bg-subtle: var(--ltq-color-feedback-warning-bg);',
  '--bs-danger-text-emphasis: var(--ltq-color-feedback-danger-text);',
  '--bs-danger-bg-subtle: var(--ltq-color-feedback-danger-bg);',
  '--bs-info-text-emphasis: var(--ltq-color-feedback-info-text);',
  '--bs-info-bg-subtle: var(--ltq-color-feedback-info-bg);',
  '--bs-focus-ring-color: var(--ltq-color-focus-ring);',
  '--bs-focus-ring-width: var(--ltq-border-focus-width);',
  '--bs-body-font-family: var(--ltq-font-family-body);',
  '--bs-font-sans-serif: var(--ltq-font-family-body);',
  '--bs-font-monospace: var(--ltq-font-family-mono);',
  '--bs-body-font-size: var(--ltq-font-size-body);',
  '--bs-body-line-height: var(--ltq-font-line-height-body);',
  '--bs-box-shadow-sm: var(--ltq-elevation-raised);',
  '--bs-box-shadow: var(--ltq-elevation-floating);',
  '--bs-box-shadow-lg: var(--ltq-elevation-overlay);',
];

function modeLines(set, mode, only) {
  const lines = [];
  for (const [p, t] of set) {
    if (layer(p) !== 'semantic' || !t.modes?.[mode]) continue;
    if (only && !only.has(p)) continue;
    lines.push(`${cssName(p)}: ${cssValue(t, p, t.modes[mode])};`);
  }
  return lines;
}

function buildTokensCss(set) {
  const lines = { global: [], semantic: [], component: [] };
  for (const [p, t] of set) lines[layer(p)].push(`${cssName(p)}: ${cssValue(t, p, t.value)};`);
  const dark = [`color-scheme: dark;`, ...modeLines(set, 'dark'), ...bridge(set, 'dark')];
  const hc = [`color-scheme: light;`, ...modeLines(set, 'high-contrast'), ...bridge(set, 'high-contrast')];
  let css = HEADER + ' * Design-Tokens als CSS Custom Properties. Erzeugt aus tokens/ltq.tokens.json, nicht von Hand bearbeiten.\n *\n'
    + ' * Farbmodus: [data-theme="light" | "dark" | "high-contrast"] am html-Element; ohne Attribut oder mit "system"\n'
    + ' * folgt die Seite prefers-color-scheme und prefers-contrast. Das löst die Systemeinstellung ohne Skript und\n'
    + ' * damit ohne Aufblitzen auf (US-E12-003 AK1).\n */\n\n';
  css += block(':root', ['color-scheme: light;', '/* Ebene global */', ...lines.global, '/* Ebene semantisch, Modus Hell */', ...lines.semantic, '/* Ebene Komponente */', ...lines.component, ...BRIDGE_STATIC, ...bridge(set, 'light')]);
  css += '\n' + block(':root[data-theme="dark"]', dark);
  css += '\n@media (prefers-color-scheme: dark) {\n' + block(SYSTEM, dark, '  ') + '}\n';
  css += '\n' + block(':root[data-theme="high-contrast"]', hc);
  css += '\n@media (prefers-contrast: more) {\n' + block(SYSTEM, hc, '  ') + '}\n';
  return css;
}

/* ------------------------------------------------------------------ */
/* Mandanten-Layer                                                     */
/* ------------------------------------------------------------------ */

const GROUPS = [
  ['semantic.color.action.primary.bg', 'semantic.color.action.primary.bg-hover', 'semantic.color.action.primary.bg-active'],
  ['semantic.color.text.link', 'semantic.color.text.link-hover'],
];
const STEPS = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'];

function buildBrand(file) {
  const brand = JSON.parse(readFileSync(file, 'utf8'));
  const set = new Map([...tokens].map(([k, v]) => [k, { ...v }]));
  const families = { primary: brand.primary, accent: brand.accent };
  const anchors = {};
  for (const [fam, hex] of Object.entries(families)) {
    if (!hex) continue;
    const { steps, anchorStep } = scale({ anchor: hex });
    anchors[fam] = anchorStep;
    for (const [s, v] of Object.entries(steps)) set.get(`global.color.${fam}.${s}`).value = v;
  }
  const brandFams = Object.keys(families).filter((f) => families[f]);
  const adjustments = [];
  const overrides = { light: new Map(), dark: new Map(), 'high-contrast': new Map() };
  // Im hellen Modus trägt die Hauptaktion genau die eingegebene Markenfarbe; Hover und Aktiv folgen eine bzw. zwei Stufen dunkler.
  if (anchors.primary) {
    const i = STEPS.indexOf(anchors.primary);
    GROUPS[0].forEach((p, n) => {
      const next = `{global.color.primary.${STEPS[Math.min(STEPS.length - 1, i + n)]}}`;
      set.get(p).value = next;
      overrides.light.set(p, next);
    });
  }

  for (const mode of MODES) {
    for (let round = 0; round < 12; round++) {
      const fails = checkContrast(set).filter((r) => r.mode === mode && !r.ok);
      if (!fails.length) break;
      let changed = false;
      for (const f of fails) {
        // Die Seite des Paares verschieben, die auf eine Markenstufe zeigt.
        for (const side of [f.bg, f.fg]) {
          const term = terminalPath(set, side, mode);
          const m = term.match(/^global\.color\.(\w+)\.(\d+)$/);
          if (!m || !brandFams.includes(m[1])) continue;
          const other = side === f.bg ? f.fgHex : f.bgHex;
          const otherIsLight = contrast('#ffffff', other) < contrast('#000000', other);
          const dir = otherIsLight ? 1 : -1; // gegen helles Gegenüber dunkler werden
          const group = GROUPS.find((g) => g.includes(side)) ?? [side];
          const idx = STEPS.indexOf(m[2]) + dir;
          if (idx < 0 || idx >= STEPS.length) continue;
          for (const gp of group) {
            const gt = set.get(gp);
            const gterm = terminalPath(set, gp, mode).match(/^global\.color\.(\w+)\.(\d+)$/);
            if (!gterm || gterm[1] !== m[1]) continue;
            const gi = Math.min(STEPS.length - 1, Math.max(0, STEPS.indexOf(gterm[2]) + dir));
            const next = `{global.color.${m[1]}.${STEPS[gi]}}`;
            if (mode === 'light') gt.value = next; else gt.modes = { ...gt.modes, [mode]: next };
            overrides[mode].set(gp, next);
            adjustments.push({ mode, token: gp, from: gterm[2], to: STEPS[gi], family: m[1], reason: `${short(f.fg)} auf ${short(f.bg)} ${fmt(f.ratio)}:1 < ${fmt(f.min)}:1` });
          }
          changed = true;
          break;
        }
      }
      if (!changed) break;
    }
  }
  const results = checkContrast(set);
  const fails = results.filter((r) => !r.ok);
  const sel = `:root[data-ltq-brand="${brand.id}"]`;
  const glob = [];
  for (const fam of brandFams) for (const s of STEPS) glob.push(`--ltq-g-color-${fam}-${s}: ${set.get(`global.color.${fam}.${s}`).value};`);
  const ov = (mode) => [...overrides[mode]].map(([p, v]) => `${cssName(p)}: var(${cssName(refPath(v))});`);
  // Überschreibungen des hellen Modus stehen ohne Modus-Selektor im Layer und gewinnen sonst auch in Dunkel und
  // Hochkontrast. Deshalb schreibt jeder Modusblock diese Tokens mit seinem eigenen Wert erneut.
  const keep = (mode) => [...overrides.light.keys()]
    .filter((p) => !overrides[mode].has(p) && set.get(p).modes?.[mode])
    .map((p) => `${cssName(p)}: ${cssValue(set.get(p), p, set.get(p).modes[mode])};`);
  let css = HEADER + ` * Mandanten-Layer "${brand.name}". Erzeugt aus tokens/brands/${brand.id}.json, nicht von Hand bearbeiten.\n`
    + ` * Eingaben: Primärfarbe ${brand.primary}${brand.accent ? `, Akzentfarbe ${brand.accent}` : ''}. Nur Custom Properties, keine SCSS-Logik (ADR-0014).\n */\n\n`;
  css += block(sel, [...glob, ...ov('light'), ...bridge(set, 'light')]);
  const darkLines = [...keep('dark'), ...ov('dark'), ...bridge(set, 'dark')];
  css += '\n' + block(`${sel}[data-theme="dark"]`, darkLines);
  css += `\n@media (prefers-color-scheme: dark) {\n` + block(`${sel}:not([data-theme]), ${sel}[data-theme="system"]`, darkLines, '  ') + '}\n';
  const hcLines = [...keep('high-contrast'), ...ov('high-contrast'), ...bridge(set, 'high-contrast')];
  css += '\n' + block(`${sel}[data-theme="high-contrast"]`, hcLines);
  css += `\n@media (prefers-contrast: more) {\n` + block(`${sel}:not([data-theme]), ${sel}[data-theme="system"]`, hcLines, '  ') + '}\n';
  return { brand, css, adjustments, fails, results, anchors, set };
}

/* ------------------------------------------------------------------ */
/* Bericht                                                             */
/* ------------------------------------------------------------------ */

const fmt = (r) => r.toFixed(2).replace('.', ',');
const KIND = { text: 'Text', large: 'große Schrift', ui: 'UI' };

function matrix(results) {
  const byPair = new Map();
  for (const r of results) {
    const k = `${r.fg}|${r.bg}|${r.kind}`;
    if (!byPair.has(k)) byPair.set(k, {});
    byPair.get(k)[r.mode] = r;
  }
  let md = '| Vordergrund | Hintergrund | Art | Hell | Dunkel | Hochkontrast |\n|---|---|---|---|---|---|\n';
  for (const [k, m] of byPair) {
    const [fg, bg, kind] = k.split('|');
    md += `| \`${short(fg)}\` | \`${short(bg)}\` | ${KIND[kind]} | ${MODES.map((mo) => `${fmt(m[mo].ratio)}${m[mo].ok ? '' : ' **Verstoß**'}`).join(' | ')} |\n`;
  }
  return md;
}

function summary(results) {
  let md = '| Modus | Schwelle Text / UI | Paare | bestanden | kleinster Wert (Paar) |\n|---|---|---|---|---|\n';
  for (const mode of MODES) {
    const rs = results.filter((r) => r.mode === mode);
    const min = rs.reduce((a, b) => (b.ratio / b.min < a.ratio / a.min ? b : a));
    md += `| ${MODE_LABEL[mode]} | ${fmt(thresholdFor(mode, 'text'))} / ${fmt(thresholdFor(mode, 'ui'))} | ${rs.length} | ${rs.filter((r) => r.ok).length} | ${fmt(min.ratio)}:1 (\`${short(min.fg)}\` auf \`${short(min.bg)}\`, ${KIND[min.kind]}) |\n`;
  }
  return md;
}

const KEY = [
  ['text.default', 'surface.page'], ['text.muted', 'surface.default'], ['text.link', 'surface.default'], ['text.placeholder', 'field.bg'],
  ['action.primary.fg', 'action.primary.bg'], ['action.primary.fg', 'action.primary.bg-hover'], ['action.danger.fg', 'action.danger.bg'],
  ['feedback.success.text', 'feedback.success.bg'], ['feedback.warning.text', 'feedback.warning.bg'], ['feedback.danger.text', 'feedback.danger.bg'], ['feedback.info.text', 'feedback.info.bg'],
  ['feedback.warning.on-solid', 'feedback.warning.solid'], ['border.control', 'surface.default'], ['focus.ring', 'surface.page'], ['progress.fill', 'progress.track'],
];

function keyMatrix(results) {
  const pick = results.filter((r) => KEY.some(([f, b]) => short(r.fg) === f && short(r.bg) === b));
  return matrix(pick);
}

function swatches(set) {
  let md = '| Skala | 50 | 100 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 900 | 950 |\n|---|---|---|---|---|---|---|---|---|---|---|---|\n';
  for (const fam of ['primary', 'accent', 'success', 'warning', 'danger', 'info']) {
    md += `| ${fam} | ${STEPS.map((s) => `\`${colorHex(set.get(`global.color.${fam}.${s}`).value)}\``).join(' | ')} |\n`;
  }
  const ns = Object.keys(source.global.color.neutral).filter((k) => !k.startsWith('$'));
  md += `\n| neutral | ${ns.join(' | ')} |\n|${'---|'.repeat(ns.length + 1)}\n| Wert | ${ns.map((s) => `\`${colorHex(set.get(`global.color.neutral.${s}`).value)}\``).join(' | ')} |\n`;
  return md;
}

function replaceMarker(text, name, content) {
  const re = new RegExp(`(<!-- ${name}:start -->)[\\s\\S]*?(<!-- ${name}:end -->)`);
  return re.test(text) ? text.replace(re, `$1\n${content}\n$2`) : text;
}

/* ------------------------------------------------------------------ */
/* Ablauf                                                              */
/* ------------------------------------------------------------------ */

if (errors.length) {
  console.error('Token-Schema ungültig:\n' + errors.map((e) => '  ' + e).join('\n'));
  process.exit(1);
}

const results = checkContrast(tokens);
const fails = results.filter((r) => !r.ok);
if (fails.length) {
  console.error(`Kontrastprüfung fehlgeschlagen (${fails.length} von ${results.length} Paaren):`);
  for (const f of fails) console.error(`  [${MODE_LABEL[f.mode]}] ${short(f.fg)} ${f.fgHex} auf ${short(f.bg)} ${f.bgHex}: ${fmt(f.ratio)}:1, verlangt ${fmt(f.min)}:1 (${KIND[f.kind]})`);
  process.exit(1);
}

const brandDir = root + 'tokens/brands/';
const brands = existsSync(brandDir) ? readdirSync(brandDir).filter((f) => f.endsWith('.json')).map((f) => buildBrand(brandDir + f)) : [];
let brandFail = false;
for (const b of brands) {
  if (b.fails.length) {
    brandFail = true;
    console.error(`Mandant ${b.brand.name}: keine konforme Variante gefunden:`);
    for (const f of b.fails) console.error(`  [${MODE_LABEL[f.mode]}] ${short(f.fg)} auf ${short(f.bg)}: ${fmt(f.ratio)}:1 < ${fmt(f.min)}:1`);
  }
}
if (brandFail) process.exit(1);

if (!CHECK_ONLY) {
  mkdirSync(root + 'css', { recursive: true });
  writeFileSync(root + 'css/tokens.css', buildTokensCss(tokens));
  for (const b of brands) writeFileSync(root + `css/brand-${b.brand.id}.css`, b.css);

  let report = `# Kontrastmatrix\n\nErzeugt aus \`design/tokens/ltq.tokens.json\` durch \`design/tools/build-tokens.mjs\`. Nicht von Hand bearbeiten.\n\n`
    + `Schwellen: Text 4,5:1, große Schrift und UI-Komponenten 3:1 (WCAG 2.2 AA, 1.4.3 und 1.4.11); Hochkontrast Text 7:1 und UI 4,5:1 (US-E12-013 AK1). `
    + `Transparente Farben werden über dem Seitenhintergrund verrechnet.\n\n## Übersicht Standardpalette\n\n${summary(results)}\n## Alle Paare der Standardpalette\n\n${matrix(results)}`;
  for (const b of brands) {
    report += `\n## Mandant: ${b.brand.name}\n\nEingabe Primärfarbe \`${b.brand.primary}\` (Stufe ${b.anchors.primary})${b.brand.accent ? `, Akzentfarbe \`${b.brand.accent}\` (Stufe ${b.anchors.accent})` : ''}.\n\n${summary(b.results)}\n`;
    report += b.adjustments.length
      ? `Automatisch angepasste Stufen (konforme Variante nach US-E15-001 AK2):\n\n| Modus | Token | von | nach | Anlass |\n|---|---|---|---|---|\n${b.adjustments.map((a) => `| ${MODE_LABEL[a.mode]} | \`${short(a.token)}\` | ${a.family}-${a.from} | ${a.family}-${a.to} | ${a.reason} |`).join('\n')}\n`
      : 'Keine Anpassung nötig, alle Paare bestehen mit den Standardstufen.\n';
  }
  mkdirSync(docsRoot + 'data', { recursive: true });
  writeFileSync(docsRoot + 'data/kontrastmatrix.md', report);

  const docFile = docsRoot + '01-design-system.md';
  if (existsSync(docFile)) {
    let doc = readFileSync(docFile, 'utf8');
    doc = replaceMarker(doc, 'kontrast-uebersicht', summary(results));
    doc = replaceMarker(doc, 'kontrast-kernpaare', keyMatrix(results));
    doc = replaceMarker(doc, 'farbskalen', swatches(tokens));
    doc = replaceMarker(doc, 'mandanten', brands.map((b) => `**${b.brand.name}** (Primär \`${b.brand.primary}\`${b.brand.accent ? `, Akzent \`${b.brand.accent}\`` : ''}): ${b.results.filter((r) => r.ok).length} von ${b.results.length} Paaren bestanden, ${b.adjustments.length ? b.adjustments.map((a) => `${MODE_LABEL[a.mode]} \`${short(a.token)}\` ${a.family}-${a.from} nach ${a.family}-${a.to}`).join('; ') : 'keine Anpassung nötig'}.`).join('\n\n'));
    writeFileSync(docFile, doc);
  }
}

console.log(`Tokens: ${tokens.size}, Kontrastpaare: ${results.length} (${contrastCfg.pairs.length} je Modus), alle bestanden.`);
for (const mode of MODES) {
  const rs = results.filter((r) => r.mode === mode);
  const min = rs.reduce((a, b) => (b.ratio / b.min < a.ratio / a.min ? b : a));
  console.log(`  ${MODE_LABEL[mode].padEnd(13)} kleinster Abstand zur Schwelle: ${short(min.fg)} auf ${short(min.bg)} ${fmt(min.ratio)}:1 (Schwelle ${fmt(min.min)})`);
}
for (const b of brands) console.log(`Mandant ${b.brand.name}: ${b.adjustments.length} Stufen angepasst, alle Paare bestanden.`);
if (!CHECK_ONLY) console.log('Geschrieben: css/tokens.css' + brands.map((b) => `, css/brand-${b.brand.id}.css`).join('') + ', docs/phase-6/data/kontrastmatrix.md');
