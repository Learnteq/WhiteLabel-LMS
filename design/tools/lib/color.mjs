// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Farbfunktionen für das Token-System: sRGB, OKLab/OKLCH, WCAG-2-Kontrast,
// Tonleitern aus einer Markenfarbe und Überlagerung halbtransparenter Farben.

/** Hex (#rgb, #rrggbb, #rrggbbaa) in {r,g,b,a} mit r,g,b 0..255 und a 0..1. */
export function parseHex(hex) {
  let h = String(hex).trim().replace(/^#/, '');
  if (h.length === 3 || h.length === 4) h = [...h].map((c) => c + c).join('');
  if (!/^[0-9a-f]{6}([0-9a-f]{2})?$/i.test(h)) throw new Error(`Ungültige Farbe: ${hex}`);
  const n = (i) => parseInt(h.slice(i, i + 2), 16);
  return { r: n(0), g: n(2), b: n(4), a: h.length === 8 ? n(6) / 255 : 1 };
}

export function toHex({ r, g, b, a = 1 }) {
  const c = (v) => Math.round(Math.min(255, Math.max(0, v))).toString(16).padStart(2, '0');
  return `#${c(r)}${c(g)}${c(b)}${a < 1 ? c(a * 255) : ''}`;
}

/** Halbtransparente Farbe über einem deckenden Hintergrund verrechnen. */
export function composite(fg, bg) {
  const f = typeof fg === 'string' ? parseHex(fg) : fg;
  const b = typeof bg === 'string' ? parseHex(bg) : bg;
  const a = f.a ?? 1;
  return { r: f.r * a + b.r * (1 - a), g: f.g * a + b.g * (1 - a), b: f.b * a + b.b * (1 - a), a: 1 };
}

const lin = (v) => { v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; };
const gam = (v) => 255 * (v <= 0.0031308 ? 12.92 * v : 1.055 * v ** (1 / 2.4) - 0.055);

export function luminance(c) {
  const { r, g, b } = typeof c === 'string' ? parseHex(c) : c;
  return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
}

/** Kontrastverhältnis nach WCAG 2.x. Transparente Vordergründe werden über bg verrechnet. */
export function contrast(fg, bg) {
  const b = typeof bg === 'string' ? parseHex(bg) : bg;
  const f = composite(fg, b);
  const l1 = luminance(f), l2 = luminance(b);
  return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
}

export function rgbToOklch(c) {
  const { r, g, b } = typeof c === 'string' ? parseHex(c) : c;
  const R = lin(r), G = lin(g), B = lin(b);
  const l = Math.cbrt(0.4122214708 * R + 0.5363325363 * G + 0.0514459929 * B);
  const m = Math.cbrt(0.2119034982 * R + 0.6806995451 * G + 0.1073969566 * B);
  const s = Math.cbrt(0.0883024619 * R + 0.2817188376 * G + 0.6299787005 * B);
  const L = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s;
  const A = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s;
  const Bb = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s;
  const C = Math.hypot(A, Bb);
  let H = (Math.atan2(Bb, A) * 180) / Math.PI;
  if (H < 0) H += 360;
  return { l: L, c: C, h: H };
}

function oklchToLinear({ l: L, c: C, h: H }) {
  const a = C * Math.cos((H * Math.PI) / 180), b = C * Math.sin((H * Math.PI) / 180);
  const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
  const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
  const s = (L - 0.0894841775 * a - 1.2914855480 * b) ** 3;
  return [
    4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
    -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
    -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s,
  ];
}

const inGamut = (rgb) => rgb.every((v) => v >= -1e-4 && v <= 1 + 1e-4);

/** OKLCH in Hex; Chroma wird bei Bedarf reduziert, bis die Farbe im sRGB-Raum liegt. */
export function oklchToHex({ l, c, h }) {
  let lo = 0, hi = c, rgb = oklchToLinear({ l, c, h });
  if (!inGamut(rgb)) {
    for (let i = 0; i < 24; i++) {
      const mid = (lo + hi) / 2;
      if (inGamut(oklchToLinear({ l, c: mid, h }))) lo = mid; else hi = mid;
    }
    rgb = oklchToLinear({ l, c: lo, h });
  }
  const [r, g, b] = rgb.map((v) => gam(Math.min(1, Math.max(0, v))));
  return toHex({ r, g, b });
}

/** Stufen und Helligkeit (OKLCH L) der Farbtonleitern. */
export const SCALE_STEPS = {
  50: 0.975, 100: 0.948, 200: 0.9, 300: 0.83, 400: 0.735, 500: 0.645,
  600: 0.56, 700: 0.49, 800: 0.42, 900: 0.36, 950: 0.28,
};
const CHROMA_CURVE = {
  50: 0.14, 100: 0.24, 200: 0.42, 300: 0.66, 400: 0.88, 500: 1,
  600: 1, 700: 0.92, 800: 0.8, 900: 0.68, 950: 0.55,
};

/**
 * Tonleiter 50 bis 950 aus Farbton und Chroma bzw. aus einer Markenfarbe.
 * Die Markenfarbe selbst bleibt erhalten: Sie ersetzt die Stufe mit der nächsten Helligkeit.
 */
export function scale({ hue, chroma, anchor } = {}) {
  let h = hue, c = chroma, anchorStep = null, anchorHex = null;
  if (anchor) {
    const o = rgbToOklch(anchor);
    h = o.h; c = Math.max(o.c, 0.02);
    anchorHex = toHex(parseHex(anchor));
    anchorStep = Object.entries(SCALE_STEPS).reduce((best, [k, L]) =>
      Math.abs(L - o.l) < Math.abs(SCALE_STEPS[best] - o.l) ? k : best, '500');
  }
  const out = {};
  for (const [step, L] of Object.entries(SCALE_STEPS)) {
    out[step] = step === anchorStep ? anchorHex : oklchToHex({ l: L, c: c * CHROMA_CURVE[step], h });
  }
  return { steps: out, anchorStep };
}

/** Kanalwerte für Bootstrap-Variablen wie --bs-primary-rgb. */
export function rgbTriplet(hex) {
  const { r, g, b } = parseHex(hex);
  return `${r}, ${g}, ${b}`;
}
