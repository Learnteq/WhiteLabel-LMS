// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Verhalten der Lernenden-Screens (Login, Dashboard, Kursseite, Aufgabe, mobile Ansichten).
// Ergänzt ui.mjs (Menü, Dialog, Toast, Disclosure) um seitenspezifische Muster:
//   Zustände      [data-ltq-variant="a b"] ist nur im Zustand a oder b sichtbar; Wechsel über
//                 [data-ltq-demo-state] (Prototyp-Steuerung) oder ?zustand=... in der Adresse.
//   Ansage        [data-ltq-announce] ist der höfliche Live-Bereich der Seite.
//   Login         Formularprüfung mit Fokus auf das erste fehlerhafte Feld, Passwort anzeigen, SSO lädt.
//   Kursseite     Abschnitte ein- und ausklappen mit gemerktem Zustand, Ansicht kompakt oder
//                 ausführlich, manueller Abschluss mit Aktualisierung des Fortschritts.
//   Aufgabe       Einreichen mit Erklärung im Dialog, danach Eingangsbestätigung.
//   Dashboard     Kursfilter, Mitteilungen als gelesen markieren, erneut laden.
// Ohne JavaScript bleiben alle Inhalte sichtbar und alle Links nutzbar.

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});
  const { toast } = ltq.ui;

  const root = document.documentElement;
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

  function store(key, value) {
    try { if (value === undefined) return JSON.parse(localStorage.getItem(key) ?? 'null'); localStorage.setItem(key, JSON.stringify(value)); } catch { /* Speicher gesperrt: Zustand gilt bis zum Neuladen */ }
    return null;
  }

  /* ------------------------------------------------------------------ */
  /* Live-Ansage                                                         */
  /* ------------------------------------------------------------------ */

  function announce(text) {
    const region = $('[data-ltq-announce]');
    if (!region) return;
    region.textContent = '';
    setTimeout(() => { region.textContent = text; }, 60);
  }

  /* ------------------------------------------------------------------ */
  /* Zustände (leer, Fehler, Laden, Erfolg) als Varianten                */
  /* ------------------------------------------------------------------ */

  const LABELS = new Map();

  function setState(state, { announceChange = false } = {}) {
    root.dataset.ltqState = state;
    for (const el of $$('[data-ltq-variant]')) el.hidden = !el.dataset.ltqVariant.split(/\s+/).includes(state);
    for (const b of $$('[data-ltq-demo-state]')) b.setAttribute('aria-pressed', String(b.dataset.ltqDemoState === state));
    for (const el of $$('[aria-busy]')) if (el.hidden) el.setAttribute('aria-busy', 'false');
    for (const el of $$('[data-ltq-busy-in]')) el.setAttribute('aria-busy', String(el.dataset.ltqBusyIn === state));
    if (announceChange) announce(`Zustand: ${LABELS.get(state) ?? state}`);
  }

  function initStates() {
    for (const b of $$('[data-ltq-demo-state]')) LABELS.set(b.dataset.ltqDemoState, b.textContent.trim());
    const fromUrl = new URLSearchParams(location.search).get('zustand');
    const initial = fromUrl && LABELS.has(fromUrl) ? fromUrl : root.dataset.ltqState ?? 'standard';
    setState(initial);
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-demo-state]');
      if (b) { setState(b.dataset.ltqDemoState, { announceChange: true }); return; }
      const retry = e.target.closest('[data-ltq-retry]');
      if (retry) { setState('laden'); announce('Wird erneut geladen'); setTimeout(() => { setState('standard'); announce('Fristen wurden geladen'); }, 900); }
    });
  }

  /* ------------------------------------------------------------------ */
  /* Login                                                               */
  /* ------------------------------------------------------------------ */

  function fieldError(input, message) {
    const err = document.getElementById(input.dataset.ltqError);
    if (!err) return;
    const text = err.querySelector('[data-ltq-error-text]') ?? err;
    if (message) {
      text.textContent = message;
      err.hidden = false;
      input.setAttribute('aria-invalid', 'true');
    } else {
      err.hidden = true;
      input.removeAttribute('aria-invalid');
    }
  }

  function initLogin() {
    const form = $('[data-ltq-login]');
    if (!form) return;
    const user = $('#login-user', form);
    const pass = $('#login-pass', form);

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const submit = $('[type="submit"]', form);
      fieldError(user, user.value.trim() ? '' : 'Bitte geben Sie Ihren Benutzernamen oder Ihre E-Mail-Adresse ein.');
      fieldError(pass, pass.value ? '' : 'Bitte geben Sie Ihr Passwort ein.');
      const first = [user, pass].find((i) => i.getAttribute('aria-invalid') === 'true');
      if (first) {
        setState('standard');
        first.focus();
        announce('Das Formular enthält Fehler. ' + document.getElementById(first.dataset.ltqError).textContent.trim());
        return;
      }
      submit.setAttribute('aria-busy', 'true');
      setTimeout(() => {
        submit.setAttribute('aria-busy', 'false');
        // Im Prototyp gilt jedes Passwort außer "lindenau2026" als falsch, um den Fehlerzustand zu zeigen.
        if (pass.value !== 'lindenau2026') {
          setState('fehler');
          fieldError(pass, 'Das Passwort passt nicht zu diesem Benutzernamen.');
          pass.value = '';
          pass.focus();
        } else {
          setState('erfolg');
          announce('Anmeldung erfolgreich. Sie werden zum Dashboard weitergeleitet.');
        }
      }, 700);
    });

    for (const input of [user, pass]) {
      input.addEventListener('input', () => { if (input.getAttribute('aria-invalid') === 'true') fieldError(input, ''); });
    }

    document.addEventListener('click', (e) => {
      const t = e.target.closest('[data-ltq-password-toggle]');
      if (t) {
        const input = document.getElementById(t.getAttribute('aria-controls'));
        const show = t.getAttribute('aria-pressed') !== 'true';
        input.type = show ? 'text' : 'password';
        t.setAttribute('aria-pressed', String(show));
        return;
      }
      const sso = e.target.closest('[data-ltq-sso]');
      if (sso) {
        e.preventDefault();
        sso.setAttribute('aria-busy', 'true');
        announce(`Sie werden zu ${sso.dataset.ltqSso} weitergeleitet.`);
        setTimeout(() => sso.setAttribute('aria-busy', 'false'), 1800);
      }
    });

    // Fehlerzustand aus der Prototyp-Steuerung: Feld markieren wie nach einem echten Fehlversuch
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-demo-state]');
      if (!b) return;
      if (b.dataset.ltqDemoState === 'fehler') fieldError(pass, 'Das Passwort passt nicht zu diesem Benutzernamen.');
      else { fieldError(pass, ''); fieldError(user, ''); }
    });
  }

  /* ------------------------------------------------------------------ */
  /* Kursseite: Abschnitte, Ansicht, Abschluss                           */
  /* ------------------------------------------------------------------ */

  function setSection(btn, open) {
    btn.setAttribute('aria-expanded', String(open));
    const panel = document.getElementById(btn.getAttribute('aria-controls'));
    if (panel) panel.hidden = !open;
  }

  function initSections() {
    const toggles = $$('[data-ltq-section]');
    if (!toggles.length) return;
    const key = `ltq-sections-${root.dataset.ltqCourse ?? 'kurs'}`;
    const saved = store(key);
    if (saved && typeof saved === 'object') for (const b of toggles) if (b.dataset.ltqSection in saved) setSection(b, saved[b.dataset.ltqSection]);
    const persist = () => store(key, Object.fromEntries(toggles.map((b) => [b.dataset.ltqSection, b.getAttribute('aria-expanded') === 'true'])));
    const allBtn = $('[data-ltq-sections-all]');
    const syncAll = () => {
      if (!allBtn) return;
      const anyClosed = toggles.some((b) => b.getAttribute('aria-expanded') !== 'true');
      allBtn.querySelector('[data-ltq-label]').textContent = anyClosed ? 'Alle aufklappen' : 'Alle einklappen';
      allBtn.dataset.next = anyClosed ? 'open' : 'close';
    };
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-section]');
      if (b) { setSection(b, b.getAttribute('aria-expanded') !== 'true'); persist(); syncAll(); return; }
      if (allBtn && e.target.closest('[data-ltq-sections-all]')) {
        const open = allBtn.dataset.next === 'open';
        for (const t of toggles) setSection(t, open);
        persist(); syncAll();
        announce(open ? 'Alle Abschnitte aufgeklappt' : 'Alle Abschnitte eingeklappt');
      }
      // Sprung aus dem Kursindex: Zielabschnitt aufklappen
      const link = e.target.closest('a[href^="#"]');
      if (link) {
        const target = document.getElementById(link.getAttribute('href').slice(1));
        const section = target?.closest('[data-ltq-section-root]');
        const t = section && $('[data-ltq-section]', section);
        if (t && t.getAttribute('aria-expanded') !== 'true') { setSection(t, true); persist(); syncAll(); }
      }
    });
    syncAll();
  }

  function initView() {
    const main = $('[data-view]');
    const buttons = $$('[data-ltq-view]');
    if (!main || !buttons.length) return;
    const key = 'ltq-course-view';
    const apply = (v) => { main.dataset.view = v; for (const b of buttons) b.setAttribute('aria-pressed', String(b.dataset.ltqView === v)); };
    const saved = store(key);
    if (saved === 'kompakt' || saved === 'ausfuehrlich') apply(saved);
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-view]');
      if (!b) return;
      apply(b.dataset.ltqView);
      store(key, b.dataset.ltqView);
      announce(b.dataset.ltqView === 'kompakt' ? 'Kompakte Ansicht' : 'Ausführliche Ansicht mit Beschreibungen');
    });
  }

  function updateProgress(delta) {
    const p = $('[data-ltq-progress]');
    if (!p) return;
    const total = Number(p.dataset.total);
    const done = Math.max(0, Math.min(total, Number(p.dataset.done) + delta));
    p.dataset.done = String(done);
    const pct = Math.round((done / total) * 100);
    for (const el of $$('[data-ltq-progress-pct]')) el.textContent = `${pct} %`;
    for (const el of $$('[data-ltq-progress-count]')) el.textContent = `${done} von ${total}`;
    for (const el of $$('[data-ltq-progress-ring]')) {
      el.querySelector('.ltq-ring__fill')?.setAttribute('stroke-dasharray', `${pct} 100`);
      el.setAttribute('aria-label', `Kurs zu ${pct} Prozent abgeschlossen`);
    }
    for (const el of $$('progress[data-ltq-progress-bar]')) el.value = pct;
    return pct;
  }

  function initCompletion() {
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-complete]');
      if (!b) return;
      const done = b.dataset.done !== 'true';
      b.dataset.done = String(done);
      const name = b.dataset.ltqComplete;
      const cond = document.getElementById(b.dataset.cond);
      if (cond) {
        cond.classList.toggle('ltq-cond--done', done);
        cond.querySelector('use')?.setAttribute('href', done ? '#i-circle-check' : '#i-circle');
        cond.querySelector('[data-ltq-cond-state]').textContent = done ? 'erledigt' : 'offen';
      }
      const idx = $(`[data-ltq-index="${b.dataset.index}"]`);
      if (idx) {
        idx.classList.toggle('ltq-sidenav__status--done', done);
        idx.classList.toggle('ltq-sidenav__status--open', !done);
        idx.setAttribute('aria-label', done ? 'erledigt' : 'offen');
        idx.querySelector('use')?.setAttribute('href', done ? '#i-circle-check' : '#i-circle');
      }
      const sec = $(`[data-ltq-section-count="${b.dataset.section}"]`);
      if (sec) {
        const [d, t] = sec.dataset.value.split('/').map(Number);
        const nd = d + (done ? 1 : -1);
        sec.dataset.value = `${nd}/${t}`;
        sec.textContent = `${nd} von ${t} erledigt`;
        const bar = $(`progress[data-ltq-section-bar="${b.dataset.section}"]`);
        if (bar) bar.value = nd;
        const idxCount = $(`[data-ltq-index-count="${b.dataset.section}"]`);
        if (idxCount) idxCount.textContent = `${nd}/${t}`;
      }
      const pct = updateProgress(done ? 1 : -1);
      const msg = done ? `${name} als erledigt markiert. Kursfortschritt jetzt ${pct} Prozent.` : `Markierung für ${name} aufgehoben. Kursfortschritt jetzt ${pct} Prozent.`;
      toast({ title: done ? 'Als erledigt markiert' : 'Markierung aufgehoben', message: `${name}. Kursfortschritt jetzt ${pct} %.`, variant: done ? 'success' : 'info' });
      announce(msg);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Aufgabe: Einreichen                                                 */
  /* ------------------------------------------------------------------ */

  function initSubmit() {
    const dlg = $('#dlg-einreichen');
    if (!dlg) return;
    const check = $('#erklaerung', dlg);
    const err = $('#erklaerung-fehler', dlg);
    document.addEventListener('click', (e) => {
      if (!e.target.closest('[data-ltq-submit-confirm]')) return;
      if (!check.checked) {
        err.hidden = false;
        check.setAttribute('aria-invalid', 'true');
        check.focus();
        return;
      }
      dlg.close('bestaetigt');
    });
    check.addEventListener('change', () => { if (check.checked) { err.hidden = true; check.removeAttribute('aria-invalid'); } });
    dlg.addEventListener('close', () => {
      if (dlg.returnValue !== 'bestaetigt') return;
      check.checked = false;
      setState('eingereicht');
      requestAnimationFrame(() => {
        const h = $('[data-ltq-variant~="eingereicht"] h2');
        h?.focus();
      });
      toast({ title: 'Abgabe eingereicht', message: 'Eingangsbestätigung an lea.hoffmann@stud.hs-lindenau.de gesendet.', variant: 'success' });
    });
    const file = $('#datei');
    file?.addEventListener('change', () => {
      if (!file.files?.length) return;
      const f = file.files[0];
      if (f.size > 20 * 1024 * 1024) { setState('upload-fehler'); $('[data-ltq-variant~="upload-fehler"] h2')?.focus(); return; }
      setState('standard');
      announce(`${f.name} hochgeladen und als Entwurf gespeichert. Noch nicht eingereicht.`);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Dashboard: Kursfilter, Mitteilungen                                 */
  /* ------------------------------------------------------------------ */

  function initDashboard() {
    const status = $('[data-ltq-filter-status]');
    document.addEventListener('click', (e) => {
      const f = e.target.closest('[data-ltq-filter]');
      if (f) {
        const v = f.dataset.ltqFilter;
        for (const b of $$('[data-ltq-filter]')) b.setAttribute('aria-pressed', String(b === f));
        let n = 0;
        for (const card of $$('[data-ltq-course]')) {
          const show = v === 'alle' || card.dataset.ltqCourse.split(' ').includes(v);
          card.hidden = !show;
          if (show) n++;
        }
        if (status) status.textContent = `${n} ${n === 1 ? 'Kurs' : 'Kurse'} angezeigt`;
        return;
      }
      const read = e.target.closest('[data-ltq-mark-read]');
      if (read) {
        for (const el of $$('[data-unread]')) { el.removeAttribute('data-unread'); el.querySelector('.ltq-badge')?.remove(); }
        for (const el of $$('[data-ltq-notify-count]')) el.remove();
        for (const el of $$('[data-ltq-notify-btn]')) el.setAttribute('aria-label', 'Mitteilungen, keine neuen');
        read.disabled = true;
        announce('Alle Mitteilungen als gelesen markiert');
      }
    });
  }

  initStates();
  initLogin();
  initSections();
  initView();
  initCompletion();
  initSubmit();
  initDashboard();

  ltq.lernen = { announce, setState };
})();
