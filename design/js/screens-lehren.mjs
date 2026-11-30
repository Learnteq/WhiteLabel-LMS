// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Verhalten der Screens Kurseditor (05), Bewertung (06), Builder (07) und Builder-Vorschau.
// Nur Prototyp-Logik: Speichern ist simuliert, Daten stehen im HTML. Im Produkt übernehmen
// Kern-Webservices, der reaktive Kurseditor bzw. local_ltqbuilder diese Aufgaben.
//
// Gemeinsame Bausteine:
//   body[data-lt-state]           Zustand im Prototyp (standard, leer, laden, fehler, erfolg, gesperrt)
//   [data-lt-state-option]        Schaltflächen der Zustandsleiste; URL-Parameter ?zustand=
//   #lt-live, #lt-alert           Live-Bereiche für Ansagen (höflich bzw. dringend)

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});
  const { toast } = ltq.ui;
  const { setMode, getEffectiveMode } = ltq.theme;

  const $ = (sel, root = document) => root.querySelector(sel);
  // Zielherkunft für postMessage: bei file:// ist die Herkunft undurchsichtig ("null"), dann sichert
  // allein die Prüfung von event.source den Kanal zwischen Builder und eigenem iframe ab.
  const TARGET_ORIGIN = location.origin === 'null' ? '*' : location.origin;
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const page = document.body.dataset.ltPage;
  const timeNow = () => new Date().toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });

  /* ------------------------------------------------------------------ */
  /* Ansagen und Speicherstatus                                          */
  /* ------------------------------------------------------------------ */

  function announce(text, urgent = false) {
    const el = document.getElementById(urgent ? 'lt-alert' : 'lt-live');
    if (!el) return;
    el.textContent = '';
    // Neuer Text im nächsten Frame, damit Screenreader auch gleiche Meldungen erneut ansagen
    requestAnimationFrame(() => { el.textContent = text; });
  }

  function saveState(state, text) {
    for (const el of $$('[data-lt-savestate]')) {
      el.dataset.state = state;
      const label = el.querySelector('[data-lt-savestate-text]');
      if (label) label.textContent = text;
    }
  }

  const isState = (s) => document.body.dataset.ltState === s;

  /* ------------------------------------------------------------------ */
  /* Zustände im Prototyp                                                */
  /* ------------------------------------------------------------------ */

  const STATES = ['standard', 'leer', 'laden', 'fehler', 'erfolg', 'gesperrt'];

  function setState(state) {
    if (!STATES.includes(state)) return;
    document.body.dataset.ltState = state;
    for (const b of $$('[data-lt-state-option]')) b.setAttribute('aria-pressed', String(b.dataset.ltStateOption === state));
    document.dispatchEvent(new CustomEvent('lt:state', { detail: { state } }));
  }

  function initStates() {
    if (!document.body.dataset.ltState) document.body.dataset.ltState = 'standard';
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-state-option]');
      if (!b) return;
      setState(b.dataset.ltStateOption);
      const label = b.textContent.trim();
      announce(`Zustand im Prototyp: ${label}`);
    });
    const fromUrl = new URLSearchParams(location.search).get('zustand');
    setState(fromUrl && STATES.includes(fromUrl) ? fromUrl : document.body.dataset.ltState);
  }

  /* ------------------------------------------------------------------ */
  /* Direkt bearbeiten (inplace, US-E05-004)                             */
  /* ------------------------------------------------------------------ */

  let editSeq = 0;

  function startInlineEdit(button) {
    const host = button.closest('[data-lt-item]');
    const title = host?.querySelector('[data-lt-title]');
    if (!title || host.querySelector('.ltq-inline-edit')) return;
    const id = `ie-${++editSeq}`;
    const old = title.textContent.trim();
    const anchor = title.closest('.ltq-section__title') ?? title;
    const form = document.createElement('form');
    form.className = 'ltq-inline-edit';
    form.noValidate = true;
    form.innerHTML = `
      <label class="ltq-visually-hidden" for="${id}"></label>
      <input class="ltq-input" id="${id}" type="text" autocomplete="off" aria-describedby="${id}-hint">
      <button type="submit" class="ltq-icon-btn ltq-icon-btn--sm ltq-icon-btn--primary" aria-label="Titel speichern"><svg class="ltq-icon" aria-hidden="true"><use href="#i-check"/></svg></button>
      <button type="button" class="ltq-icon-btn ltq-icon-btn--sm" data-lt-cancel aria-label="Bearbeitung abbrechen"><svg class="ltq-icon" aria-hidden="true"><use href="#i-xmark"/></svg></button>
      <p class="ltq-inline-edit__hint" id="${id}-hint">Eingabetaste speichert, Escape bricht ab.</p>`;
    const input = form.querySelector('input');
    form.querySelector('label').textContent = `Neuer Titel für „${old}“`;
    input.value = old;
    anchor.hidden = true;
    button.hidden = true;
    anchor.after(form);
    input.focus();
    input.select();

    const finish = (text) => {
      if (text !== null) title.textContent = text;
      form.remove();
      anchor.hidden = false;
      button.hidden = false;
      button.focus();
    };
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const value = input.value.trim();
      form.querySelector('.ltq-field__error')?.remove();
      if (!value) { showInlineError(form, input, 'Der Titel darf nicht leer sein. Geben Sie einen Titel ein.'); return; }
      saveState('saving', 'Wird gespeichert');
      if (isState('fehler')) {
        // AK3: Eingabe bleibt erhalten, Fehlermeldung erscheint
        setTimeout(() => {
          showInlineError(form, input, 'Nicht gespeichert: Ihre Sitzung ist abgelaufen. Ihre Eingabe bleibt erhalten. Melden Sie sich in einem neuen Tab an und speichern Sie dann erneut.');
          saveState('error', 'Speichern fehlgeschlagen');
        }, 500);
        return;
      }
      setTimeout(() => {
        finish(value);
        saveState('saved', `Gespeichert um ${timeNow()}`);
        announce(`Titel gespeichert: ${value}`);
      }, 350);
    });
    form.querySelector('[data-lt-cancel]').addEventListener('click', () => { finish(null); announce('Bearbeitung abgebrochen'); });
    input.addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(null); announce('Bearbeitung abgebrochen'); } });
  }

  function showInlineError(form, input, text) {
    const id = `${input.id}-err`;
    const p = document.createElement('p');
    p.className = 'ltq-field__error';
    p.id = id;
    p.innerHTML = '<svg class="ltq-icon" aria-hidden="true"><use href="#i-circle-exclamation"/></svg>';
    p.append(document.createTextNode(text));
    form.append(p);
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', `${id} ${input.id}-hint`);
    input.focus();
    announce(text, true);
  }

  /* ------------------------------------------------------------------ */
  /* 05 Kurseditor                                                       */
  /* ------------------------------------------------------------------ */

  function initKurseditor() {
    const main = $('main');
    const titleOf = (el) => el.querySelector('[data-lt-title]')?.textContent.trim() ?? '';
    const sectionOf = (el) => el.closest('.ltq-section');
    const containersFor = (kind) => (kind === 'section' ? $$('[data-lt-section-list]') : $$('[data-lt-cm-list]'));
    const itemsIn = (list, kind) => [...list.children].filter((c) => c.matches(kind === 'section' ? '.ltq-section' : '.ltq-cm'));
    const kindOf = (item) => (item.classList.contains('ltq-section') ? 'section' : 'cm');

    function positionText(item) {
      const kind = kindOf(item);
      const list = item.parentElement;
      const items = itemsIn(list, kind);
      const pos = items.indexOf(item) + 1;
      if (kind === 'section') return `Position ${pos} von ${items.length}`;
      return `Position ${pos} von ${items.length} in ${titleOf(sectionOf(item))}`;
    }

    function updateCounts() {
      for (const s of $$('.ltq-section')) {
        const n = s.querySelectorAll('.ltq-cm').length;
        const out = s.querySelector('[data-lt-count]');
        if (out) out.textContent = n === 1 ? '1 Aktivität' : `${n} Aktivitäten`;
        const idx = document.querySelector(`[data-lt-index-count="${s.id}"]`);
        if (idx) idx.textContent = String(n);
      }
    }

    /* Speichern der Position, bei Fehler zurück (US-E05-005 AK1) */
    function commitMove(item, origin) {
      const name = titleOf(item);
      saveState('saving', 'Wird gespeichert');
      announce(`${name} verschoben, ${positionText(item)}.`);
      updateCounts();
      setTimeout(() => {
        if (isState('fehler') && origin) {
          origin.list.insertBefore(item, origin.next);
          updateCounts();
          saveState('error', 'Verschieben nicht gespeichert');
          const alert = $('#move-error');
          if (alert) { alert.hidden = false; alert.querySelector('[data-lt-move-name]').textContent = name; }
          announce(`Verschieben nicht gespeichert. ${name} ist wieder an der alten Position.`, true);
          return;
        }
        saveState('saved', `Gespeichert um ${timeNow()}`);
      }, 700);
    }

    /* Tastatur: Griff aufnehmen, mit Pfeilen bewegen, ablegen (US-E05-005 AK2, WCAG 2.5.7) */
    let grabbed = null;

    function grab(handle) {
      const item = handle.closest('.ltq-cm, .ltq-section');
      grabbed = { item, handle, origin: { list: item.parentElement, next: item.nextElementSibling } };
      handle.setAttribute('aria-pressed', 'true');
      announce(`${titleOf(item)} aufgenommen. ${positionText(item)}. Mit Pfeil nach oben und unten verschieben, Leertaste legt ab, Escape bricht ab.`);
    }

    function drop() {
      const { item, handle, origin } = grabbed;
      grabbed = null;
      handle.setAttribute('aria-pressed', 'false');
      const moved = item.parentElement !== origin.list || item.nextElementSibling !== origin.next;
      if (moved) commitMove(item, origin);
      else announce(`${titleOf(item)} abgelegt, Position unverändert.`);
    }

    function cancelGrab() {
      const { item, handle, origin } = grabbed;
      grabbed = null;
      origin.list.insertBefore(item, origin.next);
      handle.setAttribute('aria-pressed', 'false');
      handle.focus();
      updateCounts();
      announce(`Verschieben abgebrochen. ${titleOf(item)} ist wieder an der alten Position.`);
    }

    function step(dir) {
      const { item, handle } = grabbed;
      const kind = kindOf(item);
      const lists = containersFor(kind);
      const list = item.parentElement;
      const siblings = itemsIn(list, kind);
      const i = siblings.indexOf(item);
      if (dir < 0) {
        if (i > 0) list.insertBefore(item, siblings[i - 1]);
        else {
          const prev = lists[lists.indexOf(list) - 1];
          if (!prev) { announce(`Bereits ganz oben. ${positionText(item)}.`); return; }
          prev.append(item);
        }
      } else if (i < siblings.length - 1) {
        list.insertBefore(siblings[i + 1], item);
      } else {
        const next = lists[lists.indexOf(list) + 1];
        if (!next) { announce(`Bereits ganz unten. ${positionText(item)}.`); return; }
        next.prepend(item);
      }
      handle.focus();
      announce(positionText(item));
    }

    document.addEventListener('click', (e) => {
      const handle = e.target.closest('.ltq-drag-handle');
      if (!handle) return;
      if (grabbed && grabbed.handle === handle) drop();
      else { if (grabbed) drop(); grab(handle); }
    });
    document.addEventListener('keydown', (e) => {
      if (!grabbed || e.target !== grabbed.handle) return;
      if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { e.preventDefault(); step(e.key === 'ArrowUp' ? -1 : 1); }
      else if (e.key === 'Escape') { e.preventDefault(); cancelGrab(); }
    });
    document.addEventListener('focusout', (e) => {
      if (!grabbed || e.target !== grabbed.handle) return;
      requestAnimationFrame(() => { if (grabbed && document.activeElement !== grabbed.handle && document.contains(grabbed.handle)) drop(); });
    });

    /* Maus: Ziehen und Ablegen am Griff */
    let dragging = null;
    const clearDrop = () => { for (const el of $$('[data-drop]')) delete el.dataset.drop; for (const el of $$('[data-drop-empty]')) delete el.dataset.dropEmpty; };
    document.addEventListener('pointerdown', (e) => {
      const handle = e.target.closest('.ltq-drag-handle');
      if (handle) handle.closest('.ltq-cm, .ltq-section').draggable = true;
    });
    document.addEventListener('dragstart', (e) => {
      const item = e.target.closest?.('.ltq-cm[draggable="true"], .ltq-section[draggable="true"]');
      if (!item) return;
      dragging = { item, kind: kindOf(item), origin: { list: item.parentElement, next: item.nextElementSibling } };
      item.dataset.dragging = '';
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', titleOf(item));
      e.stopPropagation();
    });
    document.addEventListener('dragover', (e) => {
      if (!dragging) return;
      const selector = dragging.kind === 'section' ? '[data-lt-section-list]' : '[data-lt-cm-list]';
      const list = e.target.closest?.(selector);
      if (!list) return;
      e.preventDefault();
      clearDrop();
      const items = itemsIn(list, dragging.kind).filter((x) => x !== dragging.item);
      if (!items.length) { list.dataset.dropEmpty = ''; dragging.target = { list, before: null }; return; }
      const before = items.find((x) => { const r = x.getBoundingClientRect(); return e.clientY < r.top + r.height / 2; });
      if (before) { before.dataset.drop = 'before'; dragging.target = { list, before }; }
      else { items.at(-1).dataset.drop = 'after'; dragging.target = { list, before: null }; }
    });
    document.addEventListener('drop', (e) => {
      if (!dragging?.target) return;
      e.preventDefault();
      const { item, origin, target } = dragging;
      target.list.insertBefore(item, target.before);
      clearDrop();
      commitMove(item, origin);
    });
    document.addEventListener('dragend', () => {
      if (!dragging) return;
      delete dragging.item.dataset.dragging;
      dragging.item.draggable = false;
      clearDrop();
      dragging = null;
    });

    /* Verschieben nach … als Dialog (US-E05-005 AK2, AK3) */
    const moveDlg = $('#dlg-move');
    let moveItems = [];
    let moveReturn = null;
    function fillPositions() {
      const sec = document.getElementById($('#move-section').value);
      const sel = $('#move-pos');
      sel.replaceChildren();
      const add = (value, text) => { const o = document.createElement('option'); o.value = value; o.textContent = text; sel.append(o); };
      add('start', 'Am Anfang des Abschnitts');
      for (const cm of sec.querySelectorAll('.ltq-cm')) if (!moveItems.includes(cm)) add(cm.id, `Nach „${titleOf(cm)}“`);
      sel.value = sel.options[sel.options.length - 1].value;
    }
    document.addEventListener('click', (e) => {
      const opener = e.target.closest('[data-lt-move-open]');
      if (!opener) return;
      const item = opener.closest('.ltq-cm');
      moveItems = item ? [item] : $$('.ltq-cm[data-selected="true"]');
      moveReturn = item?.querySelector('[data-lt-menu-btn]') ?? opener;
      const sel = $('#move-section');
      sel.replaceChildren();
      for (const s of $$('.ltq-section')) { const o = document.createElement('option'); o.value = s.id; o.textContent = titleOf(s); sel.append(o); }
      sel.value = sectionOf(moveItems[0] ?? $('.ltq-section')).id;
      fillPositions();
      $('#move-what').textContent = moveItems.length === 1 ? `„${titleOf(moveItems[0])}“` : `${moveItems.length} Aktivitäten`;
    });
    $('#move-section')?.addEventListener('change', fillPositions);
    moveDlg?.addEventListener('close', () => {
      if (moveDlg.returnValue === 'bestaetigt' && moveItems.length) {
        const sec = document.getElementById($('#move-section').value);
        const list = sec.querySelector('[data-lt-cm-list]');
        const pos = $('#move-pos').value;
        let ref = pos === 'start' ? list.firstElementChild : document.getElementById(pos)?.nextElementSibling ?? null;
        for (const it of moveItems) {
          const origin = { list: it.parentElement, next: it.nextElementSibling };
          list.insertBefore(it, ref);
          ref = it.nextElementSibling;
          commitMove(it, origin);
        }
      }
      if (moveReturn?.isConnected) requestAnimationFrame(() => moveReturn.focus());
    });

    /* Sichtbarkeit umschalten (US-E05-004 AK2) */
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-visibility]');
      if (!b) return;
      const item = b.closest('[data-lt-item]');
      const hidden = item.dataset.hidden !== 'true';
      setHidden(item, hidden);
      announce(`${titleOf(item)} ist jetzt ${hidden ? 'für Lernende verborgen' : 'für Lernende sichtbar'}.`);
      saveState('saved', `Gespeichert um ${timeNow()}`);
    });
    function setHidden(item, hidden) {
      item.dataset.hidden = String(hidden);
      const b = item.querySelector('[data-lt-visibility]');
      if (b) {
        b.setAttribute('aria-label', `${titleOf(item)} ${hidden ? 'für Lernende anzeigen' : 'für Lernende verbergen'}`);
        b.querySelector('[data-lt-eye="on"]').toggleAttribute('hidden', hidden);
        b.querySelector('[data-lt-eye="off"]').toggleAttribute('hidden', !hidden);
      }
      const badge = item.querySelector('[data-lt-hidden-badge]');
      if (badge) badge.hidden = !hidden;
    }

    /* Titel direkt bearbeiten */
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-edit-title]');
      if (b) startInlineEdit(b);
    });

    /* Mehrfachauswahl (US-E05-009) */
    const bulkSwitch = $('#bulk-switch');
    const bulkbar = $('[data-lt-bulkbar]');
    const selected = () => $$('.ltq-cm__check input:checked').map((i) => i.closest('.ltq-cm'));
    function syncBulk() {
      const on = bulkSwitch.checked;
      main.dataset.ltBulk = String(on);
      bulkbar.hidden = !on;
      const sel = selected();
      for (const cm of $$('.ltq-cm')) cm.dataset.selected = String(sel.includes(cm));
      $('[data-lt-bulk-count]').textContent = sel.length === 1 ? '1 Aktivität ausgewählt' : `${sel.length} Aktivitäten ausgewählt`;
      for (const b of $$('[data-lt-bulk-action]')) b.disabled = sel.length === 0;
    }
    bulkSwitch?.addEventListener('change', () => {
      if (!bulkSwitch.checked) for (const i of $$('.ltq-cm__check input')) i.checked = false;
      syncBulk();
      announce(bulkSwitch.checked ? 'Mehrfachauswahl an. Kontrollkästchen vor den Aktivitäten wählen.' : 'Mehrfachauswahl aus.');
    });
    document.addEventListener('change', (e) => { if (e.target.closest('.ltq-cm__check')) syncBulk(); });
    $('[data-lt-bulk-hide]')?.addEventListener('click', () => {
      const sel = selected();
      for (const cm of sel) setHidden(cm, true);
      toast({ title: `${sel.length} Aktivitäten verborgen`, message: 'Lernende sehen sie erst, wenn Sie sie wieder anzeigen.' });
    });
    $('[data-lt-bulk-clear]')?.addEventListener('click', () => { for (const i of $$('.ltq-cm__check input')) i.checked = false; syncBulk(); announce('Auswahl aufgehoben'); });

    /* Löschen mit Bestätigung, Papierkorb (US-E05-009 AK2) */
    let toDelete = [];
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-delete-open]');
      if (!b) return;
      const item = b.closest('.ltq-cm');
      toDelete = item ? [item] : selected();
      $('#delete-count').textContent = toDelete.length === 1 ? '1 Aktivität' : `${toDelete.length} Aktivitäten`;
      const list = $('#delete-list');
      list.replaceChildren(...toDelete.map((cm) => { const li = document.createElement('li'); li.textContent = titleOf(cm); return li; }));
    });
    $('#dlg-delete')?.addEventListener('close', () => {
      if ($('#dlg-delete').returnValue !== 'bestaetigt' || !toDelete.length) return;
      const removed = toDelete.map((cm) => ({ cm, list: cm.parentElement, next: cm.nextElementSibling }));
      for (const r of removed) r.cm.remove();
      updateCounts();
      syncBulk();
      const n = removed.length;
      toast({
        title: n === 1 ? `„${titleOf(removed[0].cm)}“ im Papierkorb` : `${n} Aktivitäten im Papierkorb`,
        message: 'Sie können sie 30 Tage lang wiederherstellen.',
        action: { label: 'Wiederherstellen', onClick: () => { for (const r of removed.reverse()) r.list.insertBefore(r.cm, r.next); updateCounts(); syncBulk(); announce('Wiederhergestellt'); } },
      });
      $('.ltq-section .ltq-section__toggle')?.focus();
    });

    /* Aktivitätsauswahl (US-E05-003) */
    const chooser = $('#dlg-chooser');
    let targetSection = null;
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-add-to]');
      if (!b) return;
      targetSection = document.getElementById(b.dataset.ltAddTo);
      $('[data-lt-chooser-target]').textContent = titleOf(targetSection);
    });
    const search = $('#chooser-search');
    function filterChooser() {
      const q = search.value.trim().toLowerCase();
      if (q) $('#tab-alle')?.click();
      let hits = 0;
      for (const cell of $$('#panel-alle .ltq-chooser__cell')) {
        const show = !q || cell.dataset.ltSearch.toLowerCase().includes(q);
        cell.hidden = !show;
        if (show) hits++;
      }
      for (const g of $$('#panel-alle .ltq-chooser__group')) g.hidden = !g.querySelector('.ltq-chooser__cell:not([hidden])');
      const empty = $('[data-lt-chooser-empty]');
      empty.hidden = hits > 0;
      $('[data-lt-chooser-query]').textContent = search.value.trim();
      if (q) search.focus();
      $('#chooser-live').textContent = q ? (hits ? `${hits} ${hits === 1 ? 'Treffer' : 'Treffer'} für „${search.value.trim()}“` : `Keine Treffer für „${search.value.trim()}“`) : '';
    }
    search?.addEventListener('input', filterChooser);
    $('[data-lt-chooser-reset]')?.addEventListener('click', () => { search.value = ''; filterChooser(); search.focus(); });
    chooser?.addEventListener('close', () => { search.value = ''; filterChooser(); });
    document.addEventListener('click', (e) => {
      const fav = e.target.closest('.ltq-chooser__fav');
      if (!fav) return;
      const on = fav.getAttribute('aria-pressed') !== 'true';
      for (const twin of $$(`.ltq-chooser__fav[data-lt-kind="${fav.dataset.ltKind}"]`)) twin.setAttribute('aria-pressed', String(on));
      announce(`${fav.dataset.ltKind} ${on ? 'zu Favoriten hinzugefügt' : 'aus Favoriten entfernt'}`);
    });
    document.addEventListener('click', (e) => {
      const item = e.target.closest('[data-lt-add-kind]');
      if (!item || !targetSection) return;
      chooser.close('hinzugefuegt');
      const cm = createActivity(item.dataset.ltAddKind, `${item.dataset.ltAddKind} ohne Titel`, item.dataset.ltIcon, item.dataset.ltTone);
      targetSection.querySelector('[data-lt-cm-list]').append(cm);
      updateCounts();
      saveState('saved', `Gespeichert um ${timeNow()}`);
      announce(`${item.dataset.ltAddKind} zu ${titleOf(targetSection)} hinzugefügt. Geben Sie jetzt einen Titel ein.`);
      requestAnimationFrame(() => startInlineEdit(cm.querySelector('[data-lt-edit-title]')));
    });

    let newSeq = 0;
    function createActivity(kind, name, icon = 'file-lines', tone = '') {
      const tpl = $('#tpl-cm');
      const cm = tpl.content.firstElementChild.cloneNode(true);
      const id = `cm-neu-${++newSeq}`;
      cm.id = id;
      cm.dataset.new = '';
      cm.querySelector('[data-lt-title]').textContent = name;
      cm.querySelector('[data-lt-type]').textContent = kind;
      cm.querySelector('.ltq-cm__lead use').setAttribute('href', `#i-${icon}`);
      if (tone) cm.querySelector('.ltq-cm__lead').classList.add(`ltq-cm__lead--${tone}`);
      const check = cm.querySelector('.ltq-cm__check input');
      check.id = `${id}-sel`;
      cm.querySelector('.ltq-cm__check .ltq-visually-hidden').textContent = `${name} auswählen`;
      const menuBtn = cm.querySelector('[data-lt-menu-btn]');
      const menu = cm.querySelector('[role="menu"]');
      menuBtn.id = `${id}-mb`;
      menu.id = `${id}-menu`;
      menuBtn.setAttribute('aria-controls', menu.id);
      menuBtn.setAttribute('aria-label', `Weitere Aktionen für ${name}`);
      menu.setAttribute('aria-labelledby', menuBtn.id);
      cm.querySelector('.ltq-drag-handle').setAttribute('aria-label', `${name} verschieben`);
      cm.querySelector('[data-lt-edit-title]').setAttribute('aria-label', `Titel von ${name} bearbeiten`);
      cm.querySelector('[data-lt-visibility]').setAttribute('aria-label', `${name} für Lernende verbergen`);
      return cm;
    }

    /* Abschnitt aus Vorlage (US-E05-001) */
    $('#dlg-templates')?.addEventListener('close', () => {
      const dlg = $('#dlg-templates');
      if (dlg.returnValue !== 'bestaetigt') return;
      const choice = dlg.querySelector('input[name="vorlage"]:checked');
      const after = document.getElementById($('#tpl-after').value);
      const sec = $('#tpl-section').content.firstElementChild.cloneNode(true);
      const sid = `s-neu-${++newSeq}`;
      sec.id = sid;
      const title = `${choice.dataset.ltTitle}`;
      sec.querySelector('[data-lt-title]').textContent = title;
      sec.setAttribute('aria-labelledby', `${sid}-t`);
      sec.querySelector('[data-lt-title]').id = `${sid}-t`;
      const body = sec.querySelector('.ltq-section__body');
      body.id = `${sid}-body`;
      sec.querySelector('.ltq-section__toggle').setAttribute('aria-controls', body.id);
      sec.querySelector('[data-lt-add-to]').dataset.ltAddTo = sid;
      sec.querySelector('.ltq-drag-handle').setAttribute('aria-label', `Abschnitt ${title} verschieben`);
      const list = sec.querySelector('[data-lt-cm-list]');
      for (const part of choice.dataset.ltParts.split(';')) {
        const [name, kind, icon, tone] = part.split('|');
        const cm = createActivity(kind, name, icon, tone);
        list.append(cm);
        setHidden(cm, true);
      }
      after.after(sec);
      updateCounts();
      saveState('saved', `Gespeichert um ${timeNow()}`);
      toast({ title: `Abschnitt „${title}“ eingefügt`, message: `${list.children.length} Aktivitäten aus der Vorlage, alle zunächst verborgen.` });
      sec.querySelector('.ltq-section__toggle').focus();
    });
    $('#dlg-templates')?.addEventListener('toggle', () => {
      const sel = $('#tpl-after');
      if (!sel || !$('#dlg-templates').open) return;
      sel.replaceChildren();
      for (const s of $$('.ltq-section')) { const o = document.createElement('option'); o.value = s.id; o.textContent = `Nach „${titleOf(s)}“`; sel.append(o); }
      sel.value = sel.options[sel.options.length - 1].value;
    });

    /* Bearbeitungsmodus an und aus */
    $('#edit-switch')?.addEventListener('change', (e) => {
      main.dataset.ltEdit = String(e.target.checked);
      announce(e.target.checked ? 'Bearbeitungsmodus an.' : 'Bearbeitungsmodus aus. Der Kurs wird ohne Bearbeitungsfunktionen angezeigt.');
    });

    /* Als Lernende ansehen (US-E05-008) */
    for (const b of $$('[data-lt-preview-toggle]')) {
      b.addEventListener('click', () => {
        const on = main.dataset.ltPreview !== 'true';
        main.dataset.ltPreview = String(on);
        $('#rolebar').hidden = !on;
        for (const x of $$('[data-lt-preview-toggle]')) if (x.getAttribute('aria-pressed') !== null) x.setAttribute('aria-pressed', String(on));
        announce(on ? 'Ansicht als Lernende. Bearbeitungsfunktionen und verborgene Inhalte sind ausgeblendet.' : 'Zurück in der Bearbeitung.');
        (on ? $('#rolebar button') : $('#preview-btn'))?.focus();
      });
    }

    document.addEventListener('lt:state', (e) => {
      if (e.detail.state === 'laden') saveState('saving', 'Kurs wird geladen');
      else if (e.detail.state === 'fehler') saveState('saved', 'Zuletzt gespeichert um 10:41');
      else saveState('saved', 'Alle Änderungen gespeichert');
      const alert = $('#move-error');
      if (alert && e.detail.state !== 'fehler') alert.hidden = true;
    });
    syncBulk();
    updateCounts();
  }

  /* ------------------------------------------------------------------ */
  /* 06 Bewertung                                                        */
  /* ------------------------------------------------------------------ */

  const SCALE = [[95, '1,0'], [90, '1,3'], [85, '1,7'], [80, '2,0'], [75, '2,3'], [70, '2,7'], [65, '3,0'], [60, '3,3'], [55, '3,7'], [50, '4,0'], [0, '5,0']];
  const gradeFor = (pct) => SCALE.find(([min]) => pct >= min)[1];
  const fmt = (n, d = 1) => n.toLocaleString('de-DE', { minimumFractionDigits: d, maximumFractionDigits: d });

  function initBewertung() {
    const form = $('#grade-form');
    const queue = $$('.ltq-queue__item');
    let dirty = true;
    let current = queue.find((q) => q.getAttribute('aria-current') === 'true');
    let pending = null;

    function computeTotal() {
      const checked = $$('.ltq-rubric input:checked', form);
      const pts = checked.reduce((s, i) => s + Number(i.value), 0);
      const max = $$('.ltq-rubric__crit', form).reduce((s, f) => s + Number(f.dataset.ltMax), 0);
      const complete = checked.length === $$('.ltq-rubric__crit', form).length;
      const pct = Math.round((pts / max) * 1000) / 10;
      $('#rubric-points').textContent = `${pts} von ${max} Punkten`;
      $('#rubric-grade').textContent = complete ? `Note ${gradeFor(pct)} · ${fmt(pct)} %` : `${checked.length} von ${$$('.ltq-rubric__crit', form).length} Kriterien bewertet`;
      return { pts, max, pct, complete };
    }

    function setDirty(on) {
      dirty = on;
      if (on) saveState('dirty', 'Ungespeicherte Änderungen');
    }
    form.addEventListener('change', (e) => { if (e.target.matches('.ltq-rubric input')) computeTotal(); setDirty(true); });
    form.addEventListener('input', (e) => { if (e.target.matches('textarea')) { setDirty(true); const c = $('#feedback-count'); if (c) c.textContent = `${e.target.value.length} Zeichen`; } });

    function load(item) {
      const s = item.dataset;
      current?.removeAttribute('aria-current');
      item.setAttribute('aria-current', 'true');
      current = item;
      for (const el of $$('[data-lt-s]')) el.textContent = s[el.dataset.ltS];
      const av = $('#grade-avatar');
      av.textContent = s.initials;
      av.dataset.color = s.color;
      const status = $('#grade-status');
      status.className = `ltq-badge ltq-badge--${s.tone}`;
      status.lastChild.textContent = s.statusText;
      const open = queue.filter((q) => q.dataset.graded !== 'true' && q.dataset.status !== 'ohne');
      $('#grade-pos').textContent = `${Math.max(1, open.indexOf(item) + 1)} von ${open.length} offen`;
      form.reset();
      for (const r of $$('.ltq-rubric input', form)) r.checked = false;
      $('#feedback').value = '';
      computeTotal();
      $('#feedback-count').textContent = '0 Zeichen';
      setDirty(false);
      saveState('saved', 'Noch nicht bewertet');
      $('#save-error').hidden = true;
      const h = $('#grade-who');
      h.focus();
      announce(`Abgabe von ${s.name} geöffnet. ${$('#grade-pos').textContent}.`);
    }

    function nextOpen(from) {
      const open = queue.filter((q) => q.dataset.graded !== 'true' && q.dataset.status !== 'ohne' && !q.closest('li').hidden);
      const i = open.indexOf(from);
      return open[i + 1] ?? open.find((q) => q !== from) ?? null;
    }
    function prevOpen(from) {
      const open = queue.filter((q) => q.dataset.status !== 'ohne' && !q.closest('li').hidden);
      const i = open.indexOf(from);
      return open[i - 1] ?? null;
    }

    function go(target) {
      if (!target || target === current) return;
      if (dirty) { pending = target; $('#dlg-unsaved').showModal(); return; }
      load(target);
    }

    for (const q of queue) q.addEventListener('click', (e) => { e.preventDefault(); go(q); });
    $('#grade-prev').addEventListener('click', () => go(prevOpen(current)));
    $('#grade-next').addEventListener('click', () => go(nextOpen(current)));

    $('#dlg-unsaved').addEventListener('close', () => {
      const v = $('#dlg-unsaved').returnValue;
      if (v === 'verwerfen' && pending) load(pending);
      else if (v === 'speichern' && pending) save(pending);
      else $('#grade-next').focus();
      pending = null;
    });

    function save(then) {
      const { complete, pct, pts, max } = computeTotal();
      if (!complete) {
        const first = $$('.ltq-rubric__crit', form).find((f) => !f.querySelector('input:checked'));
        $('#rubric-hint').hidden = false;
        first.querySelector('input').focus();
        announce(`Bitte alle Kriterien bewerten. Offen: ${first.querySelector('legend').firstChild.textContent.trim()}.`, true);
        return;
      }
      $('#rubric-hint').hidden = true;
      const btn = $('#save-next');
      btn.setAttribute('aria-busy', 'true');
      saveState('saving', 'Wird gespeichert');
      setTimeout(() => {
        btn.removeAttribute('aria-busy');
        if (isState('fehler')) {
          $('#save-error').hidden = false;
          saveState('error', 'Nicht gespeichert');
          announce('Bewertung nicht gespeichert. Die Verbindung wurde unterbrochen. Ihre Eingaben bleiben erhalten.', true);
          $('#save-error [data-lt-retry]').focus();
          return;
        }
        const s = current.dataset;
        const grade = gradeFor(pct);
        current.dataset.graded = 'true';
        const badge = current.querySelector('.ltq-badge');
        badge.className = 'ltq-badge ltq-badge--success';
        badge.innerHTML = `<span class="ltq-visually-hidden">Bewertet, Note </span>${grade}`;
        current.querySelector('.ltq-queue__who span').textContent = `Bewertet: ${pts} von ${max} Punkten`;
        const done = Number($('#graded-count').textContent) + 1;
        $('#graded-count').textContent = String(done);
        $('#graded-progress').value = done;
        $('#open-count').textContent = String(Number($('#open-count').textContent) - 1);
        setDirty(false);
        const target = then ?? nextOpen(current);
        toast({ title: `Bewertung für ${s.name} gespeichert`, message: `Note ${grade}. ${target ? 'Die nächste Abgabe ist geöffnet.' : 'Alle Abgaben sind bewertet.'}` });
        if (target) load(target);
        else setState('leer');
      }, 600);
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); save(null); });
    form.addEventListener('keydown', (e) => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); save(null); } });
    $('#save-error [data-lt-retry]')?.addEventListener('click', () => { setState('standard'); save(null); });
    $('#save-draft').addEventListener('click', () => { setDirty(false); saveState('saved', `Entwurf gespeichert um ${timeNow()}`); announce('Entwurf gespeichert. Lernende sehen die Bewertung erst nach dem Freigeben.'); });

    /* Filter der Liste in 1 Klick (US-E06-009 AK2) */
    for (const chip of $$('[data-lt-filter]')) {
      chip.addEventListener('click', () => {
        for (const c of $$('[data-lt-filter]')) c.setAttribute('aria-pressed', String(c === chip));
        const f = chip.dataset.ltFilter;
        let n = 0;
        for (const q of queue) {
          const st = q.dataset.status;
          const graded = q.dataset.graded === 'true';
          const show = f === 'alle' || (f === 'bewertet' && graded) || (f === 'offen' && !graded && st !== 'ohne') || (!graded && st === f);
          q.closest('li').hidden = !show;
          if (show) n++;
        }
        const queueBox = $('details.ltq-grader__queue');
        if (queueBox && !queueBox.open) queueBox.open = true;
        $('#queue-live').textContent = `${n} ${n === 1 ? 'Eintrag' : 'Einträge'}: ${chip.dataset.ltLabel}`;
        announce($('#queue-live').textContent);
      });
    }

    /* Zoom der Dokumentansicht */
    const zooms = ['90', '100', '110'];
    for (const b of $$('[data-lt-zoom]')) {
      b.addEventListener('click', () => {
        const paper = $$('.ltq-paper');
        const cur = paper[0].dataset.zoom ?? '100';
        const i = Math.min(2, Math.max(0, zooms.indexOf(cur) + Number(b.dataset.ltZoom)));
        for (const p of paper) p.dataset.zoom = zooms[i];
        $('#zoom-value').textContent = `${zooms[i]} %`;
        announce(`Zoom ${zooms[i]} Prozent`);
      });
    }

    /* Auf kleinen Bildschirmen startet die Abgabenliste eingeklappt */
    const details = $('details.ltq-grader__queue');
    const wide = matchMedia('(min-width: 1200px)');
    if (details && !wide.matches) details.open = false;
    wide.addEventListener('change', () => { if (wide.matches && details) details.open = true; });

    /* Notenschema-Vorschau (US-E06-015) */
    const wInputs = $$('[data-lt-weight]');
    function recalc() {
      const w = Object.fromEntries(wInputs.map((i) => [i.dataset.ltWeight, Number(i.value.replace(',', '.'))]));
      const sum = Object.values(w).reduce((a, b) => a + (Number.isFinite(b) ? b : 0), 0);
      const ok = Math.abs(sum - 100) < 0.001 && wInputs.every((i) => Number(i.value) > 0);
      const box = $('#weight-sum');
      box.dataset.ok = String(ok);
      box.querySelector('[data-lt-ok]').hidden = !ok;
      box.querySelector('[data-lt-bad]').hidden = ok;
      $('#weight-sum-text').textContent = ok ? 'Summe 100 %. Die Gewichte sind vollständig.' : `Summe ${fmt(sum, 0)} %. Die Gewichte müssen zusammen 100 % ergeben. Passen Sie die Kategorie „${wInputs.at(-1).dataset.ltName}“ an.`;
      for (const i of wInputs) i.setAttribute('aria-invalid', String(!ok));
      $('#schema-save').setAttribute('aria-disabled', String(!ok));
      if (!ok) return false;
      for (const row of $$('[data-lt-example]')) {
        const a = Number(row.dataset.expose); const b = Number(row.dataset.haus);
        const total = Math.round(((w.expose / 100) * a + (w.haus / 100) * b) * 10) / 10;
        row.querySelector('[data-lt-calc]').textContent = `${fmt(w.expose / 100, 2)} × ${a} % + ${fmt(w.haus / 100, 2)} × ${b} % = ${fmt(total)} %`;
        const g = gradeFor(total);
        row.querySelector('[data-lt-final]').textContent = `${g}${g === '5,0' ? ' (nicht bestanden)' : ''}`;
      }
      return true;
    }
    for (const i of wInputs) i.addEventListener('input', recalc);
    $('#schema-save')?.addEventListener('click', () => {
      if (!recalc()) { wInputs.at(-1).focus(); announce($('#weight-sum-text').textContent, true); return; }
      $('#dlg-schema').close('bestaetigt');
      toast({ title: 'Notenschema gespeichert', message: `Das Bewertungsbuch zeigt jetzt Exposé (${$('#w-expose').value} %) und Hausarbeit (${$('#w-haus').value} %).` });
    });
    recalc();
    computeTotal();
    document.addEventListener('lt:state', (e) => { if (e.detail.state !== 'fehler') $('#save-error').hidden = true; });
  }

  /* ------------------------------------------------------------------ */
  /* 07 Builder (Editor)                                                 */
  /* ------------------------------------------------------------------ */

  const CONTRAST = {
    'accent-700': { ratio: 6.04, ok: true, label: 'Akzent dunkel' },
    'primary-600': { ratio: 5.01, ok: true, label: 'Primär' },
    'accent-50': { ratio: 15.56, ok: true, label: 'Akzent hell mit dunkler Schrift' },
    'accent-400': { ratio: 2.26, ok: false, label: 'Akzent mittel' },
  };

  function initBuilder() {
    const frame = $('#preview-frame');
    const builder = $('.ltq-builder');
    const tree = $('#tree');
    const post = (msg) => frame?.contentWindow?.postMessage(msg, TARGET_ORIGIN);
    let selected = null;
    let previewMode = null;
    const history = [];

    const blocks = () => $$('.ltq-tree__item', tree);
    const nameOf = (id) => $(`.ltq-tree__item[data-id="${id}"]`, tree)?.dataset.name ?? '';
    const order = () => blocks().map((b) => b.dataset.id);

    /* Auswahl */
    function select(id, { focusTree = false, from = '' } = {}) {
      selected = id;
      for (const b of blocks()) {
        const btn = b.querySelector('.ltq-tree__select');
        if (b.dataset.id === id) { btn.setAttribute('aria-current', 'true'); if (focusTree) btn.focus(); } else btn.removeAttribute('aria-current');
      }
      const item = $(`.ltq-tree__item[data-id="${id}"]`, tree);
      let shown = false;
      for (const f of $$('[data-lt-props-for]')) {
        const match = f.dataset.ltPropsFor === id;
        f.hidden = !match;
        shown ||= match;
      }
      const generic = $('[data-lt-props-generic]');
      generic.hidden = shown;
      if (!shown) {
        for (const el of $$('[data-lt-generic-name]')) el.textContent = item.dataset.name;
        $('[data-lt-generic-type]').textContent = item.dataset.type;
      }
      post({ type: 'select', id });
      if (from === 'canvas') {
        $('#tab-props')?.click();
        if (builder.dataset.pane === 'canvas' && matchMedia('(max-width: 991.98px)').matches) announce(`${item.dataset.name} ausgewählt. Eigenschaften im Bereich Eigenschaften.`);
        else announce(`${item.dataset.name} ausgewählt`);
      }
    }
    tree.addEventListener('click', (e) => {
      const b = e.target.closest('.ltq-tree__select');
      if (b) select(b.closest('.ltq-tree__item').dataset.id);
      const mv = e.target.closest('[data-lt-move]');
      if (mv) move(mv.closest('.ltq-tree__item').dataset.id, Number(mv.dataset.ltMove), mv);
    });

    /* Verschieben per Tastatur und Schaltflächen (US-E13-011 AK1, AK2) */
    function move(id, dir, focusEl) {
      const item = $(`.ltq-tree__item[data-id="${id}"]`, tree);
      const list = blocks();
      const i = list.indexOf(item);
      const j = i + dir;
      if (j < 0 || j >= list.length) { announce(`${item.dataset.name} ist bereits ${dir < 0 ? 'oben' : 'unten'}.`); return; }
      history.push(order());
      if (dir < 0) tree.insertBefore(item, list[j]); else tree.insertBefore(list[j], item);
      updateMoveButtons();
      post({ type: 'order', ids: order() });
      const target = focusEl && !focusEl.disabled ? focusEl : item.querySelector('.ltq-tree__select');
      target.focus();
      announce(`${item.dataset.name} ${dir < 0 ? 'nach oben' : 'nach unten'} verschoben, jetzt Position ${j + 1} von ${list.length}.`);
      autosave();
      $('#undo-btn').disabled = false;
    }
    function updateMoveButtons() {
      const list = blocks();
      list.forEach((b, i) => {
        const up = b.querySelector('[data-lt-move="-1"]');
        const down = b.querySelector('[data-lt-move="1"]');
        if (up) up.disabled = i === 0 || b.dataset.fixed === 'true';
        if (down) down.disabled = i === list.length - 1 || b.dataset.fixed === 'true';
      });
    }
    tree.addEventListener('keydown', (e) => {
      const b = e.target.closest('.ltq-tree__select');
      if (!b) return;
      const item = b.closest('.ltq-tree__item');
      if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) { e.preventDefault(); move(item.dataset.id, e.key === 'ArrowUp' ? -1 : 1, b); return; }
      if (!e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
        e.preventDefault();
        const list = blocks();
        const n = list[list.indexOf(item) + (e.key === 'ArrowUp' ? -1 : 1)];
        n?.querySelector('.ltq-tree__select').focus();
      }
    });
    $('#undo-btn')?.addEventListener('click', () => {
      const prev = history.pop();
      if (!prev) return;
      for (const id of prev) { const it = $(`.ltq-tree__item[data-id="${id}"]`, tree); if (it) tree.append(it); }
      for (const it of blocks()) if (!prev.includes(it.dataset.id)) { it.remove(); post({ type: 'remove', id: it.dataset.id }); }
      updateMoveButtons();
      post({ type: 'order', ids: order() });
      $('#undo-btn').disabled = history.length === 0;
      announce('Letzte Änderung rückgängig gemacht.');
      autosave();
    });

    /* Speichern als Entwurf */
    let saveTimer;
    function autosave() {
      clearTimeout(saveTimer);
      saveState('saving', 'Entwurf wird gespeichert');
      saveTimer = setTimeout(() => {
        if (isState('fehler')) { saveState('error', 'Nicht gespeichert, Änderungen bleiben in diesem Browser'); return; }
        saveState('saved', `Entwurf gespeichert um ${timeNow()}`);
        setStatus('Entwurf', 'neutral');
      }, 500);
    }
    function setStatus(text, tone) {
      const b = $('#page-status');
      b.className = `ltq-badge ltq-badge--${tone}`;
      b.lastChild.textContent = text;
    }

    /* Bibliothek: Suche mit Live-Ansage (US-E13-002 AK2) und Einfügen (US-E13-001 AK1) */
    const libSearch = $('#lib-search');
    libSearch?.addEventListener('input', () => {
      const q = libSearch.value.trim().toLowerCase();
      let n = 0;
      for (const li of $$('[data-lt-lib-item]')) {
        const show = !q || li.dataset.ltSearch.toLowerCase().includes(q);
        li.hidden = !show;
        if (show) n++;
      }
      for (const c of $$('.ltq-blocklib__cat')) c.hidden = !c.querySelector('[data-lt-lib-item]:not([hidden])');
      $('[data-lt-lib-empty]').hidden = n > 0;
      $('[data-lt-lib-query]').textContent = libSearch.value.trim();
      $('#lib-live').textContent = q ? (n ? `${n} ${n === 1 ? 'Block' : 'Blöcke'} gefunden` : 'Kein Block gefunden') : '';
    });
    let seq = 0;
    function insert(kind, label, icon, after = selected) {
      const tpl = $('#tpl-tree-item').content.firstElementChild.cloneNode(true);
      const id = `b-neu-${++seq}`;
      tpl.dataset.id = id;
      tpl.dataset.name = label;
      tpl.dataset.type = label;
      tpl.querySelector('[data-lt-tree-name]').textContent = label;
      tpl.querySelector('.ltq-tree__select use').setAttribute('href', `#i-${icon}`);
      for (const mv of tpl.querySelectorAll('[data-lt-move]')) mv.setAttribute('aria-label', `${label} ${mv.dataset.ltMove === '-1' ? 'nach oben' : 'nach unten'} verschieben`);
      history.push(order());
      const ref = after ? $(`.ltq-tree__item[data-id="${after}"]`, tree) : blocks().at(-1);
      (ref ?? tree.lastElementChild)?.after(tpl);
      if (!ref) tree.append(tpl);
      updateMoveButtons();
      post({ type: 'insert', id, kind, label, after: ref?.dataset.id ?? null });
      select(id);
      $('#undo-btn').disabled = false;
      autosave();
      const pos = blocks().indexOf(tpl) + 1;
      announce(`Block ${label} eingefügt an Position ${pos} von ${blocks().length}.`);
      toast({ title: `Block „${label}“ eingefügt`, message: ref ? `Nach „${ref.dataset.name}“. Inhalte im Bereich Eigenschaften ergänzen.` : 'Am Ende der Seite.', variant: 'info' });
    }
    document.addEventListener('click', (e) => {
      const t = e.target.closest('[data-lt-insert]');
      if (!t || t.getAttribute('aria-disabled') === 'true') return;
      insert(t.dataset.ltInsert, t.dataset.ltLabel, t.dataset.ltIcon);
    });
    document.addEventListener('dragstart', (e) => {
      const t = e.target.closest?.('[data-lt-insert]');
      if (!t) return;
      e.dataTransfer.setData('application/x-ltq-block', JSON.stringify({ kind: t.dataset.ltInsert, label: t.dataset.ltLabel, icon: t.dataset.ltIcon }));
      e.dataTransfer.effectAllowed = 'copy';
    });

    /* Gerät und Farbmodus der Vorschau (US-E13-010) */
    const DEVICE = { desktop: 'Desktop, volle Breite', tablet: 'Tablet, 768 px', mobil: 'Mobil, 390 px' };
    for (const b of $$('[data-lt-device]')) {
      b.addEventListener('click', () => {
        for (const x of $$('[data-lt-device]')) x.setAttribute('aria-pressed', String(x === b));
        $('.ltq-canvas__frame').dataset.device = b.dataset.ltDevice;
        $('[data-lt-device-label]').textContent = DEVICE[b.dataset.ltDevice];
        announce(`Vorschau: ${DEVICE[b.dataset.ltDevice]}`);
      });
    }
    function applyPreviewMode(mode, explicit) {
      if (explicit) previewMode = mode;
      for (const x of $$('[data-lt-preview-mode]')) x.setAttribute('aria-pressed', String(x.dataset.ltPreviewMode === mode));
      $('[data-lt-mode-label]').textContent = mode === 'dark' ? 'Dunkel' : mode === 'high-contrast' ? 'Hoher Kontrast' : 'Hell';
      post({ type: 'mode', mode });
    }
    for (const b of $$('[data-lt-preview-mode]')) b.addEventListener('click', () => { applyPreviewMode(b.dataset.ltPreviewMode, true); announce(`Vorschau im Modus ${$('[data-lt-mode-label]').textContent}`); });
    document.addEventListener('ltq:colourmode', () => {
      // Der Editor-Modus wird über den Speicher auch in der Vorschau wirksam; eine eigene Wahl stellt das wieder her
      setTimeout(() => applyPreviewMode(previewMode ?? (getEffectiveMode() === 'dark' ? 'dark' : 'light'), false), 60);
    });

    /* Bereichsumschalter unter 992 px */
    for (const b of $$('[data-lt-pane]')) {
      b.addEventListener('click', () => {
        builder.dataset.pane = b.dataset.ltPane;
        for (const x of $$('[data-lt-pane]')) x.setAttribute('aria-pressed', String(x === b));
      });
    }

    /* Eigenschaften mit Live-Vorschau (US-E13-010 AK1) */
    document.addEventListener('input', (e) => {
      const el = e.target.closest('[data-lt-bind]');
      if (!el) return;
      const [id, field] = el.dataset.ltBind.split('.');
      post({ type: 'text', id, field, value: el.value });
      autosave();
    });

    /* Prüfregeln vor Veröffentlichung (US-E13-009) */
    const findings = $$('[data-lt-finding]');
    function setFinding(key, open) {
      const f = $(`[data-lt-finding="${key}"]`);
      if (!f) return;
      f.dataset.open = String(open);
      if (f.dataset.ltActive === 'false' && open) f.dataset.ltActive = 'true';
      f.hidden = f.dataset.ltActive === 'false';
      f.classList.toggle('ltq-finding--done', !open);
      f.querySelector('[data-lt-sev]').textContent = open ? f.dataset.ltSevText : 'Behoben';
      const sevBadge = f.querySelector('.ltq-badge');
      sevBadge.className = `ltq-badge ltq-badge--${open ? (f.dataset.ltLevel === 'error' ? 'danger' : 'warning') : 'success'}`;
      const fix = f.querySelector('[data-lt-fix]');
      if (fix) fix.hidden = !open;
      renderChecks();
    }
    function renderChecks() {
      const open = findings.filter((f) => f.dataset.open === 'true' && f.dataset.ltActive !== 'false');
      const errors = open.filter((f) => f.dataset.ltLevel === 'error');
      const warns = open.filter((f) => f.dataset.ltLevel === 'warning');
      for (const el of $$('[data-lt-error-count]')) el.textContent = String(errors.length);
      for (const el of $$('[data-lt-error-badge]')) el.hidden = errors.length === 0;
      $('#check-summary').textContent = errors.length
        ? `${errors.length} ${errors.length === 1 ? 'Fehler blockiert' : 'Fehler blockieren'} die Veröffentlichung${warns.length ? `, ${warns.length} ${warns.length === 1 ? 'Warnung' : 'Warnungen'}` : ''}.`
        : `Keine blockierenden Fehler${warns.length ? `, ${warns.length} ${warns.length === 1 ? 'Warnung' : 'Warnungen'}` : ''}. Die Seite kann veröffentlicht werden.`;
      const pub = $('#publish-btn');
      pub.setAttribute('aria-disabled', String(errors.length > 0));
      $('#publish-hint').textContent = errors.length ? `Gesperrt: ${errors.length} ${errors.length === 1 ? 'Fehler' : 'Fehler'} in der Prüfung` : 'Bereit zum Veröffentlichen';
      const flags = {};
      for (const f of errors) flags[f.dataset.ltTarget] = (flags[f.dataset.ltTarget] ?? 0) + 1;
      for (const b of blocks()) {
        const flag = b.querySelector('.ltq-tree__flag');
        const n = flags[b.dataset.id] ?? 0;
        flag.hidden = n === 0;
        flag.querySelector('.ltq-visually-hidden').textContent = n ? `, ${n} ${n === 1 ? 'Fehler' : 'Fehler'}` : '';
      }
      post({ type: 'flags', map: Object.fromEntries(Object.entries(flags).map(([k, n]) => [k, `${n} Fehler`])) });
      return errors;
    }

    function goToField(f) {
      select(f.dataset.ltTarget);
      $('#tab-props')?.click();
      if (matchMedia('(max-width: 991.98px)').matches) $('[data-lt-pane="props"]')?.click();
      const field = document.getElementById(f.dataset.ltField);
      requestAnimationFrame(() => field?.focus());
    }
    document.addEventListener('click', (e) => {
      const fix = e.target.closest('[data-lt-fix]');
      if (fix) goToField(fix.closest('[data-lt-finding]'));
    });

    // R01 Alternativtext
    const alt = $('#p-alt');
    const deco = $('#p-deco');
    function checkAlt() {
      const ok = deco.checked || alt.value.trim().length >= 3;
      alt.setAttribute('aria-invalid', String(!ok));
      $('#p-alt-error').hidden = ok;
      alt.disabled = deco.checked;
      post({ type: 'alt', id: 'b-imgtext', value: deco.checked ? null : alt.value.trim(), decorative: deco.checked });
      setFinding('r01', !ok);
    }
    alt?.addEventListener('input', checkAlt);
    deco?.addEventListener('change', checkAlt);

    // R03 Überschriften
    const level = $('#p-stats-level');
    function checkLevel() {
      const ok = level.value === 'h2';
      level.setAttribute('aria-invalid', String(!ok));
      $('#p-stats-level-error').hidden = ok;
      post({ type: 'level', id: 'b-stats', level: level.value });
      setFinding('r03', !ok);
    }
    level?.addEventListener('change', checkLevel);

    // R02 Kontrast: Warnung sofort nach der Auswahl, höchstens 500 ms (US-E13-009 AK2)
    const bg = $('#p-cta-bg');
    function checkContrast(announceIt) {
      const c = CONTRAST[bg.value];
      $('#cta-swatch').dataset.bg = bg.value;
      $('#cta-ratio').textContent = `${fmt(c.ratio, 2)}:1`;
      $('#cta-verdict').textContent = c.ok ? 'erfüllt 4,5:1 in Hell und Dunkel' : 'unter 4,5:1, nicht zulässig';
      const box = $('#cta-contrast-error');
      box.hidden = c.ok;
      bg.setAttribute('aria-invalid', String(!c.ok));
      post({ type: 'bg', id: 'b-cta', value: bg.value });
      setFinding('r02', !c.ok);
      if (announceIt) announce(c.ok ? `Kontrast ${fmt(c.ratio, 2)} zu 1, erfüllt.` : `Kontrast ${fmt(c.ratio, 2)} zu 1 ist zu gering. Vorschlag: Akzent dunkel mit 6,04 zu 1.`, !c.ok);
    }
    bg?.addEventListener('change', () => { checkContrast(true); autosave(); });
    $('[data-lt-suggest]')?.addEventListener('click', (e) => { bg.value = e.currentTarget.dataset.ltSuggest; checkContrast(true); bg.focus(); });

    // Bildseite
    for (const b of $$('[data-lt-side]')) b.addEventListener('click', () => {
      for (const x of $$('[data-lt-side]')) x.setAttribute('aria-pressed', String(x === b));
      post({ type: 'side', id: 'b-imgtext', value: b.dataset.ltSide });
      autosave();
    });

    /* Veröffentlichen: gesperrt bei Fehlern, Fokus auf das erste Feld (US-E13-009 AK1) */
    $('#publish-btn').addEventListener('click', () => {
      if (isState('gesperrt')) return;
      const errors = renderChecks();
      if (errors.length) {
        const f = errors[0];
        announce(`Veröffentlichen gesperrt: ${errors.length} ${errors.length === 1 ? 'Fehler' : 'Fehler'}. Erster Fehler: ${f.querySelector('.ltq-finding__rule').textContent} im Block ${nameOf(f.dataset.ltTarget)}.`, true);
        goToField(f);
        return;
      }
      $('#dlg-publish').showModal();
    });
    $('#check-btn')?.addEventListener('click', () => {
      $('#tab-check')?.click();
      if (matchMedia('(max-width: 991.98px)').matches) $('[data-lt-pane="props"]')?.click();
      $('#tab-check')?.focus();
      announce($('#check-summary').textContent);
    });
    $('#dlg-publish')?.addEventListener('close', () => {
      if ($('#dlg-publish').returnValue !== 'bestaetigt') return;
      setStatus('Veröffentlicht', 'success');
      saveState('saved', `Veröffentlicht um ${timeNow()}`);
      toast({ title: 'Startseite veröffentlicht', message: 'Gäste sehen die neue Fassung ab sofort. Revision 49 ist live.' });
    });

    /* Revisionen (US-E13-007) */
    $('#rev-compare')?.addEventListener('click', () => {
      const a = $('#rev-a').value; const b = $('#rev-b').value;
      $('#diff-title').textContent = `Revision ${a} mit Revision ${b}`;
      const same = a === b;
      $('#diff-list').hidden = same;
      $('#diff-same').hidden = !same;
      announce(same ? 'Gleiche Revision gewählt, keine Unterschiede.' : `Vergleich Revision ${a} mit ${b}: 1 hinzugefügt, 1 entfernt, 2 geändert.`);
    });
    document.addEventListener('click', (e) => {
      const r = e.target.closest('[data-lt-restore]');
      if (!r) return;
      $('#dlg-revisions').close('wiederhergestellt');
      const li = document.createElement('li');
      li.innerHTML = `<div class="ltq-revlist__main"><strong>Revision 49</strong><span>${new Date().toLocaleDateString('de-DE', { day: 'numeric', month: 'long' })}, ${timeNow()} · Mira Krüger · wiederhergestellt aus Revision ${r.dataset.ltRestore}</span></div><span class="ltq-badge"><span class="ltq-badge__dot" aria-hidden="true"></span>Entwurf</span>`;
      $('#rev-list').prepend(li);
      toast({ title: `Revision ${r.dataset.ltRestore} wiederhergestellt`, message: 'Als neue Revision 49 gespeichert. Keine bestehende Revision wurde überschrieben.' });
      announce(`Revision ${r.dataset.ltRestore} als neue Revision 49 wiederhergestellt.`);
    });

    /* Nachrichten aus der Vorschau, nur gleiche Herkunft und eigenes iframe */
    window.addEventListener('message', (e) => {
      if (e.origin !== location.origin || e.source !== frame?.contentWindow) return;
      const m = e.data;
      if (m?.type === 'ready') {
        sendState();
      } else if (m?.type === 'select' && typeof m.id === 'string') {
        select(m.id, { from: 'canvas' });
      } else if (m?.type === 'drop' && m.block) {
        insert(m.block.kind, m.block.label, m.block.icon, m.after);
      }
    });

    function sendState() {
      applyPreviewMode(previewMode ?? (getEffectiveMode() === 'dark' ? 'dark' : 'light'), false);
      post({ type: 'order', ids: order() });
      post({ type: 'select', id: selected });
      post({ type: 'level', id: 'b-stats', level: level.value });
      post({ type: 'alt', id: 'b-imgtext', value: deco.checked ? null : alt.value.trim(), decorative: deco.checked });
      post({ type: 'bg', id: 'b-cta', value: bg.value });
      renderChecks();
    }
    frame?.addEventListener('load', sendState);

    /* Zustände */
    const initial = { alt: alt.value, deco: deco.checked, level: level.value, bg: bg.value };
    document.addEventListener('lt:state', (e) => {
      const s = e.detail.state;
      const ro = s === 'gesperrt';
      for (const p of $$('.ltq-builder__lib, .ltq-builder__props form')) p.inert = ro;
      $('#publish-btn').hidden = ro;
      if (s === 'erfolg') {
        alt.value = 'Zwei Kolleginnen besprechen am Stehtisch einen Gesprächsleitfaden'; deco.checked = false; level.value = 'h2'; bg.value = 'accent-700';
        checkAlt(); checkLevel(); checkContrast(false);
        setStatus('Veröffentlicht', 'success');
        saveState('saved', 'Veröffentlicht heute um 10:48');
      } else if (s === 'standard') {
        alt.value = initial.alt; deco.checked = initial.deco; level.value = initial.level; bg.value = initial.bg;
        checkAlt(); checkLevel(); checkContrast(false);
        setStatus('Entwurf', 'neutral');
        saveState('saved', 'Entwurf gespeichert um 10:42');
      } else if (s === 'fehler') {
        saveState('error', 'Nicht gespeichert, Änderungen bleiben in diesem Browser');
      } else if (s === 'laden') {
        saveState('saving', 'Seite wird geladen');
      } else if (s === 'gesperrt') {
        saveState('saved', 'Nur lesen');
      }
    });

    updateMoveButtons();
    checkAlt(); checkLevel(); checkContrast(false);
    select(selected ?? 'b-imgtext');
  }

  /* ------------------------------------------------------------------ */
  /* 07 Builder-Vorschau (im iframe)                                     */
  /* ------------------------------------------------------------------ */

  function initVorschau() {
    if (window.parent === window) return; // Einzeln geöffnet: normale Seite ohne Bearbeitungsebene
    const root = document.documentElement;
    root.dataset.ltFramed = '';
    const container = $('[data-lt-blocks]');
    const send = (msg) => window.parent.postMessage(msg, TARGET_ORIGIN);
    const block = (id) => document.getElementById(id);

    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-lt-block]');
      if (!b) return;
      e.preventDefault();
      send({ type: 'select', id: b.id });
    }, true);
    document.addEventListener('dragover', (e) => { if (e.dataTransfer?.types.includes('application/x-ltq-block')) e.preventDefault(); });
    document.addEventListener('drop', (e) => {
      const raw = e.dataTransfer?.getData('application/x-ltq-block');
      if (!raw) return;
      e.preventDefault();
      const blocksNow = $$('[data-lt-block]', container);
      const after = [...blocksNow].reverse().find((b) => b.getBoundingClientRect().top < e.clientY);
      send({ type: 'drop', block: JSON.parse(raw), after: after?.id ?? null });
    });

    window.addEventListener('message', (e) => {
      if (e.origin !== location.origin || e.source !== window.parent) return;
      const m = e.data ?? {};
      switch (m.type) {
        case 'mode': setMode(m.mode, { persist: false }); break;
        case 'select':
          for (const b of $$('[data-lt-block][data-selected]')) delete b.dataset.selected;
          if (block(m.id)) {
            const el = block(m.id);
            el.dataset.selected = '';
            // Nur innerhalb der Vorschau scrollen, nie das umgebende Dokument
            const r = el.getBoundingClientRect();
            if (r.top < 0 || r.top > innerHeight - 80) window.scrollTo({ top: scrollY + r.top - 72, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
          }
          break;
        case 'order': for (const id of m.ids) if (block(id)) container.append(block(id)); break;
        case 'text': {
          const el = block(m.id)?.querySelector(`[data-lt-field="${m.field}"]`);
          if (el) el.textContent = m.value;
          break;
        }
        case 'alt': {
          const img = block(m.id)?.querySelector('[data-lt-img]');
          if (!img) break;
          if (m.decorative) { img.setAttribute('role', 'presentation'); img.removeAttribute('aria-label'); }
          else { img.setAttribute('role', 'img'); if (m.value) img.setAttribute('aria-label', m.value); else img.removeAttribute('aria-label'); }
          break;
        }
        case 'level': {
          const h = block(m.id)?.querySelector('[data-lt-heading]');
          if (!h || h.tagName.toLowerCase() === m.level) break;
          const n = document.createElement(m.level);
          for (const a of h.attributes) n.setAttribute(a.name, a.value);
          n.append(...h.childNodes);
          h.replaceWith(n);
          break;
        }
        case 'bg': { const c = block(m.id)?.querySelector('.ltq-b-cta'); if (c) c.dataset.bg = m.value; break; }
        case 'side': { const c = block(m.id)?.querySelector('.ltq-b-imgtext'); if (c) c.dataset.side = m.value; break; }
        case 'flags':
          for (const b of $$('[data-lt-block]')) { if (m.map[b.id]) b.dataset.flag = m.map[b.id]; else delete b.dataset.flag; }
          break;
        case 'insert': {
          const s = document.createElement('section');
          s.className = 'ltq-b ltq-b--tight';
          s.id = m.id;
          s.dataset.ltBlock = m.kind;
          s.dataset.ltLabel = m.label;
          s.dataset.new = '';
          s.setAttribute('aria-label', m.label);
          s.innerHTML = '<div class="ltq-container"><div class="ltq-b-placeholder"><p><strong></strong></p><p class="ltq-small">Neuer Block. Inhalte im Bereich Eigenschaften ergänzen.</p></div></div>';
          s.querySelector('strong').textContent = m.label;
          const ref = m.after ? block(m.after) : null;
          if (ref) ref.after(s); else container.append(s);
          break;
        }
        case 'remove': block(m.id)?.remove(); break;
        default: break;
      }
    });
    send({ type: 'ready' });
  }

  /* ------------------------------------------------------------------ */
  /* Start                                                               */
  /* ------------------------------------------------------------------ */

  if (page !== 'builder-vorschau') initStates();
  if (page === 'kurseditor') initKurseditor();
  if (page === 'bewertung') initBewertung();
  if (page === 'builder') initBuilder();
  if (page === 'builder-vorschau') initVorschau();
})();
