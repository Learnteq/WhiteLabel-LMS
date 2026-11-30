// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Verhalten der Verwaltungs-Screens: Steuerkonsole (08), Setup-Assistent (09) und Varianten.
//   Zustände       body[data-lv-state], Umschalter [data-lv-state-option], URL ?zustand=
//   Pakete         body[data-lv-ext], Umschalter [data-lv-ext-option], URL ?paket=
//   Konsole        Einstellungssuche (APG Combobox), Detailstufen, Geändert-Status, Zurücksetzen,
//                  Feature-Flags mit Vererbung Instanz, Kategorie, Schulung, Presets, Protokoll
//   Assistent      Schritte, Validierung mit Fehlerliste, Markenvorschau mit Kontrastprüfung
//   Entwurf        Entwurf mit Freigabe: Eingabe, Erzeugen, Prüfen, Übernehmen oder Verwerfen
// Alle Ansagen laufen über #lv-live (höflich) bzw. #lv-alert (dringend), ohne Fokuswechsel.

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});
  const { toast } = ltq.ui;

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const body = document.body;
  const page = body.dataset.lvPage;

  function say(msg, urgent = false) {
    const r = $(urgent ? '#lv-alert, #lt-alert' : '#lv-live, #lt-live');
    if (!r) return;
    r.textContent = '';
    setTimeout(() => { r.textContent = msg; }, 40);
  }
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* ohne Speicher weiter */ } },
  };
  const fmt = (n) => n.toFixed(2).replace('.', ',');

  /* ------------------------------------------------------------------ */
  /* Zustände und Pakete im Prototyp                                     */
  /* ------------------------------------------------------------------ */

  const STATE_LABEL = { standard: 'Standard', leer: 'Leer', laden: 'Laden', fehler: 'Fehler', erfolg: 'Erfolg' };
  const stateHooks = [];

  function setState(s, announce = true) {
    if (!STATE_LABEL[s]) return;
    body.dataset.lvState = s;
    for (const b of $$('[data-lv-state-option]')) if (b.closest('.ltq-segmented')) b.setAttribute('aria-pressed', String(b.dataset.lvStateOption === s));
    stateHooks.forEach((fn) => fn(s));
    if (announce) say(`Zustand ${STATE_LABEL[s]}`);
  }

  const EXT_LABEL = { ohne: 'Paket nicht installiert', aus: 'Paket installiert, Funktion nicht freigegeben', an: 'Funktion freigegeben', limit: 'Kontingent erschöpft' };
  const extHooks = [];
  function setExt(v, announce = true) {
    if (!EXT_LABEL[v]) return;
    body.dataset.lvExt = v;
    for (const b of $$('[data-lv-ext-option]')) b.setAttribute('aria-pressed', String(b.dataset.lvExtOption === v));
    extHooks.forEach((fn) => fn(v));
    if (announce) say(EXT_LABEL[v]);
  }
  const extHidden = (el) => {
    const c = el.closest('[data-lv-ext-when]');
    return !!c && body.dataset.lvExt && !c.dataset.lvExtWhen.split(' ').includes(body.dataset.lvExt);
  };

  function initStates() {
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lv-state-option]');
      if (b) setState(b.dataset.lvStateOption);
      const x = e.target.closest('[data-lv-ext-option]');
      if (x) setExt(x.dataset.lvExtOption);
    });
    const q = new URLSearchParams(location.search);
    if (q.get('paket') && body.dataset.lvExt) setExt(q.get('paket'), false);
    if (body.dataset.lvState) setState(q.get('zustand') && STATE_LABEL[q.get('zustand')] ? q.get('zustand') : body.dataset.lvState, false);
  }

  /* ------------------------------------------------------------------ */
  /* Tabs: Wechsel per Code, ausgeblendete Reiter überspringen           */
  /* ------------------------------------------------------------------ */

  function selectTabFor(el) {
    const panel = el.closest('[role="tabpanel"]');
    if (!panel) return;
    const tab = document.getElementById(panel.getAttribute('aria-labelledby'));
    if (tab && tab.getAttribute('aria-selected') !== 'true') tab.click();
  }

  function initTabSkipping() {
    for (const list of $$('[role="tablist"]')) {
      list.addEventListener('keydown', (e) => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
        const all = $$('[role="tab"]', list);
        const vis = all.filter((t) => !extHidden(t));
        if (vis.length === all.length) return;
        const i = vis.indexOf(document.activeElement);
        if (i < 0) return;
        const rtl = getComputedStyle(list).direction === 'rtl';
        const fwd = rtl ? 'ArrowLeft' : 'ArrowRight';
        let n = i;
        if (e.key === 'Home') n = 0; else if (e.key === 'End') n = vis.length - 1;
        else n = (i + (e.key === fwd ? 1 : -1) + vis.length) % vis.length;
        e.preventDefault();
        e.stopPropagation();
        vis[n].click();
      }, true);
    }
    extHooks.push(() => {
      const sel = $('[role="tab"][aria-selected="true"]');
      if (sel && extHidden(sel)) $('[role="tab"]')?.click();
    });
  }

  /* ================================================================== */
  /* Steuerkonsole                                                       */
  /* ================================================================== */

  const LEVEL_LABEL = { basis: 'Basis', erweitert: 'Erweitert', experte: 'Experte' };
  const LEVEL_RANK = { basis: 0, erweitert: 1, experte: 2 };

  const ctrlValue = (c) => (c.type === 'checkbox' ? (c.checked ? 'on' : 'off') : c.value);
  function setCtrl(c, v) { if (c.type === 'checkbox') c.checked = v === 'on'; else c.value = v; }
  const settingCtrls = (s) => $$('input:not([type="file"]), select, textarea', s).filter((c) => !c.disabled && c.dataset.lvDefault !== undefined);
  const settingName = (s) => $('.ltq-setting__label', s)?.textContent.trim() ?? '';

  function initConsole() {
    const settings = $$('.ltq-setting');
    const snapshot = new Map();
    for (const s of settings) for (const c of settingCtrls(s)) snapshot.set(c, ctrlValue(c));

    /* Detailstufe als Nutzerpräferenz (US-E14-003 AK2) */
    function setLevel(l, announce = true) {
      if (!LEVEL_LABEL[l]) return;
      body.dataset.lvLevel = l;
      for (const b of $$('.ltq-segmented [data-lv-level-option]')) b.setAttribute('aria-pressed', String(b.dataset.lvLevelOption === l));
      store.set('ltq-console-level', l);
      updateHiddenNotes();
      if (announce) say(`Detailstufe ${LEVEL_LABEL[l]}`);
    }
    const tierHidden = (s) => s.dataset.lvTier && LEVEL_RANK[s.dataset.lvTier] > LEVEL_RANK[body.dataset.lvLevel];

    /* Hinweis „n geänderte Einstellungen ausgeblendet“ (US-E14-003 AK3) */
    function updateHiddenNotes() {
      for (const note of $$('[data-lv-hidden-note]')) {
        const group = note.closest('.ltq-setgroup');
        const n = $$('.ltq-setting--changed', group).filter(tierHidden).length;
        note.hidden = n === 0;
        $('[data-lv-hidden-note-text]', note).textContent = n === 1 ? '1 geänderte Einstellung in einer ausgeblendeten Stufe' : `${n} geänderte Einstellungen in ausgeblendeten Stufen`;
      }
    }

    /* Geändert-Status gegen den Standard, Speichern-Leiste gegen den gespeicherten Stand */
    function refreshSetting(s) {
      const ctrls = settingCtrls(s);
      if (!ctrls.length) return;
      const changed = ctrls.some((c) => ctrlValue(c) !== c.dataset.lvDefault);
      s.classList.toggle('ltq-setting--changed', changed);
      const badge = $('[data-lv-changed-badge]', s);
      if (badge) badge.hidden = !changed;
      const reset = $('[data-lv-reset]', s);
      if (reset) reset.hidden = !changed;
      for (const sw of $$('.ltq-switch input', s)) { const st = $('.ltq-switch__state', sw.closest('.ltq-switch')); if (st) st.textContent = sw.checked ? 'an' : 'aus'; }
    }
    function refreshGroups() {
      for (const g of $$('.ltq-setgroup')) {
        const n = $$('.ltq-setting--changed', g).length;
        const b = $('[data-lv-group-changed]', g);
        if (b) { b.textContent = `${n} geändert`; b.hidden = n === 0; }
      }
      updateHiddenNotes();
    }
    function dirtySettings() {
      return settings.filter((s) => settingCtrls(s).some((c) => snapshot.get(c) !== ctrlValue(c)));
    }
    function refreshSavebar() {
      const bar = $('[data-lv-savebar]');
      if (!bar) return;
      if (body.dataset.lvState === 'fehler') { bar.hidden = false; $('[data-lv-savebar-text]', bar).textContent = '3 Änderungen nicht gespeichert'; return; }
      const n = dirtySettings().length;
      bar.hidden = n === 0;
      $('[data-lv-savebar-text]', bar).textContent = n === 1 ? '1 ungespeicherte Änderung' : `${n} ungespeicherte Änderungen`;
    }
    function onChange(s) { refreshSetting(s); refreshGroups(); refreshSavebar(); }

    for (const s of settings) refreshSetting(s);
    refreshGroups();

    document.addEventListener('change', (e) => {
      const s = e.target.closest('.ltq-setting');
      if (s && settingCtrls(s).includes(e.target)) onChange(s);
    });
    document.addEventListener('input', (e) => {
      const s = e.target.closest('.ltq-setting');
      if (s && e.target.matches('input[type="number"], input[type="text"], input[type="email"], textarea')) onChange(s);
    });

    document.addEventListener('click', (e) => {
      const lv = e.target.closest('[data-lv-level-option]');
      if (lv) setLevel(lv.dataset.lvLevelOption);

      const r = e.target.closest('[data-lv-reset]');
      if (r) {
        const s = r.closest('.ltq-setting');
        for (const c of settingCtrls(s)) setCtrl(c, c.dataset.lvDefault);
        onChange(s);
        settingCtrls(s)[0]?.focus();
        say(`${settingName(s)} auf Standard zurückgesetzt, noch nicht gespeichert`);
      }

      if (e.target.closest('[data-lv-save]')) {
        const n = dirtySettings().length;
        for (const s of settings) for (const c of settingCtrls(s)) snapshot.set(c, ctrlValue(c));
        refreshSavebar();
        toast({ title: n === 1 ? '1 Änderung gespeichert' : `${n} Änderungen gespeichert`, message: 'Im Änderungsprotokoll vermerkt.' });
        $('#cmd-input')?.focus();
      }
      if (e.target.closest('[data-lv-discard]')) {
        for (const [c, v] of snapshot) setCtrl(c, v);
        for (const s of settings) refreshSetting(s);
        refreshGroups();
        refreshSavebar();
        say('Änderungen verworfen');
        $('#cmd-input')?.focus();
      }

      const area = e.target.closest('[data-lv-area-link]');
      if (area) { e.preventDefault(); showArea(area.dataset.lvAreaLink, true); }

      const gt = e.target.closest('[data-lv-goto-tab]');
      if (gt) document.getElementById(gt.dataset.lvGotoTab)?.click();

      if (e.target.closest('[data-lv-changed-filter]')) {
        $('#tab-settings')?.click();
        const sw = $('#changed-only');
        if (sw && !sw.checked) { sw.checked = true; sw.dispatchEvent(new Event('change', { bubbles: true })); }
        sw?.focus();
      }
    });

    $('#changed-only')?.addEventListener('change', (e) => {
      body.dataset.lvChangedOnly = String(e.target.checked);
      say(e.target.checked ? `Nur geänderte Einstellungen: ${$$('.ltq-setting--changed').length} sichtbar` : 'Alle Einstellungen sichtbar');
    });

    function showArea(id, focus) {
      for (const a of $$('[data-lv-area]')) a.hidden = a.id !== id;
      for (const l of $$('[data-lv-area-link]')) { if (l.dataset.lvAreaLink === id) l.setAttribute('aria-current', 'true'); else l.removeAttribute('aria-current'); }
      if (focus) $(`#${id} h2`)?.focus();
    }

    /* Gruppe zurücksetzen (US-E14-013 AK2) */
    let resetTarget = null;
    document.addEventListener('click', (e) => {
      const g = e.target.closest('[data-lv-group-reset]');
      if (!g) return;
      resetTarget = document.getElementById(g.dataset.lvGroupReset);
      const n = $$('.ltq-setting--changed', resetTarget).length;
      $('[data-lv-reset-name]').textContent = resetTarget.dataset.lvGroup;
      $('[data-lv-reset-count]').textContent = n === 1 ? '1 Wert' : `${n} Werte`;
    });
    $('#dlg-reset')?.addEventListener('close', (e) => {
      if (e.target.returnValue !== 'bestaetigt' || !resetTarget) return;
      const list = $$('.ltq-setting--changed', resetTarget);
      for (const s of list) { for (const c of settingCtrls(s)) { setCtrl(c, c.dataset.lvDefault); snapshot.set(c, c.dataset.lvDefault); } refreshSetting(s); }
      refreshGroups();
      refreshSavebar();
      toast({ title: `${resetTarget.dataset.lvGroup} zurückgesetzt`, message: `${list.length} Werte auf Standard, im Änderungsprotokoll vermerkt.` });
    });

    /* Fehlerzustand: ungültiger Wert im Feld */
    const invalid = $('#c-pw-length');
    stateHooks.push((s) => {
      if (invalid) {
        if (s === 'fehler') { invalid.value = '4'; invalid.setAttribute('aria-invalid', 'true'); }
        else if (invalid.getAttribute('aria-invalid')) { invalid.value = snapshot.get(invalid) ?? '12'; invalid.removeAttribute('aria-invalid'); }
        refreshSetting(invalid.closest('.ltq-setting'));
      }
      refreshSavebar();
    });

    initSearch({ showArea, setLevel, tierHidden });
    initFlags();
    initPresetsAndLog();

    const saved = store.get('ltq-console-level');
    setLevel(saved && LEVEL_LABEL[saved] ? saved : body.dataset.lvLevel, false);

    /* Taste / bzw. Strg+K öffnet die Suche */
    document.addEventListener('keydown', (e) => {
      const typing = e.target.closest('input, textarea, select, [contenteditable="true"]');
      if ((e.key === '/' && !typing) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
        if (document.querySelector('dialog[open]')) return;
        e.preventDefault();
        $('#cmd-input')?.focus();
      }
    });
  }

  /* ------------------------------------------------------------------ */
  /* Einstellungssuche: Combobox mit Listbox (WAI-ARIA APG)               */
  /* ------------------------------------------------------------------ */

  function initSearch({ showArea, setLevel, tierHidden }) {
    const input = $('#cmd-input');
    if (!input) return;
    const panel = $('#cmd-panel');
    const list = $('#cmd-list');
    const empty = $('#cmd-empty');
    const status = $('#cmd-status');
    let results = [];
    let active = -1;
    let statusTimer;

    const norm = (t) => t.toLowerCase().normalize('NFC');
    function entries() {
      const out = [];
      for (const s of $$('.ltq-setting')) {
        if (extHidden(s)) continue;
        const area = s.closest('[data-lv-area]') ? $('h2', s.closest('[data-lv-area]'))?.textContent.trim() : $('h2', s.closest('[role="tabpanel"]'))?.textContent.trim();
        const group = s.closest('[data-lv-group]')?.dataset.lvGroup ?? '';
        const mod = s.dataset.lvModule;
        const modOff = mod && $(`[data-lv-mod="${mod}"]`)?.dataset.lvOn === 'false';
        out.push({ kind: 'setting', el: s, title: settingName(s), desc: $('.ltq-setting__desc', s)?.textContent.trim() ?? '', path: [area, group].filter(Boolean).join(' › '), terms: s.dataset.lvTerms ?? '', modOff, mod, changed: s.classList.contains('ltq-setting--changed') });
      }
      for (const m of $$('.ltq-mod[data-lv-mod]')) {
        if (extHidden(m)) continue;
        out.push({ kind: 'module', el: m, title: $('.ltq-mod__title', m).firstChild.textContent.trim(), desc: $('.ltq-mod__desc', m)?.textContent.trim() ?? '', path: 'Module und Funktionen', terms: m.dataset.lvMod, modOff: m.dataset.lvOn === 'false', mod: m.dataset.lvMod });
      }
      return out;
    }
    function score(e, tokens) {
      let total = 0;
      let hits = 0;
      const t = norm(e.title), g = norm(e.path), k = norm(e.terms), d = norm(e.desc);
      for (const tok of tokens) {
        let s = 0;
        if (t.includes(tok)) s += t.startsWith(tok) ? 6 : 5;
        if (k.split(/\s+/).some((w) => w.startsWith(tok) || tok.startsWith(w) && w.length > 4)) s += 3;
        if (g.includes(tok)) s += 2;
        if (d.includes(tok)) s += 1;
        if (s) hits++;
        total += s;
      }
      return hits ? total + hits * 2 : 0;
    }
    function highlight(text, tokens) {
      const frag = document.createDocumentFragment();
      const low = norm(text);
      let i = 0;
      while (i < text.length) {
        let best = null;
        for (const tok of tokens) { const p = low.indexOf(tok, i); if (p >= 0 && (best === null || p < best.p)) best = { p, l: tok.length }; }
        if (!best) { frag.append(text.slice(i)); break; }
        frag.append(text.slice(i, best.p));
        const m = document.createElement('mark');
        m.textContent = text.slice(best.p, best.p + best.l);
        frag.append(m);
        i = best.p + best.l;
      }
      return frag;
    }
    const icon = (name) => {
      const ns = 'http://www.w3.org/2000/svg';
      const svg = document.createElementNS(ns, 'svg');
      svg.setAttribute('class', 'ltq-icon');
      svg.setAttribute('aria-hidden', 'true');
      const use = document.createElementNS(ns, 'use');
      use.setAttribute('href', `#i-${name}`);
      svg.append(use);
      return svg;
    };

    function open(v) { panel.hidden = !v; input.setAttribute('aria-expanded', String(v)); if (!v) { input.removeAttribute('aria-activedescendant'); active = -1; } }
    function setActive(i) {
      const opts = $$('[role="option"]', list);
      if (!opts.length) return;
      active = (i + opts.length) % opts.length;
      opts.forEach((o, n) => o.setAttribute('aria-selected', String(n === active)));
      input.setAttribute('aria-activedescendant', opts[active].id);
      opts[active].scrollIntoView({ block: 'nearest' });
    }

    function render() {
      const q = input.value.trim();
      clearTimeout(statusTimer);
      if (q.length < 2) { open(false); status.textContent = ''; return; }
      const t0 = performance.now();
      const tokens = norm(q).split(/[\s,]+/).filter((w) => w.length > 1);
      results = entries().map((e) => ({ e, s: score(e, tokens) })).filter((r) => r.s > 0).sort((a, b) => b.s - a.s).slice(0, 8).map((r) => r.e);
      const ms = Math.max(1, Math.round(performance.now() - t0));
      list.replaceChildren();
      results.forEach((e, n) => {
        const li = document.createElement('li');
        li.className = 'ltq-cmdsearch__option';
        li.id = `cmd-opt-${n}`;
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        const ic = document.createElement('span');
        ic.className = 'ltq-cmdsearch__optionicon';
        ic.append(icon(e.kind === 'module' ? 'puzzle-piece' : 'sliders'));
        const tx = document.createElement('span');
        tx.className = 'ltq-cmdsearch__optiontext';
        const path = document.createElement('span'); path.className = 'ltq-cmdsearch__path'; path.textContent = e.kind === 'module' ? 'Module und Funktionen' : e.path;
        const title = document.createElement('span'); title.className = 'ltq-cmdsearch__title'; title.append(highlight(e.title, tokens));
        const desc = document.createElement('span'); desc.className = 'ltq-cmdsearch__desc'; desc.append(highlight(e.desc.length > 110 ? `${e.desc.slice(0, 108)}…` : e.desc, tokens));
        tx.append(path, title, desc);
        const meta = document.createElement('span');
        if (e.modOff) { meta.className = 'ltq-badge ltq-badge--warning'; meta.append(icon('power-off'), 'Modul aus'); }
        else if (e.changed) { meta.className = 'ltq-badge ltq-badge--primary'; meta.textContent = 'Geändert'; }
        li.append(ic, tx, meta);
        li.addEventListener('mousedown', (ev) => ev.preventDefault());
        li.addEventListener('click', () => choose(n));
        list.append(li);
      });
      empty.hidden = results.length > 0;
      $('[data-lv-cmd-term]', empty).textContent = q;
      open(true);
      statusTimer = setTimeout(() => {
        status.textContent = results.length ? `${results.length} Treffer in ${ms} ms. Pfeiltasten zum Auswählen.` : `Keine Treffer für ${q}`;
      }, 350);
    }

    function choose(n) {
      const e = results[n];
      if (!e) return;
      open(false);
      if (e.kind === 'module') { openModule(e.mod); input.value = ''; return; }
      const s = e.el;
      selectTabFor(s);
      const areaEl = s.closest('[data-lv-area]');
      if (areaEl) showArea(areaEl.id, false);
      if (tierHidden(s)) { setLevel(s.dataset.lvTier, false); }
      const sw = $('#changed-only');
      if (sw?.checked && !s.classList.contains('ltq-setting--changed')) { sw.checked = false; body.dataset.lvChangedOnly = 'false'; }
      const gbody = s.closest('.ltq-setgroup__body');
      if (gbody?.hidden) {
        gbody.hidden = false;
        $(`[aria-controls="${gbody.id}"]`)?.setAttribute('aria-expanded', 'true');
      }
      s.classList.remove('ltq-setting--target');
      void s.offsetWidth;
      s.classList.add('ltq-setting--target');
      setTimeout(() => s.classList.remove('ltq-setting--target'), 2600);
      const target = settingCtrls(s)[0] ?? $('button, a[href]', s);
      s.scrollIntoView({ block: 'center' });
      if (target) target.focus({ preventScroll: true });
      else { s.tabIndex = -1; s.focus({ preventScroll: true }); }
      say(`${e.title} geöffnet${e.path ? ` in ${e.path}` : ''}${e.modOff ? '. Das zugehörige Modul ist aus' : ''}`);
      input.value = '';
    }

    input.addEventListener('input', render);
    input.addEventListener('focus', () => { if (input.value.trim().length > 1) render(); });
    input.addEventListener('blur', () => setTimeout(() => open(false), 120));
    input.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (panel.hidden) render(); setActive(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
      else if (e.key === 'Enter') { if (!panel.hidden && results.length) { e.preventDefault(); choose(active < 0 ? 0 : active); } }
      else if (e.key === 'Escape') { if (!panel.hidden) { e.preventDefault(); open(false); } else if (input.value) { e.preventDefault(); input.value = ''; } }
    });
  }

  /* ------------------------------------------------------------------ */
  /* Feature-Flags mit Vererbung (US-E14-004 bis 006, US-E14-010)         */
  /* ------------------------------------------------------------------ */

  const CATS = { pflicht: 'Pflichtschulungen', onboarding: 'Onboarding', fach: 'Fachtrainings', fuehrung: 'Führung' };
  const COURSES = {
    dsgvo: { name: 'Datenschutz-Grundschulung 2027', cat: 'pflicht' },
    lager: { name: 'Arbeitsschutz im Lager Nord', cat: 'pflicht' },
    onb1: { name: 'Onboarding Woche 1', cat: 'onboarding' },
    feedback: { name: 'Feedbackgespräche führen', cat: 'fuehrung' },
  };
  const REQUIRES = { compliance: ['pdfua'], teamview: ['compliance'] };
  const flags = { inst: {}, cat: { pflicht: { teamview: true } }, course: { lager: { teamview: false }, onb1: { exam: false } } };
  const scope = { level: 'instanz', cat: 'pflicht', course: 'lager' };
  let openModule = () => {};

  function initFlags() {
    const mods = $$('.ltq-mod[data-lv-mod]');
    if (!mods.length) return;
    const NAME = {};
    for (const m of mods) {
      const k = m.dataset.lvMod;
      NAME[k] = $('.ltq-mod__title', m).firstChild.textContent.trim();
      flags.inst[k] = $('[data-lv-flag]', m).checked;
      const side = $('.ltq-mod__side', m);
      const rb = document.createElement('button');
      rb.type = 'button';
      rb.className = 'ltq-btn ltq-btn--link';
      rb.dataset.lvInheritReset = k;
      rb.hidden = true;
      rb.textContent = 'Vererbung wiederherstellen';
      const sr = document.createElement('span'); sr.className = 'ltq-visually-hidden'; sr.textContent = `: ${NAME[k]}`;
      rb.append(sr);
      side.append(rb);
    }

    function resolve(k, level = scope.level, cat = scope.cat, course = scope.course) {
      if (level === 'kurs') {
        const c = COURSES[course];
        if (flags.course[course]?.[k] !== undefined) return { v: flags.course[course][k], own: true, from: 'Schulung' };
        if (flags.cat[c.cat]?.[k] !== undefined) return { v: flags.cat[c.cat][k], own: false, from: `Kategorie ${CATS[c.cat]}` };
        return { v: flags.inst[k], own: false, from: 'Instanz' };
      }
      if (level === 'kategorie') {
        if (flags.cat[cat]?.[k] !== undefined) return { v: flags.cat[cat][k], own: true, from: 'Kategorie' };
        return { v: flags.inst[k], own: false, from: 'Instanz' };
      }
      return { v: flags.inst[k], own: true, from: 'Instanz' };
    }
    const ctxName = () => (scope.level === 'kurs' ? `Schulung ${COURSES[scope.course].name}` : scope.level === 'kategorie' ? `Kategorie ${CATS[scope.cat]}` : 'die ganze Instanz');
    const onAnywhere = (k) => flags.inst[k] || Object.values(flags.cat).some((o) => o[k]) || Object.values(flags.course).some((o) => o[k]);

    function deviations() {
      const rows = [];
      for (const [cat, o] of Object.entries(flags.cat)) for (const [k, v] of Object.entries(o)) rows.push({ level: 'kategorie', id: cat, ctx: `Kategorie ${CATS[cat]}`, k, v, inh: flags.inst[k], from: 'Instanz' });
      for (const [c, o] of Object.entries(flags.course)) for (const [k, v] of Object.entries(o)) {
        const parent = flags.cat[COURSES[c].cat]?.[k];
        rows.push({ level: 'kurs', id: c, ctx: COURSES[c].name, k, v, inh: parent ?? flags.inst[k], from: parent === undefined ? 'Instanz' : 'Kategorie' });
      }
      return rows;
    }
    const onoff = (v) => { const s = document.createElement('span'); s.className = `ltq-onoff ltq-onoff--${v ? 'on' : 'off'}`; s.textContent = v ? 'an' : 'aus'; return s; };

    function render() {
      for (const m of mods) {
        const k = m.dataset.lvMod;
        const r = resolve(k);
        const sw = $('[data-lv-flag]', m);
        sw.checked = r.v;
        m.dataset.lvOn = String(r.v);
        $('[data-lv-flag-state]', m).textContent = r.v ? 'an' : 'aus';
        const o = $('[data-lv-origin]', m);
        o.classList.toggle('ltq-origin--own', scope.level !== 'instanz' && r.own);
        o.textContent = scope.level === 'instanz' ? 'Instanzwert' : r.own ? `eigener Wert` : `erbt von ${r.from}`;
        $('[data-lv-inherit-reset]', m).hidden = !(scope.level !== 'instanz' && r.own);
      }
      const instOn = Object.values(flags.inst).filter(Boolean).length;
      const total = mods.length;
      $('[data-lv-kpi-mods]') && ($('[data-lv-kpi-mods]').textContent = `${instOn} von ${total}`);
      const on = mods.filter((m) => m.dataset.lvOn === 'true').length;
      $('[data-lv-count-on]') && ($('[data-lv-count-on]').textContent = String(on));
      $('[data-lv-count-off]') && ($('[data-lv-count-off]').textContent = String(total - on));
      const dev = deviations();
      const badge = $('[data-lv-dev-count]');
      if (badge) { badge.textContent = dev.length === 1 ? '1 Abweichung' : `${dev.length} Abweichungen`; badge.hidden = dev.length === 0; }
      const tb = $('[data-lv-dev-rows]');
      if (tb) {
        tb.replaceChildren();
        for (const d of dev) {
          const tr = document.createElement('tr');
          const th = document.createElement('th'); th.scope = 'row'; th.textContent = d.ctx;
          const td1 = document.createElement('td'); td1.textContent = NAME[d.k];
          const td2 = document.createElement('td'); td2.append(onoff(d.v));
          const td3 = document.createElement('td'); td3.append(onoff(d.inh), ` von ${d.from}`);
          const td4 = document.createElement('td');
          const b = document.createElement('button'); b.type = 'button'; b.className = 'ltq-btn ltq-btn--ghost ltq-btn--sm';
          b.textContent = 'Öffnen';
          const sr = document.createElement('span'); sr.className = 'ltq-visually-hidden'; sr.textContent = `: ${NAME[d.k]} in ${d.ctx}`;
          b.append(sr);
          b.addEventListener('click', () => { setScope(d.level, d.id); $(`[data-lv-mod="${d.k}"] [data-lv-flag]`)?.focus(); });
          td4.append(b);
          tr.append(th, td1, td2, td3, td4);
          tb.append(tr);
        }
        if (!dev.length) { const tr = document.createElement('tr'); const td = document.createElement('td'); td.colSpan = 5; td.textContent = 'Keine Abweichungen. Alle Kategorien und Schulungen erben die Instanzwerte.'; tr.append(td); tb.append(tr); }
      }
      applyFilter();
    }

    let filter = 'alle';
    function applyFilter() { for (const m of mods) m.hidden = filter !== 'alle' && (filter === 'an') !== (m.dataset.lvOn === 'true'); }

    function setScope(level, id) {
      scope.level = level;
      if (level === 'kategorie' && id) { scope.cat = id; $('#scope-cat').value = id; }
      if (level === 'kurs' && id) { scope.course = id; $('#scope-course').value = id; }
      for (const b of $$('[data-lv-scope-option]')) b.setAttribute('aria-pressed', String(b.dataset.lvScopeOption === level));
      for (const f of $$('[data-lv-scope-field]')) f.hidden = f.dataset.lvScopeField !== level;
      const note = $('[data-lv-scope-note]');
      if (note) note.textContent = level === 'instanz' ? 'Instanzwerte gelten überall, wo keine Kategorie und keine Schulung abweicht.' : level === 'kategorie' ? 'Werte dieser Kategorie gelten für alle Schulungen darin und in Unterkategorien.' : 'Ein Schulungswert gilt nur für diese Schulung und hat Vorrang.';
      render();
      const own = mods.filter((m) => resolve(m.dataset.lvMod).own && level !== 'instanz').length;
      say(`Ebene ${level === 'kurs' ? 'Schulung' : level === 'kategorie' ? 'Kategorie' : 'Instanz'}${level === 'instanz' ? '' : `: ${level === 'kurs' ? COURSES[scope.course].name : CATS[scope.cat]}, ${own === 1 ? '1 eigener Wert' : `${own} eigene Werte`}`}`);
    }

    function setFlag(k, v) {
      if (scope.level === 'instanz') flags.inst[k] = v;
      else if (scope.level === 'kategorie') (flags.cat[scope.cat] ??= {})[k] = v;
      else (flags.course[scope.course] ??= {})[k] = v;
    }
    const dependents = (k) => Object.entries(REQUIRES).filter(([d, req]) => req.includes(k) && (scope.level === 'instanz' ? onAnywhere(d) : resolve(d).v)).map(([d]) => d);

    let pending = null;
    document.addEventListener('change', (e) => {
      const sw = e.target.closest('[data-lv-flag]');
      if (!sw) return;
      const k = sw.dataset.lvFlag;
      if (!sw.checked) {
        const deps = dependents(k);
        pending = { k, deps, sw };
        const facts = $(`[data-lv-mod="${k}"] .ltq-mod__facts span`);
        const rec = facts?.textContent.trim() ?? '';
        $('[data-lv-flag-dlg-name]').textContent = NAME[k];
        $('[data-lv-flag-dlg-records]').textContent = /^\d/.test(rec) ? rec : 'Alle vorhandenen Daten';
        $('[data-lv-flag-dlg-scope]').textContent = scope.level === 'instanz' ? 'auf der ganzen Instanz' : `in ${ctxName()}`;
        const dbox = $('[data-lv-flag-dlg-deps]');
        dbox.hidden = !deps.length;
        $('[data-lv-flag-dlg-deps-text]').textContent = deps.length ? `${deps.map((d) => NAME[d]).join(', ')} ${deps.length === 1 ? 'setzt' : 'setzen'} dieses Modul voraus und ${deps.length === 1 ? 'wird' : 'werden'} ebenfalls ausgeschaltet.` : '';
        $('[data-lv-flag-dlg-confirm]').textContent = deps.length ? 'Beide ausschalten' : 'Ausschalten';
        const dlg = $('#dlg-flag');
        dlg.showModal();
        return;
      }
      const missing = (REQUIRES[k] ?? []).filter((r) => !resolve(r).v);
      setFlag(k, true);
      missing.forEach((r) => setFlag(r, true));
      render();
      const msg = `${NAME[k]} eingeschaltet für ${ctxName()}`;
      if (missing.length) toast({ title: msg, message: `${missing.map((r) => NAME[r]).join(', ')} wurde mit eingeschaltet, weil ${NAME[k]} es voraussetzt.`, variant: 'info' });
      else say(msg);
    });
    $('#dlg-flag')?.addEventListener('close', (e) => {
      if (!pending) return;
      const { k, deps, sw } = pending;
      pending = null;
      if (e.target.returnValue === 'bestaetigt') {
        setFlag(k, false);
        deps.forEach((d) => setFlag(d, false));
        render();
        toast({ title: `${NAME[k]} ausgeschaltet`, message: `Für ${ctxName()}. Alle Daten bleiben erhalten.${deps.length ? ` Ebenfalls aus: ${deps.map((d) => NAME[d]).join(', ')}.` : ''}` });
      } else { sw.checked = true; render(); say('Abgebrochen, Modul bleibt eingeschaltet'); }
      setTimeout(() => sw.focus(), 0);
    });

    document.addEventListener('click', (e) => {
      const so = e.target.closest('[data-lv-scope-option]');
      if (so) setScope(so.dataset.lvScopeOption);
      const ir = e.target.closest('[data-lv-inherit-reset]');
      if (ir) {
        const k = ir.dataset.lvInheritReset;
        if (scope.level === 'kategorie') delete flags.cat[scope.cat]?.[k];
        if (scope.level === 'kurs') delete flags.course[scope.course]?.[k];
        render();
        const r = resolve(k);
        $(`[data-lv-mod="${k}"] [data-lv-flag]`)?.focus();
        say(`${NAME[k]} erbt wieder von ${r.from}: ${r.v ? 'an' : 'aus'}`);
      }
      const fc = e.target.closest('[data-lv-modfilter]');
      if (fc) {
        filter = fc.dataset.lvModfilter;
        for (const b of $$('[data-lv-modfilter]')) b.setAttribute('aria-pressed', String(b === fc));
        applyFilter();
        say(`${mods.filter((m) => !m.hidden).length} Module angezeigt`);
      }
      const sh = e.target.closest('[data-lv-inherit-show]');
      if (sh) showChain(sh.dataset.lvInheritShow, true);
      const gm = e.target.closest('[data-lv-goto-mod]');
      if (gm) openModule(gm.dataset.lvGotoMod);
    });
    $('#scope-cat')?.addEventListener('change', (e) => setScope('kategorie', e.target.value));
    $('#scope-course')?.addEventListener('change', (e) => setScope('kurs', e.target.value));

    function showChain(k, focus) {
      const course = scope.level === 'kategorie' ? Object.keys(COURSES).find((c) => COURSES[c].cat === scope.cat) : scope.course;
      const cat = scope.level === 'kategorie' ? scope.cat : COURSES[course].cat;
      const nodes = [
        { level: 'Instanz', ctx: 'lernen.corvana-academy.de', v: flags.inst[k], own: true, label: 'Instanzwert' },
      ];
      const cv = flags.cat[cat]?.[k];
      nodes.push({ level: 'Kategorie', ctx: CATS[cat], v: cv ?? flags.inst[k], own: cv !== undefined, label: cv !== undefined ? 'eigener Wert' : 'erbt' });
      if (course) {
        const kv = flags.course[course]?.[k];
        nodes.push({ level: 'Schulung', ctx: COURSES[course].name, v: kv ?? cv ?? flags.inst[k], own: kv !== undefined, label: kv !== undefined ? 'eigener Wert' : 'erbt' });
      }
      const ol = $('[data-lv-inherit-chain]');
      ol.replaceChildren();
      nodes.forEach((n, i) => {
        const li = document.createElement('li');
        li.className = `ltq-inherit__node${n.own && i > 0 ? ' ltq-inherit__node--own' : ''}${i === nodes.length - 1 ? ' ltq-inherit__node--effective' : ''}`;
        const a = document.createElement('span'); a.className = 'ltq-inherit__level'; a.textContent = n.level;
        const b = document.createElement('span'); b.className = 'ltq-inherit__ctx'; b.textContent = n.ctx;
        const c = document.createElement('span'); c.className = 'ltq-inherit__value';
        const o = document.createElement('span'); o.className = `ltq-origin${n.own && i > 0 ? ' ltq-origin--own' : ''}`; o.textContent = i === nodes.length - 1 ? `${n.label}, gilt` : n.label;
        c.append(onoff(n.v), o);
        li.append(a, b, c);
        ol.append(li);
      });
      $('[data-lv-inherit-name]').textContent = NAME[k];
      if (focus) { $('#inherit-h').focus(); say(`Vererbung für ${NAME[k]}: wirksam ${nodes.at(-1).v ? 'an' : 'aus'} in ${nodes.at(-1).ctx}`); }
    }

    openModule = (k) => {
      $('#tab-modules')?.click();
      if (scope.level !== 'instanz') setScope('instanz');
      filter = 'alle';
      for (const b of $$('[data-lv-modfilter]')) b.setAttribute('aria-pressed', String(b.dataset.lvModfilter === 'alle'));
      applyFilter();
      const m = $(`[data-lv-mod="${k}"]`);
      if (!m) return;
      m.scrollIntoView({ block: 'center' });
      $('[data-lv-flag]', m).focus({ preventScroll: true });
      say(`${NAME[k]}: ${m.dataset.lvOn === 'true' ? 'an' : 'aus'}`);
    };

    render();
    showChain('teamview', false);
  }

  /* ------------------------------------------------------------------ */
  /* Presets und Protokoll (US-E14-007, US-E14-011, US-E14-012)           */
  /* ------------------------------------------------------------------ */

  function initPresetsAndLog() {
    const diff = $('#preset-diff');
    const updateLabel = () => {
      const n = $$('[data-lv-diff-area]:checked').length;
      const l = $('[data-lv-import-label]');
      if (l) l.textContent = n === 1 ? '1 Bereich übernehmen' : `${n} Bereiche übernehmen`;
      const b = $('[data-lv-import-apply]');
      if (b) b.disabled = n === 0;
    };
    const showDiff = () => { if (!diff) return; diff.hidden = false; selectTabFor(diff); $('#diff-h')?.focus(); say('Vergleich bereit. Wählen Sie die Bereiche, die Sie übernehmen möchten.'); };
    document.addEventListener('click', (e) => {
      if (e.target.closest('[data-lv-preset-compare]')) showDiff();
      if (e.target.closest('[data-lv-import-cancel]')) { diff.hidden = true; $('#preset-file')?.focus(); say('Import abgebrochen, nichts geändert'); }
      if (e.target.closest('[data-lv-import-apply]')) {
        const n = $$('[data-lv-diff-area]:checked').length;
        diff.hidden = true;
        toast({ title: `${n} Bereiche übernommen`, message: 'Alle Änderungen stehen mit Prozesskennung im Änderungsprotokoll.' });
        $('#preset-file')?.focus();
      }
      const lf = e.target.closest('[data-lv-logfilter]');
      if (lf) {
        const f = lf.dataset.lvLogfilter;
        for (const b of $$('[data-lv-logfilter]')) b.setAttribute('aria-pressed', String(b === lf));
        const rows = $$('[data-lv-trigger]');
        rows.forEach((r) => { r.hidden = f !== 'alle' && r.dataset.lvTrigger !== f; });
        const vis = rows.filter((r) => !r.hidden).length;
        const c = $('[data-lv-log-count]');
        if (c) c.textContent = `${vis} von ${rows.length} Einträgen`;
        say(`${vis} Einträge angezeigt`);
      }
    });
    document.addEventListener('change', (e) => { if (e.target.matches('[data-lv-diff-area]')) updateLabel(); });
    $('#preset-file')?.addEventListener('change', showDiff);
    updateLabel();
  }

  /* ------------------------------------------------------------------ */
  /* Bestätigung mit Pflicht-Checkbox (z. B. Übermittlung in Drittländer) */
  /* ------------------------------------------------------------------ */

  function initGates() {
    document.addEventListener('change', (e) => {
      const g = e.target.closest('[data-lv-gate]');
      if (!g) return;
      const btn = $('[data-lv-gate-confirm]', g.closest('dialog, form, section'));
      if (btn) btn.disabled = !g.checked;
    });
    for (const d of $$('dialog')) {
      d.addEventListener('close', () => {
        const g = $('[data-lv-gate]', d);
        if (g) { g.checked = false; const b = $('[data-lv-gate-confirm]', d); if (b) b.disabled = true; }
      });
    }
  }

  /* ================================================================== */
  /* Setup-Assistent (US-E14-001)                                        */
  /* ================================================================== */

  const STEP_NAMES = ['Organisation', 'Marke', 'Anmeldung', 'Sprache', 'Starter-Site', 'Zusammenfassung'];
  const STEP_MIN = [45, 35, 25, 15, 8, 3];

  function initWizard() {
    let step = Number(body.dataset.lvStep) || 1;
    let maxDone = 1;
    let errorStep = 0;
    const panels = $$('[data-lv-step-panel]');
    const errBox = $('#wiz-errors');

    function showErrors(items) {
      if (!items.length) { errBox.hidden = true; return; }
      $('[data-lv-errors-title]', errBox).textContent = items.length === 1 ? 'Bitte prüfen Sie 1 Angabe' : `Bitte prüfen Sie ${items.length} Angaben`;
      const ul = $('[data-lv-errors-list]', errBox);
      ul.replaceChildren();
      for (const it of items) {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = `#${it.id}`;
        a.textContent = it.text;
        a.addEventListener('click', (ev) => { ev.preventDefault(); document.getElementById(it.id)?.focus(); });
        li.append(a);
        ul.append(li);
      }
      errBox.hidden = false;
    }
    function fieldError(id, on) {
      const f = document.getElementById(id);
      const e = document.getElementById(`e-${id}`);
      if (!f || !e) return;
      e.hidden = !on;
      if (on) f.setAttribute('aria-invalid', 'true'); else f.removeAttribute('aria-invalid');
    }
    function clearErrors() { showErrors([]); for (const f of $$('[aria-invalid="true"]', $('.ltq-wizard__main'))) fieldError(f.id, false); }

    function render(focus) {
      const done = step === 'fertig';
      for (const p of panels) p.hidden = String(p.dataset.lvStepPanel) !== String(step);
      for (const li of $$('[data-lv-step-item]')) {
        const n = Number(li.dataset.lvStepItem);
        const isCur = n === step;
        const isDone = done || n < step || n <= maxDone && n !== step;
        const isErr = errorStep === n;
        li.classList.toggle('ltq-stepper__step--done', isDone && !isCur && !isErr);
        li.classList.toggle('ltq-stepper__step--error', isErr);
        if (isCur && !done) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
        const st = $('[data-lv-step-status]', li);
        st.textContent = isErr ? 'Fehler: Verbindung prüfen' : isCur && !done ? 'aktueller Schritt' : isDone ? 'erledigt' : 'offen';
        const b = $('button', li);
        b.disabled = !done && n > Math.max(maxDone + 1, step) ;
      }
      const n = done ? 6 : step;
      $('[data-lv-step-text]').textContent = done ? 'Einrichtung abgeschlossen' : `Schritt ${n} von 6`;
      $('[data-lv-time-text]').textContent = done ? 'in 38 Minuten' : `noch etwa ${STEP_MIN[n - 1]} Minuten`;
      $('[data-lv-step-progress]').value = done ? 6 : n - 1;
      const footer = $('[data-lv-wizard-footer]');
      footer.hidden = done;
      $('[data-lv-step-prev]').hidden = step === 1;
      const next = $('[data-lv-step-next]');
      $('[data-lv-next-label]').textContent = step === 6 ? 'Einrichtung abschließen' : `Weiter: ${STEP_NAMES[step]}`;
      next.disabled = body.dataset.lvState === 'laden' && step === 6;
      const hs = $('[data-lv-help-step]');
      if (hs) hs.textContent = done ? 'Abschluss' : STEP_NAMES[n - 1];
      if (focus) {
        const h = done ? $('#done-h') : $(`#step${step}-h`);
        h?.focus();
        say(done ? 'Einrichtung abgeschlossen' : `Schritt ${step} von 6: ${STEP_NAMES[step - 1]}`);
      }
    }

    function validate() {
      const items = [];
      if (step === 1 && !$('#f-org').value.trim()) { fieldError('f-org', true); items.push({ id: 'f-org', text: 'Name der Organisation: Bitte eingeben.' }); }
      if (step === 2 && !$('#f-alt').value.trim()) { fieldError('f-alt', true); items.push({ id: 'f-alt', text: 'Alternativtext des Logos: Bitte beschreiben Sie das Logo.' }); }
      if (step === 2 && $('#f-primary-hex').getAttribute('aria-invalid') === 'true') items.push({ id: 'f-primary-hex', text: 'Primärfarbe: Bitte einen Farbwert im Format #rrggbb eingeben.' });
      if (step === 3 && errorStep === 3) items.push({ id: 'f-client', text: 'Client-ID: Der Anbieter kennt diese Client-ID nicht.' });
      showErrors(items);
      if (items.length) { errBox.focus(); say(`${items.length === 1 ? '1 Angabe' : `${items.length} Angaben`} prüfen`, true); }
      return !items.length;
    }

    function go(n, focus = true) {
      clearErrors();
      step = n;
      if (typeof n === 'number') maxDone = Math.max(maxDone, n - 1);
      body.dataset.lvStep = String(n);
      render(focus);
      if (focus) window.scrollTo({ top: 0 });
    }

    let applyTimer;
    function runApply() {
      clearTimeout(applyTimer);
      const items = $$('[data-lv-tasklist] li');
      let done = 3;
      const tick = () => {
        if (body.dataset.lvState !== 'laden') return;
        if (done >= items.length) { setState('erfolg', false); return; }
        const li = items[done];
        const st = $('.ltq-tasklist__state', li);
        st.className = 'ltq-tasklist__state ltq-tasklist__state--done';
        st.innerHTML = '<svg class="ltq-icon" role="img" aria-label="erledigt"><use href="#i-circle-check"/></svg>';
        $('.ltq-tasklist__meta', li).textContent = 'fertig';
        const sr = $('.ltq-visually-hidden', li);
        if (sr) sr.remove();
        done++;
        $('[data-lv-apply-count]').textContent = `${done} von ${items.length} erledigt`;
        $('[data-lv-apply-progress]').value = done;
        say(`${done} von ${items.length} erledigt`);
        applyTimer = setTimeout(tick, 1600);
      };
      applyTimer = setTimeout(tick, 2400);
    }

    document.addEventListener('click', (e) => {
      if (e.target.closest('[data-lv-step-next]')) {
        if (!validate()) return;
        if (step === 6) { setState('laden'); return; }
        go(step + 1);
      }
      if (e.target.closest('[data-lv-step-prev]')) { if (step > 1) go(step - 1); }
      const g = e.target.closest('[data-lv-goto-step]');
      if (g && !g.disabled) go(Number(g.dataset.lvGotoStep));
    });
    document.addEventListener('input', (e) => { if (e.target.getAttribute('aria-invalid') === 'true' && e.target.id !== 'f-primary-hex' && e.target.value.trim()) fieldError(e.target.id, false); });

    /* Verbindungstest SSO */
    function ssoResult(ok) {
      $('[data-lv-sso-busy]').hidden = true;
      $('[data-lv-sso-ok]').hidden = !ok;
      $('[data-lv-sso-fail]').hidden = ok;
      fieldError('f-client', !ok);
      errorStep = ok ? 0 : 3;
      render(false);
      if (ok) say('Verbindung erfolgreich, 4 Merkmale empfangen');
      else { showErrors([{ id: 'f-client', text: 'Client-ID: Der Anbieter kennt diese Client-ID nicht.' }]); say('Verbindung fehlgeschlagen: Client-ID unbekannt', true); }
    }
    $('[data-lv-sso-test]')?.addEventListener('click', () => {
      $('[data-lv-sso-ok]').hidden = true;
      $('[data-lv-sso-fail]').hidden = true;
      $('[data-lv-sso-busy]').hidden = false;
      say('Verbindung wird geprüft');
      const fail = $('#f-client').value.trim() === 'lernen-corvana' && body.dataset.lvState === 'fehler';
      setTimeout(() => ssoResult(!fail), 1400);
    });

    /* Zustände */
    const cleared = new Map();
    stateHooks.push((s) => {
      clearTimeout(applyTimer);
      errorStep = 0;
      $('[data-lv-sso-ok]').hidden = true; $('[data-lv-sso-fail]').hidden = true; fieldError('f-client', false);
      for (const f of $$('[data-lv-clear-when-empty]')) {
        if (s === 'leer') { if (!cleared.has(f)) cleared.set(f, f.type === 'radio' ? f.checked : f.value); if (f.type === 'radio') f.checked = false; else f.value = ''; }
        else if (cleared.has(f)) { if (f.type === 'radio') f.checked = cleared.get(f); else f.value = cleared.get(f); cleared.delete(f); }
      }
      if (s === 'leer') { maxDone = 0; go(1, false); }
      if (s === 'standard') { maxDone = 1; go(2, false); }
      if (s === 'fehler') { maxDone = 2; go(3, false); $('[data-lv-sso-fail]').hidden = false; fieldError('f-client', true); errorStep = 3; render(false); showErrors([{ id: 'f-client', text: 'Client-ID: Der Anbieter kennt diese Client-ID nicht.' }]); }
      if (s === 'laden') {
        maxDone = 5; go(6, false);
        const items = $$('[data-lv-tasklist] li');
        items.slice(3).forEach((li, i) => {
          const st = $('.ltq-tasklist__state', li);
          if (i === 0) { st.className = 'ltq-tasklist__state'; st.innerHTML = '<span class="ltq-spinner" aria-hidden="true"></span>'; $('.ltq-tasklist__meta', li).textContent = 'läuft'; }
          else { st.className = 'ltq-tasklist__state ltq-tasklist__state--open'; st.innerHTML = '<svg class="ltq-icon" role="img" aria-label="offen"><use href="#i-circle"/></svg>'; $('.ltq-tasklist__meta', li).textContent = 'wartet'; }
        });
        $('[data-lv-apply-count]').textContent = `3 von ${items.length} erledigt`;
        $('[data-lv-apply-progress]').value = 3;
        $('#apply-h')?.setAttribute('tabindex', '-1');
        runApply();
      }
      if (s === 'erfolg') { maxDone = 6; go('fertig', false); }
    });

    initBrandPreview();
    render(false);
  }

  /* ------------------------------------------------------------------ */
  /* Markenvorschau mit Kontrastprüfung (US-E15-001 AK2)                 */
  /* Gleiche Rechnung wie der Token-Build: Tonleiter in OKLCH, die        */
  /* Eingabe ersetzt die nächste Stufe, dann bis zur konformen Stufe.     */
  /* ------------------------------------------------------------------ */

  const lin = (v) => { v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; };
  const gam = (v) => 255 * (v <= 0.0031308 ? 12.92 * v : 1.055 * v ** (1 / 2.4) - 0.055);
  function parseHex(h) {
    const m = /^#?([0-9a-f]{6})$/i.exec(String(h).trim());
    if (!m) return null;
    const n = (i) => parseInt(m[1].slice(i, i + 2), 16);
    return { r: n(0), g: n(2), b: n(4) };
  }
  const toHex = ({ r, g, b }) => `#${[r, g, b].map((v) => Math.round(Math.min(255, Math.max(0, v))).toString(16).padStart(2, '0')).join('')}`;
  const lum = (c) => 0.2126 * lin(c.r) + 0.7152 * lin(c.g) + 0.0722 * lin(c.b);
  function contrast(a, b) { const x = lum(parseHex(a)), y = lum(parseHex(b)); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
  function toOklch(hex) {
    const { r, g, b } = parseHex(hex);
    const R = lin(r), G = lin(g), B = lin(b);
    const l = Math.cbrt(0.4122214708 * R + 0.5363325363 * G + 0.0514459929 * B);
    const m = Math.cbrt(0.2119034982 * R + 0.6806995451 * G + 0.1073969566 * B);
    const s = Math.cbrt(0.0883024619 * R + 0.2817188376 * G + 0.6299787005 * B);
    const L = 0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s;
    const A = 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s;
    const Bb = 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s;
    let H = (Math.atan2(Bb, A) * 180) / Math.PI;
    if (H < 0) H += 360;
    return { l: L, c: Math.hypot(A, Bb), h: H };
  }
  function oklchLin({ l: L, c: C, h: H }) {
    const a = C * Math.cos((H * Math.PI) / 180), b = C * Math.sin((H * Math.PI) / 180);
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    return [4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s, -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s];
  }
  function fromOklch({ l, c, h }) {
    const ok = (rgb) => rgb.every((v) => v >= -1e-4 && v <= 1 + 1e-4);
    let lo = 0, hi = c, rgb = oklchLin({ l, c, h });
    if (!ok(rgb)) { for (let i = 0; i < 24; i++) { const mid = (lo + hi) / 2; if (ok(oklchLin({ l, c: mid, h }))) lo = mid; else hi = mid; } rgb = oklchLin({ l, c: lo, h }); }
    const [r, g, b] = rgb.map((v) => gam(Math.min(1, Math.max(0, v))));
    return toHex({ r, g, b });
  }
  const STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
  const STEP_L = { 50: 0.975, 100: 0.948, 200: 0.9, 300: 0.83, 400: 0.735, 500: 0.645, 600: 0.56, 700: 0.49, 800: 0.42, 900: 0.36, 950: 0.28 };
  const CURVE = { 50: 0.14, 100: 0.24, 200: 0.42, 300: 0.66, 400: 0.88, 500: 1, 600: 1, 700: 0.92, 800: 0.8, 900: 0.68, 950: 0.55 };
  function scale(anchor) {
    const o = toOklch(anchor);
    const c = Math.max(o.c, 0.02);
    const anchorStep = STEPS.reduce((best, k) => (Math.abs(STEP_L[k] - o.l) < Math.abs(STEP_L[best] - o.l) ? k : best), 500);
    const out = {};
    for (const k of STEPS) out[k] = k === anchorStep ? anchor.toLowerCase() : fromOklch({ l: STEP_L[k], c: c * CURVE[k], h: o.h });
    return { steps: out, anchorStep };
  }
  const WHITE = '#ffffff';
  const DARK_TEXT = '#10141a';
  const DARK_SURFACE = '#1a1e26';

  function brandRoles(primary, accent) {
    const p = scale(primary);
    let i = STEPS.indexOf(Math.max(500, p.anchorStep));
    if (contrast(p.steps[p.anchorStep], WHITE) >= 4.5) i = STEPS.indexOf(p.anchorStep);
    while (i < STEPS.length - 1 && contrast(p.steps[STEPS[i]], WHITE) < 4.5) i++;
    const action = p.steps[STEPS[i]];
    const link = p.steps[STEPS[Math.min(i + 1, STEPS.length - 1)]];
    let d = STEPS.indexOf(400);
    while (d > 0 && contrast(p.steps[STEPS[d]], DARK_TEXT) < 4.5) d--;
    const actionDark = p.steps[STEPS[d]];
    const a = scale(accent);
    let accentStep = STEPS.indexOf(Math.max(600, a.anchorStep));
    while (accentStep < STEPS.length - 1 && contrast(a.steps[STEPS[accentStep]], WHITE) < 4.5) accentStep++;
    let ad = STEPS.indexOf(400);
    while (ad > 0 && contrast(a.steps[STEPS[ad]], DARK_SURFACE) < 4.5) ad--;
    return { input: primary.toLowerCase(), action, link, actionDark, tint: p.steps[50], accent: a.steps[STEPS[accentStep]], accentDark: a.steps[STEPS[ad]] };
  }

  function initBrandPreview() {
    const scopeEl = $('[data-lv-brand-scope]');
    if (!scopeEl) return;
    const frame = $('[data-lv-preview]');
    const val = { primary: '#f06418', accent: '#2a7d6f' };
    let sayTimer;

    function apply(announce) {
      const r = brandRoles(val.primary, val.accent);
      const set = (k, v) => scopeEl.style.setProperty(k, v);
      set('--lv-preview-input', r.input);
      set('--lv-preview-action', r.action);
      set('--lv-preview-link', r.link);
      set('--lv-preview-action-dark', r.actionDark);
      set('--lv-preview-tint', r.tint);
      set('--lv-preview-accent', r.accent);
      set('--lv-preview-accent-dark', r.accentDark);
      const inRatio = contrast(r.input, WHITE);
      const pass = inRatio >= 4.5;
      $('[data-lv-c="input-hex"]').textContent = r.input;
      $('[data-lv-c="input-ratio"]').textContent = `${fmt(inRatio)}:1`;
      $('[data-lv-c="used-hex"]').textContent = r.action;
      $('[data-lv-c="used-ratio"]').textContent = `${fmt(contrast(r.action, WHITE))}:1`;
      $('[data-lv-c="dark-hex"]').textContent = r.actionDark;
      $('[data-lv-c="dark-ratio"]').textContent = `${fmt(contrast(r.actionDark, DARK_TEXT))}:1`;
      const badge = $('[data-lv-c="input-badge"]');
      badge.innerHTML = pass
        ? '<span class="ltq-badge ltq-badge--success"><svg class="ltq-icon" aria-hidden="true"><use href="#i-circle-check"/></svg>erfüllt</span>'
        : '<span class="ltq-badge ltq-badge--warning"><svg class="ltq-icon" aria-hidden="true"><use href="#i-triangle-exclamation"/></svg>unter 4,5:1</span>';
      $('[data-lv-contrast-warn]').hidden = pass;
      $('[data-lv-contrast-ok]').hidden = !pass;
      if (announce) {
        clearTimeout(sayTimer);
        sayTimer = setTimeout(() => say(pass ? `Kontrast ${fmt(inRatio)} zu 1, erfüllt. Farbe wird unverändert verwendet.` : `Kontrast ${fmt(inRatio)} zu 1, zu gering. Für Schaltflächen und Links wird ${r.action} verwendet, ${fmt(contrast(r.action, WHITE))} zu 1.`), 700);
      }
    }

    for (const picker of $$('[data-lv-color]')) {
      const key = picker.dataset.lvColor;
      const hex = $(`[data-lv-color-hex="${key}"]`);
      picker.addEventListener('input', () => { hex.value = picker.value; hex.removeAttribute('aria-invalid'); const err = document.getElementById(`e-${hex.id}`); if (err) err.hidden = true; val[key] = picker.value; apply(true); });
      hex.addEventListener('input', () => {
        const ok = parseHex(hex.value) && hex.value.trim().startsWith('#');
        const err = document.getElementById(`e-${hex.id}`);
        if (ok) { hex.removeAttribute('aria-invalid'); if (err) err.hidden = true; picker.value = hex.value.trim().toLowerCase(); val[key] = picker.value; apply(true); }
        else if (hex.value.trim().length >= 7) { hex.setAttribute('aria-invalid', 'true'); if (err) err.hidden = false; }
      });
    }
    $('[data-lv-font]')?.addEventListener('change', (e) => {
      const map = { inter: 'var(--ltq-g-font-family-sans)', readable: 'var(--ltq-g-font-family-readable)', system: 'system-ui, sans-serif' };
      scopeEl.style.setProperty('--lv-preview-font', map[e.target.value]);
    });
    for (const r of $$('[data-lv-radius]')) r.addEventListener('change', () => scopeEl.style.setProperty('--lv-preview-radius', `${r.value}px`));
    $('#f-org')?.addEventListener('input', (e) => { for (const n of $$('[data-lv-preview-name]')) n.textContent = e.target.value.trim() || 'Ihre Organisation'; });

    document.addEventListener('click', (e) => {
      const v = e.target.closest('[data-lv-preview-view]');
      if (v) {
        const view = v.dataset.lvPreviewView;
        for (const b of $$('[data-lv-preview-view]')) b.setAttribute('aria-pressed', String(b === v));
        for (const el of $$('[data-lv-preview-only]', frame)) el.hidden = el.dataset.lvPreviewOnly !== view;
        frame.setAttribute('aria-label', view === 'login' ? 'Vorschau der Anmeldeseite mit Ihrem Logo und Ihren Farben' : 'Vorschau des Dashboards mit Ihrem Logo und Ihren Farben');
      }
      const m = e.target.closest('[data-lv-preview-mode]');
      if (m) {
        for (const b of $$('[data-lv-preview-mode]')) b.setAttribute('aria-pressed', String(b === m));
        frame.dataset.mode = m.dataset.lvPreviewMode;
      }
    });
    for (const el of $$('[data-lv-preview-only]', frame)) el.hidden = el.dataset.lvPreviewOnly !== 'login';
    apply(false);
  }

  /* ================================================================== */
  /* Entwurf mit Freigabe (Erweiterung im Kurseditor)                    */
  /* ================================================================== */

  function initDraft() {
    const dlg = $('#dlg-draft');
    if (!dlg) return;
    const setView = (v) => { dlg.dataset.lvDraftView = v; for (const el of $$('[data-lv-draft-show]', dlg)) el.hidden = !el.dataset.lvDraftShow.split(' ').includes(v); };
    let timer;
    const failing = () => body.dataset.lvState === 'fehler' || body.dataset.ltState === 'fehler';
    setView('eingabe');

    dlg.addEventListener('click', (e) => {
      if (e.target.closest('[data-lv-draft-generate]')) {
        const goals = $$('[data-lv-draft-goal]', dlg).filter((g) => g.value.trim());
        const err = $('#e-draft-goals', dlg);
        if (!goals.length) { err.hidden = false; $('[data-lv-draft-goal]', dlg).setAttribute('aria-invalid', 'true'); $('[data-lv-draft-goal]', dlg).focus(); say('Bitte mindestens ein Lernziel eingeben', true); return; }
        err.hidden = true;
        $('[data-lv-draft-goal]', dlg).removeAttribute('aria-invalid');
        setView('laeuft');
        say('Entwurf wird erstellt. Das dauert einige Sekunden.');
        $('[data-lv-draft-cancel]', dlg)?.focus();
        timer = setTimeout(() => {
          setView(failing() ? 'fehler' : 'ergebnis');
          const h = $(failing() ? '#draft-fail-h' : '#draft-result-h', dlg);
          h?.focus();
          say(failing() ? 'Entwurf konnte nicht erstellt werden' : 'Entwurf mit 5 Abschnitten erstellt. 3 sind neu und vorausgewählt. Bitte prüfen und bearbeiten.');
        }, 1800);
      }
      if (e.target.closest('[data-lv-draft-cancel]')) { clearTimeout(timer); setView('eingabe'); $('[data-lv-draft-generate]', dlg).focus(); say('Abgebrochen, es wurde nichts gesendet'); }
      if (e.target.closest('[data-lv-draft-back]')) { setView('eingabe'); $('[data-lv-draft-generate]', dlg).focus(); }
      if (e.target.closest('[data-lv-draft-apply]')) {
        const picked = $$('.ltq-draft__take', dlg).filter((c) => c.checked);
        for (const c of picked) {
          const i = c.dataset.lvDraftIndex;
          for (const t of $$(`[data-lv-draft-target="${i}"]`)) {
            t.hidden = false;
            const src = $(`#draft-title-${i}`, dlg)?.value.trim();
            for (const n of $$('[data-lv-draft-title]', t)) if (src) n.textContent = src;
          }
        }
        dlg.close('bestaetigt');
        toast({ title: picked.length === 1 ? '1 Abschnitt übernommen' : `${picked.length} Abschnitte übernommen`, message: 'Verborgen für Lernende, bis Sie sie freigeben. Herkunft ist gekennzeichnet.' });
        $(`[data-lv-draft-target="${picked[0]?.dataset.lvDraftIndex}"] h2 button`)?.focus();
      }
      if (e.target.closest('[data-lv-draft-discard]')) {
        dlg.close('abbrechen');
        toast({ title: 'Entwurf verworfen', message: 'Es wurde nichts angelegt.', variant: 'info' });
      }
    });
    dlg.addEventListener('change', (e) => {
      if (!e.target.matches('.ltq-draft__take')) return;
      const n = $$('.ltq-draft__take', dlg).filter((c) => c.checked).length;
      const l = $('[data-lv-draft-apply-label]', dlg);
      if (l) l.textContent = n === 1 ? '1 Abschnitt prüfen und übernehmen' : `${n} Abschnitte prüfen und übernehmen`;
      $('[data-lv-draft-apply]', dlg).disabled = n === 0;
    });
    dlg.addEventListener('close', () => { clearTimeout(timer); setTimeout(() => setView('eingabe'), 300); });
    extHooks.push((v) => { if (v !== 'an' && v !== 'limit' && dlg.open) dlg.close(); });
  }

  /* ------------------------------------------------------------------ */
  /* Start                                                               */
  /* ------------------------------------------------------------------ */

  initTabSkipping();
  if (page === 'konsole') initConsole();
  if (page === 'setup') initWizard();
  initDraft();
  initGates();
  initStates();
})();
