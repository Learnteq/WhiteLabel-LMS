// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Farbmodus-Umschalter nach US-E12-003.
//
// Bedienelemente (beliebig viele, alle zeigen denselben Zustand, AK6):
//   <button data-ltq-theme-toggle aria-pressed="false" aria-label="Dunkelmodus">
//       1 Klick wechselt zwischen Hell und Dunkel (AK5), aria-pressed zeigt den Zustand (AK4).
//   <button role="menuitemradio" data-ltq-theme-option="light|dark|system|high-contrast">
//       Auswahl im Menü, Zustand über aria-checked.
//   <button data-ltq-theme-option="..." aria-pressed="...">
//       Auswahl als segmentierte Schaltflächen, Zustand über aria-pressed.
//   <span data-ltq-theme-status></span>
//       zeigt den aktiven Modus als Text.
//
// Speicherung im Prototyp lokal (localStorage). Im Theme speichert dieselbe Funktion die
// Nutzerpräferenz per Webservice bzw. für nicht Angemeldete ein Cookie mit 365 Tagen (AK2, AK7).

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});

  const KEY = 'ltq-colourmode';
  const MODES = ['light', 'dark', 'system', 'high-contrast'];
  const LABEL = { light: 'Hell', dark: 'Dunkel', system: 'System', 'high-contrast': 'Hoher Kontrast' };
  const root = document.documentElement;
  const mqDark = matchMedia('(prefers-color-scheme: dark)');
  const mqMore = matchMedia('(prefers-contrast: more)');

  /** Gewählter Modus: light, dark, system oder high-contrast. */
  function getMode() {
    const m = root.dataset.theme;
    return MODES.includes(m) ? m : 'system';
  }

  /** Tatsächlich dargestellter Modus nach Auflösung von "system". */
  function getEffectiveMode(mode = getMode()) {
    if (mode !== 'system') return mode;
    if (mqMore.matches) return 'high-contrast';
    return mqDark.matches ? 'dark' : 'light';
  }

  function store(mode) {
    try {
      if (mode === 'system') localStorage.removeItem(KEY);
      else localStorage.setItem(KEY, mode);
    } catch { /* Speicher gesperrt: Wahl gilt bis zum Neuladen */ }
  }

  function sync() {
    const mode = getMode();
    const eff = getEffectiveMode(mode);
    root.dataset.bsTheme = eff === 'dark' ? 'dark' : 'light';
    for (const el of document.querySelectorAll('[data-ltq-theme-toggle]')) {
      el.setAttribute('aria-pressed', String(eff === 'dark'));
    }
    for (const el of document.querySelectorAll('[data-ltq-theme-option]')) {
      const on = el.dataset.ltqThemeOption === mode;
      if (el.getAttribute('role') === 'menuitemradio' || el.getAttribute('role') === 'radio') el.setAttribute('aria-checked', String(on));
      else el.setAttribute('aria-pressed', String(on));
    }
    for (const el of document.querySelectorAll('[data-ltq-theme-status]')) {
      el.textContent = mode === 'system' ? `System (${LABEL[eff]})` : LABEL[mode];
    }
  }

  /** Modus setzen, ohne Neuladen und ohne Übergangsanimation der Farben. */
  function setMode(mode, { persist = true } = {}) {
    if (!MODES.includes(mode)) return;
    root.classList.add('ltq-theme-switching');
    root.dataset.theme = mode;
    sync();
    if (persist) store(mode);
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('ltq-theme-switching')));
    document.dispatchEvent(new CustomEvent('ltq:colourmode', { detail: { mode, effective: getEffectiveMode(mode) } }));
  }

  function onClick(event) {
    const toggle = event.target.closest('[data-ltq-theme-toggle]');
    if (toggle) {
      setMode(getEffectiveMode() === 'dark' ? 'light' : 'dark');
      return;
    }
    const option = event.target.closest('[data-ltq-theme-option]');
    if (option) setMode(option.dataset.ltqThemeOption);
  }

  function init() {
    document.addEventListener('click', onClick);
    const onSystemChange = () => { if (getMode() === 'system') { sync(); document.dispatchEvent(new CustomEvent('ltq:colourmode', { detail: { mode: 'system', effective: getEffectiveMode() } })); } };
    mqDark.addEventListener('change', onSystemChange);
    mqMore.addEventListener('change', onSystemChange);
    // Gleicher Zustand in allen offenen Tabs
    window.addEventListener('storage', (e) => { if (e.key === KEY) setMode(e.newValue ?? 'system', { persist: false }); });
    sync();
  }

  init();

  ltq.theme = { getMode, getEffectiveMode, setMode, init };
})();
