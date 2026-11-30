// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Steuerung der Komponentengalerie: Schreibrichtung, Mandant, Schrift, Token-Muster und Live-Kontrast.
// Nur für screens/00-komponenten.html; kein Bestandteil des Theme-JavaScripts.

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});

  const root = document.documentElement;
  const BRANDS = {
    standard: { name: '[PRODUKTNAME]', initials: 'P' },
    lindenau: { name: 'Hochschule Lindenau', initials: 'HL' },
    corvana: { name: 'Corvana Academy', initials: 'CA' },
  };

  function pressGroup(attr, value) {
    for (const b of document.querySelectorAll(`[${attr}]`)) b.setAttribute('aria-pressed', String(b.getAttribute(attr) === value));
  }

  function toHex(rgb) {
    const m = rgb.match(/[\d.]+/g);
    if (!m) return rgb;
    const [r, g, b, a] = m.map(Number);
    const hex = '#' + [r, g, b].map((v) => Math.round(v).toString(16).padStart(2, '0')).join('');
    return a !== undefined && a < 1 ? `${hex} ${Math.round(a * 100)} %` : hex;
  }

  const lin = (v) => { v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; };
  function lum(rgb) { const [r, g, b] = rgb.match(/[\d.]+/g).map(Number); return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b); }
  function ratio(a, b) { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }

  function apply() {
    for (const el of document.querySelectorAll('[data-swatch]')) {
      const chip = el.querySelector('.ltq-doc-swatch__chip') ?? el;
      chip.style.backgroundColor = `var(${el.dataset.swatch})`;
    }
    for (const el of document.querySelectorAll('[data-pair]')) {
      const [fg, bg] = el.dataset.pair.split('|');
      const probe = el.querySelector('.ltq-doc-pair__sample');
      probe.style[probe.classList.contains('ltq-doc-pair__sample--ui') ? 'borderColor' : 'color'] = `var(${fg})`;
      probe.style.backgroundColor = `var(${bg})`;
    }
  }

  function read() {
    for (const el of document.querySelectorAll('[data-swatch]')) {
      const chip = el.querySelector('.ltq-doc-swatch__chip') ?? el;
      const out = el.querySelector('[data-hex]');
      if (out) out.textContent = toHex(getComputedStyle(chip).backgroundColor);
    }
    for (const el of document.querySelectorAll('[data-pair]')) {
      const min = el.dataset.pair.split('|')[2];
      const probe = el.querySelector('.ltq-doc-pair__sample');
      const ui = probe.classList.contains('ltq-doc-pair__sample--ui');
      const cs = getComputedStyle(probe);
      const r = ratio(ui ? cs.borderTopColor : cs.color, cs.backgroundColor);
      const need = Number(root.dataset.theme === 'high-contrast' ? (min === '3' ? 4.5 : 7) : min);
      el.querySelector('[data-ratio]').textContent = `${r.toFixed(2).replace('.', ',')}:1`;
      const state = el.querySelector('[data-ratio-state]');
      state.textContent = r >= need ? `erfüllt ${String(need).replace('.', ',')}:1` : `unter ${String(need).replace('.', ',')}:1`;
      state.className = `ltq-badge ${r >= need ? 'ltq-badge--success' : 'ltq-badge--danger'}`;
    }
  }

  // Werte erst nach dem Moduswechsel lesen: Auch verkürzte Übergänge (reduzierte Bewegung) liefern sonst Zwischenwerte.
  let pending;
  function refresh() {
    apply();
    clearTimeout(pending);
    pending = setTimeout(read, 120);
  }

  function setBrand(id) {
    if (id === 'standard') delete root.dataset.ltqBrand; else root.dataset.ltqBrand = id;
    pressGroup('data-ltq-brand-option', id);
    for (const el of document.querySelectorAll('[data-ltq-brand-name]')) el.textContent = BRANDS[id].name;
    for (const el of document.querySelectorAll('[data-ltq-brand-initials]')) el.textContent = BRANDS[id].initials;
    refresh();
  }

  document.addEventListener('click', (e) => {
    const dir = e.target.closest('[data-ltq-dir]');
    if (dir) { root.dir = dir.dataset.ltqDir; pressGroup('data-ltq-dir', root.dir); return; }
    const brand = e.target.closest('[data-ltq-brand-option]');
    if (brand) { setBrand(brand.dataset.ltqBrandOption); return; }
    const font = e.target.closest('[data-ltq-font-option]');
    if (font) {
      if (font.dataset.ltqFontOption === 'readable') root.dataset.ltqFont = 'readable'; else delete root.dataset.ltqFont;
      pressGroup('data-ltq-font-option', font.dataset.ltqFontOption);
      return;
    }
    const busy = e.target.closest('[data-ltq-demo-busy]');
    if (busy) {
      busy.setAttribute('aria-busy', 'true');
      const label = busy.querySelector('.ltq-visually-hidden');
      if (label) label.textContent = 'Wird gespeichert';
      setTimeout(() => { busy.removeAttribute('aria-busy'); if (label) label.textContent = ''; }, 1800);
      return;
    }
    const motion = e.target.closest('[data-ltq-motion-demo]');
    if (motion) {
      const host = document.getElementById(motion.getAttribute('aria-controls'));
      const on = motion.getAttribute('aria-pressed') !== 'true';
      motion.setAttribute('aria-pressed', String(on));
      host?.classList.toggle('is-moved', on);
    }
  });

  for (const el of document.querySelectorAll('[data-space]')) el.style.inlineSize = `var(${el.dataset.space})`;
  for (const el of document.querySelectorAll('[data-radius]')) el.style.borderRadius = `var(${el.dataset.radius})`;
  for (const el of document.querySelectorAll('[data-shadow]')) el.style.boxShadow = `var(${el.dataset.shadow})`;
  for (const el of document.querySelectorAll('[data-duration]')) el.style.transitionDuration = `var(${el.dataset.duration})`;
  for (const el of document.querySelectorAll('input[data-indeterminate]')) el.indeterminate = true;

  document.addEventListener('ltq:colourmode', refresh);
  if (document.fonts?.ready) document.fonts.ready.then(refresh);
  if (document.readyState === 'complete') refresh(); else window.addEventListener('load', refresh, { once: true });
  pressGroup('data-ltq-dir', root.dir || 'ltr');
  setBrand(root.dataset.ltqBrand ?? 'standard');
})();
