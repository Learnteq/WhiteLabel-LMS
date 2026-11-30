// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
// Synchrones Startskript im head (vor den Stylesheets): setzt den gespeicherten Farbmodus vor dem Rendern des Inhalts.
// "System" braucht kein Skript, das löst tokens.css über prefers-color-scheme auf.
(() => {
  'use strict';
  const r = document.documentElement;
  let m = null;
  try { m = localStorage.getItem('ltq-colourmode'); } catch { /* Speicher gesperrt: Systemeinstellung gilt */ }
  if (m === 'light' || m === 'dark' || m === 'high-contrast') r.dataset.theme = m;
  else r.dataset.theme = 'system';
  const dark = r.dataset.theme === 'dark' || (r.dataset.theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
  r.dataset.bsTheme = dark ? 'dark' : 'light';
})();
