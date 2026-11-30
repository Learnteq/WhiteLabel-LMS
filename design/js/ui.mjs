// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Interaktive Muster nach WAI-ARIA Authoring Practices (APG):
//   Menü-Button  <button data-ltq-menu-button aria-haspopup="menu" aria-expanded="false" aria-controls="ID">
//                <div role="menu" id="ID" hidden> mit role="menuitem" | "menuitemradio" | "menuitemcheckbox"
//   Tabs         role="tablist" > role="tab"[aria-controls] und role="tabpanel"; automatische Aktivierung
//   Dialog       <button data-ltq-dialog-open="ID">, <dialog id="ID" class="ltq-dialog">, [data-ltq-dialog-close]
//   Toast        toast({ title, message, variant }) oder <button data-ltq-toast data-title data-message data-variant>
//   Tooltip      .ltq-tooltip-wrap mit role="tooltip"; Esc blendet aus (WCAG 1.4.13)
//   Disclosure   <button data-ltq-disclosure aria-expanded aria-controls="ID">
//   Sortierung   <th aria-sort> mit <button class="ltq-table__sort">
// Ohne JavaScript bleiben Inhalte erreichbar: Menüs sind Links bzw. Formulare im Theme, Tabs zeigen alle Panels.

(() => {
  'use strict';

  const ltq = (globalThis.ltq ??= {});

  const isRtl = (el) => getComputedStyle(el).direction === 'rtl';

  /* ------------------------------------------------------------------ */
  /* Menü-Button                                                         */
  /* ------------------------------------------------------------------ */

  const menuItems = (menu) => [...menu.querySelectorAll('[role="menuitem"], [role="menuitemradio"], [role="menuitemcheckbox"]')];

  function openMenu(button, focus = 'first') {
    const menu = document.getElementById(button.getAttribute('aria-controls'));
    if (!menu) return;
    closeAllMenus(button);
    menu.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    const items = menuItems(menu);
    items.forEach((it) => it.setAttribute('tabindex', '-1'));
    const checked = items.find((it) => it.getAttribute('aria-checked') === 'true');
    const target = focus === 'last' ? items.at(-1) : focus === 'checked' && checked ? checked : items[0];
    target?.focus();
  }

  function closeMenu(button, { returnFocus = true } = {}) {
    const menu = document.getElementById(button.getAttribute('aria-controls'));
    if (!menu || menu.hidden) return;
    menu.hidden = true;
    button.setAttribute('aria-expanded', 'false');
    if (returnFocus) button.focus();
  }

  function closeAllMenus(except) {
    for (const b of document.querySelectorAll('[data-ltq-menu-button][aria-expanded="true"]')) {
      if (b !== except) closeMenu(b, { returnFocus: false });
    }
  }

  function activateItem(item, button) {
    if (item.getAttribute('aria-disabled') === 'true') return;
    const role = item.getAttribute('role');
    if (role === 'menuitemradio') {
      const group = item.closest('[role="group"]') ?? item.closest('[role="menu"]');
      for (const r of group.querySelectorAll('[role="menuitemradio"]')) r.setAttribute('aria-checked', String(r === item));
    } else if (role === 'menuitemcheckbox') {
      item.setAttribute('aria-checked', String(item.getAttribute('aria-checked') !== 'true'));
      return; // Mehrfachauswahl: Menü bleibt offen
    }
    closeMenu(button);
  }

  function initMenus() {
    document.addEventListener('click', (e) => {
      const button = e.target.closest('[data-ltq-menu-button]');
      if (button) {
        if (button.getAttribute('aria-expanded') === 'true') closeMenu(button);
        else openMenu(button, 'checked');
        return;
      }
      const item = e.target.closest('[role^="menuitem"]');
      if (item) {
        const menu = item.closest('[role="menu"]');
        const owner = menu && document.querySelector(`[aria-controls="${menu.id}"][data-ltq-menu-button]`);
        if (owner) {
          if (item.getAttribute('aria-disabled') === 'true') { e.preventDefault(); return; }
          // Links navigieren normal; andere Einträge schließen das Menü nach der Aktion.
          activateItem(item, owner);
        }
        return;
      }
      if (!e.target.closest('[role="menu"]')) closeAllMenus();
    });

    document.addEventListener('keydown', (e) => {
      const button = e.target.closest?.('[data-ltq-menu-button]');
      if (button && ['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
        e.preventDefault();
        openMenu(button, e.key === 'ArrowUp' ? 'last' : 'first');
        return;
      }
      const menu = e.target.closest?.('[role="menu"]');
      if (!menu) return;
      const owner = document.querySelector(`[aria-controls="${menu.id}"][data-ltq-menu-button]`);
      if (!owner) return;
      const items = menuItems(menu);
      const i = items.indexOf(document.activeElement);
      const move = (n) => { e.preventDefault(); items[(n + items.length) % items.length]?.focus(); };
      switch (e.key) {
        case 'ArrowDown': move(i + 1); break;
        case 'ArrowUp': move(i - 1); break;
        case 'Home': case 'PageUp': move(0); break;
        case 'End': case 'PageDown': move(items.length - 1); break;
        case 'Escape': e.preventDefault(); closeMenu(owner); break;
        case 'Tab': closeMenu(owner, { returnFocus: false }); break;
        case 'Enter': case ' ':
          if (e.target.tagName !== 'A' || e.key === ' ') { e.preventDefault(); e.target.click(); }
          break;
        default:
          // Tippsuche: erster Eintrag, der mit dem Buchstaben beginnt
          if (e.key.length === 1 && /\S/.test(e.key)) {
            const k = e.key.toLowerCase();
            const order = [...items.slice(i + 1), ...items.slice(0, i + 1)];
            const hit = order.find((it) => it.textContent.trim().toLowerCase().startsWith(k));
            if (hit) { e.preventDefault(); hit.focus(); }
          }
      }
    });

    document.addEventListener('focusout', (e) => {
      const menu = e.target.closest?.('[role="menu"]');
      if (!menu || menu.hidden) return;
      requestAnimationFrame(() => {
        const owner = document.querySelector(`[aria-controls="${menu.id}"][data-ltq-menu-button]`);
        if (owner && !menu.contains(document.activeElement) && document.activeElement !== owner) closeMenu(owner, { returnFocus: false });
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* Tabs                                                                */
  /* ------------------------------------------------------------------ */

  function selectTab(tab, focus = true) {
    const list = tab.closest('[role="tablist"]');
    for (const t of list.querySelectorAll('[role="tab"]')) {
      const on = t === tab;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      const panel = document.getElementById(t.getAttribute('aria-controls'));
      if (panel) panel.hidden = !on;
    }
    if (focus) tab.focus();
  }

  function initTabs() {
    for (const list of document.querySelectorAll('[role="tablist"]')) {
      const tabs = [...list.querySelectorAll('[role="tab"]')];
      const current = tabs.find((t) => t.getAttribute('aria-selected') === 'true') ?? tabs[0];
      if (current) selectTab(current, false);
      list.addEventListener('click', (e) => { const t = e.target.closest('[role="tab"]'); if (t) selectTab(t); });
      list.addEventListener('keydown', (e) => {
        const i = tabs.indexOf(document.activeElement);
        if (i < 0) return;
        const fwd = isRtl(list) ? 'ArrowLeft' : 'ArrowRight';
        const back = isRtl(list) ? 'ArrowRight' : 'ArrowLeft';
        let n = null;
        if (e.key === fwd) n = (i + 1) % tabs.length;
        else if (e.key === back) n = (i - 1 + tabs.length) % tabs.length;
        else if (e.key === 'Home') n = 0;
        else if (e.key === 'End') n = tabs.length - 1;
        if (n !== null) { e.preventDefault(); selectTab(tabs[n]); }
      });
    }
  }

  /* ------------------------------------------------------------------ */
  /* Dialog                                                              */
  /* ------------------------------------------------------------------ */

  const openers = new WeakMap();

  function initDialogs() {
    document.addEventListener('click', (e) => {
      const opener = e.target.closest('[data-ltq-dialog-open]');
      if (opener) {
        const dlg = document.getElementById(opener.dataset.ltqDialogOpen);
        if (dlg && !dlg.open) { openers.set(dlg, opener); dlg.showModal(); }
        return;
      }
      const closer = e.target.closest('[data-ltq-dialog-close]');
      if (closer) { closer.closest('dialog')?.close(closer.value || 'abbrechen'); return; }
      // Klick auf den abgedunkelten Hintergrund schließt nur Dialoge ohne Bestätigungspflicht
      if (e.target instanceof HTMLDialogElement && e.target.classList.contains('ltq-dialog') && e.target.hasAttribute('data-ltq-dismissable')) {
        const r = e.target.getBoundingClientRect();
        const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
        if (!inside) e.target.close('abbrechen');
      }
    });
    for (const dlg of document.querySelectorAll('dialog.ltq-dialog')) {
      dlg.addEventListener('close', () => {
        const opener = openers.get(dlg);
        if (opener?.isConnected) opener.focus();
        if (dlg.dataset.ltqToastOnConfirm && dlg.returnValue === 'bestaetigt') {
          toast({ title: dlg.dataset.ltqToastOnConfirm, variant: 'success' });
        }
      });
    }
  }

  /* ------------------------------------------------------------------ */
  /* Toast                                                               */
  /* ------------------------------------------------------------------ */

  const ICON = { success: 'circle-check', danger: 'circle-exclamation', info: 'circle-info' };
  let region;

  function ensureRegion() {
    if (region?.isConnected) return region;
    region = document.querySelector('.ltq-toast-region');
    if (!region) {
      region = document.createElement('div');
      region.className = 'ltq-toast-region';
      region.setAttribute('role', 'status');
      region.setAttribute('aria-live', 'polite');
      document.body.append(region);
    }
    return region;
  }

  function svgIcon(name) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'ltq-icon');
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', `#i-${name}`);
    svg.append(use);
    return svg;
  }

  /**
   * Kurze Rückmeldung ohne Fokuswechsel. Verschwindet nach 8 s (pausiert bei Zeiger oder Fokus);
   * mit Aktion bleibt sie stehen, bis sie geschlossen wird (WCAG 2.2.1).
   */
  function toast({ title, message = '', variant = 'success', action, timeout = 8000 }) {
    const host = ensureRegion();
    const el = document.createElement('div');
    el.className = `ltq-toast ltq-toast--${variant}`;
    const content = document.createElement('div');
    content.className = 'ltq-toast__content';
    const t = document.createElement('p');
    t.className = 'ltq-toast__title';
    t.textContent = title;
    content.append(t);
    if (message) { const m = document.createElement('p'); m.textContent = message; content.append(m); }
    el.append(svgIcon(ICON[variant] ?? ICON.info), content);
    if (action) {
      const a = document.createElement('button');
      a.type = 'button';
      a.className = 'ltq-btn ltq-btn--ghost ltq-btn--sm ltq-toast__action';
      a.textContent = action.label;
      a.addEventListener('click', () => { action.onClick?.(); dismiss(); });
      el.append(a);
    }
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'ltq-icon-btn ltq-icon-btn--sm';
    close.setAttribute('aria-label', 'Meldung schließen');
    close.append(svgIcon('xmark'));
    el.append(close);

    let timer;
    const start = () => { if (!action) timer = setTimeout(dismiss, timeout); };
    const stop = () => clearTimeout(timer);
    function dismiss() {
      stop();
      el.dataset.state = 'closing';
      const done = () => el.remove();
      el.addEventListener('animationend', done, { once: true });
      setTimeout(done, 400);
    }
    close.addEventListener('click', dismiss);
    el.addEventListener('pointerenter', stop);
    el.addEventListener('pointerleave', start);
    el.addEventListener('focusin', stop);
    el.addEventListener('focusout', start);
    host.append(el);
    start();
    return { dismiss };
  }

  function initToasts() {
    ensureRegion();
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-toast]');
      if (!b) return;
      const { title, message, variant } = b.dataset;
      toast({ title, message, variant, action: b.dataset.action ? { label: b.dataset.action } : undefined });
    });
  }

  /* ------------------------------------------------------------------ */
  /* Tooltip, Disclosure, Sortierung                                     */
  /* ------------------------------------------------------------------ */

  function initTooltips() {
    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      for (const w of document.querySelectorAll('.ltq-tooltip-wrap:is(:hover, :focus-within)')) w.dataset.dismissed = '';
    });
    const reset = (e) => { const w = e.target.closest?.('.ltq-tooltip-wrap'); if (w) delete w.dataset.dismissed; };
    document.addEventListener('pointerleave', reset, true);
    document.addEventListener('focusout', reset);
  }

  function initDisclosures() {
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-ltq-disclosure]');
      if (!b) return;
      const open = b.getAttribute('aria-expanded') !== 'true';
      b.setAttribute('aria-expanded', String(open));
      const target = document.getElementById(b.getAttribute('aria-controls'));
      if (target) target.hidden = !open;
    });
  }

  function initSort() {
    document.addEventListener('click', (e) => {
      const b = e.target.closest('.ltq-table__sort');
      if (!b) return;
      const th = b.closest('th');
      const table = th.closest('table');
      const idx = [...th.parentElement.children].indexOf(th);
      const dir = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
      for (const other of th.parentElement.querySelectorAll('th[aria-sort]')) if (other !== th) other.removeAttribute('aria-sort');
      th.setAttribute('aria-sort', dir);
      const body = table.tBodies[0];
      const val = (tr) => { const c = tr.children[idx]; return c.dataset.sort ?? c.textContent.trim(); };
      const rows = [...body.rows].sort((a, b2) => {
        const x = val(a), y = val(b2);
        const n = Number(x) - Number(y);
        const r = Number.isNaN(n) ? x.localeCompare(y, 'de') : n;
        return dir === 'ascending' ? r : -r;
      });
      body.append(...rows);
      const live = table.closest('.ltq-table-wrap')?.parentElement.querySelector('[data-ltq-sort-status]');
      if (live) live.textContent = `Sortiert nach ${b.textContent.trim()}, ${dir === 'ascending' ? 'aufsteigend' : 'absteigend'}`;
    });
  }

  initMenus();
  initTabs();
  initDialogs();
  initToasts();
  initTooltips();
  initDisclosures();
  initSort();

  ltq.ui = { toast };
})();
