# [PRODUKTNAME] Design-System und Prototypen

Design-Tokens, CSS, JavaScript-Moduldateien und High-Fidelity-Screens der Phase 6. Grundlage für das Theme `theme_ltq` (Boost-Child) und den Builder `local_ltqbuilder`. Gestaltungsregeln und Komponentenkatalog: [docs/phase-6/01-design-system.md](../docs/phase-6/01-design-system.md).

## Struktur

```text
design/
  tokens/
    ltq.tokens.json          Tokens im DTCG-Format: global, semantisch (Hell, Dunkel, Hochkontrast), Komponente
    brands/*.json            Beispiel-Mandanten (nur Markenfarben als Eingabe)
  tools/
    build-tokens.mjs         Schema- und Kontrastprüfung, erzeugt css/tokens.css und css/brand-*.css
    build-icons.mjs          Icon-Sprite aus Font Awesome Free, Einbettung in Screens
    budget.mjs               Größenmessung gegen die Budgets aus Phase 5
    qa.mjs                   axe-core, Tastatur und Fokus, Reflow, CSP, fremde Anfragen, Screenshots (file://)
    copy-assets.mjs          kopiert Schriften und die referenzierten Icons aus node_modules nach assets/
    lib/icons.mjs            Liste der genutzten Icons (Quelle für Sprite und Kopie)
    lib/color.mjs            sRGB, OKLCH, WCAG-Kontrast, Skalen
  css/
    tokens.css               erzeugt, nicht von Hand bearbeiten
    brand-*.css              erzeugt, Mandanten-Layer
    base.css                 Schriften, Reset, Typografie, Fokus, Sprunglink, Bewegung, Layout-Primitives
    components.css           Komponenten
    docs.css                 nur für die Galerie
  js/
    theme-init.mjs           synchrones Startskript im head, setzt den gespeicherten Farbmodus
    theme-toggle.mjs         Farbmodus-Umschalter (US-E12-003)
    ui.mjs                   Menü, Tabs, Dialog, Toast, Tooltip, Disclosure, Sortierung (WAI-ARIA APG)
    gallery.mjs              nur für die Galerie
  screens/
    00-komponenten.html      Komponentengalerie
  assets/
    fonts/                   Inter Variable, Atkinson Hyperlegible (WOFF2, Lizenztexte)
    icons/                   Font Awesome Free 6.7.2 (SVG), sprite.svg, favicon.svg
  screenshots/               Ergebnis von tools/qa.mjs
```

## Befehle

| Befehl | Wirkung |
|---|---|
| `npm install` | Abhängigkeiten (Schriften, Icons, axe-core) |
| `npm run assets` | Schriften und Icons nach `assets/` kopieren |
| `node tools/build-tokens.mjs` | Tokens prüfen und CSS erzeugen; bricht bei Kontrastverstößen ab |
| `node tools/build-tokens.mjs --check` | nur prüfen |
| `node tools/build-icons.mjs` | Sprite erzeugen und in Screens einbetten (Bereich `<!-- ltq-sprite:start -->`) |
| `node tools/budget.mjs` | Budgets messen; bricht bei Überschreitung ab |
| `npm run qa` bzw. `node tools/qa.mjs [datei.html] [--no-shots] [--runde=N]` | Screens über `file://` prüfen (Playwright, Chromium); Ergebnis in `screenshots/qa-ergebnis.json` |

Die Screens laufen ohne Webserver direkt über `file://` (Doppelklick genügt). Dafür sind die Moduldateien in `js/` in sich geschlossen (Funktionsumfang in einer IIFE, Austausch nur über den Namensraum `ltq`) und werden als klassische Skripte mit `defer` geladen; ES-Module und vorab geladene Schriften blockiert der Browser bei `file://`. Jeder Screen trägt seine Content-Security-Policy als `meta`, damit sie auch ohne Server gilt. Im Theme werden die Dateien zu AMD-Modulen, die CSP setzt der Server.

## Regeln für neue Screens

- Kopf: `meta` mit der Content-Security-Policy (wie in den vorhandenen Screens), `theme-init.mjs` als synchrones `<script src>` vor den Stylesheets, dann `tokens.css`, gewünschte `brand-*.css`, `base.css`, `components.css`, danach `theme-toggle.mjs`, `ui.mjs` und Seitenskripte mit `defer` in dieser Reihenfolge.
- Keine Inline-Skripte, keine `style`-Attribute, keine externen Ressourcen. Die QA liefert alle Dateien mit strenger CSP aus.
- Nur Klassen aus `components.css` und `base.css`; Farben nur über Tokens.
- Icons: `<svg class="ltq-icon" aria-hidden="true"><use href="#i-name"/></svg>` und danach `node tools/build-icons.mjs`.
- Oberfläche auf Deutsch mit realistischen Inhalten, Markenname immer „[PRODUKTNAME]“.
- Basis-Screens, Komponenten und Tokens enthalten keine Elemente optionaler Pakete. Varianten mit optionalen Paketen liegen in eigenen Dateien mit Präfix `k` und nutzen nur die neutralen Erweiterungspunkte (ADR-0004, ADR-0016).

## Lizenzen

| Bestandteil | Lizenz | Nachweis |
|---|---|---|
| Eigener Code, Tokens, CSS, JavaScript, Screens | GPL-3.0-or-later | SPDX-Kopf in jeder Datei; JSON über `org.learnteq.meta` |
| Inter (Rasmus Andersson) | SIL Open Font License 1.1 (OFL-1.1) | `assets/fonts/LICENSE-Inter-OFL.txt` |
| Atkinson Hyperlegible (Braille Institute of America) | SIL Open Font License 1.1 (OFL-1.1) | `assets/fonts/LICENSE-AtkinsonHyperlegible-OFL.txt` |
| Font Awesome Free 6.7.2 Icons (Fonticons, Inc.) | CC BY 4.0 (Icons); Code MIT; Schriften OFL-1.1 | `assets/icons/LICENSE-FontAwesome-Free.txt`, Hinweis im Sprite |
| axe-core (nur Prüfung, nicht ausgeliefert) | MPL-2.0 | `node_modules/axe-core/LICENSE` |
